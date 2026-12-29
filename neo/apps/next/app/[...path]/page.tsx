import { TRACKING_PARAM } from '../../lib/tracking-param';
import { UNA_URL, UNA_API_KEY, appSetting } from 'app/config';
import { decodeTextNode, truncateWords } from 'app/lib/util/html-text';
import { unaAppPath } from 'app/lib/navigation/una-app-path';
import { guestDenialAccess, guestDenialTitle, type GuestAccess } from 'app/lib/page-recovery';
import { cache } from 'react'
import Root, { UnavailablePage } from 'app/root-client'
import { pageResponse, usesNotFound } from '../../lib/page-response'
import type { Metadata, Viewport } from 'next'
import { forbidden, notFound, redirect } from 'next/navigation'
import { headers } from "next/headers"
import { resolveLangCode } from '../../lib/resolve-lang'
import { cachedUnaPageJson, unaPageCacheKey } from '../../lib/una-page-cache'
import { resolveRequestTenant } from '../../lib/request-tenant'
import { hostPicksBackend, siteOriginFor } from '../../lib/site-origin'
import { faviconLinks, httpUrl, type UnaPageIcons } from '../../lib/favicon-links';
import type { Tenant } from '../../lib/tenant'
import { browseCanonical, guestCanonicalPath, isSiteNoindex, pageRobots } from '../../lib/search-indexing';

type SearchParams = Record<string, string | string[] | undefined>;

type PageProps = {
    params: Promise<{ path?: string[] }>;
    searchParams: Promise<SearchParams>;
};

/** Link preview hints; only newer UNA versions send them. */
type UnaPageMeta = {
    document_title?: string;
    canonical_path?: string;
    browse_canonical_query?: string;
    image_width?: number | string;
    image_height?: number | string;
    card?: string;
    og_type?: string;
    // The page's robots rule (Studio > Pages > page), such as `noindex`.
    robots?: string;
};

/** The fields of UNA's page payload read here; the rest goes to Root as it came. */
type UnaPage = {
    title?: string;
    // Read only after a typeof check.
    description?: unknown;
    image?: unknown;
    url?: string;
    uri?: string;
    page_status?: number | string;
    guest_access?: GuestAccess;
    user?: unknown;
    redirect?: string;
    meta?: UnaPageMeta;
    // The favicons uploaded in UNA's Designer; only newer UNA versions send them.
    icons?: UnaPageIcons;
};

/** UNA's api.php envelope, or the fallback getData builds when the request fails. */
type UnaPageResponse = {
    data?: UnaPage;
    code?: number;
};

const SITE_TITLE: string = appSetting('config', 'title');

const OG_TYPES = ['website', 'article', 'profile'] as const;
const TWITTER_CARDS = ['summary', 'summary_large_image'] as const;
// Older UNA versions send up to ~700 chars of stripped HTML as the description.
const DESCRIPTION_MAX = 200;

/** Whether UNA's value is one of the values this page passes on. */
function isOneOf<T extends string>(list: readonly T[], value: unknown): value is T {
    return (list as readonly unknown[]).includes(value);
}

async function loadPage(props: PageProps): Promise<UnaPageResponse> {
    const [params, searchParams] = await Promise.all([
        props.params,
        props.searchParams,
    ]);
    return getData((params.path ?? []).join('/'), JSON.stringify(searchParams));
}

/**
 * This request's UNA backend, resolved from the Host header as proxy.js does (lib/tenant.ts).
 * Not from request headers: a request the proxy's matcher skips keeps the ones the client sent.
 */
const requestTenant = cache(async (): Promise<Tenant | null> => {
    if (!hostPicksBackend()) return null;
    return resolveRequestTenant((await headers()).get('host'));
});

/** The UNA this request's page JSON comes from: the tenant's or the configured one. */
async function unaBaseUrl(): Promise<string> {
    return (await requestTenant())?.unaUrl ?? UNA_URL;
}

/** Origin of the public page URL (lib/site-origin.ts). */
async function siteOrigin(): Promise<string> {
    return siteOriginFor((await headers()).get('host'));
}

