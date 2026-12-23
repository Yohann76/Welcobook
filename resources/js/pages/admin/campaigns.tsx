import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    CirclePause,
    Clock3,
    Mail,
    MailCheck,
    MailPlus,
    Play,
    ShieldCheck,
    UserRoundCheck,
} from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';
import { campaigns } from '@/routes/admin';

type Stats = {
    validEmails: number;
    eligibleProspects: number;
    contactSent: number;
    followupsSent: number;
    sending: number;
};
type Campaign = {
    id: number;
    name: string;
    status: 'draft' | 'running' | 'paused' | 'completed';
    interval_minutes: number;
    daily_limit: number;
    followup_delay_days: number;
    contact_subject: string;
    followup_subject: string | null;
    prospect_count: number;
    contact_sent_count: number;
    followup_sent_count: number;
    failed_count: number;
    created_at: string;
};
type Contact = {
    id: number;
    email: string;
    strategy: string;
    campaign_eligible: boolean;
    outreach_basis: string | null;
    unsubscribed_at: string | null;
};
type CampaignLimits = {
    globalIntervalMinutes: number;
    globalDailyLimit: number;
};
type Smtp = {
    mailer: string;
    host: string;
    port: number;
    sender: string;
    configured: boolean;
};

const initialContactBody = `Bonjour,\n\nJe me permets de vous contacter car votre activité d’hébergement pourrait être concernée par Welcobook.\n\nWelcobook permet de créer un livret d’accueil numérique pour partager facilement les informations utiles aux voyageurs.\n\nSi le sujet vous intéresse, je peux vous présenter le service en quelques minutes.\n\n{{app_name}}`;
const initialFollowupBody = `Bonjour,\n\nJe me permets de revenir vers vous au sujet de mon précédent message concernant Welcobook et le livret d’accueil numérique pour les hébergements.\n\nSi ce n’est pas un sujet pour vous, vous pouvez simplement ignorer ce message ou vous désinscrire avec le lien ci-dessous.\n\n{{app_name}}`;

