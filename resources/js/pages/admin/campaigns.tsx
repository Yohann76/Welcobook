import { Head } from '@inertiajs/react';
import { Mail } from 'lucide-react';
import { campaigns } from '@/routes/admin';

export default function AdminCampaigns() {
    return (
        <main className="mx-auto w-full max-w-4xl px-5 pt-8 pb-12 sm:px-8 sm:pt-12">
            <Head title="Campagnes e-mail" />

            <h1 className="mb-8 text-4xl font-semibold tracking-tight">
                Campagnes e-mail
            </h1>

            <section className="rounded-3xl border border-dashed px-6 py-12 text-center">
                <Mail
                    aria-hidden="true"
                    className="mx-auto mb-4 size-8 text-muted-foreground"
                />
                <h2 className="text-xl font-semibold">Bientôt disponible</h2>
                <p className="mx-auto mt-2 max-w-md text-sm leading-6 text-muted-foreground">
                    Cet espace reprendra les adresses issues du scraping pour
                    préparer et envoyer des campagnes e-mail. Aucun e-mail n’est
                    envoyé pour le moment.
                </p>
                <p className="mx-auto mt-4 max-w-md text-sm leading-6 text-muted-foreground">
                    Chaque envoi devra identifier l’expéditeur et proposer un
                    lien de désinscription.
                </p>
            </section>
        </main>
    );
}

AdminCampaigns.layout = {
    breadcrumbs: [{ title: 'Campagnes e-mail', href: campaigns() }],
};
