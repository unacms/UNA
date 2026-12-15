import { GET as publicSitemap } from '../app/sitemap.xml/route';
import { resourceManifest, siteGuide } from './agent-discovery';
import { isSiteNoindex } from './search-indexing';
import { siteOriginFor } from './site-origin';

/** Reuse the guest sitemap's tenant validation and cache. Only advertise a working resource. */
export async function discoveryResponse(request: Request, kind: 'guide' | 'manifest'): Promise<Response> {
    const host = request.headers.get('host');
    const origin = siteOriginFor(host);
    if (!origin || isSiteNoindex(process.env, host)) return new Response(null, { status: 404 });

    const sitemap = await publicSitemap(request);
    if (!sitemap.ok) return sitemap;
    const headers = { 'Cache-Control': 'public, max-age=300', Vary: 'Host' };
    if (kind === 'manifest') return Response.json(resourceManifest(origin), { headers });
    return new Response(siteGuide(origin), {
        headers: { ...headers, 'Content-Type': 'text/plain; charset=utf-8' },
    });
}
