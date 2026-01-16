<?php

use App\Http\Controllers\NoiseMachineController;
use App\Http\Controllers\SoundController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/sounds', [SoundController::class, 'index'])->middleware('auth:sanctum');

// Noise Machine API (no auth required)
Route::get('/noise-machine', [NoiseMachineController::class, 'show']);
Route::post('/noise-machine/toggle', [NoiseMachineController::class, 'toggle']);
Route::post('/noise-machine/volume', [NoiseMachineController::class, 'setVolume']);
Route::post('/noise-machine/sound', [NoiseMachineController::class, 'setSound']);