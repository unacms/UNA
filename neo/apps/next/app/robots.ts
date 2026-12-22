import type { MetadataRoute } from 'next';
import { headers } from 'next/headers';
import { isSiteNoindex } from '../lib/search-indexing';
import { siteOriginFor } from '../lib/site-origin';

/**
 * robots.txt: everything but the API proxy may be crawled, and the sitemap (`sitemap.xml/route.ts`)
 * is named on this request's origin, which is the tenant's on a multi-tenant NEO. A site kept out of
 * search (NEO_NOINDEX) names no sitemap; crawlers may still come in to read its pages' noindex.
 */
export default async function robots(): Promise<MetadataRoute.Robots> {
    const host = (await headers()).get('host');
    const origin = siteOriginFor(host);
    return {
        rules: { userAgent: '*', allow: '/', disallow: '/api/' },
        ...(origin && !isSiteNoindex(process.env, host) ? { sitemap: `${origin}/sitemap.xml` } : {}),
    };
}
