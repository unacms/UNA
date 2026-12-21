import { NextResponse } from 'next/server'
import { APP_URL, UNA_URL, UNA_API_KEY, MULTITENANT, joinUnaUrl } from 'app/config';
import { dropForeignClientHeaders, resolveEdge } from './lib/client-headers';
import { resolveRequestTenant } from './lib/request-tenant';
import {
    SESSION_TOUCH_PATH, SESSION_TOUCH_TIMEOUT_MS,
    applySetCookies, hasStaleSessionMark, needsSessionTouch, sessionMarkAge, sessionMarkCookie,
} from './lib/session-touch';
import { dropTenantHeaders } from './lib/tenant';
import { legacySearchTarget } from './lib/legacy-search';
import { sendsUnaApiKey } from './lib/una-api-key';
import { clearUnaPageCache, isUnaAuthRequest } from './lib/una-page-cache';

export const config = {
    // Skip public files: exact names, or folders ending in `/`. A prefix such as
    // `manifest.json` would skip any path that starts with it, page routes included.
    // Skip /.well-known/* so Digital Asset Links / AASA hit App Router routes
    // directly (no 404, no UNA rewrite).
    // Skip Next's own assets. A matched proxy marks the response dynamic, so
    // self-hosted `next start` drops `Cache-Control: public, max-age=31536000, immutable`
    // on hashed chunks. `_next/image` is the optimizer; `_next/webpack-hmr` is dev HMR.
    matcher: ["/((?!(?:sw\\.js|logo192\\.png|loader\\.svg|favicon\\.ico|favicon\\.svg|manifest\\.json|robots\\.txt|llms\\.txt|sitemap\\.xml)$|(?:_next/image|_next/webpack-hmr)(?:/|$)|(?:_next/static|static|lucide|_vercel|\\.well-known)/).*)"],
    //runtime: 'experimental-edge',
};

// The CDN or proxy in front of NEO, whose address and location headers UNA may read.
const EDGE = resolveEdge(process.env);

// Link-preview crawlers of messengers and social sites (not search engines: they get the full page).
const PREVIEW_BOT_RE = /facebookexternalhit|facebot|meta-externalagent|twitterbot|slackbot|telegrambot|whatsapp|linkedinbot|discordbot|skypeuripreview|vkshare|pinterest\/0\.|pinterestbot|redditbot|embedly|iframely/i;

/** A preview crawler asking for a page (not an API call, not a file such as robots.txt or an image). */
function isPreviewBotPage(request) {
    const pathname = request.nextUrl.pathname;
    return PREVIEW_BOT_RE.test(request.headers.get('user-agent') || '')
        && !pathname.startsWith('/api/')
        && !/\.[a-z0-9]+$/i.test(pathname);
}

/**
 * Request headers for a Next route (page, icon and image APIs): the client's, without any
 * `x-tenant-*`. The tenant isn't passed on in headers; the page resolves it from the Host
 * header itself (lib/tenant.ts).
 */
function routeRequestHeaders(request) {
    return dropTenantHeaders(new Headers(request.headers));
}

// The app's own host (APP_URL), lower-cased with its port; empty when APP_URL is unset.
const APP_HOST = (() => {
    try {
        return new URL(APP_URL).host.toLowerCase();
    } catch {
        return '';
    }
})();

/**
 * `www.<APP_HOST>` gets a permanent redirect to the same path on APP_URL, so the site has
 * one address (unacms.app serves both hosts). Null for every other host, and when APP_URL
 * is itself a www host.
 */
function wwwRedirect(request) {
    if (!APP_HOST || APP_HOST.startsWith('www.')) return null;
    const host = String(request.headers.get('host') || '').toLowerCase();
    if (host !== `www.${APP_HOST}`) return null;
    return NextResponse.redirect(new URL(request.nextUrl.pathname + request.nextUrl.search, APP_URL), 308);
}

function cookieHeaderFromRequest(request) {
    let cookieString = '';
    request.cookies.getAll().forEach((item) => {
        cookieString += item.name + '=' + encodeURIComponent(item.value) + '; ';
    });
    return cookieString;
}

/**
 * Asks UNA to repeat the session cookie before a page (see lib/session-touch). Returns the
 * `Set-Cookie` lines UNA sent and whether it answered.
 */
async function touchUnaSession(request, tenant) {
    try {
        const res = await fetch(joinUnaUrl(SESSION_TOUCH_PATH, tenant ? tenant.unaUrl : UNA_URL), {
            headers: {
                authorization: `Bearer ${tenant ? tenant.unaApiKey : UNA_API_KEY}`,
                cookie: request.headers.get('cookie') || '',
            },
            cache: 'no-store',
            redirect: 'manual',
            signal: AbortSignal.timeout(SESSION_TOUCH_TIMEOUT_MS),
        });
        res.body?.cancel().catch(() => {});
        const setCookies = res.headers.getSetCookie();
        // An error page without cookies (502 from a proxy) is a failed touch, retried sooner.
        return { ok: res.ok || setCookies.length > 0, setCookies };
    } catch {
        return { ok: false, setCookies: [] };
    }
}

