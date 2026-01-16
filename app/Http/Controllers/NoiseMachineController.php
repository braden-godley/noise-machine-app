<?php

namespace App\Http\Controllers;

use App\Models\NoiseMachine;
use App\Models\Sound;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NoiseMachineController extends Controller
{
    /**
     * Get the current state of the noise machine.
     */
    public function show(): JsonResponse
    {
        $machine = NoiseMachine::instance();
        $machine->load('sound');

        return response()->json([
            'is_playing' => $machine->is_playing,
            'volume' => $machine->volume,
            'sound' => $machine->sound,
            'next_sound' => $machine->nextSound(),
            'previous_sound' => $machine->previousSound(),
        ]);
    }

    /**
     * Toggle or set the playing state.
     */
    public function toggle(Request $request): JsonResponse
    {
        $machine = NoiseMachine::instance();

        $validated = $request->validate([
            'is_playing' => 'sometimes|boolean',
        ]);

        if (isset($validated['is_playing'])) {
            $machine->is_playing = $validated['is_playing'];
        } else {
            $machine->is_playing = !$machine->is_playing;
        }

        $machine->save();

        return response()->json([
            'is_playing' => $machine->is_playing,
        ]);
    }

    /**
     * Set the volume.
     */
    public function setVolume(Request $request): JsonResponse
    {
        $machine = NoiseMachine::instance();

        $validated = $request->validate([
            'volume' => 'required|integer|min:0|max:100',
        ]);

        $machine->volume = $validated['volume'];
        $machine->save();

        return response()->json([
            'volume' => $machine->volume,
        ]);
    }

    /**
     * Set the current sound by ID.
     */
    public function setSound(Request $request): JsonResponse
    {
        $machine = NoiseMachine::instance();

        $validated = $request->validate([
            'sound_id' => 'required|exists:sounds,id',
        ]);

        $machine->sound_id = $validated['sound_id'];
        $machine->save();
        $machine->load('sound');

        return response()->json([
            'sound' => $machine->sound,
            'next_sound' => $machine->nextSound(),
            'previous_sound' => $machine->previousSound(),
        ]);
    }
}
