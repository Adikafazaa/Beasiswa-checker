<?php

use App\Http\Controllers\Admin\ScholarshipController;
use Illuminate\Support\Facades\Route;

// Owner: Adika — CRUD Master Beasiswa (/admin/scholarships)
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::resource('scholarships', ScholarshipController::class)->except(['show']);
    });
