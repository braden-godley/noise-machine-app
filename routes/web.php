<?php

use App\Http\Controllers\SoundController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');

    Route::get('sounds', [SoundController::class, 'index'])->name('sounds.index');

    Route::get('sounds/create', function () {
        return Inertia::render('sounds/create', [
            'csrfToken' => csrf_token(),
        ]);
    })->name('sounds.create');

    Route::post('sounds', [SoundController::class, 'store'])->name('sounds.store');
    Route::delete('sounds/{sound}', [SoundController::class, 'destroy'])->name('sounds.destroy');
});

require __DIR__.'/settings.php';