/**
 * Page request headers and the response cookies for the session touch: UNA's `Set-Cookie`
 * goes to the browser and into the forwarded `Cookie` header, so the page sees it too.
 */
async function withSessionTouch(request, tenant, headers) {
    const secure = (request.headers.get('x-forwarded-proto') || request.nextUrl.protocol).startsWith('https');
    if (!needsSessionTouch(request.cookies)) {
        return { headers, setCookies: hasStaleSessionMark(request.cookies) ? [sessionMarkCookie(0, secure)] : [] };
    }

    const { ok, setCookies } = await touchUnaSession(request, tenant);
    if (setCookies.length) {
        headers.set('cookie', applySetCookies(headers.get('cookie') || '', setCookies));
    }
    const mark = sessionMarkCookie(sessionMarkAge(ok, setCookies), secure);
    return { headers, setCookies: [...setCookies, mark] };
}

function sysAiChatPath(pathname) {
    const match = String(pathname || '').match(/^\/sys-ai-chat\/([^/]+)\/?$/);
    if (!match?.[1]) return null;
    return `/sys-ai-chat/${match[1]}`;
}

/** Same-origin proxy to UNA (PHP APIs and sys-ai-chat SSE), forwarding session cookies. */
function rewriteToUna(request, tenant, unaPath) {
    let unaUrl = UNA_URL;
    let unaApiKey = UNA_API_KEY;
    if (MULTITENANT && tenant == null) {
        return new NextResponse('Tenant not found', { status: 404 });
    }
    if (tenant) {
        unaUrl = tenant.unaUrl;
        unaApiKey = tenant.unaApiKey;
    }

    // UNA trusts the visitor's address and location headers on requests with the API key:
    // pass only those the edge set, not ones the browser added.
    const tmpHeaders = dropTenantHeaders(dropForeignClientHeaders(new Headers(request.headers), EDGE));
    // The key is the server's credential and UNA reads it on api.php only: no other PHP path
    // a visitor asks for gets it. The browser's own Authorization never reaches UNA either.
    if (sendsUnaApiKey(unaPath)) {
        tmpHeaders.set('authorization', `Bearer ${unaApiKey}`);
    } else {
        tmpHeaders.delete('authorization');
    }
    tmpHeaders.set('cookie', cookieHeaderFromRequest(request));

    const unaTarget = joinUnaUrl(unaPath, unaUrl) + new URL(request.url).search;
    return NextResponse.rewrite(unaTarget, {
        request: {
            headers: tmpHeaders,
        },
    });
}

