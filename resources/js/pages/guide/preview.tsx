import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    BookOpen,
    LayoutTemplate,
    MapPin,
    Pencil,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { edit, editor } from '@/routes/properties/guide';
import type { Property } from '@/types/property';

type Section = {
    id: string;
    title: string;
    question: string;
    answers: { label: string; value: string }[];
};

export default function GuidePreview({
    property,
    sections,
    completed,
    firstQuestion,
}: {
    property: Property;
    sections: Section[];
    completed: boolean;
    firstQuestion: string;
}) {
    return (
        <main className="mx-auto w-full max-w-3xl px-5 pt-8 pb-12 sm:px-8 sm:pt-12">
            <Head title="Aperçu du livret" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <Link
                    href={dashboard()}
                    className="inline-flex items-center gap-2 rounded-sm text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <ArrowLeft aria-hidden="true" className="size-4" />
                    Mes logements
                </Link>
                <div className="flex flex-wrap gap-2">
                    <Button asChild variant="outline">
                        <Link
                            href={edit({
                                property: property.id,
                                question: completed ? firstQuestion : undefined,
                            })}
                        >
                            <Pencil aria-hidden="true" />
                            {completed
                                ? 'Modifier les réponses'
                                : 'Reprendre le questionnaire'}
                        </Link>
                    </Button>
                    <Button asChild>
                        <Link href={editor(property.id)}>
                            <LayoutTemplate aria-hidden="true" />
                            Personnaliser la page
                        </Link>
                    </Button>
                </div>
            </div>

            <header className="mb-5 rounded-3xl border border-emerald-950/10 bg-emerald-50 p-6 sm:p-9 dark:border-emerald-100/15 dark:bg-emerald-950/50">
                <BookOpen
                    aria-hidden="true"
                    className="mb-4 size-6 text-emerald-800 dark:text-emerald-200"
                />
                <p className="mb-1.5 text-sm font-medium text-emerald-800 dark:text-emerald-200">
                    Aperçu privé du livret
                </p>
                <h1 className="text-3xl font-semibold tracking-tight wrap-anywhere sm:text-5xl">
                    {property.name}
                </h1>
                {property.city && (
                    <p className="mt-3 flex items-center gap-1.5 text-sm wrap-anywhere text-muted-foreground">
                        <MapPin
                            aria-hidden="true"
                            className="size-4 shrink-0"
                        />
                        {property.city}
                    </p>
                )}
            </header>

            <div className="space-y-3">
                {sections.map((section) => (
                    <section
                        key={section.id}
                        className="rounded-2xl border bg-card p-5 text-card-foreground sm:p-7"
                    >
                        <div className="mb-3 flex flex-wrap items-baseline justify-between gap-2">
                            <h2 className="text-xl font-semibold tracking-tight">
                                {section.title}
                            </h2>
                            <Link
                                href={edit({
                                    property: property.id,
                                    question: section.question,
                                })}
                                aria-label={`Modifier ${section.title}`}
                                className="rounded-sm text-sm font-medium text-emerald-800 underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none dark:text-emerald-200"
                            >
                                Modifier
                            </Link>
                        </div>
                        <dl className="space-y-3 text-sm sm:text-base">
                            {section.answers.map(({ label, value }) => (
                                <div key={label}>
                                    <dt
                                        className={
                                            label === section.title
                                                ? 'sr-only'
                                                : 'font-medium text-muted-foreground'
                                        }
                                    >
                                        {label}
                                    </dt>
                                    <dd className="mt-0.5 leading-relaxed wrap-anywhere whitespace-pre-wrap">
                                        {value}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </section>
                ))}
                {sections.length === 0 && (
                    <p className="rounded-2xl border bg-card p-5 text-sm text-muted-foreground">
                        Les rubriques apparaîtront ici au fil de vos réponses.
                    </p>
                )}
            </div>
        </main>
    );
}

GuidePreview.layout = {
    breadcrumbs: [{ title: 'Mes logements', href: dashboard() }],
};
