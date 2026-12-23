<?php

use App\Http\Controllers\BillingController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\EmailUnsubscribeController;
use App\Http\Controllers\GuideImageController;
use App\Http\Controllers\GuideLayoutController;
use App\Http\Controllers\GuideShareController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\WelcomeGuideController;
use App\Http\Middleware\GuidePrivacyHeaders;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/demo', [PublicSiteController::class, 'demo'])->middleware(GuidePrivacyHeaders::class)->name('demo');
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/confidentialite', [PublicSiteController::class, 'privacy'])->name('privacy');
Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [PublicSiteController::class, 'robots'])->name('robots');
Route::get('/desinscription/{token}', [EmailUnsubscribeController::class, 'show'])->name('email.unsubscribe.show');
Route::post('/desinscription/{token}', [EmailUnsubscribeController::class, 'unsubscribe'])->middleware('throttle:10,1')->name('email.unsubscribe');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [PropertyController::class, 'index'])->name('dashboard');

    Route::prefix('abonnement')->name('billing.')->group(function () {
        Route::get('/', [BillingController::class, 'show'])->name('show');
        Route::middleware('throttle:10,1')->group(function () {
            Route::post('portail', [BillingController::class, 'portal'])->name('portal');
            Route::post('{plan}', [BillingController::class, 'checkout'])->name('checkout');
        });
    });

    Route::prefix('logements')->name('properties.')->group(function () {
        Route::get('nouveau', [PropertyController::class, 'create'])->name('create');
        Route::post('/', [PropertyController::class, 'store'])->name('store');

        Route::prefix('{property}')->whereNumber('property')->middleware('can:manage,property')->group(function () {
            Route::get('modifier', [PropertyController::class, 'edit'])->name('edit');
            Route::patch('/', [PropertyController::class, 'update'])->name('update');
            Route::delete('/', [PropertyController::class, 'destroy'])->name('destroy');

            Route::prefix('livret')->name('guide.')->group(function () {
                Route::get('editeur', [GuideLayoutController::class, 'edit'])->name('editor');
                Route::put('editeur', [GuideLayoutController::class, 'save'])->name('saveLayout');
                Route::get('mise-en-page', [GuideLayoutController::class, 'preview'])->name('draft');
                Route::get('version-publiee', [GuideLayoutController::class, 'published'])->name('published');
                Route::post('images', [GuideImageController::class, 'store'])->middleware('throttle:20,1')->name('uploadImage');
                Route::get('images/{image}', [GuideImageController::class, 'show'])->whereNumber('image')->name('image');
                Route::middleware(GuidePrivacyHeaders::class)->prefix('partage')->group(function () {
                    Route::get('/', [GuideShareController::class, 'show'])->name('share');
                    Route::post('/', [GuideShareController::class, 'activate'])->name('activateShare');
                    Route::put('/', [GuideShareController::class, 'rotate'])->name('rotateShare');
                    Route::get('qr', [GuideShareController::class, 'qr'])->name('shareQr');
                    Route::get('pdf/{format}', [GuideShareController::class, 'pdf'])->name('sharePdf');
                });
                Route::get('apercu', [WelcomeGuideController::class, 'preview'])->name('preview');
                Route::get('{question?}', [WelcomeGuideController::class, 'edit'])->name('edit');
                Route::patch('{question}', [WelcomeGuideController::class, 'update'])->name('update');
            });
        });
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
