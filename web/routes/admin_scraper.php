<?php

use App\Http\Controllers\Admin\ScraperController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.scraper.')->group(function () {
    Route::get('/scraper', [ScraperController::class, 'index'])->name('index');
    Route::post('/scraper', [ScraperController::class, 'run'])->middleware('throttle:10,1')->name('run');
});
