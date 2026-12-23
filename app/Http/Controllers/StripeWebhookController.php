<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\PaymentFailed;
use Illuminate\Support\Facades\Cache;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Http\Controllers\WebhookController;
use Symfony\Component\HttpFoundation\Response;

/** Cashier keeps subscriptions in sync; this adds the e-mail sent when a payment fails. */
class StripeWebhookController extends WebhookController
{
    /** Stripe retries a delivery for up to three days; remember handled events a bit longer. */
    private const HANDLED_EVENT_TTL_DAYS = 7;

    /** @param array{id: string, data: array{object: array{customer: string}}} $payload */
    protected function handleInvoicePaymentFailed(array $payload): Response
    {
        $user = Cashier::findBillable($payload['data']['object']['customer']);

        if ($user instanceof User && Cache::add('stripe-event:'.$payload['id'], true, now()->addDays(self::HANDLED_EVENT_TTL_DAYS))) {
            $user->notify(new PaymentFailed);
        }

        return $this->successMethod();
    }
}
