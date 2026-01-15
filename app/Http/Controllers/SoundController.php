<?php

namespace App\Http\Controllers;

use App\Models\Sound;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Ramsey\Uuid\Uuid;

class SoundController extends Controller
{
    public function index()
    {
        return Sound::all();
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
}
