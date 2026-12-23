<?php

use App\Http\Controllers\AdminController;
use App\Support\AdminAccess;
use Illuminate\Support\Facades\Route;

// Every administration page belongs in this group, which reserves it to the administrator.
Route::middleware(['auth', 'verified', 'can:'.AdminAccess::ABILITY])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminController::class, 'stats'])->name('stats');
        Route::get('fonctionnalites', [AdminController::class, 'features'])->name('features');
        Route::inertia('scraping', 'admin/scraping')->name('scraping');
        Route::inertia('campagnes', 'admin/campaigns')->name('campaigns');
    });
