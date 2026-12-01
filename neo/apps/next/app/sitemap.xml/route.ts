import { UNA_URL, MULTITENANT, joinUnaUrl } from 'app/config';
import { unaAppPath } from 'app/lib/navigation/una-app-path';
import { resolveRequestTenant } from '../../lib/request-tenant';
import { createSharedCache } from '../../lib/shared-cache';
import { hostPicksBackend, siteOriginFor } from '../../lib/site-origin';
import { neoSitemap } from '../../lib/una-sitemap';

/**
 * `/sitemap.xml`: UNA's sitemap (`BxDolSitemap`, one `urlset`) with its links on NEO's origin.
 * The proxy's matcher skips this path, so the route resolves the tenant itself.
 */

const TTL_SECONDS = 300;
const FETCH_TIMEOUT_MS = 10_000;

// One sitemap per UNA and NEO origin; `null` when UNA has none. A failed request isn't kept.
// Once five minutes old it is refreshed in the background, and given out at most ten minutes old.
const sitemaps = createSharedCache<string | null>({
    ttlMs: TTL_SECONDS * 1000,
    staleMs: TTL_SECONDS * 1000,
    waitMs: FETCH_TIMEOUT_MS + 2000,
    maxEntries: 50,
});

async function loadSitemap(unaBase: string, origin: string): Promise<string | null> {
    // Guests' links only: no cookies, and no API key (UNA reads it on api.php alone).
    const res = await fetch(joinUnaUrl('sitemap.xml', unaBase), {
        cache: 'no-store',
        headers: { accept: 'application/xml' },
        signal: AbortSignal.timeout(FETCH_TIMEOUT_MS),
    });
    if (res.status === 404 || res.status === 410) return null;
    if (!res.ok) throw new Error(`UNA sitemap: HTTP ${res.status}`);
    return neoSitemap(await res.text(), unaBase, origin, unaAppPath);
}

function reply(body: string | null, status: number, maxAge: number): Response {
    return new Response(body, {
        status,
        headers: {
            'Content-Type': status === 200 ? 'application/xml; charset=utf-8' : 'text/plain; charset=utf-8',
            'Cache-Control': maxAge > 0 ? `public, max-age=${maxAge}` : 'no-store',
        },
    });
}

export async function GET(request: Request): Promise<Response> {
    const host = request.headers.get('host');
    const tenant = hostPicksBackend() ? await resolveRequestTenant(host) : null;
    if (MULTITENANT && !tenant) return reply('Not found', 404, 0);

    const origin = siteOriginFor(host);
    if (!origin) return reply('Not found', 404, 0);

    const unaBase: string = tenant?.unaUrl ?? UNA_URL;
    const xml = await sitemaps.get(`${unaBase} ${origin}`, () => loadSitemap(unaBase, origin));
    if (xml === undefined) return reply('UNA did not answer', 503, 0);
    if (xml === null) return reply('Not found', 404, 60);
    return reply(xml, 200, TTL_SECONDS);
}
