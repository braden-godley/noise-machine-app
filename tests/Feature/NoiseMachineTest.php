<?php

use App\Models\NoiseMachine;
use App\Models\Sound;

describe('NoiseMachine API', function () {
    $sound1 = null;
    $sound2 = null;
    $sound3 = null;

    beforeEach(function () use (&$sound1, &$sound2, &$sound3) {
        // Create some test sounds
        $sound1 = Sound::create([
            'name' => 'Test Sound 1',
            'description' => 'First test sound',
            'file' => 'test1.mp3',
        ]);

        $sound2 = Sound::create([
            'name' => 'Test Sound 2',
            'description' => 'Second test sound',
            'file' => 'test2.mp3',
        ]);

        $sound3 = Sound::create([
            'name' => 'Test Sound 3',
            'description' => 'Third test sound',
            'file' => 'test3.mp3',
        ]);
    });

    describe('GET /api/noise-machine', function () use (&$sound1, &$sound2, &$sound3) {
        it('returns the current state of the noise machine', function () use (&$sound1, &$sound2, &$sound3) {
            $machine = NoiseMachine::instance();
            $machine->sound_id = $sound2->id;
            $machine->is_playing = true;
            $machine->volume = 75;
            $machine->save();

            $response = $this->getJson('/api/noise-machine');

            $response->assertStatus(200)
                ->assertJsonStructure([
                    'is_playing',
                    'volume',
                    'sound',
                    'next_sound',
                    'previous_sound',
                ])
                ->assertJson([
                    'is_playing' => true,
                    'volume' => 75,
                ]);

            expect($response->json('sound.id'))->toBe($sound2->id);
            expect($response->json('next_sound.id'))->toBe($sound3->id);
            expect($response->json('previous_sound.id'))->toBe($sound1->id);
        });

        it('returns null for sound when no sound is set', function () use (&$sound1) {
            $machine = NoiseMachine::instance();
            $machine->sound_id = null;
            $machine->save();

            $response = $this->getJson('/api/noise-machine');

            $response->assertStatus(200)
                ->assertJson([
                    'sound' => null,
                ]);

            // Should return first sound as next when no current sound
            expect($response->json('next_sound.id'))->toBe($sound1->id);
        });

        it('wraps around to first sound when getting next from last sound', function () use (&$sound1, &$sound3) {
            $machine = NoiseMachine::instance();
            $machine->sound_id = $sound3->id;
            $machine->save();

            $response = $this->getJson('/api/noise-machine');

            $response->assertStatus(200);
            expect($response->json('next_sound.id'))->toBe($sound1->id);
        });

        it('wraps around to last sound when getting previous from first sound', function () use (&$sound1, &$sound3) {
            $machine = NoiseMachine::instance();
            $machine->sound_id = $sound1->id;
            $machine->save();

            $response = $this->getJson('/api/noise-machine');

            $response->assertStatus(200);
            expect($response->json('previous_sound.id'))->toBe($sound3->id);
        });
    });

    describe('POST /api/noise-machine/toggle', function () {
        it('toggles the playing state when no is_playing is provided', function () {
            $machine = NoiseMachine::instance();
            $machine->is_playing = false;
            $machine->save();

            $response = $this->postJson('/api/noise-machine/toggle');

            $response->assertStatus(200)
                ->assertJson([
                    'is_playing' => true,
                ]);

            expect(NoiseMachine::instance()->is_playing)->toBe(true);

            // Toggle again
            $response = $this->postJson('/api/noise-machine/toggle');

            $response->assertStatus(200)
                ->assertJson([
                    'is_playing' => false,
                ]);

            expect(NoiseMachine::instance()->is_playing)->toBe(false);
        });

        it('sets the playing state explicitly when is_playing is provided', function () {
            $machine = NoiseMachine::instance();
            $machine->is_playing = false;
            $machine->save();

            $response = $this->postJson('/api/noise-machine/toggle', [
                'is_playing' => true,
            ]);

            $response->assertStatus(200)
                ->assertJson([
                    'is_playing' => true,
                ]);

            expect(NoiseMachine::instance()->is_playing)->toBe(true);

            // Set to false explicitly
            $response = $this->postJson('/api/noise-machine/toggle', [
                'is_playing' => false,
            ]);

            $response->assertStatus(200)
                ->assertJson([
                    'is_playing' => false,
                ]);

            expect(NoiseMachine::instance()->is_playing)->toBe(false);
        });

        it('validates is_playing as boolean when provided', function () {
            $response = $this->postJson('/api/noise-machine/toggle', [
                'is_playing' => 'not-a-boolean',
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['is_playing']);
        });
    });

    describe('POST /api/noise-machine/volume', function () {
        it('sets the volume to a valid value', function () {
            $machine = NoiseMachine::instance();
            $machine->volume = 50;
            $machine->save();

            $response = $this->postJson('/api/noise-machine/volume', [
                'volume' => 80,
            ]);

            $response->assertStatus(200)
                ->assertJson([
                    'volume' => 80,
                ]);

            expect(NoiseMachine::instance()->volume)->toBe(80);
        });

        it('validates volume is required', function () {
            $response = $this->postJson('/api/noise-machine/volume', []);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['volume']);
        });

        it('validates volume is an integer', function () {
            $response = $this->postJson('/api/noise-machine/volume', [
                'volume' => 'not-an-integer',
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['volume']);
        });

        it('validates volume is at least 0', function () {
            $response = $this->postJson('/api/noise-machine/volume', [
                'volume' => -1,
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['volume']);
        });

        it('validates volume is at most 100', function () {
            $response = $this->postJson('/api/noise-machine/volume', [
                'volume' => 101,
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['volume']);
        });

        it('allows volume at boundaries (0 and 100)', function () {
            $response = $this->postJson('/api/noise-machine/volume', [
                'volume' => 0,
            ]);

            $response->assertStatus(200)
                ->assertJson(['volume' => 0]);

            $response = $this->postJson('/api/noise-machine/volume', [
                'volume' => 100,
            ]);

            $response->assertStatus(200)
                ->assertJson(['volume' => 100]);
        });
    });

    describe('POST /api/noise-machine/sound', function () use (&$sound1, &$sound2, &$sound3) {
        it('sets the sound by ID', function () use (&$sound2) {
            $machine = NoiseMachine::instance();
            $machine->sound_id = null;
            $machine->save();

            $response = $this->postJson('/api/noise-machine/sound', [
                'sound_id' => $sound2->id,
            ]);

            $response->assertStatus(200)
                ->assertJsonStructure([
                    'sound',
                    'next_sound',
                    'previous_sound',
                ]);

            expect($response->json('sound.id'))->toBe($sound2->id);
            expect(NoiseMachine::instance()->sound_id)->toBe($sound2->id);
        });

        it('validates sound_id is required', function () {
            $response = $this->postJson('/api/noise-machine/sound', []);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['sound_id']);
        });

        it('validates sound_id exists in sounds table', function () {
            $response = $this->postJson('/api/noise-machine/sound', [
                'sound_id' => 99999,
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['sound_id']);
        });

        it('returns updated next and previous sounds after setting sound', function () use (&$sound1, &$sound2, &$sound3) {
            $machine = NoiseMachine::instance();
            $machine->sound_id = $sound1->id;
            $machine->save();

            $response = $this->postJson('/api/noise-machine/sound', [
                'sound_id' => $sound3->id,
            ]);

            $response->assertStatus(200);
            expect($response->json('sound.id'))->toBe($sound3->id);
            expect($response->json('next_sound.id'))->toBe($sound1->id); // wraps around
            expect($response->json('previous_sound.id'))->toBe($sound2->id);
        });
    });

    describe('No authentication required', function () use (&$sound1) {
        it('allows unauthenticated access to GET endpoint', function () {
            $response = $this->getJson('/api/noise-machine');

            $response->assertStatus(200);
        });

        it('allows unauthenticated access to toggle endpoint', function () {
            $response = $this->postJson('/api/noise-machine/toggle');

            $response->assertStatus(200);
        });

        it('allows unauthenticated access to volume endpoint', function () {
            $response = $this->postJson('/api/noise-machine/volume', [
                'volume' => 50,
            ]);

            $response->assertStatus(200);
        });

        it('allows unauthenticated access to sound endpoint', function () use (&$sound1) {
            $response = $this->postJson('/api/noise-machine/sound', [
                'sound_id' => $sound1->id,
            ]);

            $response->assertStatus(200);
        });
    });
});
