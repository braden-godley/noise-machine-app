<?php

namespace Tests\Feature;

use App\Models\NoiseMachine;
use App\Models\Sound;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoiseMachineTest extends TestCase
{
    use RefreshDatabase;
    protected Sound $sound1;
    protected Sound $sound2;
    protected Sound $sound3;

    protected function setUp(): void
    {
        parent::setUp();

        // Create some test sounds
        $this->sound1 = Sound::create([
            'name' => 'Test Sound 1',
            'description' => 'First test sound',
            'file' => 'test1.mp3',
        ]);

        $this->sound2 = Sound::create([
            'name' => 'Test Sound 2',
            'description' => 'Second test sound',
            'file' => 'test2.mp3',
        ]);

        $this->sound3 = Sound::create([
            'name' => 'Test Sound 3',
            'description' => 'Third test sound',
            'file' => 'test3.mp3',
        ]);
    }

    public function test_get_endpoint_returns_current_state(): void
    {
        $machine = NoiseMachine::instance();
        $machine->sound_id = $this->sound2->id;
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

        $this->assertEquals($this->sound2->id, $response->json('sound.id'));
        $this->assertEquals($this->sound3->id, $response->json('next_sound.id'));
        $this->assertEquals($this->sound1->id, $response->json('previous_sound.id'));
    }

    public function test_get_endpoint_returns_null_when_no_sound_is_set(): void
    {
        $machine = NoiseMachine::instance();
        $machine->sound_id = null;
        $machine->save();

        $response = $this->getJson('/api/noise-machine');

        $response->assertStatus(200)
            ->assertJson([
                'sound' => null,
            ]);

        // Should return first sound as next when no current sound
        $this->assertEquals($this->sound1->id, $response->json('next_sound.id'));
    }

    public function test_get_endpoint_wraps_around_to_first_sound_when_getting_next_from_last(): void
    {
        $machine = NoiseMachine::instance();
        $machine->sound_id = $this->sound3->id;
        $machine->save();

        $response = $this->getJson('/api/noise-machine');

        $response->assertStatus(200);
        $this->assertEquals($this->sound1->id, $response->json('next_sound.id'));
    }

    public function test_get_endpoint_wraps_around_to_last_sound_when_getting_previous_from_first(): void
    {
        $machine = NoiseMachine::instance();
        $machine->sound_id = $this->sound1->id;
        $machine->save();

        $response = $this->getJson('/api/noise-machine');

        $response->assertStatus(200);
        $this->assertEquals($this->sound3->id, $response->json('previous_sound.id'));
    }

    public function test_toggle_endpoint_toggles_playing_state_when_no_parameter_provided(): void
    {
        $machine = NoiseMachine::instance();
        $machine->is_playing = false;
        $machine->save();

        $response = $this->postJson('/api/noise-machine/toggle');

        $response->assertStatus(200)
            ->assertJson([
                'is_playing' => true,
            ]);

        $this->assertTrue(NoiseMachine::instance()->is_playing);

        // Toggle again
        $response = $this->postJson('/api/noise-machine/toggle');

        $response->assertStatus(200)
            ->assertJson([
                'is_playing' => false,
            ]);

        $this->assertFalse(NoiseMachine::instance()->is_playing);
    }

    public function test_toggle_endpoint_sets_playing_state_explicitly_when_provided(): void
    {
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

        $this->assertTrue(NoiseMachine::instance()->is_playing);

        // Set to false explicitly
        $response = $this->postJson('/api/noise-machine/toggle', [
            'is_playing' => false,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'is_playing' => false,
            ]);

        $this->assertFalse(NoiseMachine::instance()->is_playing);
    }

    public function test_toggle_endpoint_validates_is_playing_as_boolean(): void
    {
        $response = $this->postJson('/api/noise-machine/toggle', [
            'is_playing' => 'not-a-boolean',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['is_playing']);
    }

    public function test_volume_endpoint_sets_volume_to_valid_value(): void
    {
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

        $this->assertEquals(80, NoiseMachine::instance()->volume);
    }

    public function test_volume_endpoint_validates_volume_is_required(): void
    {
        $response = $this->postJson('/api/noise-machine/volume', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['volume']);
    }

    public function test_volume_endpoint_validates_volume_is_integer(): void
    {
        $response = $this->postJson('/api/noise-machine/volume', [
            'volume' => 'not-an-integer',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['volume']);
    }

    public function test_volume_endpoint_validates_volume_is_at_least_zero(): void
    {
        $response = $this->postJson('/api/noise-machine/volume', [
            'volume' => -1,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['volume']);
    }

    public function test_volume_endpoint_validates_volume_is_at_most_100(): void
    {
        $response = $this->postJson('/api/noise-machine/volume', [
            'volume' => 101,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['volume']);
    }

    public function test_volume_endpoint_allows_boundary_values(): void
    {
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
    }

    public function test_sound_endpoint_sets_sound_by_id(): void
    {
        $machine = NoiseMachine::instance();
        $machine->sound_id = null;
        $machine->save();

        $response = $this->postJson('/api/noise-machine/sound', [
            'sound_id' => $this->sound2->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'sound',
                'next_sound',
                'previous_sound',
            ]);

        $this->assertEquals($this->sound2->id, $response->json('sound.id'));
        $this->assertEquals($this->sound2->id, NoiseMachine::instance()->sound_id);
    }

    public function test_sound_endpoint_validates_sound_id_is_required(): void
    {
        $response = $this->postJson('/api/noise-machine/sound', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['sound_id']);
    }

    public function test_sound_endpoint_validates_sound_id_exists(): void
    {
        $response = $this->postJson('/api/noise-machine/sound', [
            'sound_id' => 99999,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['sound_id']);
    }

    public function test_sound_endpoint_returns_updated_next_and_previous_sounds(): void
    {
        $machine = NoiseMachine::instance();
        $machine->sound_id = $this->sound1->id;
        $machine->save();

        $response = $this->postJson('/api/noise-machine/sound', [
            'sound_id' => $this->sound3->id,
        ]);

        $response->assertStatus(200);
        $this->assertEquals($this->sound3->id, $response->json('sound.id'));
        $this->assertEquals($this->sound1->id, $response->json('next_sound.id')); // wraps around
        $this->assertEquals($this->sound2->id, $response->json('previous_sound.id'));
    }

    public function test_get_endpoint_allows_unauthenticated_access(): void
    {
        $response = $this->getJson('/api/noise-machine');

        $response->assertStatus(200);
    }

    public function test_toggle_endpoint_allows_unauthenticated_access(): void
    {
        $response = $this->postJson('/api/noise-machine/toggle');

        $response->assertStatus(200);
    }

    public function test_volume_endpoint_allows_unauthenticated_access(): void
    {
        $response = $this->postJson('/api/noise-machine/volume', [
            'volume' => 50,
        ]);

        $response->assertStatus(200);
    }

    public function test_sound_endpoint_allows_unauthenticated_access(): void
    {
        $response = $this->postJson('/api/noise-machine/sound', [
            'sound_id' => $this->sound1->id,
        ]);

        $response->assertStatus(200);
    }
}
