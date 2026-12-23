<?php

use App\Http\Controllers\StripeWebhookController;
use App\Http\Middleware\RequireStripeWebhookSecret;
use Illuminate\Support\Facades\Route;

// Outside the web group: Stripe has no session, the signature authenticates the call.
Route::post('stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])
    ->middleware(RequireStripeWebhookSecret::class)
    ->name('cashier.webhook');
