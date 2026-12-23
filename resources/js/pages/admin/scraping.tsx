import { Head } from '@inertiajs/react';
import { ScanSearch } from 'lucide-react';
import { scraping } from '@/routes/admin';

export default function AdminScraping() {
    return (
        <main className="mx-auto w-full max-w-4xl px-5 pt-8 pb-12 sm:px-8 sm:pt-12">
            <Head title="Scraping e-mails" />

            <h1 className="mb-8 text-4xl font-semibold tracking-tight">
                Scraping e-mails
            </h1>

            <section className="rounded-3xl border border-dashed px-6 py-12 text-center">
                <ScanSearch
                    aria-hidden="true"
                    className="mx-auto mb-4 size-8 text-muted-foreground"
                />
                <h2 className="text-xl font-semibold">Bientôt disponible</h2>
                <p className="mx-auto mt-2 max-w-md text-sm leading-6 text-muted-foreground">
                    Cet espace servira à collecter des adresses e-mail de
                    prospects. Les adresses collectées alimenteront les
                    campagnes e-mail.
                </p>
                <p className="mx-auto mt-4 max-w-md text-sm leading-6 text-muted-foreground">
                    Avant de le construire : définir les sources autorisées et
                    les règles RGPD de prospection.
                </p>
            </section>
        </main>
    );
}

AdminScraping.layout = {
    breadcrumbs: [{ title: 'Scraping e-mails', href: scraping() }],
};
