import { Head, Link } from '@inertiajs/react';
import { Render } from '@puckeditor/core';
import { ArrowLeft, Monitor, QrCode, Smartphone } from 'lucide-react';
import { useState } from 'react';
import {
    makeGuideConfig,
    toEditorData,
    type GuideProps,
} from '@/components/guide/layout';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import {
    draft,
    editor,
    image,
    published as publishedPage,
    share,
} from '@/routes/properties/guide';

export default function GuidePage({
    property,
    sections,
    layout,
    hasPublished,
    published,
}: GuideProps & { published: boolean }) {
    const [mobile, setMobile] = useState(true);
    const title = published ? 'Version publiée' : 'Aperçu du brouillon';

    return (
        <main className="mx-auto w-full max-w-6xl px-4 py-6 sm:px-8 sm:py-9">
            <Head title={title} />
            <header className="mb-5 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <Link
                        href={editor(property.id)}
                        className="mb-1 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft aria-hidden="true" className="size-4" />
                        Retour à l’éditeur
                    </Link>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {title}
                    </h1>
                </div>
                <div className="flex flex-wrap gap-2">
                    {published && (
                        <Button asChild size="sm">
                            <Link href={share(property.id)}>
                                <QrCode aria-hidden="true" />
                                Partage et QR code
                            </Link>
                        </Button>
                    )}
                    {hasPublished && (
                        <Button asChild variant="outline" size="sm">
                            <Link
                                href={
                                    published
                                        ? draft(property.id)
                                        : publishedPage(property.id)
                                }
                            >
                                {published
                                    ? 'Voir le brouillon'
                                    : 'Voir la version publiée'}
                            </Link>
                        </Button>
                    )}
                    <Button
                        type="button"
                        size="icon"
                        variant={mobile ? 'default' : 'outline'}
                        aria-label="Aperçu mobile"
                        aria-pressed={mobile}
                        onClick={() => setMobile(true)}
                    >
                        <Smartphone aria-hidden="true" />
                    </Button>
                    <Button
                        type="button"
                        size="icon"
                        variant={mobile ? 'outline' : 'default'}
                        aria-label="Aperçu bureau"
                        aria-pressed={!mobile}
                        onClick={() => setMobile(false)}
                    >
                        <Monitor aria-hidden="true" />
                    </Button>
                </div>
            </header>

            <div
                className={`mx-auto overflow-hidden rounded-3xl border shadow-sm ${mobile ? 'max-w-[390px]' : 'max-w-4xl'}`}
            >
                <Render
                    config={makeGuideConfig(property, sections, (id) =>
                        image.url({ property: property.id, image: id }),
                    )}
                    data={toEditorData(layout)}
                />
            </div>
        </main>
    );
}

GuidePage.layout = {
    breadcrumbs: [{ title: 'Mes logements', href: dashboard() }],
};
