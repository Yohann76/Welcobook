import { Head, router, useForm } from '@inertiajs/react';
import {
    ArrowUpFromLine,
    CheckCircle2,
    CircleHelp,
    Clock3,
    Database,
    ExternalLink,
    FileSpreadsheet,
    MapPin,
    SearchCheck,
    ShieldCheck,
    XCircle,
} from 'lucide-react';
import { useEffect, type FormEvent } from 'react';
import { scraping } from '@/routes/admin';

type Stats = {
    total: number;
    validated: number;
    pending: number;
    checking: number;
    invalid: number;
};
type StrategyStat = { strategy: string; total: number; validated: number };
type ScrapedEmail = {
    id: number;
    email: string;
    strategy: string;
    validated: boolean;
    validation_status: 'pending' | 'checking' | 'valid' | 'invalid';
    validation_message: string | null;
    created_at: string;
};

const sourcingStrategies = [
    {
        title: 'Google Maps',
        description:
            'Repérer des hébergements et entreprises, puis consulter leur site officiel pour trouver un contact professionnel publié.',
        detail: 'Recherche manuelle · pas d’extraction automatique de Google Maps',
        href: 'https://maps.google.com/',
        tone: 'bg-rose-50 text-rose-700',
        icon: MapPin,
    },
    {
        title: 'DATAtourisme',
        description:
            'Source importante de données publiques alimentée par les offices de tourisme, utile pour repérer les hébergements et acteurs touristiques d’un territoire.',
        detail: 'Données publiques · vérifier la licence et conserver la source',
        href: 'https://www.datatourisme.fr/',
        tone: 'bg-sky-50 text-sky-700',
        icon: SearchCheck,
    },
    {
        title: 'Apify',
        description:
            'Utiliser un outil externe pour préparer un fichier CSV, après vérification de l’acteur, de ses sources et de ses conditions.',
        detail: 'Export CSV à contrôler avant import',
        href: 'https://apify.com/store',
        tone: 'bg-indigo-50 text-indigo-700',
        icon: FileSpreadsheet,
    },
    {
        title: 'AirDataProspect',
        description:
            'Étudier une base spécialisée dans les hébergeurs de courte durée et vérifier l’origine des contacts proposés.',
        detail: 'Contrôler la provenance, les droits et les oppositions',
        href: 'https://airdataprospect.com/',
        tone: 'bg-emerald-50 text-emerald-700',
        icon: ShieldCheck,
    },
];

