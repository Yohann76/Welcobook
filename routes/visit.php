<?php

use App\Http\Controllers\GuideImageController;
use App\Http\Controllers\GuideVisitorController;
use App\Http\Middleware\GuidePrivacyHeaders;
use App\Models\WelcomeGuide;
use Illuminate\Support\Facades\Route;

// Public pages and media share a per-IP budget and do not start a session.
Route::middleware([GuidePrivacyHeaders::class, 'throttle:120,1'])
    ->prefix('g/{token}')
    ->where(['token' => WelcomeGuide::SHARE_TOKEN_PATTERN])
    ->name('visit.')
    ->group(function () {
        Route::get('/', [GuideVisitorController::class, 'show'])->name('show');
        Route::get('image/{image}', [GuideImageController::class, 'forVisitor'])->whereNumber('image')->name('image');
    });
