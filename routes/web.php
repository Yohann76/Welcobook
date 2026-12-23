<?php

use App\Http\Controllers\PropertyController;
use App\Http\Controllers\WelcomeGuideController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [PropertyController::class, 'index'])->name('dashboard');

    Route::prefix('logements')->name('properties.')->group(function () {
        Route::get('nouveau', [PropertyController::class, 'create'])->name('create');
        Route::post('/', [PropertyController::class, 'store'])->name('store');

        Route::prefix('{property}')->whereNumber('property')->middleware('can:manage,property')->group(function () {
            Route::get('modifier', [PropertyController::class, 'edit'])->name('edit');
            Route::patch('/', [PropertyController::class, 'update'])->name('update');
            Route::delete('/', [PropertyController::class, 'destroy'])->name('destroy');

            Route::prefix('livret')->name('guide.')->group(function () {
                Route::get('apercu', [WelcomeGuideController::class, 'preview'])->name('preview');
                Route::get('{question?}', [WelcomeGuideController::class, 'edit'])->name('edit');
                Route::patch('{question}', [WelcomeGuideController::class, 'update'])->name('update');
            });
        });
    });
});

require __DIR__.'/settings.php';
