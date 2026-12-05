/**
 * Pure helpers for `getPageData` / `FormModal` request normalization, redirect
 * resolution, and content checks. No React or RN imports so `node --test` runs directly.
 */

function stripOrigin(url: string): string {
    const trimmed = url.trim();
    if (!trimmed) return '';
    if (trimmed.includes('://')) {
        try {
            const parsed = new URL(trimmed);
            return `${parsed.pathname}${parsed.search}`.replace(/^\/+/, '');
        } catch {
            // fall through to manual split
        }
    }
    return trimmed.replace(/^\/+/, '');
}

/**
 * Normalizes legacy UNA `page.php?i=<uri>` links to `page/<uri>` (preserving any
 * additional query params) so `system/get_page[_content]_by_request` resolves them
 * instead of returning 404 when SEO permalinks are off or bypassed.
 */
export function normalizePageRequestUrl(url: string): string {
    if (typeof url !== 'string' || !url.trim()) return '';
    const trimmed = url.trim();
    const [rawPath, rawQuery] = trimmed.split('?', 2);
    const pathNoOrigin = stripOrigin(rawPath ?? '');

    if (pathNoOrigin === 'page.php' && rawQuery) {
        const searchParams = new URLSearchParams(rawQuery);
        const pageUri = searchParams.get('i')?.trim();
        if (pageUri) {
            searchParams.delete('i');
            const rest = searchParams.toString();
            return rest ? `page/${pageUri}?${rest}` : `page/${pageUri}`;
        }
    }

    return trimmed;
}

/**
 * Extracts a relative UNA request URL from a `{ redirect }` response returned by
 * `system/get_page_content_by_request` (e.g. `sys_seo_uri_rewrites` rewriting
 * `timeline-view` to `pulse`). Returns `null` when absent or empty.
 */
export function extractRedirectRequestUrl(redirect: unknown): string | null {
    if (typeof redirect !== 'string') return null;
    const cleaned = stripOrigin(redirect);
    return cleaned ? normalizePageRequestUrl(cleaned) : null;
}

function iterBlockItems(content: unknown): Array<Record<string, unknown>> {
    if (!content) return [];
    if (Array.isArray(content)) {
        return content.filter((item): item is Record<string, unknown> => Boolean(item && typeof item === 'object'));
    }
    if (typeof content === 'object') {
        const obj = content as Record<string, unknown>;
        if (!obj.type && !obj.content_type) {
            return Object.keys(obj)
                .filter((key) => /^\d+$/.test(key))
                .sort((a, b) => Number(a) - Number(b))
                .map((key) => obj[key])
                .filter((item): item is Record<string, unknown> => Boolean(item && typeof item === 'object'));
        }
        return [obj];
    }
    return [];
}

function iterPageBlocks(pageData: { elements?: unknown } | null | undefined): Array<Record<string, unknown>> {
    const elements = pageData?.elements;
    if (!elements || typeof elements !== 'object') return [];
    const blocks: Array<Record<string, unknown>> = [];
    for (const cell of Object.values(elements as Record<string, unknown>)) {
        if (!cell || typeof cell !== 'object') continue;
        const entries = Array.isArray(cell) ? cell : Object.values(cell as Record<string, unknown>);
        for (const block of entries) {
            if (block && typeof block === 'object') {
                blocks.push(block as Record<string, unknown>);
            }
        }
    }
    return blocks;
}

/**
 * Whether a `FormModal` payload contains at least one block with renderable content.
 */
export function hasRenderableModalBlocks(pageData: { elements?: unknown } | null | undefined): boolean {
    return iterPageBlocks(pageData).some((block) => iterBlockItems(block.content).length > 0);
}

/**
 * Whether `pageData` is a `bx_timeline` modal that actually renders the custom `feed`
 * composer (which draws its own header and Close button). Other `bx_timeline` replies
 * (e.g. permission denial `msg`, errors, or empty responses) need the standard modal header.
 */
export function hasTimelineFeedForm(
    pageData: { module?: unknown; elements?: unknown } | null | undefined,
): boolean {
    if (pageData?.module !== 'bx_timeline') return false;
    return iterPageBlocks(pageData).some((block) =>
        iterBlockItems(block.content).some(
            (item) => (item.content_type || item.type) === 'form' && item.name === 'feed',
        ),
    );
}

/**
 * Extracts a human-readable error message from a failed modal page response, if any.
 */
export function getFormModalErrorMessage(
    pageData: { error?: unknown } | null | undefined,
): string | null {
    if (typeof pageData?.error === 'string' && pageData.error.trim()) {
        return pageData.error.trim();
    }
    return null;
}

/**
 * Follows up to `maxHops` `{ redirect }` responses from `fetchPage` so URI-rewritten
 * create-form pages (e.g. `timeline-view` -> `pulse`) resolve to their form blocks.
 */
export async function resolveFormModalPage(
    initialUrl: string,
    fetchPage: (url: string) => Promise<any>,
    maxHops = 2,
): Promise<{ response: any; resolvedUrl: string }> {
    let currentUrl = normalizePageRequestUrl(initialUrl);
    const visited = new Set<string>([currentUrl]);
    let response = await fetchPage(currentUrl);

    for (let hop = 0; hop < maxHops; hop++) {
        const nextUrl = extractRedirectRequestUrl(response?.data?.redirect);
        if (!nextUrl || visited.has(nextUrl)) break;
        visited.add(nextUrl);
        currentUrl = nextUrl;
        response = await fetchPage(currentUrl);
    }

    return { response, resolvedUrl: currentUrl };
}
