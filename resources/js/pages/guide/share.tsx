import { Form, Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowUpRight,
    Copy,
    Download,
    Link2,
    QrCode,
    RotateCcw,
} from 'lucide-react';
import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import {
    activateShare,
    editor,
    published as publishedPage,
    rotateShare,
    sharePdf,
    shareQr,
} from '@/routes/properties/guide';
import type { Property } from '@/types/property';

type GuideShareProps = {
    property: Pick<Property, 'id' | 'name'>;
    published: boolean;
    url: string | null;
    version: string | null;
};

export default function GuideShare({
    property,
    published,
    url,
    version,
}: GuideShareProps) {
    return (
        <main className="mx-auto w-full max-w-5xl px-5 py-8 sm:px-8 sm:py-12">
            <Head title="Partage et QR code" />
            <Link
                href={
                    published ? publishedPage(property.id) : editor(property.id)
                }
                className="mb-5 inline-flex items-center gap-2 rounded-sm text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <ArrowLeft aria-hidden="true" className="size-4" />
                {published ? 'Version publiée' : 'Retour à l’éditeur'}
            </Link>
            <header className="mb-7">
                <h1 className="text-3xl font-semibold tracking-tight sm:text-4xl">
                    Partage et QR code
                </h1>
                <p className="mt-1 wrap-anywhere text-muted-foreground">
                    {property.name}
                </p>
            </header>

            {url && version ? (
                <ShareDetails
                    key={version}
                    propertyId={property.id}
                    url={url}
                    version={version}
                />
            ) : (
                <section className="max-w-xl rounded-3xl border border-emerald-950/10 bg-emerald-50 p-6 sm:p-8 dark:border-emerald-100/15 dark:bg-emerald-950/40">
                    <QrCode
                        aria-hidden="true"
                        className="mb-4 size-7 text-emerald-800 dark:text-emerald-200"
                    />
                    <h2 className="text-xl font-semibold tracking-tight">
                        {published
                            ? 'Créer le lien voyageur'
                            : 'Publier le livret pour le partager'}
                    </h2>
                    <p className="mt-2 mb-5 text-sm leading-6 text-muted-foreground">
                        {published
                            ? 'Toute personne qui possède le lien ou scanne le QR code pourra consulter le livret publié.'
                            : 'Une fois le livret publié, vous pourrez créer son lien et imprimer le QR code.'}
                    </p>
                    {published ? (
                        <Form {...activateShare.form(property.id)}>
                            {({ processing }) => (
                                <Button type="submit" disabled={processing}>
                                    <Link2 aria-hidden="true" />
                                    Activer le partage
                                </Button>
                            )}
                        </Form>
                    ) : (
                        <Button asChild>
                            <Link href={editor(property.id)}>
                                Ouvrir l’éditeur
                            </Link>
                        </Button>
                    )}
                </section>
            )}
        </main>
    );
}

function ShareDetails({
    propertyId,
    url,
    version,
}: {
    propertyId: number;
    url: string;
    version: string;
}) {
    const input = useRef<HTMLInputElement>(null);
    const [copyStatus, setCopyStatus] = useState('');

    async function copyLink() {
        try {
            await navigator.clipboard.writeText(url);
            setCopyStatus('Lien copié.');
        } catch {
            input.current?.focus();
            input.current?.select();
            if (document.execCommand('copy')) {
                setCopyStatus('Lien copié.');
            } else {
                setCopyStatus('Lien sélectionné. Vous pouvez le copier.');
            }
        }
    }

    return (
        <div className="grid items-start gap-5 lg:grid-cols-[1fr_21rem]">
            <section className="min-w-0 rounded-3xl border bg-card p-5 text-card-foreground shadow-sm sm:p-7">
                <h2 className="mb-2 text-xl font-semibold tracking-tight">
                    Lien voyageur
                </h2>
                <p className="mb-5 text-sm leading-6 text-muted-foreground">
                    Toute personne qui possède ce lien peut ouvrir le livret
                    publié. Les codes Wi-Fi et d’accès saisis dans les champs
                    dédiés restent privés.
                </p>
                <Label htmlFor="visitor-url" className="sr-only">
                    Lien du livret
                </Label>
                <div className="flex flex-wrap gap-2">
                    <Input
                        ref={input}
                        id="visitor-url"
                        readOnly
                        value={url}
                        className="flex-1"
                    />
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => void copyLink()}
                    >
                        <Copy aria-hidden="true" />
                        Copier le lien
                    </Button>
                </div>
                {copyStatus && (
                    <p
                        role="status"
                        className="mt-2 text-sm text-muted-foreground"
                    >
                        {copyStatus}
                    </p>
                )}
                <div className="mt-5 flex flex-wrap items-center gap-2">
                    <Button asChild>
                        <a href={url} target="_blank" rel="noreferrer">
                            Ouvrir le livret
                            <ArrowUpRight aria-hidden="true" />
                        </a>
                    </Button>
                    <RotateLink propertyId={propertyId} version={version} />
                </div>
            </section>

            <section className="rounded-3xl border border-emerald-950/10 bg-emerald-50 p-5 text-center sm:p-6 dark:border-emerald-100/15 dark:bg-emerald-950/40">
                <h2 className="text-xl font-semibold tracking-tight">
                    QR à imprimer
                </h2>
                <img
                    src={shareQr.url(propertyId, { query: { v: version } })}
                    alt="QR code du livret voyageur"
                    width={360}
                    height={360}
                    className="mx-auto my-4 aspect-square w-44 rounded-xl border border-emerald-950/10 bg-white"
                />
                <div className="flex flex-wrap justify-center gap-2">
                    {(['a4', 'a5'] as const).map((format) => (
                        <Button asChild key={format} variant="outline">
                            <a
                                href={sharePdf.url({
                                    property: propertyId,
                                    format,
                                })}
                                download
                            >
                                <Download aria-hidden="true" />
                                PDF {format.toUpperCase()}
                            </a>
                        </Button>
                    ))}
                </div>
            </section>
        </div>
    );
}

function RotateLink({
    propertyId,
    version,
}: {
    propertyId: number;
    version: string;
}) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button type="button" variant="ghost">
                    <RotateCcw aria-hidden="true" />
                    Renouveler le lien
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Renouveler le lien voyageur ?</DialogTitle>
                <DialogDescription>
                    Le lien actuel et les QR codes déjà imprimés cesseront de
                    fonctionner. Téléchargez et imprimez le nouveau QR code pour
                    le remplacer.
                </DialogDescription>
                <Form {...rotateShare.form(propertyId)}>
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <input
                                type="hidden"
                                name="version"
                                value={version}
                            />
                            <DialogClose asChild>
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={processing}
                                >
                                    Annuler
                                </Button>
                            </DialogClose>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={processing}
                            >
                                Renouveler le lien
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

GuideShare.layout = {
    breadcrumbs: [{ title: 'Mes logements', href: dashboard() }],
};
