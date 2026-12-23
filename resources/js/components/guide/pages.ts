import type { GuideIconName } from './icons';

/**
 * The guide is saved as one flat list of blocks, where a `page` block starts a new page.
 * These helpers turn that list into pages and back, so nobody has to handle the markers.
 */
export type GuidePageInfo = {
    /** Empty for the home page, otherwise the identifier used in the address after `#`. */
    id: string;
    title: string;
    icon: GuideIconName | null;
};

export type Block = {
    type: string;
    props: {
        id: string;
        title?: string | null;
        icon?: GuideIconName | null;
    };
};

export type GuidePageContent<T extends Block> = GuidePageInfo & { blocks: T[] };

export const PAGE_BLOCK = 'page';

export const HOME_PAGE_ID = '';

/** A `page` block with this identifier renames the home page instead of starting a new one. */
export const HOME_MARKER_ID = 'home';

export function pageTitle(page: GuidePageInfo, index: number): string {
    if (page.title) return page.title;

    return page.id === HOME_PAGE_ID ? 'Accueil' : `Page ${index + 1}`;
}

export function pageIcon(page: GuidePageInfo): GuideIconName {
    return page.icon ?? (page.id === HOME_PAGE_ID ? 'house' : 'info');
}

/** The blocks before the first marker form the home page. */
export function splitPages<T extends Block>(
    blocks: T[],
): GuidePageContent<T>[] {
    const pages: GuidePageContent<T>[] = [
        { id: HOME_PAGE_ID, title: '', icon: null, blocks: [] },
    ];

    for (const block of blocks) {
        if (block.type === PAGE_BLOCK && block.props.id === HOME_MARKER_ID) {
            pages[0].title = block.props.title ?? '';
            pages[0].icon = block.props.icon ?? null;
        } else if (block.type === PAGE_BLOCK) {
            pages.push({
                id: block.props.id,
                title: block.props.title ?? '',
                icon: block.props.icon ?? null,
                blocks: [],
            });
        } else {
            pages[pages.length - 1].blocks.push(block);
        }
    }

    return pages;
}

/** Inverse of splitPages: every page except the home one is preceded by its marker. */
export function joinPages<T extends Block>(
    pages: GuidePageContent<T>[],
): (T | Block)[] {
    return pages.flatMap(({ id, title, icon, blocks }) => {
        const isHome = id === HOME_PAGE_ID;

        // The home page only needs a marker once it has been customised.
        if (isHome && !title && !icon) return blocks;

        const marker = {
            type: PAGE_BLOCK,
            props: { id: isHome ? HOME_MARKER_ID : id, title, icon },
        };

        return [marker, ...blocks];
    });
}

/** `crypto.randomUUID` is unavailable over plain HTTP, hence this shorter identifier. */
export function newPageId(): string {
    return `page-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 8)}`;
}
