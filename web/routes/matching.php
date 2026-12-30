<?php

// Owner: Akhdan — Matching Engine, AI Advisor & Report Export routes

use App\Http\Controllers\MatchingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/matching', [MatchingController::class, 'index'])->name('matching.index');
    Route::post('/matching/run', [MatchingController::class, 'run'])->name('matching.run');
    Route::get('/matching/history', [MatchingController::class, 'history'])->name('matching.history');
});
