<?php

namespace App\Support;

use Laravel\Fortify\Features;

/** Read-only view of what is switched on. Only booleans leave this class, never a key or a secret. */
class FeatureStatus
{
    /** @return list<array{title: string, features: list<array{label: string, setting: string, enabled: bool}>}> */
    public static function groups(): array
    {
        return [
            ['title' => 'Facturation', 'features' => [
                self::feature('Abonnements et limites', 'BILLING_ENABLED', HostAccess::enabled()),
                self::feature('Clés API Stripe', 'STRIPE_KEY, STRIPE_SECRET', filled(config('cashier.key')) && filled(config('cashier.secret'))),
                self::feature('Signature du webhook Stripe', 'STRIPE_WEBHOOK_SECRET', filled(config('cashier.webhook.secret'))),
                self::feature('Prix 1 à 3 logements', 'STRIPE_PRICE_STANDARD', filled(config('billing.plans.standard.stripe_price'))),
                self::feature('Prix plus de 3 logements', 'STRIPE_PRICE_UNLIMITED', filled(config('billing.plans.unlimited.stripe_price'))),
            ]],
            ['title' => 'Comptes', 'features' => [
                self::feature('Inscription', 'config/fortify.php', Features::enabled(Features::registration())),
                self::feature('Mot de passe oublié', 'config/fortify.php', Features::enabled(Features::resetPasswords())),
                self::feature('Vérification de l’e-mail', 'config/fortify.php', Features::enabled(Features::emailVerification())),
                self::feature('Double authentification', 'config/fortify.php', Features::canManageTwoFactorAuthentication()),
                self::feature('Clés d’accès (passkeys)', 'config/fortify.php', Features::canManagePasskeys()),
            ]],
        ];
    }

    /** @return array{label: string, setting: string, enabled: bool} */
    private static function feature(string $label, string $setting, bool $enabled): array
    {
        return ['label' => $label, 'setting' => $setting, 'enabled' => $enabled];
    }
}
