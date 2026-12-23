<?php

use App\Http\Controllers\AdminCampaignsController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ScrapingEmailsController;
use App\Support\AdminAccess;
use Illuminate\Support\Facades\Route;

// Every administration page belongs in this group, which reserves it to the administrator.
Route::middleware(['auth', 'verified', 'can:'.AdminAccess::ABILITY])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminController::class, 'stats'])->name('stats');
        Route::get('fonctionnalites', [AdminController::class, 'features'])->name('features');
        Route::get('scraping', [ScrapingEmailsController::class, 'index'])->name('scraping');
        Route::post('scraping/import', [ScrapingEmailsController::class, 'import'])->name('scraping.import');
        Route::post('scraping/verify', [ScrapingEmailsController::class, 'verify'])->name('scraping.verify');
        Route::get('campagnes', [AdminCampaignsController::class, 'index'])->name('campaigns');
        Route::post('campagnes', [AdminCampaignsController::class, 'create'])->name('campaigns.create');
        Route::patch('campagnes/contacts/{email}/eligibility', [AdminCampaignsController::class, 'setEligibility'])->name('campaigns.contacts.eligibility');
        Route::post('campagnes/{campaign}/start', [AdminCampaignsController::class, 'start'])->name('campaigns.start');
        Route::post('campagnes/{campaign}/pause', [AdminCampaignsController::class, 'pause'])->name('campaigns.pause');
        Route::post('campagnes/{campaign}/resume', [AdminCampaignsController::class, 'resume'])->name('campaigns.resume');
    });
