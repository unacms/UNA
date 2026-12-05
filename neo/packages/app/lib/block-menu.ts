export type BlockMenuItemLike = {
    link?: string;
    url?: string;
    pressed?: boolean;
    selected?: boolean;
};

export type SearchParamsLike = Record<string, string | string[] | undefined> | null | undefined;

function normalizePath(path: string | undefined): string {
    return String(path || '').replace(/^\/+/, '').split(/[?#]/)[0] || '';
}

function parseHref(href: string | undefined): { path: string; params: [string, string][] } {
    const raw = String(href || '').trim();
    if (!raw) return { path: '', params: [] };
    const withoutHash = raw.split('#')[0] || '';
    const qIdx = withoutHash.indexOf('?');
    const pathPart = qIdx === -1 ? withoutHash : withoutHash.slice(0, qIdx);
    const queryPart = qIdx === -1 ? '' : withoutHash.slice(qIdx + 1);
    const params: [string, string][] = [];
    if (queryPart) {
        for (const [k, v] of new URLSearchParams(queryPart).entries()) {
            params.push([k, v]);
        }
    }
    return { path: normalizePath(pathPart), params };
}

function extractCurrentQuery(pathname: string | undefined, searchParams: SearchParamsLike): URLSearchParams {
    const out = new URLSearchParams();

    // 1. Query string attached directly to pathname (if any)
    const rawPath = String(pathname || '');
    const pIdx = rawPath.indexOf('?');
    if (pIdx !== -1) {
        const pathQuery = rawPath.slice(pIdx + 1).split('#')[0] || '';
        for (const [k, v] of new URLSearchParams(pathQuery).entries()) {
            out.set(k, v);
        }
    }

    // 2. Web `useLocalSearchParams()` returns `{ url: window.location.href }`;
    //    native `expo-router` returns query key/values directly.
    if (searchParams && typeof searchParams === 'object') {
        if (typeof searchParams.url === 'string' && searchParams.url.includes('?')) {
            const urlQuery = searchParams.url.slice(searchParams.url.indexOf('?') + 1).split('#')[0] || '';
            for (const [k, v] of new URLSearchParams(urlQuery).entries()) {
                out.set(k, v);
            }
        }
        for (const [key, value] of Object.entries(searchParams)) {
            if (key === 'url' || value === undefined) continue;
            out.set(key, Array.isArray(value) ? (value[0] ?? '') : String(value));
        }
    }

    return out;
}

/**
 * Determine which items in a block header menu (`BlockHeaderMenu`) are active/pressed.
 *
 * Precedence:
 * 1. Explicit `item.pressed` boolean (caller-controlled tabs).
 * 2. Server-selected flag `item.selected` from UNA `BxBaseMenu::_getMenuItemAPI` (when at least
 *    one item in the menu is marked `selected: true`, e.g. `/payment-orders` defaulting to
 *    `Processed` before `?type=` is in the URL).
 * 3. Query-aware URL match against `pathname` + `searchParams`: links carrying query params
 *    (like `payment-orders?type=pending`) match only when both path and all of their query
 *    params match, so two tabs sharing the same path never highlight together.
 */
export function resolveBlockMenuPressed(
    items: readonly BlockMenuItemLike[],
    pathname: string | undefined,
    searchParams?: SearchParamsLike
): boolean[] {
    const hasServerSelected = items.some((item) => item?.selected === true);
    const currentPath = normalizePath(pathname);
    const currentQuery = extractCurrentQuery(pathname, searchParams);

    const parsed = items.map((item) => parseHref(item?.link || item?.url));
    const queryMatches = parsed.map(
        ({ path, params }) =>
            Boolean(path) &&
            path === currentPath &&
            params.length > 0 &&
            params.every(([k, v]) => currentQuery.get(k) === v)
    );
    const anyQueryMatch = queryMatches.some(Boolean);

    return items.map((item, idx) => {
        if (typeof item?.pressed === 'boolean') {
            return item.pressed;
        }
        if (hasServerSelected) {
            return item?.selected === true;
        }
        const entry = parsed[idx]!;
        if (!entry.path || entry.path !== currentPath) {
            return false;
        }
        if (entry.params.length > 0) {
            return queryMatches[idx]!;
        }
        return !anyQueryMatch;
    });
}
