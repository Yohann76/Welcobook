import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { ArrowLeft, ArrowRight, Plus, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { guideIcons, type GuideIconName } from './icons';
import { HOME_PAGE_ID, pageIcon, pageTitle, type GuidePageInfo } from './pages';

type Props = {
    pages: GuidePageInfo[];
    currentId: string;
    onSelect: (id: string) => void;
    onAdd: () => void;
    onChange: (page: GuidePageInfo) => void;
    onMove: (offset: -1 | 1) => void;
    onRemove: () => void;
};

export default function PageTabs({
    pages,
    currentId,
    onSelect,
    onAdd,
    onChange,
    onMove,
    onRemove,
}: Props) {
    const index = pages.findIndex((page) => page.id === currentId);
    const current = pages[index];

    return (
        <section
            aria-label="Pages du livret"
            className="mb-3 rounded-xl border p-3"
        >
            <div className="flex flex-wrap items-center gap-2">
                <span className="text-sm font-semibold">Pages :</span>
                {pages.map((page, position) => (
                    <Button
                        key={page.id}
                        type="button"
                        size="sm"
                        variant={page.id === currentId ? 'default' : 'outline'}
                        aria-pressed={page.id === currentId}
                        onClick={() => onSelect(page.id)}
                    >
                        <FontAwesomeIcon
                            icon={guideIcons[pageIcon(page)].icon}
                        />
                        {pageTitle(page, position)}
                    </Button>
                ))}
                <Button type="button" size="sm" variant="ghost" onClick={onAdd}>
                    <Plus aria-hidden="true" />
                    Ajouter une page
                </Button>
            </div>

            {current && (
                <div className="mt-3 flex flex-wrap items-center gap-2 border-t pt-3">
                    <Input
                        className="max-w-60"
                        aria-label="Titre de la page"
                        data-edit-target="page-title"
                        placeholder={pageTitle(
                            { ...current, title: '' },
                            index,
                        )}
                        maxLength={255}
                        value={current.title}
                        onChange={(event) =>
                            onChange({
                                ...current,
                                title: event.currentTarget.value,
                            })
                        }
                    />
                    <select
                        aria-label="Icône de la page"
                        className="h-9 rounded-md border bg-background px-2 text-sm"
                        value={current.icon ?? ''}
                        onChange={(event) =>
                            onChange({
                                ...current,
                                icon:
                                    (event.currentTarget
                                        .value as GuideIconName) || null,
                            })
                        }
                    >
                        <option value="">Icône par défaut</option>
                        {Object.entries(guideIcons).map(([name, { label }]) => (
                            <option key={name} value={name}>
                                {label}
                            </option>
                        ))}
                    </select>
                    {current.id !== HOME_PAGE_ID && (
                        <>
                            <Button
                                type="button"
                                size="icon"
                                variant="outline"
                                aria-label="Avancer la page dans le menu"
                                title="Avancer la page dans le menu"
                                disabled={index <= 1}
                                onClick={() => onMove(-1)}
                            >
                                <ArrowLeft aria-hidden="true" />
                            </Button>
                            <Button
                                type="button"
                                size="icon"
                                variant="outline"
                                aria-label="Reculer la page dans le menu"
                                title="Reculer la page dans le menu"
                                disabled={index === pages.length - 1}
                                onClick={() => onMove(1)}
                            >
                                <ArrowRight aria-hidden="true" />
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                onClick={onRemove}
                            >
                                <Trash2 aria-hidden="true" />
                                Supprimer la page
                            </Button>
                        </>
                    )}
                </div>
            )}
        </section>
    );
}
