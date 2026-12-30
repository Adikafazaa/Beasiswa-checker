<?php

use App\Http\Controllers\ApplicantProfileController;
use App\Http\Controllers\BookmarkController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/profile/academic', [ApplicantProfileController::class, 'edit'])
        ->name('profile.academic.edit');
    Route::put('/profile/academic', [ApplicantProfileController::class, 'update'])
        ->name('profile.academic.update');

    Route::get('/bookmarks', [BookmarkController::class, 'index'])
        ->name('bookmarks.index');
    Route::post('/bookmarks/{scholarship}/toggle', [BookmarkController::class, 'toggle'])
        ->name('bookmarks.toggle');
    Route::patch('/bookmarks/{scholarship}', [BookmarkController::class, 'update'])
        ->name('bookmarks.update');
    Route::delete('/bookmarks/{scholarship}', [BookmarkController::class, 'destroy'])
        ->name('bookmarks.destroy');
});
