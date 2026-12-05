export type NavigatorMenuItem = {
    id?: number | string;
    name?: string;
    title?: string;
    link?: string;
    url?: string;
    hideInTop?: boolean;
    [key: string]: unknown;
};

export type NavigatorMenuData = {
    title?: string;
    items?: NavigatorMenuItem[];
    [key: string]: unknown;
};

export type NavigatorPageData = {
    uri?: string;
    url?: string;
    title?: string;
    name?: string;
};

function normalizeLink(link: unknown): string {
    const raw = String(link || '').trim();
    if (!raw || raw === 'javascript:void(0)') return '';
    return raw.replace(/^\/+/, '').replace(/^page\//, '').replace(/^\/+/, '');
}

function sameTitle(a: unknown, b: unknown): boolean {
    return (
        typeof a === 'string' &&
        typeof b === 'string' &&
        a.trim().length > 0 &&
        a.trim().toLowerCase() === b.trim().toLowerCase()
    );
}

/**
 * Ensure the navigator menu contains a route for the current page without duplicating an existing tab.
 * Matches by item name OR normalized link so submenu items whose name differs from the page URI
 * (e.g. a renamed item still linking to the same page) never produce a second stand-in tab.
 */
export function resolveNavigatorMenu<T extends NavigatorMenuData>(
    menuData: T | null | undefined,
    pageData: NavigatorPageData | null | undefined
): T & { items: NavigatorMenuItem[] } {
    const base = (menuData || {}) as T;
    const items = [...(menuData?.items || [])];
    const uri = pageData?.uri || '';
    const pageLink = normalizeLink(pageData?.url);

    const hasMatch = items.some((item) => {
        if (!item) return false;
        if (uri && item.name === uri) return true;
        if (pageLink) {
            const itemLink = normalizeLink(item.link || item.url);
            if (itemLink && itemLink === pageLink) return true;
        }
        return false;
    });

    if (hasMatch) {
        return { ...base, items };
    }

    // A submenu titled after this page stands for it (UNA shows the title as that page's entry),
    // e.g. sys_ntfs_submenu "Notifications" with only an Invitations item: show the page first as its own tab.
    // Any other page missing from the menu stays a hidden route.
    if (sameTitle(menuData?.title, pageData?.title) || sameTitle(menuData?.title, pageData?.name)) {
        return {
            ...base,
            items: [
                { id: -1, name: uri, title: menuData?.title || '', link: pageData?.url || '' },
                ...items,
            ],
        };
    }

    return {
        ...base,
        items: [
            ...items,
            { id: -1, name: uri, title: '', link: pageData?.url || '', hideInTop: true },
        ],
    };
}
