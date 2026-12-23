<?php

namespace App\Support;

use App\Models\Property;
use App\Models\User;
use App\Models\WelcomeGuide;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Subscription;
use Stripe\Exception\ApiErrorException;

/** Figures of the administration dashboard. */
class AdminStats
{
    /** A client is a host whose subscription is being charged; trials are not clients yet. */
    private const PAYING_STATUSES = ['active', 'past_due'];

    private const RECENT_DAYS = 30;

    /** Reading every invoice from Stripe is slow, so the total is refreshed once an hour. */
    private const REVENUE_CACHE_KEY = 'admin:revenue-cents';

    private const REVENUE_CACHE_HOURS = 1;

    private const INVOICES_PER_PAGE = 100;

    /** @return list<array{label: string, value: string, hint: string|null}> */
    public static function cards(): array
    {
        $revenue = self::revenueCents();

        return [
            self::card('Clients', self::payingHosts(), 'Comptes avec un abonnement payant'),
            self::card('Utilisateurs', User::query()->count(), 'Tous les comptes inscrits'),
            self::card('Inscrits récemment', User::query()->where('created_at', '>=', now()->subDays(self::RECENT_DAYS))->count(), self::RECENT_DAYS.' derniers jours'),
            self::card('Essais en cours', User::query()->where('trial_ends_at', '>', now())->count(), null),
            self::card('Logements', Property::query()->count(), null),
            self::card('Livrets publiés', WelcomeGuide::query()->whereNotNull('published_layout')->count(), null),
            [
                'label' => 'Montant encaissé',
                'value' => $revenue === null ? 'Indisponible' : number_format($revenue / 100, 2, ',', ' ').' €',
                'hint' => $revenue === null
                    ? 'Stripe n’est pas configuré ou ne répond pas'
                    : 'Factures Stripe payées, avant remboursements et frais',
            ],
        ];
    }

    private static function payingHosts(): int
    {
        return Subscription::query()->whereIn('stripe_status', self::PAYING_STATUSES)->distinct()->count('user_id');
    }

    /** Null when the amount cannot be known, which must not be shown as zero. */
    private static function revenueCents(): ?int
    {
        if (blank(config('cashier.secret'))) {
            return null;
        }

        try {
            return (int) cache()->remember(self::REVENUE_CACHE_KEY, now()->addHours(self::REVENUE_CACHE_HOURS), function (): int {
                $invoices = Cashier::stripe()->invoices->all([
                    'status' => 'paid',
                    'currency' => config()->string('cashier.currency'),
                    'limit' => self::INVOICES_PER_PAGE,
                ]);
                $total = 0;

                foreach ($invoices->autoPagingIterator() as $invoice) {
                    $total += $invoice->amount_paid;
                }

                return $total;
            });
        } catch (ApiErrorException $exception) {
            report($exception);

            return null;
        }
    }

    /** @return array{label: string, value: string, hint: string|null} */
    private static function card(string $label, int $value, ?string $hint): array
    {
        return ['label' => $label, 'value' => (string) $value, 'hint' => $hint];
    }
}
