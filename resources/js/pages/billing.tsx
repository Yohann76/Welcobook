import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { checkout, portal, show } from '@/routes/billing';

type Plan = {
    key: string;
    label: string;
    price: string;
    current: boolean;
    available: boolean;
};

type Props = {
    plans: Plan[];
    notice: string | null;
    hasSubscription: boolean;
    hasBillingAccount: boolean;
    awaitingConfirmation: boolean;
};

export default function Billing({
    plans,
    notice,
    hasSubscription,
    hasBillingAccount,
    awaitingConfirmation,
}: Props) {
    return (
        <main className="mx-auto w-full max-w-4xl px-5 pt-8 pb-12 sm:px-8 sm:pt-12">
            <Head title="Abonnement" />

            <h1 className="mb-6 text-4xl font-semibold tracking-tight">
                Abonnement
            </h1>

            {(awaitingConfirmation || notice) && (
                <p role="status" className="mb-6 rounded-xl border p-4 text-sm">
                    {awaitingConfirmation
                        ? 'Paiement reçu par Stripe. La confirmation peut prendre quelques instants : rechargez la page.'
                        : notice}
                </p>
            )}

            <ul className="grid gap-4 sm:grid-cols-2">
                {plans.map((plan) => (
                    <li
                        key={plan.key}
                        className="flex flex-col gap-4 rounded-2xl border bg-card p-6 text-card-foreground shadow-sm"
                    >
                        <h2 className="text-lg font-semibold">{plan.label}</h2>
                        <p className="text-3xl font-semibold">
                            {plan.price} €{' '}
                            <span className="text-sm font-normal text-muted-foreground">
                                / mois
                            </span>
                        </p>
                        {plan.current && (
                            <p className="text-sm font-medium">
                                Votre formule actuelle
                            </p>
                        )}
                        {!hasSubscription && (
                            <Button
                                asChild={plan.available}
                                disabled={!plan.available}
                            >
                                {plan.available ? (
                                    <Link href={checkout(plan.key)} as="button">
                                        Choisir cette formule
                                    </Link>
                                ) : (
                                    'Indisponible'
                                )}
                            </Button>
                        )}
                    </li>
                ))}
            </ul>

            {hasBillingAccount && (
                <Button asChild variant="outline" className="mt-6">
                    <Link href={portal()} as="button">
                        Gérer l’abonnement et les factures
                    </Link>
                </Button>
            )}
        </main>
    );
}

Billing.layout = {
    breadcrumbs: [{ title: 'Abonnement', href: show() }],
};