/** `/` for home, else `/<path>`, with the query; tracking parameters dropped when asked. */
function pagePath(path: string[] = [], searchParams: SearchParams | undefined, dropTracking: boolean): string {
    const isHome = path.length === 0 || (path.length === 1 && ['home', 'index'].includes(path[0] ?? ''));
    const pathname = isHome ? '/' : '/' + path.map(encodeURIComponent).join('/');
    const query = new URLSearchParams();
    for (const [key, value] of Object.entries(searchParams || {})) {
        if (dropTracking && TRACKING_PARAM.test(key)) continue;
        for (const item of Array.isArray(value) ? value : [value]) query.append(key, item ?? '');
    }
    const search = query.toString();
    return pathname + (search ? '?' + search : '');
}

/**
 * Follow UNA's `redirect` on the server, so crawlers (no JS) reach the real page too. UNA answers
 * a non-canonical URL (mixed case, trailing slash, renamed page URI) or a page that stands for the
 * viewer's own (a profile without an id) with its own URL; `unaAppPath` turns it into the NEO path.
 */
async function followUnaRedirect(props: PageProps, page: UnaPage | undefined): Promise<void> {
    if (!page?.redirect) return;
    const [params, searchParams] = await Promise.all([props.params, props.searchParams]);
    const target = unaAppPath(page.redirect, await unaBaseUrl());
    if (target && target !== pagePath(params.path, searchParams, false)) {
        redirect(target);
    }
}

/** UNA's description as plain text, or '' when it sends none. */
function previewDescription(raw: unknown): string {
    return typeof raw === 'string' && raw.trim()
        ? truncateWords(decodeTextNode(raw), DESCRIPTION_MAX)
        : '';
}

// Primitive arguments let metadata and page rendering share this request's fetch.
const getData = cache(async (path: string, searchParamsKey: string): Promise<UnaPageResponse> => {
    const search_params: SearchParams = JSON.parse(searchParamsKey);

    // Early check for static files — before any logs or UNA requests
    const staticFileExtensions = ['.map', '.js', '.css', '.json', '.png', '.jpg', '.svg', '.ico', '.woff', '.woff2', '.ttf'];
    const isStaticFile = staticFileExtensions.some(ext => path.endsWith(ext));
    
    if (isStaticFile || path.startsWith('_next/') || path.startsWith('static/')) {
        // Return 404 without logging or UNA requests
        return { data: { title: SITE_TITLE, description: SITE_TITLE }, code: 404 };
    }
    
    const hdrs = await headers();
    // The viewer's Cookie header exactly as the browser sent it — forwarded to UNA.
    const cookieString = hdrs.get('cookie') || '';
    const tenant = await requestTenant();
    const tenantUnaUrl = tenant?.unaUrl ?? null;
    const tenantUnaKey = tenant?.unaApiKey ?? null;

    const fetchHeaders = {
        cookie: cookieString,
        authorization: 'Bearer ' + (tenantUnaKey ?? UNA_API_KEY),
        // The page is rendered for a NEO web viewer: UNA records site actions with this platform.
        'x-neo-platform': 'web',
        // UNA decides guest status from the session. Request rows only for server-rendered pages.
        'x-neo-guest-list': '1',
        'x-neo-member-list': '1',
        'x-neo-guest-paging': 'reputation_actions',
    };

    let l = tenantUnaUrl ?? UNA_URL;
    l += '/api.php' + '?r=system/get_page_by_request/TemplServicePages&params[]=' + path;
    const langCode = resolveLangCode(cookieString, hdrs.get('accept-language') || '');
    if (langCode) {
        l += '&lang=' + encodeURIComponent(langCode);
    }
    const searchParams: SearchParams = { ...search_params };

    delete searchParams.cookieString; // legacy: old proxy put cookies in the URL
    delete searchParams.path;
    delete searchParams._rsc;
    let sBlocks: string | string[] = '';
    if (searchParams.blocks) {
        sBlocks = searchParams.blocks;
    }
    delete searchParams.blocks;

    if (sBlocks != '' && Object.keys(searchParams).length == 0) {
        l = l + '&params[]=' + sBlocks;
    }

    if (Object.keys(searchParams).length > 0) {
        // A search can contain URL delimiters or literal plus signs. UNA expects one JSON parameter.
        const params = JSON.stringify(searchParams);
        l = l + '&params[]=' + sBlocks + '&params[]=' + (path === 'search-keyword' ? encodeURIComponent(params) : params);
    }

    const loadUnaPage = async (): Promise<UnaPageResponse> => {
        let res: Response;
        try {
            res = await fetch(l, {
                headers: fetchHeaders,
                cache: 'no-store',
            })
        } catch (error) {
            console.error('Server fetch failed (network/connection):', error);
            return { data: { title: SITE_TITLE, description: SITE_TITLE }, code: 503 };
        }

       /* if (!res.ok) {
            const body = await res.text().catch(() => '');
            console.error('Server fetch failed (http):', res.status, body);
            return { data: { title: SITE_TITLE, description: SITE_TITLE }, code: res.status };
        }*/

        // Read the body once: a clone kept for the error branch buffered every page twice.
        let text = '';
        try {
            text = await res.text();
            return pageResponse<UnaPage>(JSON.parse(text), res.status);
        } catch (error) {
            const fatal = text.match(/Fatal error[^<]*/i)?.[0]
                || text.match(/Uncaught [\w\\]+:[^\n<]+/)?.[0]
                || text.slice(0, 200);
            console.error('UNA page JSON parse failed:', fatal);
            return {
                data: { title: SITE_TITLE, description: SITE_TITLE, page_status: 503 },
                code: 500,
            };
        }
    };

    return cachedUnaPageJson({
        path,
        key: unaPageCacheKey({
            url: l,
            tenant: tenantUnaUrl ?? '',
            cookieString: cookieString || '',
        }),
        load: loadUnaPage,
    });
});


