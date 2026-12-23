<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\HostAccess;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class BillingController extends Controller
{
    /** Query value telling that the host comes back from a successful Stripe Checkout. */
    private const RETURN_FROM_CHECKOUT = 'paiement';

    public function show(Request $request): Response
    {
        abort_unless(HostAccess::enabled(), 404);
        $user = $request->user();
        $currentPlan = HostAccess::currentPlan($user);
        $plans = [];

        foreach (config()->array('billing.plans') as $key => $plan) {
            $plans[] = [
                'key' => $key,
                'label' => $plan['label'],
                'price' => $plan['price'],
                'current' => $key === $currentPlan,
                'available' => $plan['stripe_price'] !== null && $this->coversProperties($user, $plan['max_properties']),
            ];
        }

        return Inertia::render('billing', [
            'plans' => $plans,
            'notice' => HostAccess::notice($user),
            'hasSubscription' => HostAccess::hasOpenSubscription($user),
            'hasBillingAccount' => $user->hasStripeId(),
            'awaitingConfirmation' => $request->query('retour') === self::RETURN_FROM_CHECKOUT
                && $currentPlan === null,
        ]);
    }

    /** Send the host to Stripe Checkout, keeping what remains of the free trial. */
    public function checkout(Request $request, string $plan): HttpResponse
    {
        abort_unless(HostAccess::enabled() && array_key_exists($plan, config()->array('billing.plans')), 404);
        $user = $request->user();
        $price = config("billing.plans.$plan.stripe_price");
        abort_if($price === null, 404);

        if (HostAccess::hasOpenSubscription($user)) {
            return $this->portal($request);
        }

        if (! $this->coversProperties($user, config("billing.plans.$plan.max_properties"))) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Cette formule ne couvre pas tous vos logements.']);

            return to_route('billing.show');
        }

        $subscription = $user->newSubscription(HostAccess::SUBSCRIPTION_TYPE, $price);

        if ($user->onGenericTrial() && $user->trial_ends_at !== null) {
            $subscription->trialUntil($user->trial_ends_at);
        }

        $session = $subscription->checkout([
            'success_url' => route('billing.show', ['retour' => self::RETURN_FROM_CHECKOUT]),
            'cancel_url' => route('billing.show'),
        ]);

        return Inertia::location((string) $session->asStripeCheckoutSession()->url);
    }

    /** Plan change, cancellation, payment method and invoices are handled by Stripe. */
    public function portal(Request $request): HttpResponse
    {
        abort_unless($request->user()->hasStripeId(), 404);

        return Inertia::location($request->user()->billingPortalUrl(route('billing.show')));
    }

    private function coversProperties(User $user, ?int $maxProperties): bool
    {
        return $maxProperties === null || $user->properties()->count() <= $maxProperties;
    }
}
