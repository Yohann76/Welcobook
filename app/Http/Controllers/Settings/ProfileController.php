<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Subscription;
use Stripe\ErrorObject;
use Stripe\Exception\ApiErrorException;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Done first: if Stripe cannot be reached the account stays, rather than being billed forever.
        if (! $this->deleteBillingAccount($user)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Impossible de résilier l’abonnement. Réessayez dans quelques minutes.']);

            return to_route('profile.edit');
        }

        Auth::logout();

        DB::transaction(function () use ($user): void {
            Password::deleteToken($user);
            DB::table('sessions')->where('user_id', $user->id)->delete();

            /** @var Subscription $subscription */
            foreach ($user->subscriptions()->get() as $subscription) {
                $subscription->items()->delete();
                $subscription->delete();
            }
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /** Deleting the Stripe customer cancels its subscriptions immediately. */
    private function deleteBillingAccount(User $user): bool
    {
        if (! $user->hasStripeId()) {
            return true;
        }

        try {
            Cashier::stripe()->customers->delete($user->stripe_id);
        } catch (ApiErrorException $exception) {
            // Already deleted on Stripe's side: there is nothing left to cancel.
            if ($exception->getStripeCode() === ErrorObject::CODE_RESOURCE_MISSING) {
                return true;
            }

            report($exception);

            return false;
        }

        return true;
    }
}