export const viewport: Viewport = {
    width: 'device-width',
    initialScale: 1,
    //maximumScale: 1, // Prevent iOS auto-zoom on input focus
    viewportFit: 'cover',
    // The page's background (--background: neutral-100, neutral-950 in dark), as UNA's theme-color (Artificer).
    themeColor: [
        { media: '(prefers-color-scheme: light)', color: '#f4f4f5' },
        { media: '(prefers-color-scheme: dark)', color: '#0a0a0c' },
    ],
}


export async function generateMetadata(props: PageProps): Promise<Metadata> {
    const data = await loadPage(props);
    const page: UnaPage = data?.data || {};
    await followUnaRedirect(props, page);

    const [params, searchParams] = await Promise.all([props.params, props.searchParams]);
    const origin = await siteOrigin();
    const url = pagePath(params.path, searchParams, true);
    // A page the viewer can't open, a missing page or a failed request shows nothing of
    // the entry: older UNA versions still send its title and text there.
    const isOpen = !page.page_status && !((data?.code ?? 0) >= 400) && !page.redirect;
    // Only a page UNA reports as missing or closed (404, 403) is kept out of search. A failed
    // request is temporary: UNA down, or a reply that isn't JSON (getData's page_status 503).
    const automaticNoindex = (!page.user && usesNotFound(data, params.path?.join('/') ?? '')) || !!guestDenialAccess(page);
    const isNoIndex = [403, 404].includes(Number(page.page_status)) || data?.code === 404 || data?.code === 403;
    // The page's own rule from UNA and the site's switch (NEO_NOINDEX), for a page that is open.
    const robots = pageRobots(isOpen ? page.meta?.robots : undefined, isSiteNoindex(process.env, (await headers()).get('host')));
    // UNA sends titles HTML-escaped; Next escapes metadata again, so the tab would read `&amp;`.
    const name = isOpen ? decodeTextNode(page.title || SITE_TITLE)
        : decodeTextNode(guestDenialTitle(page, SITE_TITLE) ?? SITE_TITLE);
    const description = isOpen ? previewDescription(page.description) : '';
    const image = isOpen && typeof page.image === 'string' ? page.image : '';
    // `meta` comes from newer UNA versions only.
    const meta: UnaPageMeta = (isOpen && page.meta) || {};
    const canonical = guestCanonicalPath(meta.canonical_path, page.user)
        ?? browseCanonical(url, meta.browse_canonical_query, page.user);
    const imageWidth = Number(meta.image_width) > 0 ? Number(meta.image_width) : undefined;
    const imageHeight = Number(meta.image_height) > 0 ? Number(meta.image_height) : undefined;
    const card = image
        ? (isOneOf(TWITTER_CARDS, meta.card) ? meta.card : 'summary_large_image')
        : 'summary';
    const isClientProject = UNA_URL != 'https://api.neo.so';
    const iconPng = isClientProject ? '/static/logo192.png' : '/logo192.png';

    const appleAppId = appSetting('smart_app_banner', 'apple_app_id');
    const appleAppArgument = appSetting('smart_app_banner', 'apple_app_argument');
    const other: Record<string, string> = {
        'mobile-web-app-capable': 'yes',
    };
    if (appleAppId) {
        other['apple-itunes-app'] = appleAppArgument
            ? `app-id=${appleAppId}, app-argument=${appleAppArgument}`
            : `app-id=${appleAppId}`;
    }

    return {
        ...(origin && { metadataBase: new URL(origin) }),
        title: meta.document_title ? decodeTextNode(meta.document_title) : name,
        ...(description && { description }),
        ...(!automaticNoindex && (isNoIndex ? { robots: { index: false } } : robots && { robots })),
        alternates: { canonical },
        manifest: isClientProject ? '/static/manifest.json' : '/manifest.json',
        icons: {
            // Designer's favicons (light and dark) when UNA has them, else the build's (lib/favicon-links.ts).
            icon: faviconLinks(page.icons, isClientProject ? '/static/' : '/', iconPng),
            // Designer's home screen icon when UNA has one, else the build's (UNA's mark, 180px).
            apple: httpUrl(page.icons?.apple) || (isClientProject ? '/static/apple-touch-icon.png' : '/apple-touch-icon.png'),
        },
        other,
        openGraph: {
            title: name,
            ...(description && { description }),
            url,
            siteName: SITE_TITLE,
            type: isOneOf(OG_TYPES, meta.og_type) ? meta.og_type : 'website',
            ...(image && {
                images: [
                    {
                        url: image,
                        ...(imageWidth && imageHeight && { width: imageWidth, height: imageHeight }),
                        alt: name,
                    },
                ],
            }),
        },
        // Next fills twitter:title, description and image from openGraph.
        twitter: { card },
    }
}

