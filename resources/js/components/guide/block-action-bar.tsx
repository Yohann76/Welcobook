import { ActionBar, usePuck } from '@puckeditor/core';
import { FolderInput } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { pageTitle, type GuidePageInfo } from './pages';

type Props = {
    label?: string;
    children: ReactNode;
    parentAction: ReactNode;
    dragHandle?: ReactNode;
    pages: GuidePageInfo[];
    currentId: string;
    onMoveToPage: (blockId: string, pageId: string) => void;
};

/**
 * Puck's toolbar of the clicked block (duplicate, delete), plus « move to another page ».
 * Puck only shows it on the selected block, so the selected item is the one to move.
 */
export default function BlockActionBar({
    label,
    children,
    parentAction,
    dragHandle,
    pages,
    currentId,
    onMoveToPage,
}: Props) {
    const { selectedItem } = usePuck();
    const [isChoosing, setIsChoosing] = useState(false);

    return (
        <ActionBar>
            <ActionBar.Group>
                {parentAction}
                {label && <ActionBar.Label label={label} />}
            </ActionBar.Group>
            <ActionBar.Group>
                {children}
                {pages.length > 1 && (
                    <ActionBar.Action
                        label="Déplacer vers une autre page"
                        active={isChoosing}
                        onClick={() => setIsChoosing((open) => !open)}
                    >
                        <FolderInput size={16} aria-hidden="true" />
                    </ActionBar.Action>
                )}
            </ActionBar.Group>
            {isChoosing && selectedItem && (
                <ActionBar.Group>
                    {pages.map((page, index) =>
                        page.id === currentId ? null : (
                            <ActionBar.Action
                                key={page.id}
                                label={`Déplacer vers ${pageTitle(page, index)}`}
                                onClick={() =>
                                    onMoveToPage(selectedItem.props.id, page.id)
                                }
                            >
                                <span className="text-xs whitespace-nowrap">
                                    → {pageTitle(page, index)}
                                </span>
                            </ActionBar.Action>
                        ),
                    )}
                </ActionBar.Group>
            )}
            {dragHandle && <ActionBar.Group>{dragHandle}</ActionBar.Group>}
        </ActionBar>
    );
}
