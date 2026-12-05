export type ConductorRouteLike = {
    key?: string | null;
    link?: string | null;
    canNavigate?: boolean;
};

/** Strip page/ prefix and leading slashes from a conductor link. */
export function normalizeConductorLink(link: unknown): string {
    const raw = String(link || '').trim();
    if (!raw || raw === 'javascript:void(0)') return '';
    return raw.replace(/^page\//, '').replace(/^\/+/, '');
}

/** Absolute path href from a conductor link, or undefined if empty. */
export function conductorHref(link: unknown): string | undefined {
    const normalized = normalizeConductorLink(link);
    return normalized ? `/${normalized}` : undefined;
}

/** Match URL to a tab index; supports nested paths. Returns -1 if none. */
export function findConductorRouteIndex(
    tabRoutes: readonly ConductorRouteLike[] | null | undefined,
    url: unknown,
    useSectionAsMenu?: boolean
): number {
    if (!tabRoutes?.length || url == null || url === '') return -1;

    if (useSectionAsMenu) {
        for (let i = 0; i < tabRoutes.length; i++) {
            if (url === tabRoutes[i]?.key) return i;
        }
        return -1;
    }

    const pageLink = normalizeConductorLink(url);
    if (!pageLink) return -1;

    // Pass 1: exact match, query string included.
    for (let i = 0; i < tabRoutes.length; i++) {
        const item = tabRoutes[i];
        if (!item || item.canNavigate === false) continue;
        const itemLink = normalizeConductorLink(item.key || item.link);
        if (itemLink && pageLink === itemLink) return i;
    }

    // Pass 1b: a URL carrying an extra query parameter (e.g. `network?owner=1` or `search?q=...`)
    // matches a query-less tab on the same exact path unless sibling tabs distinguish that path
    // by query string. Never fuzzy-match a query URL onto a parent/nested tab.
    if (pageLink.includes('?')) {
        const pagePath = pageLink.split('?')[0] ?? '';
        if (!pagePath) return -1;
        let pathMatch = -1;
        for (let i = 0; i < tabRoutes.length; i++) {
            const item = tabRoutes[i];
            if (!item || item.canNavigate === false) continue;
            const itemLink = normalizeConductorLink(item.key || item.link);
            if (!itemLink) continue;
            if (itemLink.startsWith(`${pagePath}?`)) return -1;
            if (pathMatch === -1 && itemLink === pagePath) pathMatch = i;
        }
        return pathMatch;
    }

    // Pass 2: nested path — `groups/123/members` belongs to tab `groups/123`.
    // Longest matching tab wins so a parent never shadows a more specific child.
    const cleanUrl = pageLink.split('?')[0] ?? '';
    let bestIndex = -1;
    let bestLen = -1;
    for (let i = 0; i < tabRoutes.length; i++) {
        const item = tabRoutes[i];
        if (!item || item.canNavigate === false) continue;
        const itemLink = normalizeConductorLink(item.key || item.link);
        if (!itemLink || itemLink.includes('?')) continue;
        const itemKey = itemLink.split('?')[0] ?? '';
        if (!itemKey) continue;
        const matches =
            cleanUrl === itemKey ||
            cleanUrl.startsWith(`${itemKey}/`) ||
            `/${cleanUrl}`.includes(`/${itemKey}`);
        if (matches && itemKey.length > bestLen) {
            bestIndex = i;
            bestLen = itemKey.length;
        }
    }
    return bestIndex;
}

/** Like findConductorRouteIndex, but defaults to 0 when no match. */
export function findConductorRouteIndexOrZero(
    tabRoutes: readonly ConductorRouteLike[] | null | undefined,
    url: unknown,
    useSectionAsMenu?: boolean
): number {
    const index = findConductorRouteIndex(tabRoutes, url, useSectionAsMenu);
    return index !== -1 ? index : 0;
}
