import { Head } from '@inertiajs/react';
import { stats } from '@/routes/admin';

type Card = {
    label: string;
    value: string;
    hint: string | null;
};

export default function AdminStats({ cards }: { cards: Card[] }) {
    return (
        <main className="mx-auto w-full max-w-6xl px-5 pt-8 pb-12 sm:px-8 sm:pt-12">
            <Head title="Statistiques" />

            <h1 className="mb-8 text-4xl font-semibold tracking-tight">
                Statistiques
            </h1>

            <dl className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                {cards.map((card) => (
                    <div
                        key={card.label}
                        className="rounded-2xl border bg-card p-5 text-card-foreground shadow-sm"
                    >
                        <dt className="text-sm text-muted-foreground">
                            {card.label}
                        </dt>
                        <dd className="mt-2 text-3xl font-semibold wrap-anywhere">
                            {card.value}
                        </dd>
                        {card.hint && (
                            <dd className="mt-1 text-xs text-muted-foreground">
                                {card.hint}
                            </dd>
                        )}
                    </div>
                ))}
            </dl>
        </main>
    );
}

AdminStats.layout = {
    breadcrumbs: [{ title: 'Statistiques', href: stats() }],
};
