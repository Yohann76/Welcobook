import { Render } from '@puckeditor/core';
import { useEffect, useState, useSyncExternalStore } from 'react';
import type { Property } from '@/types/property';
import {
    makeGuideConfig,
    toEditorData,
    type GuideLayout,
    type GuideSection,
} from './layout';
import { splitPages } from './pages';

type Props = {
    property: Pick<Property, 'name' | 'city'>;
    layout: GuideLayout;
    sections: GuideSection[];
    imageUrl: (id: number) => string | undefined;
};

function subscribeToHash(onChange: () => void) {
    window.addEventListener('hashchange', onChange);

    return () => window.removeEventListener('hashchange', onChange);
}

/**
 * The guide as travellers see it. Every page is already loaded: the part of the address after
 * `#` picks one, so the shared link and QR code never change and the back button works.
 */
export default function GuideView({
    property,
    layout,
    sections,
    imageUrl,
}: Props) {
    const hash = useSyncExternalStore(subscribeToHash, () =>
        window.location.hash.slice(1),
    );
    const pages = splitPages(layout.blocks);
    const current = pages.find((page) => page.id === hash) ?? pages[0];
    // Only scroll after a page change, not when the guide first appears.
    const [initialId] = useState(current.id);
    const [hasNavigated, setHasNavigated] = useState(false);

    if (!hasNavigated && current.id !== initialId) {
        setHasNavigated(true);
    }

    useEffect(() => {
        if (hasNavigated) {
            window.scrollTo(0, 0);
        }
    }, [current.id, hasNavigated]);

    return (
        <Render
            config={makeGuideConfig(
                property,
                sections,
                imageUrl,
                undefined,
                pages.length > 1 ? { pages, currentId: current.id } : undefined,
            )}
            data={toEditorData({ ...layout, blocks: current.blocks })}
        />
    );
}
