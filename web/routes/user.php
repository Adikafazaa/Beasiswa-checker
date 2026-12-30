<?php

use App\Http\Controllers\ApplicantProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/profile/academic', [ApplicantProfileController::class, 'edit'])
        ->name('profile.academic.edit');
    Route::put('/profile/academic', [ApplicantProfileController::class, 'update'])
        ->name('profile.academic.update');
});
