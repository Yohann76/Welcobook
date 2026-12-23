import { usePuck } from '@puckeditor/core';
import { useEffect, useRef } from 'react';

/** Marks an element of the canvas with the setting that edits it. */
export const EDIT_ATTRIBUTE = 'data-edit-field';

/** Marks a setting that is not one of Puck's own named inputs. */
export const TARGET_ATTRIBUTE = 'data-edit-target';

/** The settings column renders after the block is selected: look for the field until then. */
const FIRST_ATTEMPT_MS = 100;
const RETRY_MS = 100;
const MAX_ATTEMPTS = 10;

const FOCUSABLE = 'input:not([type="file"]), textarea, select, button';

function focusField(field: string, attempt = 1) {
    // `document` is the editor page: the canvas lives in its own iframe.
    const target = document.querySelector<HTMLElement>(
        `[${TARGET_ATTRIBUTE}="${field}"], input[name="${field}"], textarea[name="${field}"]`,
    );

    if (!target) {
        if (attempt < MAX_ATTEMPTS) {
            window.setTimeout(() => focusField(field, attempt + 1), RETRY_MS);
        }

        return;
    }

    const control = target.matches(FOCUSABLE)
        ? target
        : target.querySelector<HTMLElement>(FOCUSABLE);

    control?.focus({ preventScroll: true });
    target.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}

/**
 * Clicking a title or a text in the canvas jumps to the matching setting on the right.
 * Puck stops click events on blocks, so this listens on the canvas document before it does.
 */
export default function FieldJump() {
    const { dispatch } = usePuck();
    const anchor = useRef<HTMLSpanElement>(null);

    useEffect(() => {
        const canvas = anchor.current?.ownerDocument;

        function jump(event: MouseEvent) {
            // The block overlay may sit above the text, so look at everything under the pointer.
            const field = canvas
                ?.elementsFromPoint(event.clientX, event.clientY)
                .find((element) => element.hasAttribute(EDIT_ATTRIBUTE))
                ?.getAttribute(EDIT_ATTRIBUTE);

            if (!field) return;

            dispatch({ type: 'setUi', ui: { rightSideBarVisible: true } });
            window.setTimeout(() => focusField(field), FIRST_ATTEMPT_MS);
        }

        canvas?.addEventListener('click', jump, true);

        return () => canvas?.removeEventListener('click', jump, true);
    }, [dispatch]);

    return <span ref={anchor} hidden />;
}
