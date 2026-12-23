import { registerOverlayPortal, usePuck } from '@puckeditor/core';
import { Plus } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

/** Puck's name for the list of blocks at the top level of the page. */
const ROOT_ZONE = 'root:default-zone';

/** The free blocks offered at the bottom of a page, in this order. */
const QUICK_BLOCKS = [
    { type: 'section', label: 'Section' },
    { type: 'heading', label: 'Titre' },
    { type: 'text', label: 'Texte' },
    { type: 'image', label: 'Image' },
    { type: 'link', label: 'Lien' },
];

/** « Add a block » button shown under the last block of the page being edited. */
export default function AddBlockButton() {
    const { appState, dispatch } = usePuck();
    const [isOpen, setIsOpen] = useState(false);
    const containerRef = useRef<HTMLDivElement>(null);

    // Without this, Puck treats clicks in the canvas as clicks on the page, not on the button.
    useEffect(() => registerOverlayPortal(containerRef.current), []);

    function add(componentType: string) {
        const index = appState.data.content.length;

        dispatch({
            type: 'insert',
            componentType,
            destinationIndex: index,
            destinationZone: ROOT_ZONE,
        });
        // Select the new block so that its settings open straight away.
        dispatch({
            type: 'setUi',
            ui: { itemSelector: { index, zone: ROOT_ZONE } },
        });
        setIsOpen(false);
    }

    return (
        <div
            ref={containerRef}
            className="guide-add"
            onClick={(event) => event.stopPropagation()}
        >
            <button
                type="button"
                aria-expanded={isOpen}
                onClick={() => setIsOpen((open) => !open)}
            >
                <Plus aria-hidden="true" size={16} />
                Ajouter un bloc
            </button>
            {isOpen && (
                <div className="guide-add-choices">
                    {QUICK_BLOCKS.map(({ type, label }) => (
                        <button
                            key={type}
                            type="button"
                            onClick={() => add(type)}
                        >
                            {label}
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}
