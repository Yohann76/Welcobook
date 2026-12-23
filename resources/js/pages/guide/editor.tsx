import { Head, Link, router } from '@inertiajs/react';
import { Puck, usePuck } from '@puckeditor/core';
import '@puckeditor/core/no-external.css';
import { ArrowDown, ArrowLeft, ArrowUp, Eye, Save, Send } from 'lucide-react';
import { useRef, useState } from 'react';
import GuideImageField from '@/components/guide/image-field';
import {
    makeGuideConfig,
    toEditorData,
    type GuideData,
    type GuideProps,
} from '@/components/guide/layout';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import {
    draft,
    image,
    preview,
    published,
    saveLayout,
} from '@/routes/properties/guide';

type SaveAction = 'draft' | 'preview' | 'publish';

const viewports = [
    { width: 390, height: 844, label: 'Mobile' },
    { width: 768, height: 960, label: 'Tablette' },
    { width: '100%' as const, label: 'Bureau' },
];

export default function GuideEditor({
    property,
    sections,
    layout,
    hasPublished,
    images,
    revision,
}: GuideProps & { images: number[]; revision: number }) {
    const currentData = useRef<GuideData>(toEditorData(layout));
    const [media, setMedia] = useState(images);
    const [busy, setBusy] = useState<SaveAction | null>(null);
    const [errors, setErrors] = useState<string[]>([]);

    const config = makeGuideConfig(
        property,
        sections,
        (id) => image.url({ property: property.id, image: id }),
        (value, onChange) => (
            <GuideImageField
                property={property.id}
                value={value}
                onChange={onChange}
                images={media}
                onUpload={(id) => setMedia((items) => [id, ...items])}
            />
        ),
    );

    function save(action: SaveAction, data = currentData.current) {
        if (busy) return;

        setBusy(action);
        setErrors([]);
        const theme = data.root.props ?? layout.theme;

        router.put(
            saveLayout.url(property.id),
            {
                revision,
                publish: action === 'publish',
                blocks: data.content.map(({ type, props }) => ({
                    type,
                    props,
                })),
                theme: { palette: theme.palette, font: theme.font },
            },
            {
                preserveScroll: true,
                onError: (messages) => setErrors(Object.values(messages)),
                onSuccess: () => {
                    if (action === 'preview')
                        router.visit(draft.url(property.id));
                },
                onFinish: () => setBusy(null),
            },
        );
    }

    return (
        <main className="min-w-0 px-3 py-5 sm:px-5">
            <Head title="Éditeur du livret" />
            <header className="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <Link
                        href={preview(property.id)}
                        className="mb-1 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft aria-hidden="true" className="size-4" />
                        Réponses du questionnaire
                    </Link>
                    <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                        Éditeur du livret
                    </h1>
                </div>
                {hasPublished && (
                    <Button asChild size="sm" variant="outline">
                        <Link href={published(property.id)}>
                            Voir la version publiée
                        </Link>
                    </Button>
                )}
            </header>

            <div className="mb-3 flex flex-wrap gap-2">
                <Button
                    type="button"
                    variant="outline"
                    disabled={busy !== null}
                    onClick={() => save('draft')}
                >
                    <Save aria-hidden="true" />
                    {busy === 'draft'
                        ? 'Enregistrement…'
                        : 'Enregistrer le brouillon'}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    disabled={busy !== null}
                    onClick={() => save('preview')}
                >
                    <Eye aria-hidden="true" />
                    Aperçu
                </Button>
                <Button
                    type="button"
                    disabled={busy !== null}
                    onClick={() => save('publish')}
                >
                    <Send aria-hidden="true" />
                    {busy === 'publish' ? 'Publication…' : 'Publier'}
                </Button>
            </div>

            {errors.length > 0 && (
                <div
                    role="alert"
                    className="mb-3 space-y-1 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-100"
                >
                    {[...new Set(errors)].map((error) => (
                        <p key={error}>{error}</p>
                    ))}
                </div>
            )}

            <section
                aria-label="Personnaliser le livret"
                className="overflow-hidden rounded-xl border bg-white text-neutral-950"
            >
                <Puck
                    config={config}
                    data={toEditorData(layout)}
                    onChange={(data) => {
                        currentData.current = data;
                    }}
                    onPublish={(data) => save('publish', data)}
                    headerTitle={property.name}
                    viewports={viewports}
                    height="min(900px, 78dvh)"
                    overrides={{ headerActions: () => <MoveBlockControls /> }}
                    dictionary={{
                        'header-publish': 'Publier',
                        'header-undo': 'Annuler',
                        'header-redo': 'Rétablir',
                        'header-toggle-leftsidebar': 'Afficher les blocs',
                        'header-toggle-rightsidebar': 'Afficher les réglages',
                        'action-drag': 'Glisser pour déplacer',
                        'action-duplicate': 'Dupliquer',
                        'action-delete': 'Supprimer',
                        'outline-empty': 'Aucun bloc',
                        'outline-header-title': 'Structure',
                        'label-page': 'Page',
                        'plugin-blocks': 'Blocs',
                        'plugin-outline': 'Structure',
                        'plugin-fields': 'Réglages',
                        'viewport-zoom-in': 'Agrandir l’aperçu',
                        'viewport-zoom-out': 'Réduire l’aperçu',
                        'viewport-switch': 'Aperçu {label}',
                    }}
                />
            </section>
        </main>
    );
}

function MoveBlockControls() {
    const { appState, dispatch, getSelectorForId, selectedItem } = usePuck();
    const selector = selectedItem
        ? getSelectorForId(selectedItem.props.id)
        : undefined;

    if (!selector) return <></>;

    const { index, zone } = selector;

    function move(destinationIndex: number) {
        dispatch({
            type: 'reorder',
            sourceIndex: index,
            destinationIndex,
            destinationZone: zone,
        });
    }

    return (
        <div
            className="flex items-center gap-1"
            role="group"
            aria-label="Déplacer le bloc sélectionné"
        >
            <Button
                type="button"
                variant="outline"
                size="icon"
                title="Monter le bloc"
                aria-label="Monter le bloc"
                disabled={index === 0}
                onClick={() => move(index - 1)}
            >
                <ArrowUp aria-hidden="true" />
            </Button>
            <Button
                type="button"
                variant="outline"
                size="icon"
                title="Descendre le bloc"
                aria-label="Descendre le bloc"
                disabled={index >= appState.data.content.length - 1}
                onClick={() => move(index + 1)}
            >
                <ArrowDown aria-hidden="true" />
            </Button>
        </div>
    );
}

GuideEditor.layout = {
    breadcrumbs: [{ title: 'Mes logements', href: dashboard() }],
};
