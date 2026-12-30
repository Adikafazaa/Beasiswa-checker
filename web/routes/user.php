<?php

use App\Http\Controllers\ScholarshipCatalogController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/scholarships', [ScholarshipCatalogController::class, 'index'])
        ->name('scholarships.index');
    Route::get('/scholarships/{scholarship:slug}', [ScholarshipCatalogController::class, 'show'])
        ->name('scholarships.show');
    Route::get('/portals', [ScholarshipCatalogController::class, 'portals'])
        ->name('portals.index');
});