export async function proxy(request) {    
    // Main middleware entry: decide how to rewrite incoming requests.
    const pathname = request.nextUrl.pathname;

    const redirect = wwwRedirect(request);
    if (redirect) return redirect;

    const searchTarget = legacySearchTarget(request);
    if (searchTarget) {
        // The same URL can serve a background request. Never cache the navigation response for it.
        return NextResponse.redirect(searchTarget, { status: 308, headers: { 'Cache-Control': 'no-store' } });
    }

    // Early return for static files and source maps - return 404 immediately without rendering
    const staticExtensions = ['.map'];
    const isSourceMap = staticExtensions.some(ext => pathname.endsWith(ext));
    const isWellKnown = pathname.startsWith('/.well-known/');
    // Android App Links + iOS Universal Links verification files must be publicly
    // reachable (no redirects, application/json). Do not 404 these paths.
    const isDigitalAssetLinks =
        pathname === '/.well-known/assetlinks.json' ||
        pathname === '/.well-known/apple-app-site-association' ||
        pathname === '/apple-app-site-association';

    if (isDigitalAssetLinks) {
        const res = NextResponse.next({ request: { headers: routeRequestHeaders(request) } });
        res.headers.set('Content-Type', 'application/json');
        return res;
    }

    if (isSourceMap || isWellKnown) {
        // Return 404 directly without any processing or rendering
        return new NextResponse(null, { status: 404 });
    }

    // serve images proxy as it is
    if (pathname.includes('/api/image')) {
        return NextResponse.next({ request: { headers: routeRequestHeaders(request) } });
    }

    const tenant = await resolveRequestTenant(request.headers.get("host"));

    // Pretty URL for UNA Agents chat (GET hydrate JSON + POST AG-UI SSE).
    // Not a .php path, so it would otherwise hit the Next catch-all page.
    const aiChatPath = sysAiChatPath(pathname);
    if (aiChatPath) {
        return rewriteToUna(request, tenant, aiChatPath);
    }

    // If the request is NOT targeting a PHP endpoint, handle it as a regular
    // page or an internal asset (icons) served by this Next.js app.
    if (!request.nextUrl.pathname.includes('.php')) {

        if (tenant == null && MULTITENANT && !request.nextUrl.pathname.includes('static')) {
            // rewrite to specific page where new tenant can be created
            // return NextResponse.rewrite(new URL(`/new-tenant`, request.url));
            return NextResponse.redirect(new URL('http://localhost:4000'), 307); // temporary redirect
        }        

        // Link-preview crawlers get a small cached meta-only page (/api/og): the full render is
        // too slow on a cold page and they give up. Route handlers see the original URL after a
        // rewrite, so the page path goes in a request header.
        if (isPreviewBotPage(request)) {
            const ogHeaders = routeRequestHeaders(request);
            ogHeaders.set('x-og-path', request.nextUrl.pathname + request.nextUrl.search);
            return NextResponse.rewrite(new URL('/api/og', request.url), { request: { headers: ogHeaders } });
        }

        // A normal page. The page reads the viewer's cookies from its own request
        // (`headers()`), so they are never copied into the URL.
        if (!request.nextUrl.pathname.includes('.icon')) {
            const { headers, setCookies } = await withSessionTouch(request, tenant, routeRequestHeaders(request));
            // Only root `/` rewrites to `/home`; rewriting every page URL causes Next.js
            // to tag RSC requests (`?_rsc=...`) with a spurious middleware query rewrite.
            const response = request.nextUrl.pathname === '/'
                ? NextResponse.rewrite(new URL('/home' + request.nextUrl.search, request.nextUrl.origin), {
                    request: { headers },
                })
                : NextResponse.next({
                    request: { headers },
                });
            for (const cookie of setCookies) response.headers.append('set-cookie', cookie);
            if (request.cookies.getAll().length === 0) {
                // Guests see the same page: let the CDN cache it.
                response.headers.set('Cache-Control', 'public, s-maxage=1')
                response.headers.set('CDN-Cache-Control', 'public, s-maxage=60')
                response.headers.set('Vercel-CDN-Cache-Control', 'public, s-maxage=3600')
            }
            return response
        }
        else{
            // Path contains `.icon` — rewrite to internal `/api/icon` route,
            // preserving the original query string.
            const url = new URL(request.url);
            const iconApiUrl = new URL('/api/icon', request.url);
            iconApiUrl.search = url.search;
            return NextResponse.rewrite(iconApiUrl, {
                request: { headers: routeRequestHeaders(request) },
            });
        }
    }
    else {
        const url = new URL(request.url);

        // Join without creating `//api.php` — UNA nginx 308s double-slash URLs,
        // and that relative Location breaks browser fetch through the proxy.
        // Use joinUnaUrl so tenant unaUrl and default UNA_URL share the same rules.
        const unaPath = request.nextUrl.pathname.replace('/api/', '/');

        // Stripe Embedded Checkout return_url: browser lands on this API URL and
        // would otherwise see raw JSON. Serve a tiny HTML bridge that re-fetches
        // the same URL as XHR (rewrite below) and redirects to data.url.
        const apiMethod = url.searchParams.get('r') || '';
        // Sign-in and sign-out: no page kept from before may be served after.
        if (isUnaAuthRequest(request.method, apiMethod)) clearUnaPageCache();
        const isCheckoutReturn =
            apiMethod.includes('initialize_checkout_api') &&
            url.searchParams.has('session_id');
        const fetchMode = request.headers.get('sec-fetch-mode') || '';
        const isXhr =
            request.headers.get('x-neo-checkout-return') === '1' ||
            fetchMode === 'cors' ||
            fetchMode === 'same-origin';

        if (isCheckoutReturn && !isXhr) {
            const html = `<!DOCTYPE html><html><head><meta charset="utf-8"><title>Redirecting…</title></head><body>
<script>
(async function () {
  try {
    var res = await fetch(location.pathname + location.search, {
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'X-Neo-Checkout-Return': '1'
      },
      cache: 'no-store'
    });
    var payload = await res.json();
    var next = payload && payload.data && payload.data.url;
    if (typeof next === 'string' && next.length) {
      location.replace(next);
      return;
    }
    document.body.textContent = JSON.stringify(payload);
  } catch (e) {
    document.body.textContent = String(e && e.message ? e.message : e);
  }
})();
</script>
<noscript>JavaScript is required to complete checkout.</noscript>
</body></html>`;
            return new NextResponse(html, {
                status: 200,
                headers: {
                    'content-type': 'text/html; charset=utf-8',
                    'cache-control': 'no-store',
                },
            });
        }

        // Rewrite the request to the UNA backend URL, replacing a local
        // `/api/` prefix with the UNA path and forwarding the modified headers.
        return rewriteToUna(request, tenant, unaPath);
    }
}
