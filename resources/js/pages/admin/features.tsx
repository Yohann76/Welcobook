import { Head } from '@inertiajs/react';
import { CircleCheck, CircleX } from 'lucide-react';
import { features } from '@/routes/admin';

type Feature = {
    label: string;
    setting: string;
    enabled: boolean;
};

type FeatureGroup = {
    title: string;
    features: Feature[];
};

export default function AdminFeatures({
    featureGroups,
}: {
    featureGroups: FeatureGroup[];
}) {
    return (
        <main className="mx-auto w-full max-w-4xl px-5 pt-8 pb-12 sm:px-8 sm:pt-12">
            <Head title="Fonctionnalités" />

            <h1 className="text-4xl font-semibold tracking-tight">
                Fonctionnalités
            </h1>
            <p className="mt-2 mb-8 text-sm text-muted-foreground">
                État des fonctionnalités, en lecture seule.
            </p>

            {featureGroups.map((group) => (
                <section key={group.title} className="mb-8">
                    <h2 className="mb-3 text-lg font-semibold">
                        {group.title}
                    </h2>
                    <ul className="divide-y rounded-2xl border bg-card text-card-foreground shadow-sm">
                        {group.features.map((feature) => (
                            <FeatureRow key={feature.label} {...feature} />
                        ))}
                    </ul>
                </section>
            ))}
        </main>
    );
}

function FeatureRow({ label, setting, enabled }: Feature) {
    const Icon = enabled ? CircleCheck : CircleX;

    return (
        <li className="flex flex-wrap items-center justify-between gap-3 p-4">
            <div className="min-w-0">
                <p className="font-medium">{label}</p>
                <p className="text-xs wrap-anywhere text-muted-foreground">
                    {setting}
                </p>
            </div>
            {/* The text backs up the colour for colour-blind readers. */}
            <span
                className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-medium ${
                    enabled
                        ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-200'
                        : 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200'
                }`}
            >
                <Icon aria-hidden="true" className="size-4" />
                {enabled ? 'Activé' : 'Désactivé'}
            </span>
        </li>
    );
}

AdminFeatures.layout = {
    breadcrumbs: [{ title: 'Fonctionnalités', href: features() }],
};
