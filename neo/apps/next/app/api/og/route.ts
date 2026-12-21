import sharp from 'sharp';
import { UNA_URL, UNA_API_KEY, MULTITENANT, appSetting } from 'app/config';
import { decodeTextNode, truncateWords } from 'app/lib/util/html-text';
import { resolveRequestTenant } from '../../../lib/request-tenant';
import { createSharedCache } from '../../../lib/shared-cache';
import { hostPicksBackend, siteOriginFor } from '../../../lib/site-origin';
import { resolveLangCode } from '../../../lib/resolve-lang';

/**
 * `/api/og`: a small link-preview page for messenger crawlers (Facebook, Telegram, Slack,
 * WhatsApp, ...). proxy.js rewrites their page requests here, with the page path and query
 * in `x-og-path`. A full page render can be too slow on a cold page and the crawler gives up;
 * this asks UNA for the page without its blocks and returns only the <head> meta.
 *
 * Guest view only: no cookies go to UNA, so a closed page shows nothing of its content.
 */

export const dynamic = 'force-dynamic';

type ImageSize = { width: number; height: number };
type OgMeta = { status: number; title?: string; description?: string; image?: string; imageSize?: ImageSize | null };

const SITE_TITLE: string = String(appSetting('config', 'title') || '');
const ICON_PNG = UNA_URL != 'https://api.neo.so' ? '/static/logo192.png' : '/logo192.png';
const APPLE_ICON = UNA_URL != 'https://api.neo.so' ? '/static/apple-touch-icon.png' : '/apple-touch-icon.png';
const DESCRIPTION_MAX = 200;
const FETCH_TIMEOUT_MS = 8000;
const IMAGE_TIMEOUT_MS = 2500;
// A block filter that matches no block: UNA skips rendering them (the slow part).
const NO_BLOCKS = 'none';

// Fresh for 10 minutes, then given out up to 24 hours while one refresh runs in the background.
const metas = createSharedCache<OgMeta>({
    ttlMs: 10 * 60 * 1000,
    staleMs: 24 * 60 * 60 * 1000,
    waitMs: FETCH_TIMEOUT_MS + IMAGE_TIMEOUT_MS + 1000,
    maxEntries: 2000,
});

const escapeHtml = (s: unknown = ''): string => String(s)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;');

/** `x-og-path` as UNA's page request (path without the leading slash) and its query. */
function parseOgPath(value: string | null): { path: string; search: Record<string, string> } {
    const raw = String(value || '').replace(/^\/+/, '');
    const [pathPart, query = ''] = raw.split('?');
    const path = !pathPart || pathPart === 'index' ? 'home' : pathPart;
    const search: Record<string, string> = {};
    for (const [key, item] of new URLSearchParams(query)) search[key] = item;
    return { path, search };
}

async function imageSize(url: string): Promise<ImageSize | null> {
    try {
        const res = await fetch(url, { signal: AbortSignal.timeout(IMAGE_TIMEOUT_MS) });
        if (!res.ok) return null;
        const meta = await sharp(Buffer.from(await res.arrayBuffer())).metadata();
        return meta.width && meta.height ? { width: meta.width, height: meta.height } : null;
    } catch {
        return null;
    }
}

/** The path as one query value: its own `&`, `=` or `+` must not add keys to the UNA call. */
function decodePathSafe(path: string): string {
    try {
        return decodeURIComponent(path);
    } catch {
        return path;
    }
}

