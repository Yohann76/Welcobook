<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonInterface;
use Laravel\Cashier\Subscription;

/** What a host's trial or subscription currently allows. */
class HostAccess
{
    public const SUBSCRIPTION_TYPE = 'default';

    public static function enabled(): bool
    {
        return config()->boolean('billing.enabled');
    }

    public static function isSubscribed(User $user): bool
    {
        return $user->subscribed(self::SUBSCRIPTION_TYPE);
    }

    /** A subscription that still exists at Stripe is managed in the portal, never bought twice. */
    public static function hasOpenSubscription(User $user): bool
    {
        $subscription = $user->subscription(self::SUBSCRIPTION_TYPE);

        return $subscription instanceof Subscription && ! $subscription->ended();
    }

    /** The key of the subscribed plan in config/billing.php. */
    public static function currentPlan(User $user): ?string
    {
        if (! self::isSubscribed($user)) {
            return null;
        }

        $price = $user->subscription(self::SUBSCRIPTION_TYPE)?->stripe_price;

        foreach (config()->array('billing.plans') as $key => $plan) {
            if ($price !== null && $plan['stripe_price'] === $price) {
                return (string) $key;
            }
        }

        // An unknown price (changed in Stripe) only grants the cheapest plan.
        return (string) array_key_first(config()->array('billing.plans'));
    }

    /** Null means no limit. */
    public static function propertyLimit(User $user): ?int
    {
        if (! self::enabled()) {
            return null;
        }

        $plan = self::currentPlan($user)
            ?? ($user->onGenericTrial() ? (string) array_key_first(config()->array('billing.plans')) : null);

        return $plan === null ? 0 : config("billing.plans.$plan.max_properties");
    }

    public static function canAddProperty(User $user): bool
    {
        $limit = self::propertyLimit($user);

        return $limit === null || $user->properties()->count() < $limit;
    }

    public static function arePublicPagesOnline(User $user): bool
    {
        if (! self::enabled() || $user->onGenericTrial() || self::isSubscribed($user)) {
            return true;
        }

        return self::suspensionDate($user)?->isFuture() ?? false;
    }

    /** End of the grace period that follows the latest trial or subscription. */
    public static function suspensionDate(User $user): ?CarbonInterface
    {
        // Cashier clears the generic trial once a subscription exists, hence the two sources.
        $endedAt = $user->subscription(self::SUBSCRIPTION_TYPE)->ends_at ?? $user->trial_ends_at;

        return $endedAt?->copy()->addDays(config()->integer('billing.grace_days'));
    }

    /** The message the host must see, if any. */
    public static function notice(User $user): ?string
    {
        if (! self::enabled()) {
            return null;
        }

        if ($user->subscription(self::SUBSCRIPTION_TYPE)?->pastDue()) {
            return 'Le dernier paiement a échoué. Mettez à jour votre moyen de paiement pour conserver votre abonnement.';
        }

        if (self::isSubscribed($user)) {
            $endsAt = $user->subscription(self::SUBSCRIPTION_TYPE)?->ends_at;

            return $endsAt === null ? null : 'Votre abonnement se termine le '.self::formatDate($endsAt).'.';
        }

        if ($user->onGenericTrial() && $user->trial_ends_at !== null) {
            return 'Essai gratuit jusqu’au '.self::formatDate($user->trial_ends_at).'.';
        }

        $suspensionDate = self::suspensionDate($user);

        return $suspensionDate?->isFuture()
            ? 'Sans abonnement, vos livrets seront suspendus le '.self::formatDate($suspensionDate).'.'
            : 'Vos livrets sont suspendus. Abonnez-vous pour les remettre en ligne.';
    }

    public static function formatDate(CarbonInterface $date): string
    {
        return $date->copy()->locale('fr')->isoFormat('LL');
    }
}
