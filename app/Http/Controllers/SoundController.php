<?php

namespace App\Http\Controllers;

use App\Models\Sound;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Ramsey\Uuid\Uuid;

class SoundController extends Controller
{
    public function index()
    {
        return Inertia::render('sounds/index', [
            'sounds' => Sound::latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:255',
            'file' => 'required|file|mimes:mp3,wav,ogg',
        ]);

        $file = $request->file('file');

        $filename = time() . '-' . Uuid::uuid4()->toString() . '.' . $file->getClientOriginalExtension();

        Storage::disk('public')->put($filename, file_get_contents($file));

        $sound = Sound::create([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'file' => $filename,
        ]);
        return $sound;
    }

    public function destroy(Sound $sound)
    {
        // Delete the file from storage
        if ($sound->file) {
            Storage::disk('public')->delete($sound->file);
        }

        // If this sound is currently set on the noise machine, clear it
        $machine = \App\Models\NoiseMachine::first();
        if ($machine && $machine->sound_id === $sound->id) {
            $machine->sound_id = null;
            $machine->save();
        }

        $sound->delete();

        return redirect()->route('sounds.index');
    }
}
