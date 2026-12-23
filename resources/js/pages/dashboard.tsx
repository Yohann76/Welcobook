import { Head, Link } from '@inertiajs/react';
import {
    ArrowUpRight,
    BookOpen,
    House,
    LayoutTemplate,
    MapPin,
    Plus,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { show as billing } from '@/routes/billing';
import { create, edit } from '@/routes/properties';
import { edit as editGuide, editor } from '@/routes/properties/guide';
import type { Property } from '@/types/property';

type Props = {
    properties: Property[];
    billingNotice: string | null;
};

export default function Dashboard({ properties, billingNotice }: Props) {
    return (
        <main className="mx-auto w-full max-w-6xl px-5 pt-8 pb-12 sm:px-8 sm:pt-12">
            <Head title="Mes logements" />

            <header className="mb-8 flex flex-wrap items-end justify-between gap-5">
                <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">
                    Mes logements
                </h1>
                {properties.length > 0 && (
                    <Button asChild size="lg">
                        <Link href={create()}>
                            <Plus aria-hidden="true" />
                            Ajouter un logement
                        </Link>
                    </Button>
                )}
            </header>

            {billingNotice && (
                <p role="status" className="mb-6 rounded-xl border p-4 text-sm">
                    {billingNotice}{' '}
                    <Link href={billing()} className="font-medium underline">
                        Voir l’abonnement
                    </Link>
                </p>
            )}

            {properties.length === 0 ? (
                <section className="grid min-h-80 place-items-center rounded-3xl border border-emerald-950/10 bg-emerald-50 px-6 py-10 text-center dark:border-emerald-100/15 dark:bg-emerald-950/50">
                    <div className="max-w-sm">
                        <div className="mx-auto mb-5 grid size-15 place-items-center rounded-2xl bg-emerald-100 text-emerald-900 dark:bg-emerald-900 dark:text-emerald-100">
                            <House aria-hidden="true" className="size-7" />
                        </div>
                        <h2 className="text-2xl font-semibold tracking-tight">
                            Ajoutez votre premier logement
                        </h2>
                        <p className="mt-2 mb-6 text-sm leading-6 text-muted-foreground">
                            Donnez-lui un nom pour le retrouver dans votre
                            espace hôte.
                        </p>
                        <Button asChild size="lg">
                            <Link href={create()}>
                                <Plus aria-hidden="true" />
                                Ajouter un logement
                            </Link>
                        </Button>
                    </div>
                </section>
            ) : (
                <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {properties.map((property) => (
                        <li
                            key={property.id}
                            className="flex min-w-0 flex-col overflow-hidden rounded-2xl border bg-card text-card-foreground shadow-sm"
                        >
                            <Link
                                href={edit(property.id)}
                                className="group flex flex-1 flex-col p-5 transition-colors hover:bg-accent/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
                            >
                                <div className="mb-5 flex items-center justify-between">
                                    <span className="grid size-11 place-items-center rounded-xl bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">
                                        <House
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    </span>
                                    <ArrowUpRight
                                        aria-hidden="true"
                                        className="size-5 text-muted-foreground group-hover:text-foreground"
                                    />
                                </div>
                                <h2 className="text-lg font-semibold wrap-anywhere">
                                    {property.name}
                                </h2>
                                {property.city && (
                                    <p className="mt-2 flex items-center gap-1.5 text-sm wrap-anywhere text-muted-foreground">
                                        <MapPin
                                            aria-hidden="true"
                                            className="size-4 shrink-0"
                                        />
                                        {property.city}
                                    </p>
                                )}
                            </Link>
                            <div className="flex flex-wrap divide-x border-t text-sm font-medium text-emerald-800 dark:text-emerald-200">
                                <Link
                                    href={editGuide({ property: property.id })}
                                    aria-label={`Questionnaire du livret – ${property.name}`}
                                    className="inline-flex flex-1 items-center gap-1.5 px-4 py-3 hover:bg-emerald-50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset dark:hover:bg-emerald-950/40"
                                >
                                    <BookOpen
                                        aria-hidden="true"
                                        className="size-4 shrink-0"
                                    />
                                    Questionnaire
                                </Link>
                                <Link
                                    href={editor(property.id)}
                                    aria-label={`Personnaliser le livret – ${property.name}`}
                                    className="inline-flex flex-1 items-center gap-1.5 px-4 py-3 hover:bg-emerald-50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset dark:hover:bg-emerald-950/40"
                                >
                                    <LayoutTemplate
                                        aria-hidden="true"
                                        className="size-4 shrink-0"
                                    />
                                    Personnaliser
                                </Link>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </main>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Mes logements', href: dashboard() }],
};
