<?php

use App\Http\Controllers\Admin\ScraperController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/scraper', [ScraperController::class, 'index'])->name('scraper.index');
    Route::post('/scraper/run', [ScraperController::class, 'run'])->middleware('throttle:10,1')->name('scraper.run');
});