async function loadMeta(unaBase: string, unaKey: string, path: string, search: Record<string, string>, langCode: string): Promise<OgMeta> {
    let url = unaBase + '/api.php?r=system/get_page_by_request/TemplServicePages'
        + '&params[]=' + encodeURIComponent(decodePathSafe(path)) + '&params[]=' + NO_BLOCKS;
    if (Object.keys(search).length > 0) url += '&params[]=' + encodeURIComponent(JSON.stringify(search));
    if (langCode) url += '&lang=' + encodeURIComponent(langCode);
    const res = await fetch(url, {
        headers: { authorization: 'Bearer ' + unaKey, 'x-neo-platform': 'web' },
        cache: 'no-store',
        signal: AbortSignal.timeout(FETCH_TIMEOUT_MS),
    });
    if (res.status >= 500) throw new Error('UNA page: HTTP ' + res.status);
    const json = await res.json();
    const page = json?.data || {};
    // A missing or closed page, or a redirect: nothing of the entry, as the page's own metadata.
    const status = Number(page.page_status) || (json?.code >= 400 ? Number(json.code) : 0);
    if (status || page.redirect) return { status: status === 404 ? 404 : 200 };
    const image = typeof page.image === 'string' ? page.image : '';
    const meta = page.meta || {};
    const knownSize = Number(meta.image_width) > 0 && Number(meta.image_height) > 0
        ? { width: Number(meta.image_width), height: Number(meta.image_height) }
        : null;
    return {
        status: 200,
        title: decodeTextNode(page.title || SITE_TITLE),
        // Previews without a description look broken (Slack, Telegram): the site's title stands in.
        description: typeof page.description === 'string' && page.description.trim()
            ? truncateWords(decodeTextNode(page.description), DESCRIPTION_MAX)
            : SITE_TITLE,
        image,
        imageSize: knownSize || (image ? await imageSize(image) : null),
    };
}

function renderHtml({ title = SITE_TITLE, description = SITE_TITLE, image = '', imageSize = null }: OgMeta, pageUrl: string): string {
    const t = escapeHtml(title);
    const d = escapeHtml(description);
    const tags = [
        `<title>${t}</title>`,
        d && `<meta name="description" content="${d}"/>`,
        `<link rel="canonical" href="${escapeHtml(pageUrl)}"/>`,
        `<link rel="icon" type="image/png" sizes="192x192" href="${ICON_PNG}"/>`,
        `<link rel="apple-touch-icon" href="${APPLE_ICON}"/>`,
        `<meta property="og:type" content="website"/>`,
        `<meta property="og:url" content="${escapeHtml(pageUrl)}"/>`,
        `<meta property="og:site_name" content="${escapeHtml(SITE_TITLE)}"/>`,
        `<meta property="og:title" content="${t}"/>`,
        d && `<meta property="og:description" content="${d}"/>`,
        `<meta name="twitter:card" content="${image ? 'summary_large_image' : 'summary'}"/>`,
        `<meta name="twitter:title" content="${t}"/>`,
        d && `<meta name="twitter:description" content="${d}"/>`,
    ];
    if (image) {
        tags.push(
            `<meta property="og:image" content="${escapeHtml(image)}"/>`,
            `<meta property="og:image:alt" content="${t}"/>`,
            `<meta name="twitter:image" content="${escapeHtml(image)}"/>`,
        );
        if (imageSize) {
            tags.push(
                `<meta property="og:image:width" content="${imageSize.width}"/>`,
                `<meta property="og:image:height" content="${imageSize.height}"/>`,
            );
        }
    }
    const paragraph = d ? '<p>' + d + '</p>' : '';
    return `<!DOCTYPE html><html><head><meta charset="utf-8"/>${tags.filter(Boolean).join('')}</head><body><h1>${t}</h1>${paragraph}</body></html>`;
}

export async function GET(request: Request) {
    const host = request.headers.get('host');
    // The backend comes from the Host header, as for the page itself (lib/tenant.ts).
    const tenant = hostPicksBackend() ? await resolveRequestTenant(host) : null;
    const origin = siteOriginFor(host);
    if ((MULTITENANT && !tenant) || !origin) return new Response('Not found', { status: 404 });

    const unaBase: string = tenant?.unaUrl ?? UNA_URL;
    const unaKey: string = tenant?.unaApiKey ?? UNA_API_KEY;
    const { path, search } = parseOgPath(request.headers.get('x-og-path'));
    const langCode = resolveLangCode('', request.headers.get('accept-language') || '');
    const query = new URLSearchParams(search).toString();
    const pageUrl = origin + '/' + (path === 'home' ? '' : path) + (query ? '?' + query : '');

    const key = [unaBase, path, query, langCode].join(' ');
    const meta: OgMeta = (await metas.get(key, () => loadMeta(unaBase, unaKey, path, search, langCode)))
        || { status: 200 };

    return new Response(renderHtml(meta, pageUrl), {
        status: meta.status,
        headers: {
            'content-type': 'text/html; charset=utf-8',
            'cache-control': 'public, max-age=600, s-maxage=600, stale-while-revalidate=86400',
        },
    });
}