export default async function Page(props: PageProps) {
    const params = await props.params;
    const path = params?.path?.join('/') || '';
    const isHomePage = path === '' || path === 'home' || path === 'index';
    
    const data = await loadPage(props);
    await followUnaRedirect(props, data?.data);

    if (usesNotFound(data, path)) {
        notFound();
    }
    
    // Handle API errors gracefully - especially for home/splash page
    // UNA may return errors for guest users when certain blocks (e.g., messenger) 
    // try to access user context. The frontend should still render the splash page.
    const hasApiError = (data?.code ?? 0) >= 500 || Number(data?.data?.page_status) === 503;
    
    if (hasApiError && isHomePage) {
        console.warn('UNA API error on home page - rendering with fallback data for splash screen');
        // Provide minimal fallback data so splash page can render
        const fallbackData = {
            title: SITE_TITLE,
            description: SITE_TITLE,
            uri: '/',
            url: '/',
            page_name: 'home',
            page_type: 'home',
            logged: 0,
            // Empty blocks - splash will render static content
            blocks: {}
        };
        
        return <Root path={'home'} data={fallbackData} uri={'/'} url={'/'} code={200} />;
    }
    
    if (hasApiError) return <UnavailablePage />;
    if (!data?.data && data?.code === 403) {
        return <Root path={path} data={{ page_status: 403 }} code={403} />;
    }
    if (!data?.data) return <UnavailablePage />;

    if (guestDenialAccess(data.data)) {
        forbidden()
    }

    return <Root path={path} data={data?.data} uri={data?.data?.uri} url={data?.data?.url} code={data?.code} />;
}
