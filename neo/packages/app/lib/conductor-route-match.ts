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

/** Only a configured page path can be opened separately. A section key is local state. */
export function conductorTabHref(route: ConductorRouteLike & { item?: { disabled?: boolean; link?: unknown; url?: unknown } }): string | undefined {
    if (!route.canNavigate || route.item?.disabled) return undefined;
    // fillTabs has already stripped leading slashes from the route. Check
    // the original menu item too, before a network path can look local.
    const raw = String(route.item?.link || route.item?.url || route.link || '').trim();
    if (raw.startsWith('//') || route.link?.trim().startsWith('//')) return undefined;
    const path = normalizeConductorLink(route.link);
    if (!path || /^[?#]|^[a-z][a-z\d+.-]*:|[\\\r\n\t]/i.test(path)) return undefined;
    return conductorHref(path);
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

export type MenuSearchParamsLike = Record<string, unknown> | null | undefined;

const INTERNAL_ROUTER_PARAM_KEYS = new Set(['url', 'path', 'slug']);

function parseMenuUrlParts(rawUrl: unknown): { path: string; params: URLSearchParams } {
    const raw = String(rawUrl || '').trim();
    const empty = { path: '', params: new URLSearchParams() };
    if (!raw || raw === 'javascript:void(0)' || raw.startsWith('javascript:')) return empty;

    const withoutHash = raw.split('#')[0] ?? '';
    const withoutOrigin = withoutHash.replace(/^https?:\/\/[^/?#]+/i, '');
    const qIdx = withoutOrigin.indexOf('?');
    let pathPart = qIdx === -1 ? withoutOrigin : withoutOrigin.slice(0, qIdx);
    const queryPart = qIdx === -1 ? '' : withoutOrigin.slice(qIdx + 1);
    const params = new URLSearchParams(queryPart);

    pathPart = pathPart.replace(/^\/+/, '').replace(/^page\//, '').replace(/\/+$/, '');
    if (pathPart === 'page.php') {
        const pageUri = (params.get('i') ?? '').trim().replace(/^\/+/, '').replace(/\/+$/, '');
        if (pageUri) {
            pathPart = pageUri;
            params.delete('i');
        }
    }

    return { path: pathPart, params };
}

/**
 * Normalize a menu or category link to a comparable path + query string (strips origin, hash,
 * leading/trailing slashes, `page/` prefix, and legacy `page.php?i=...` wrapper).
 */
export function normalizeMenuUrl(link: unknown): string {
    const { path, params } = parseMenuUrlParts(link);
    if (!path) return '';
    const query = params.toString();
    return query ? `${path}?${query}` : path;
}

/**
 * Build the current URL for menu and category blocks by combining the live router `pathname` +
 * `searchParams` with any server-provided `url` fallback.
 *
 * Web `useLocalSearchParams()` returns `{ url: window.location.href }`, while native `expo-router`
 * returns query parameters directly. Always preferring the live router URL/params ensures query
 * filters like `?category=1` are never lost when a layout passes a query-less `url` or omits `url`.
 */
export function buildMenuCurrentUrl(
    url?: unknown,
    pathname?: unknown,
    searchParams?: MenuSearchParamsLike,
): string {
    const liveUrlParam =
        searchParams && typeof searchParams === 'object' && typeof searchParams.url === 'string'
            ? searchParams.url.trim()
            : '';

    const fallback = parseMenuUrlParts(url);
    const liveFromParam = liveUrlParam ? parseMenuUrlParts(liveUrlParam) : null;
    const liveFromPathname = parseMenuUrlParts(pathname);

    const basePath = liveFromParam?.path || liveFromPathname.path || fallback.path;
    if (!basePath) return '';

    const params = new URLSearchParams();
    if (liveFromParam && liveFromParam.path) {
        for (const [k, v] of liveFromParam.params.entries()) {
            params.set(k, v);
        }
    } else {
        if (fallback.path === basePath || !liveFromPathname.path) {
            for (const [k, v] of fallback.params.entries()) {
                params.set(k, v);
            }
        }
        for (const [k, v] of liveFromPathname.params.entries()) {
            params.set(k, v);
        }
    }

    if (searchParams && typeof searchParams === 'object') {
        for (const [key, value] of Object.entries(searchParams)) {
            if (INTERNAL_ROUTER_PARAM_KEYS.has(key) || value == null) continue;
            const resolved = Array.isArray(value) ? value[0] : value;
            if (resolved == null) continue;
            const text = String(resolved);
            if (text !== '') {
                params.set(key, text);
            }
        }
    }

    const query = params.toString();
    return query ? `/${basePath}?${query}` : `/${basePath}`;
}

/**
 * Determine whether a menu or category item URL matches the active page URL.
 *
 * - Items carrying query parameters (e.g. `/photos-home?category=1`) match when path and all
 *   of the item's query parameters match the current URL.
 * - Query-less items (e.g. "All categories" -> `/photos-home`) match the same path only when no
 *   `category` filter is active in the current URL.
 */
export function isMenuItemActive(itemUrl: unknown, currentUrl: unknown): boolean {
    const item = parseMenuUrlParts(itemUrl);
    const current = parseMenuUrlParts(currentUrl);
    if (!item.path || !current.path || item.path !== current.path) return false;

    const itemEntries = Array.from(item.params.entries());
    if (itemEntries.length > 0) {
        return itemEntries.every(([key, value]) => current.params.get(key) === value);
    }

    const activeCategory = current.params.get('category');
    return activeCategory == null || activeCategory === '';
}
