<?php

// Owner: Akhdan — Matching Engine, AI Advisor & Report Export routes

use App\Http\Controllers\AiAdvisorController;
use App\Http\Controllers\MatchingController;
use App\Http\Controllers\ReportExportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/matching', [MatchingController::class, 'index'])->name('matching.index');
    Route::post('/matching/run', [MatchingController::class, 'run'])->name('matching.run');
    Route::get('/matching/history', [MatchingController::class, 'history'])->name('matching.history');

    Route::post('/ai-advisor/generate', [AiAdvisorController::class, 'generate'])->name('ai-advisor.generate');

    Route::get('/reports/export/markdown', [ReportExportController::class, 'markdown'])->name('reports.export.markdown');
    Route::get('/reports/export/json', [ReportExportController::class, 'json'])->name('reports.export.json');
});
