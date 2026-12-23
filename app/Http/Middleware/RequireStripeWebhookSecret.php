<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Cashier skips signature verification without a secret, which would let anyone forge a subscription. */
class RequireStripeWebhookSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(blank(config('cashier.webhook.secret')), Response::HTTP_SERVICE_UNAVAILABLE);

        return $next($request);
    }
}