export default function AdminScraping({
    stats,
    byStrategy,
    emails,
}: {
    stats: Stats;
    byStrategy: StrategyStat[];
    emails: ScrapedEmail[];
}) {
    const form = useForm<{ strategy: string; file: File | null }>({
        strategy: '',
        file: null,
    });

    useEffect(() => {
        if (stats.checking === 0) return;

        const interval = window.setInterval(() => {
            router.reload({ only: ['stats', 'byStrategy', 'emails'] });
        }, 3000);

        return () => window.clearInterval(interval);
    }, [stats.checking]);

    const importCsv = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/admin/scraping/import', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset('file'),
        });
    };

    const verify = () => {
        router.post('/admin/scraping/verify', {}, { preserveScroll: true });
    };

    return (
        <main className="mx-auto w-full max-w-7xl px-5 pt-8 pb-14 sm:px-8 sm:pt-12">
            <Head title="Scraping e-mails" />

            <div className="mb-8 max-w-3xl">
                <p className="mb-2 text-sm font-medium text-primary">
                    Admin · Prospection
                </p>
                <h1 className="text-4xl font-semibold tracking-tight">
                    Scraping e-mails
                </h1>
                <p className="mt-3 text-sm leading-6 text-muted-foreground">
                    Les contacts sont recherchés avec des outils externes puis
                    importés ici. Welcobook conserve les adresses, leur
                    stratégie d’origine et le résultat d’une vérification
                    technique. Aucun e-mail n’est envoyé depuis cette page.
                </p>
            </div>

            <section aria-labelledby="strategies-title" className="mb-10">
                <div className="mb-4 flex items-center gap-2">
                    <CircleHelp className="size-5 text-primary" />
                    <h2 id="strategies-title" className="text-xl font-semibold">
                        Où trouver des prospects
                    </h2>
                </div>
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {sourcingStrategies.map((strategy) => {
                        const Icon = strategy.icon;
                        return (
                            <article
                                key={strategy.title}
                                className="flex flex-col rounded-2xl border bg-card p-5 shadow-sm"
                            >
                                <span
                                    className={`mb-4 inline-flex size-10 items-center justify-center rounded-xl ${strategy.tone}`}
                                >
                                    <Icon
                                        aria-hidden="true"
                                        className="size-5"
                                    />
                                </span>
                                <h3 className="font-semibold">
                                    {strategy.title}
                                </h3>
                                <p className="mt-2 flex-1 text-sm leading-5 text-muted-foreground">
                                    {strategy.description}
                                </p>
                                <p className="mt-4 text-xs leading-5 text-muted-foreground">
                                    {strategy.detail}
                                </p>
                                <a
                                    href={strategy.href}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="mt-3 inline-flex w-fit items-center gap-1.5 text-sm font-medium text-primary hover:underline"
                                >
                                    Ouvrir la ressource
                                    <ExternalLink
                                        aria-hidden="true"
                                        className="size-3.5"
                                    />
                                </a>
                            </article>
                        );
                    })}
                </div>
                <p className="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-950">
                    Utiliser uniquement des coordonnées obtenues depuis une
                    source que tu peux réutiliser. La validité technique d’une
                    adresse ne donne pas, à elle seule, le droit de lui envoyer
                    une campagne.
                </p>
            </section>

            <dl className="mb-8 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <Metric
                    icon={Database}
                    label="E-mails en base"
                    value={stats.total}
                    tone="text-slate-700"
                />
                <Metric
                    icon={CheckCircle2}
                    label="Validés"
                    value={stats.validated}
                    tone="text-emerald-700"
                />
                <Metric
                    icon={Clock3}
                    label="À vérifier"
                    value={stats.pending}
                    tone="text-amber-700"
                />
                <Metric
                    icon={SearchCheck}
                    label="Vérification en cours"
                    value={stats.checking}
                    tone="text-sky-700"
                />
                <Metric
                    icon={XCircle}
                    label="Invalides"
                    value={stats.invalid}
                    tone="text-rose-700"
                />
            </dl>

            <div className="grid gap-8 xl:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
                <section className="rounded-2xl border bg-card p-5 shadow-sm sm:p-6">
                    <div className="mb-5 flex items-center gap-3">
                        <span className="inline-flex size-10 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <ArrowUpFromLine className="size-5" />
                        </span>
                        <div>
                            <h2 className="text-lg font-semibold">
                                Importer un CSV
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Les doublons sont ignorés automatiquement.
                            </p>
                        </div>
                    </div>
                    <form onSubmit={importCsv} className="space-y-4">
                        <label className="block text-sm font-medium">
                            Stratégie utilisée
                            <input
                                value={form.data.strategy}
                                onChange={(event) =>
                                    form.setData('strategy', event.target.value)
                                }
                                placeholder="Ex. Office de tourisme — Savoie"
                                maxLength={160}
                                className="mt-1.5 h-10 w-full rounded-lg border bg-background px-3 text-sm"
                            />
                            {form.errors.strategy && (
                                <span className="mt-1 block text-xs text-destructive">
                                    {form.errors.strategy}
                                </span>
                            )}
                        </label>
                        <label className="block text-sm font-medium">
                            Fichier CSV
                            <input
                                type="file"
                                accept=".csv,text/csv"
                                onChange={(event) =>
                                    form.setData(
                                        'file',
                                        event.target.files?.[0] ?? null,
                                    )
                                }
                                className="mt-1.5 block w-full rounded-lg border bg-background text-sm file:mr-3 file:border-0 file:border-r file:bg-muted file:px-3 file:py-2"
                            />
                            {form.errors.file && (
                                <span className="mt-1 block text-xs text-destructive">
                                    {form.errors.file}
                                </span>
                            )}
                        </label>
                        <button
                            type="submit"
                            disabled={
                                form.processing ||
                                !form.data.file ||
                                form.data.strategy.trim().length < 2
                            }
                            className="inline-flex h-10 items-center gap-2 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <FileSpreadsheet className="size-4" />
                            {form.processing
                                ? 'Import en cours…'
                                : 'Importer les adresses'}
                        </button>
                    </form>
                    <div className="mt-5 rounded-xl bg-muted/60 p-4 text-xs leading-5 text-muted-foreground">
                        <p>
                            <strong className="text-foreground">CSV :</strong>{' '}
                            colonne obligatoire <code>email</code>. Colonnes
                            facultatives <code>strategy</code> et{' '}
                            <code>validated</code>.
                        </p>
                        <p className="mt-2">
                            La stratégie saisie ici sert de valeur par défaut.
                            Si le CSV contient une colonne <code>strategy</code>
                            , elle est utilisée ligne par ligne. Sans colonne{' '}
                            <code>validated</code>, chaque nouvelle adresse est
                            importée avec <code>false</code>.
                        </p>
                        <pre className="mt-3 overflow-x-auto rounded-lg border bg-background p-3 text-[11px]">
                            email,strategy,validated{'\n'}
                            contact@exemple.fr,Office de tourisme,false
                        </pre>
                    </div>
                </section>

                <section className="rounded-2xl border bg-card p-5 shadow-sm sm:p-6">
                    <div className="mb-5 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 className="text-lg font-semibold">
                                Base d’e-mails
                            </h2>
                            <p className="mt-1 max-w-xl text-sm leading-5 text-muted-foreground">
                                Les adresses sont enregistrées ici dès l’import,
                                d’abord avec « À vérifier ». Le bouton contrôle
                                ensuite leur format et leur domaine, puis met
                                leur statut à jour. Les invalides restent en
                                base et sont signalées.
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={verify}
                            disabled={stats.pending === 0 || stats.checking > 0}
                            className="inline-flex h-10 items-center gap-2 rounded-lg border bg-card px-4 text-sm font-medium shadow-sm transition hover:bg-muted disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <SearchCheck className="size-4" />
                            {stats.checking > 0
                                ? 'Vérification en cours…'
                                : 'Vérifier les e-mails'}
                        </button>
                    </div>

                    {byStrategy.length > 0 && (
                        <div className="mb-5 flex flex-wrap gap-2">
                            {byStrategy.map((item) => (
                                <span
                                    key={item.strategy}
                                    className="rounded-full border bg-muted/40 px-3 py-1.5 text-xs"
                                >
                                    <strong>{item.strategy}</strong> ·{' '}
                                    {item.total} ({item.validated} validé(s))
                                </span>
                            ))}
                        </div>
                    )}

                    <div className="overflow-hidden rounded-xl border">
                        {emails.length > 0 ? (
                            <div className="max-h-[520px] overflow-auto">
                                <table className="w-full min-w-[560px] text-left text-sm">
                                    <thead className="sticky top-0 bg-muted/80 text-xs tracking-wide text-muted-foreground uppercase backdrop-blur">
                                        <tr>
                                            <th className="px-3 py-3">
                                                Adresse
                                            </th>
                                            <th className="px-3 py-3">
                                                Stratégie
                                            </th>
                                            <th className="px-3 py-3">État</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {emails.map((record) => (
                                            <tr key={record.id}>
                                                <td className="px-3 py-3">
                                                    <span className="font-medium">
                                                        {record.email}
                                                    </span>
                                                    {record.validation_message && (
                                                        <span className="mt-0.5 block max-w-sm text-xs text-muted-foreground">
                                                            {
                                                                record.validation_message
                                                            }
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 text-muted-foreground">
                                                    {record.strategy}
                                                </td>
                                                <td className="px-3 py-3">
                                                    <Status
                                                        status={
                                                            record.validation_status
                                                        }
                                                    />
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <p className="px-5 py-10 text-center text-sm text-muted-foreground">
                                Aucun e-mail importé. Ajoute un CSV pour
                                démarrer.
                            </p>
                        )}
                    </div>
                    {emails.length > 0 && (
                        <p className="mt-2 text-xs text-muted-foreground">
                            Affichage des 50 dernières adresses. Le compteur
                            inclut toute la base.
                        </p>
                    )}
                    <p className="mt-4 text-xs leading-5 text-muted-foreground">
                        Le script contrôle le format et la présence d’une route
                        DNS de messagerie (MX ou A/AAAA). Il ne confirme pas que
                        la boîte précise existe.
                    </p>
                </section>
            </div>
        </main>
    );
}

function Metric({
    icon: Icon,
    label,
    value,
    tone,
}: {
    icon: typeof Database;
    label: string;
    value: number;
    tone: string;
}) {
    return (
        <div className="rounded-2xl border bg-card p-4 shadow-sm">
            <div className="flex items-center justify-between gap-2">
                <dt className="text-sm text-muted-foreground">{label}</dt>
                <Icon aria-hidden="true" className={`size-4 ${tone}`} />
            </div>
            <dd className="mt-2 text-3xl font-semibold tabular-nums">
                {value.toLocaleString('fr-FR')}
            </dd>
        </div>
    );
}

function Status({ status }: { status: ScrapedEmail['validation_status'] }) {
    const config = {
        pending: { label: 'À vérifier', style: 'bg-amber-100 text-amber-800' },
        checking: { label: 'En cours', style: 'bg-sky-100 text-sky-800' },
        valid: { label: 'Valide', style: 'bg-emerald-100 text-emerald-800' },
        invalid: { label: 'Invalide', style: 'bg-rose-100 text-rose-800' },
    }[status];

    return (
        <span
            className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${config.style}`}
        >
            {config.label}
        </span>
    );
}

AdminScraping.layout = {
    breadcrumbs: [{ title: 'Scraping e-mails', href: scraping() }],
};
