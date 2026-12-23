import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { Plus } from 'lucide-react';
import { createContext, useContext, useState, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import GuideIconField from './icon-field';
import { guideIcons } from './icons';
import { HOME_PAGE_ID, pageIcon, pageTitle, type GuidePageInfo } from './pages';

export type EditorPages = {
    pages: GuidePageInfo[];
    currentId: string;
    onSelect: (id: string) => void;
    onAdd: () => void;
    onChange: (page: GuidePageInfo) => void;
    onMoveToPage: (blockId: string, pageId: string) => void;
};

/**
 * Puck remounts its panels whenever its overrides change, which would drop the focus of an
 * input. The overrides therefore stay constant and read the pages from this context.
 */
export const EditorPagesContext = createContext<EditorPages | null>(null);

export function useEditorPages(): EditorPages {
    const value = useContext(EditorPagesContext);

    if (!value) {
        throw new Error('EditorPagesContext is missing.');
    }

    return value;
}

/** The « Structure » panel: every page, and under the open one its blocks. */
export function PagesOutline({ children }: { children?: ReactNode }) {
    const { pages, currentId, onSelect, onAdd, onChange } = useEditorPages();
    const [iconPickerId, setIconPickerId] = useState<string | null>(null);

    return (
        <div className="space-y-2 p-3 text-neutral-950">
            <ul className="space-y-2">
                {pages.map((page, index) => {
                    const isCurrent = page.id === currentId;
                    const title = pageTitle(page, index);

                    return (
                        <li
                            key={page.id}
                            className={`rounded-lg border ${isCurrent ? 'border-emerald-700' : ''}`}
                        >
                            <div className="flex items-center gap-1.5 p-1.5">
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="outline"
                                    className="shrink-0"
                                    aria-label={`Changer l’icône de la page ${title}`}
                                    aria-expanded={iconPickerId === page.id}
                                    onClick={() =>
                                        setIconPickerId((open) =>
                                            open === page.id ? null : page.id,
                                        )
                                    }
                                >
                                    <FontAwesomeIcon
                                        icon={guideIcons[pageIcon(page)].icon}
                                    />
                                </Button>
                                <Input
                                    aria-label={`Nom de la page ${title}`}
                                    placeholder={pageTitle(
                                        { ...page, title: '' },
                                        index,
                                    )}
                                    maxLength={255}
                                    value={page.title}
                                    onFocus={() => {
                                        if (!isCurrent) onSelect(page.id);
                                    }}
                                    onChange={(event) =>
                                        onChange({
                                            ...page,
                                            title: event.currentTarget.value,
                                        })
                                    }
                                />
                            </div>
                            {iconPickerId === page.id && (
                                <div className="border-t p-2">
                                    <GuideIconField
                                        startsOpen
                                        value={page.icon}
                                        emptyLabel="Icône par défaut"
                                        onChange={(icon) => {
                                            onChange({ ...page, icon });
                                            setIconPickerId(null);
                                        }}
                                    />
                                </div>
                            )}
                            {isCurrent ? (
                                <div className="border-t">{children}</div>
                            ) : (
                                <button
                                    type="button"
                                    className="w-full border-t px-2 py-1.5 text-left text-xs text-neutral-600"
                                    onClick={() => onSelect(page.id)}
                                >
                                    Ouvrir{' '}
                                    {page.id === HOME_PAGE_ID
                                        ? 'l’'
                                        : 'la page '}
                                    {title}
                                </button>
                            )}
                        </li>
                    );
                })}
            </ul>
            <Button type="button" size="sm" variant="outline" onClick={onAdd}>
                <Plus aria-hidden="true" />
                Ajouter une page
            </Button>
        </div>
    );
}
