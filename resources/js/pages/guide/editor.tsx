import { Head, Link, router } from '@inertiajs/react';
import { Puck, usePuck, type Overrides, type UiState } from '@puckeditor/core';
import '@puckeditor/core/no-external.css';
import { ArrowDown, ArrowLeft, ArrowUp, Eye, Save, Send } from 'lucide-react';
import { useRef, useState, type ComponentProps } from 'react';
import AddBlockButton from '@/components/guide/add-block';
import BlockActionBar from '@/components/guide/block-action-bar';
import FieldJump from '@/components/guide/field-jump';
import {
    EditorPagesContext,
    PagesOutline,
    useEditorPages,
} from '@/components/guide/editor-pages';
import GuideImageField from '@/components/guide/image-field';
import {
    makeGuideConfig,
    toEditorData,
    type GuideData,
    type GuideProps,
} from '@/components/guide/layout';
import PageTabs from '@/components/guide/page-tabs';
import {
    HOME_PAGE_ID,
    joinPages,
    newPageId,
    splitPages,
    type GuidePageContent,
    type GuidePageInfo,
} from '@/components/guide/pages';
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

type Content = GuideData['content'];

/** Constant on purpose, see EditorPagesContext. */
const puckOverrides: Partial<Overrides> = {
    headerActions: () => <MoveBlockControls />,
    outline: PagesOutline,
    actionBar: (props) => <PagesActionBar {...props} />,
};

function PagesActionBar(
    props: Omit<
        ComponentProps<typeof BlockActionBar>,
        'pages' | 'currentId' | 'onMoveToPage'
    >,
) {
    const { pages, currentId, onMoveToPage } = useEditorPages();

    return (
        <BlockActionBar
            {...props}
            pages={pages}
            currentId={currentId}
            onMoveToPage={onMoveToPage}
        />
    );
}

const viewports = [
    { width: 390, height: 844, label: 'Mobile' },
    { width: 768, height: 960, label: 'Tablette' },
    { width: '100%' as const, label: 'Bureau' },
];

const desktopViewport: UiState['viewports']['current'] = {
    width: '100%',
    height: 'auto',
};

export default function GuideEditor({
    property,
    sections,
    layout,
    hasPublished,
    images,
    revision,
}: GuideProps & { images: number[]; revision: number }) {
    // Blocks and theme live in a ref: re-rendering on each keystroke would reset Puck's fields.
    const [initialPages] = useState(() => splitPages(layout.blocks));
    const pagesRef = useRef<GuidePageContent<Content[number]>[]>(initialPages);
    const themeRef = useRef(layout.theme);
    const [pages, setPages] = useState<GuidePageInfo[]>(initialPages);
    const [currentId, setCurrentId] = useState(HOME_PAGE_ID);
    // Puck only reads its data when it mounts: bumping the version reloads the current page.
    const [version, setVersion] = useState(0);
    // Changing page remounts Puck: this keeps the same left panel (blocks or structure) open.
    const panelRef = useRef<string | null>(null);
    // The desktop preview is the default; the host's later choice survives page changes.
    const viewportRef = useRef(desktopViewport);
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
        pages.length > 1
            ? { pages, currentId, onSelect: setCurrentId }
            : undefined,
        <>
            <AddBlockButton />
            <FieldJump />
        </>,
    );

    function currentBlocks(): Content {
        return (
            pagesRef.current.find((page) => page.id === currentId)?.blocks ?? []
        );
    }

    function updatePages(next: GuidePageContent<Content[number]>[]) {
        pagesRef.current = next;
        setPages(next);
    }

    function addPage() {
        const page = { id: newPageId(), title: '', icon: null, blocks: [] };
        updatePages([...pagesRef.current, page]);
        setCurrentId(page.id);
    }

    function changePage(changed: GuidePageInfo) {
        updatePages(
            pagesRef.current.map((page) =>
                page.id === changed.id ? { ...page, ...changed } : page,
            ),
        );
    }

    function movePage(offset: -1 | 1) {
        const next = [...pagesRef.current];
        const index = next.findIndex((page) => page.id === currentId);
        [next[index], next[index + offset]] = [
            next[index + offset],
            next[index],
        ];
        updatePages(next);
    }

    /** Nothing is lost: the blocks of a removed page go back to the home page. */
    function removePage() {
        if (
            !window.confirm(
                'Supprimer cette page ? Ses blocs seront déplacés sur l’Accueil.',
            )
        ) {
            return;
        }

        const orphans = currentBlocks();
        updatePages(
            pagesRef.current
                .filter((page) => page.id !== currentId)
                .map((page) =>
                    page.id === HOME_PAGE_ID
                        ? { ...page, blocks: [...page.blocks, ...orphans] }
                        : page,
                ),
        );
        setCurrentId(HOME_PAGE_ID);
    }

    function moveBlockToPage(blockId: string, targetId: string) {
        const block = currentBlocks().find((item) => item.props.id === blockId);
        if (!block) return;

        updatePages(
            pagesRef.current.map((page) => {
                if (page.id === targetId) {
                    return { ...page, blocks: [...page.blocks, block] };
                }

                return {
                    ...page,
                    blocks: page.blocks.filter(
                        (item) => item.props.id !== blockId,
                    ),
                };
            }),
        );
        setVersion((value) => value + 1);
    }

    function save(action: SaveAction) {
        if (busy) return;

        setBusy(action);
        setErrors([]);
        const theme = themeRef.current;

        router.put(
            saveLayout.url(property.id),
            {
                revision,
                publish: action === 'publish',
                blocks: joinPages(pagesRef.current).map(({ type, props }) => ({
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

            <PageTabs
                pages={pages}
                currentId={currentId}
                onSelect={setCurrentId}
                onAdd={addPage}
                onChange={changePage}
                onMove={movePage}
                onRemove={removePage}
            />

            <section
                aria-label="Personnaliser le livret"
                className="light-surface overflow-hidden rounded-xl border bg-white text-neutral-950"
            >
                <EditorPagesContext.Provider
                    value={{
                        pages,
                        currentId,
                        onSelect: setCurrentId,
                        onAdd: addPage,
                        onChange: changePage,
                        onMoveToPage: moveBlockToPage,
                    }}
                >
                    <Puck
                        key={`${currentId}-${version}`}
                        config={config}
                        data={toEditorData({
                            blocks: currentBlocks(),
                            theme: themeRef.current,
                        })}
                        onChange={(data) => {
                            themeRef.current =
                                data.root.props ?? themeRef.current;
                            pagesRef.current = pagesRef.current.map((page) =>
                                page.id === currentId
                                    ? { ...page, blocks: data.content }
                                    : page,
                            );
                        }}
                        onPublish={() => save('publish')}
                        headerTitle={property.name}
                        viewports={viewports}
                        height="min(900px, 78dvh)"
                        overrides={puckOverrides}
                        ui={{
                            ...(panelRef.current && {
                                plugin: { current: panelRef.current },
                            }),
                            viewports: {
                                current: viewportRef.current,
                                controlsVisible: true,
                                options: viewports,
                            },
                        }}
                        onAction={(_, state) => {
                            panelRef.current = state.ui.plugin?.current ?? null;
                            viewportRef.current = state.ui.viewports.current;
                        }}
                        dictionary={{
                            'header-publish': 'Publier',
                            'header-undo': 'Annuler',
                            'header-redo': 'Rétablir',
                            'header-toggle-leftsidebar': 'Afficher les blocs',
                            'header-toggle-rightsidebar':
                                'Afficher les réglages',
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
                </EditorPagesContext.Provider>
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
