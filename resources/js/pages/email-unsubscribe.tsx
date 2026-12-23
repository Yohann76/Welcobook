import { Head, useForm } from '@inertiajs/react';
import { CheckCircle2, MailX } from 'lucide-react';
import { FormEvent } from 'react';

export default function EmailUnsubscribe({
    token,
    validToken,
    unsubscribed = false,
}: {
    token: string;
    validToken: boolean;
    unsubscribed?: boolean;
}) {
    const form = useForm({});
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(`/desinscription/${token}`);
    };

    return (
        <main className="mx-auto flex min-h-screen max-w-xl items-center px-5 py-12">
            <Head title="Désinscription e-mail" />
            <section className="w-full rounded-3xl border bg-card p-7 text-center shadow-sm sm:p-10">
                {!validToken ? (
                    <>
                        <MailX className="mx-auto mb-4 size-9 text-muted-foreground" />
                        <h1 className="text-2xl font-semibold">
                            Lien invalide
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Ce lien de désinscription n’est pas reconnu.
                        </p>
                    </>
                ) : unsubscribed ? (
                    <>
                        <CheckCircle2 className="mx-auto mb-4 size-9 text-emerald-600" />
                        <h1 className="text-2xl font-semibold">
                            Désinscription confirmée
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Cette adresse ne recevra plus de messages de
                            prospection de notre part.
                        </p>
                    </>
                ) : (
                    <>
                        <MailX className="mx-auto mb-4 size-9 text-primary" />
                        <h1 className="text-2xl font-semibold">
                            Ne plus recevoir nos e-mails
                        </h1>
                        <p className="mt-2 text-sm leading-6 text-muted-foreground">
                            Confirme la désinscription de cette adresse. Elle
                            sera retirée des prochaines campagnes.
                        </p>
                        <form onSubmit={submit} className="mt-6">
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="inline-flex h-10 items-center rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground disabled:opacity-50"
                            >
                                {form.processing
                                    ? 'Confirmation…'
                                    : 'Confirmer ma désinscription'}
                            </button>
                        </form>
                    </>
                )}
            </section>
        </main>
    );
}