export default function AdminCampaigns({
    stats,
    campaigns: campaignRows,
    contacts,
    smtp,
    campaignLimits,
}: {
    stats: Stats;
    campaigns: Campaign[];
    contacts: Contact[];
    smtp: Smtp;
    campaignLimits: CampaignLimits;
}) {
    const [basis, setBasis] = useState<'consentement' | 'interet_legitime_b2b'>(
        'interet_legitime_b2b',
    );
    const [noticeConfirmed, setNoticeConfirmed] = useState(false);
    const form = useForm({
        name: '',
        contact_subject: 'Un livret d’accueil numérique pour vos voyageurs',
        contact_body: initialContactBody,
        followup_subject: 'Je reviens vers vous au sujet de Welcobook',
        followup_body: initialFollowupBody,
        interval_minutes: 5,
        daily_limit: 20,
        followup_delay_days: 5,
    });

    const createCampaign = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/admin/campagnes', {
            preserveScroll: true,
            onSuccess: () => form.reset('name'),
        });
    };
    const setContactEligibility = (contact: Contact) => {
        const eligible = !contact.campaign_eligible;
        router.patch(
            `/admin/campagnes/contacts/${contact.id}/eligibility`,
            {
                eligible,
                basis: eligible ? basis : null,
                notice_confirmed: eligible ? noticeConfirmed : true,
            },
            { preserveScroll: true },
        );
    };

    return (
        <main className="mx-auto w-full max-w-7xl px-5 pt-8 pb-14 sm:px-8 sm:pt-12">
            <Head title="Campagnes e-mail" />
            <div className="mb-8 max-w-3xl">
                <p className="mb-2 text-sm font-medium text-primary">
                    Admin · Prospection
                </p>
                <h1 className="text-4xl font-semibold tracking-tight">
                    Campagnes e-mail
                </h1>
                <p className="mt-3 text-sm leading-6 text-muted-foreground">
                    Prépare un message de contact et une relance, puis pilote
                    leur envoi par SMTP. Les campagnes utilisent uniquement les
                    adresses validées, activées pour la prospection et non
                    désinscrites.
                </p>
            </div>

            <div
                className={`mb-7 flex items-start gap-3 rounded-2xl border p-4 ${smtp.configured ? 'border-emerald-200 bg-emerald-50 text-emerald-950' : 'border-amber-200 bg-amber-50 text-amber-950'}`}
            >
                {smtp.configured ? (
                    <CheckCircle2 className="mt-0.5 size-5 shrink-0" />
                ) : (
                    <AlertTriangle className="mt-0.5 size-5 shrink-0" />
                )}
                <div className="min-w-0 text-sm">
                    <p className="font-semibold">
                        {smtp.configured
                            ? 'SMTP configuré'
                            : smtp.host === 'mailpit'
                              ? 'Mode test local · Mailpit'
                              : 'SMTP OVH à configurer'}
                    </p>
                    <p className="mt-1 leading-5">
                        Mailer : {smtp.mailer} · serveur : {smtp.host}:
                        {smtp.port} · expéditeur : {smtp.sender}
                    </p>
                    {!smtp.configured && smtp.host !== 'mailpit' && (
                        <p className="mt-1 text-xs">
                            Les identifiants OVH se configurent dans les
                            variables MAIL_HOST, MAIL_PORT, MAIL_USERNAME et
                            MAIL_PASSWORD du serveur.
                        </p>
                    )}
                </div>
            </div>

            <dl className="mb-9 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <Metric
                    icon={Mail}
                    label="E-mails valides"
                    value={stats.validEmails}
                    tone="text-slate-700"
                />
                <Metric
                    icon={UserRoundCheck}
                    label="Prospects activés"
                    value={stats.eligibleProspects}
                    tone="text-emerald-700"
                />
                <Metric
                    icon={MailCheck}
                    label="Contacts acceptés SMTP"
                    value={stats.contactSent}
                    tone="text-sky-700"
                />
                <Metric
                    icon={MailPlus}
                    label="Relances acceptées SMTP"
                    value={stats.followupsSent}
                    tone="text-violet-700"
                />
                <Metric
                    icon={Play}
                    label="Campagnes en cours"
                    value={stats.sending}
                    tone="text-amber-700"
                />
            </dl>

            <div className="grid gap-8 xl:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)]">
                <section className="rounded-2xl border bg-card p-5 shadow-sm sm:p-6">
                    <div className="mb-5 flex items-center gap-3">
                        <span className="inline-flex size-10 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <MailPlus className="size-5" />
                        </span>
                        <div>
                            <h2 className="text-lg font-semibold">
                                Préparer une campagne
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Les textes sont modifiables avant création.
                            </p>
                        </div>
                    </div>
                    <form onSubmit={createCampaign} className="space-y-4">
                        <Field label="Nom de campagne" error={form.errors.name}>
                            <input
                                required
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                placeholder="Ex. Hébergeurs — campagne de printemps"
                                className={inputClass}
                            />
                        </Field>
                        <Field
                            label="Objet du message de contact"
                            error={form.errors.contact_subject}
                        >
                            <input
                                required
                                value={form.data.contact_subject}
                                onChange={(event) =>
                                    form.setData(
                                        'contact_subject',
                                        event.target.value,
                                    )
                                }
                                className={inputClass}
                            />
                        </Field>
                        <Field
                            label="Modèle de contact"
                            error={form.errors.contact_body}
                        >
                            <textarea
                                required
                                rows={7}
                                value={form.data.contact_body}
                                onChange={(event) =>
                                    form.setData(
                                        'contact_body',
                                        event.target.value,
                                    )
                                }
                                className={textareaClass}
                            />
                        </Field>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Objet de relance">
                                <input
                                    value={form.data.followup_subject}
                                    onChange={(event) =>
                                        form.setData(
                                            'followup_subject',
                                            event.target.value,
                                        )
                                    }
                                    className={inputClass}
                                />
                            </Field>
                            <Field label="Délai avant relance (jours)">
                                <input
                                    type="number"
                                    min={1}
                                    max={90}
                                    value={form.data.followup_delay_days}
                                    onChange={(event) =>
                                        form.setData(
                                            'followup_delay_days',
                                            Number(event.target.value),
                                        )
                                    }
                                    className={inputClass}
                                />
                            </Field>
                        </div>
                        <Field
                            label="Modèle de relance"
                            error={form.errors.followup_body}
                        >
                            <textarea
                                rows={6}
                                value={form.data.followup_body}
                                onChange={(event) =>
                                    form.setData(
                                        'followup_body',
                                        event.target.value,
                                    )
                                }
                                className={textareaClass}
                            />
                        </Field>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Intervalle minimum entre envois (minutes)">
                                <input
                                    type="number"
                                    min={1}
                                    max={1440}
                                    value={form.data.interval_minutes}
                                    onChange={(event) =>
                                        form.setData(
                                            'interval_minutes',
                                            Number(event.target.value),
                                        )
                                    }
                                    className={inputClass}
                                />
                            </Field>
                            <Field label="Maximum par jour pour cette campagne">
                                <input
                                    type="number"
                                    min={1}
                                    max={1000}
                                    value={form.data.daily_limit}
                                    onChange={(event) =>
                                        form.setData(
                                            'daily_limit',
                                            Number(event.target.value),
                                        )
                                    }
                                    className={inputClass}
                                />
                            </Field>
                        </div>
                        <div className="rounded-xl bg-muted/60 p-3 text-xs leading-5 text-muted-foreground">
                            Variables disponibles : <code>{'{{email}}'}</code>,{' '}
                            <code>{'{{strategy}}'}</code>,{' '}
                            <code>{'{{app_name}}'}</code> et{' '}
                            <code>{'{{unsubscribe_url}}'}</code>. Un lien de
                            désinscription est aussi ajouté en pied de message.
                        </div>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="inline-flex h-10 items-center gap-2 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-50"
                        >
                            <MailPlus className="size-4" />{' '}
                            {form.processing
                                ? 'Enregistrement…'
                                : 'Enregistrer en brouillon'}
                        </button>
                    </form>
                </section>

                <section className="space-y-8">
                    <div className="rounded-2xl border bg-card p-5 shadow-sm sm:p-6">
                        <div className="mb-4 flex items-center gap-3">
                            <span className="inline-flex size-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800">
                                <ShieldCheck className="size-5" />
                            </span>
                            <div>
                                <h2 className="text-lg font-semibold">
                                    Prospects autorisés
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    Valides uniquement · désinscrits exclus.
                                </p>
                            </div>
                        </div>
                        <p className="mb-4 text-xs leading-5 text-muted-foreground">
                            Active un contact uniquement si la prospection est
                            pertinente pour son activité et que la personne a
                            été informée avec une possibilité d’opposition. Les
                            nouveaux contacts restent désactivés par défaut.
                        </p>
                        <div className="mb-4 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
                            <label className="block text-xs font-medium">
                                Base de prospection
                                <select
                                    value={basis}
                                    onChange={(event) =>
                                        setBasis(
                                            event.target.value as typeof basis,
                                        )
                                    }
                                    className={`${inputClass} mt-1.5`}
                                >
                                    <option value="interet_legitime_b2b">
                                        Intérêt légitime · B2B professionnel
                                    </option>
                                    <option value="consentement">
                                        Consentement recueilli
                                    </option>
                                </select>
                            </label>
                            <label className="flex items-center gap-2 pb-2 text-xs text-muted-foreground">
                                <input
                                    type="checkbox"
                                    checked={noticeConfirmed}
                                    onChange={(event) =>
                                        setNoticeConfirmed(event.target.checked)
                                    }
                                    className="size-4 rounded border"
                                />{' '}
                                Information et opposition confirmées
                            </label>
                        </div>
                        <div className="max-h-80 divide-y overflow-auto rounded-xl border">
                            {contacts.length ? (
                                contacts.map((contact) => (
                                    <div
                                        key={contact.id}
                                        className="flex flex-wrap items-center justify-between gap-3 px-3 py-3"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium">
                                                {contact.email}
                                            </p>
                                            <p className="mt-0.5 truncate text-xs text-muted-foreground">
                                                {contact.strategy}
                                                {contact.unsubscribed_at
                                                    ? ' · désinscrit'
                                                    : ''}
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            disabled={
                                                contact.unsubscribed_at !==
                                                    null ||
                                                (!contact.campaign_eligible &&
                                                    !noticeConfirmed)
                                            }
                                            onClick={() =>
                                                setContactEligibility(contact)
                                            }
                                            className={`rounded-lg px-3 py-2 text-xs font-medium disabled:cursor-not-allowed disabled:opacity-40 ${contact.campaign_eligible ? 'border hover:bg-muted' : 'bg-primary text-primary-foreground hover:opacity-90'}`}
                                        >
                                            {contact.unsubscribed_at
                                                ? 'Désinscrit'
                                                : contact.campaign_eligible
                                                  ? 'Retirer'
                                                  : 'Activer'}
                                        </button>
                                    </div>
                                ))
                            ) : (
                                <p className="px-4 py-8 text-center text-sm text-muted-foreground">
                                    Aucun e-mail validé à examiner.
                                </p>
                            )}
                        </div>
                    </div>

                    <div className="rounded-2xl border bg-card p-5 shadow-sm sm:p-6">
                        <div className="mb-5 flex items-center gap-3">
                            <span className="inline-flex size-10 items-center justify-center rounded-xl bg-sky-100 text-sky-800">
                                <Clock3 className="size-5" />
                            </span>
                            <div>
                                <h2 className="text-lg font-semibold">
                                    Rythme et suivi
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    Cadence fixe, pause immédiate.
                                </p>
                            </div>
                        </div>
                        <ul className="space-y-3 text-sm leading-5 text-muted-foreground">
                            <li>
                                • Une file de queue envoie au plus un message à
                                la fois, avec un intervalle global de{' '}
                                {campaignLimits.globalIntervalMinutes} minute(s)
                                et un plafond de{' '}
                                {campaignLimits.globalDailyLimit} messages par
                                jour.
                            </li>
                            <li>
                                • La limite globale est configurée côté serveur
                                ; chaque campagne a aussi sa limite quotidienne.
                            </li>
                            <li>
                                • Le tableau confirme l’acceptation par SMTP. Il
                                ne prouve pas la réception finale dans la boîte
                                du prospect.
                            </li>
                            <li>
                                • Une relance part après le délai défini si le
                                contact est toujours éligible. Les réponses
                                entrantes ne sont pas suivies automatiquement.
                            </li>
                        </ul>
                    </div>
                </section>
            </div>

            <section className="mt-10">
                <h2 className="mb-4 text-xl font-semibold">Campagnes</h2>
                <div className="grid gap-4 lg:grid-cols-2">
                    {campaignRows.length ? (
                        campaignRows.map((campaign) => (
                            <article
                                key={campaign.id}
                                className="rounded-2xl border bg-card p-5 shadow-sm"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <h3 className="font-semibold">
                                            {campaign.name}
                                        </h3>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {campaign.contact_subject}
                                        </p>
                                    </div>
                                    <CampaignStatus status={campaign.status} />
                                </div>
                                <dl className="mt-5 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                                    <Count
                                        label="Prospects"
                                        value={campaign.prospect_count}
                                    />
                                    <Count
                                        label="Contact SMTP"
                                        value={campaign.contact_sent_count}
                                    />
                                    <Count
                                        label="Relances SMTP"
                                        value={campaign.followup_sent_count}
                                    />
                                    <Count
                                        label="Échecs SMTP"
                                        value={campaign.failed_count}
                                    />
                                </dl>
                                <p className="mt-4 text-xs text-muted-foreground">
                                    1 envoi / {campaign.interval_minutes} min ·
                                    max {campaign.daily_limit}/jour · relance à{' '}
                                    {campaign.followup_delay_days} j
                                </p>
                                <div className="mt-4 flex gap-2 border-t pt-4">
                                    {campaign.status === 'draft' && (
                                        <ActionButton
                                            disabled={
                                                stats.eligibleProspects === 0 ||
                                                (!smtp.configured &&
                                                    smtp.host !== 'mailpit')
                                            }
                                            icon={Play}
                                            onClick={() =>
                                                router.post(
                                                    `/admin/campagnes/${campaign.id}/start`,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Démarrer
                                        </ActionButton>
                                    )}
                                    {campaign.status === 'running' && (
                                        <ActionButton
                                            icon={CirclePause}
                                            onClick={() =>
                                                router.post(
                                                    `/admin/campagnes/${campaign.id}/pause`,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Mettre en pause
                                        </ActionButton>
                                    )}
                                    {campaign.status === 'paused' && (
                                        <ActionButton
                                            icon={Play}
                                            onClick={() =>
                                                router.post(
                                                    `/admin/campagnes/${campaign.id}/resume`,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Reprendre
                                        </ActionButton>
                                    )}
                                    <span className="ml-auto self-center text-xs text-muted-foreground">
                                        Créée le{' '}
                                        {new Date(
                                            campaign.created_at,
                                        ).toLocaleDateString('fr-FR')}
                                    </span>
                                </div>
                            </article>
                        ))
                    ) : (
                        <div className="rounded-2xl border border-dashed px-5 py-10 text-center text-sm text-muted-foreground lg:col-span-2">
                            Aucune campagne pour le moment. Prépare un modèle
                            ci-dessus pour créer un brouillon.
                        </div>
                    )}
                </div>
            </section>
        </main>
    );
}

const inputClass =
    'mt-1.5 h-10 w-full rounded-lg border bg-background px-3 text-sm';
const textareaClass =
    'mt-1.5 w-full resize-y rounded-lg border bg-background px-3 py-2.5 text-sm leading-5';

function Field({
    label,
    children,
    error,
}: {
    label: string;
    children: ReactNode;
    error?: string;
}) {
    return (
        <label className="block text-sm font-medium">
            {label}
            {children}
            {error && (
                <span className="mt-1 block text-xs text-destructive">
                    {error}
                </span>
            )}
        </label>
    );
}

function Metric({
    icon: Icon,
    label,
    value,
    tone,
}: {
    icon: typeof Mail;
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

function Count({ label, value }: { label: string; value: number }) {
    return (
        <div>
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="mt-1 font-semibold tabular-nums">{value}</dd>
        </div>
    );
}

function CampaignStatus({ status }: { status: Campaign['status'] }) {
    const config = {
        draft: { label: 'Brouillon', style: 'bg-muted text-muted-foreground' },
        running: {
            label: 'En cours',
            style: 'bg-emerald-100 text-emerald-800',
        },
        paused: { label: 'En pause', style: 'bg-amber-100 text-amber-800' },
        completed: { label: 'Terminée', style: 'bg-slate-100 text-slate-700' },
    }[status];
    return (
        <span
            className={`rounded-full px-2.5 py-1 text-xs font-medium ${config.style}`}
        >
            {config.label}
        </span>
    );
}

function ActionButton({
    icon: Icon,
    onClick,
    children,
    disabled = false,
}: {
    icon: typeof Play;
    onClick: () => void;
    children: string;
    disabled?: boolean;
}) {
    return (
        <button
            type="button"
            disabled={disabled}
            onClick={onClick}
            className="inline-flex h-9 items-center gap-2 rounded-lg border px-3 text-sm font-medium hover:bg-muted disabled:cursor-not-allowed disabled:opacity-40"
        >
            <Icon className="size-4" />
            {children}
        </button>
    );
}

AdminCampaigns.layout = {
    breadcrumbs: [{ title: 'Campagnes e-mail', href: campaigns() }],
};
