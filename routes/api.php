<?php

use App\Http\Controllers\SoundController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/sounds', [SoundController::class, 'index'])->middleware('auth:sanctum');