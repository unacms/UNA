import type { MetadataRoute } from 'next';
import { headers } from 'next/headers';
import { siteOriginFor } from '../lib/site-origin';

/**
 * robots.txt: everything but the API proxy may be crawled, and the sitemap (`sitemap.xml/route.ts`)
 * is named on this request's origin, which is the tenant's on a multi-tenant NEO.
 */
export default async function robots(): Promise<MetadataRoute.Robots> {
    const origin = siteOriginFor((await headers()).get('host'));
    return {
        rules: { userAgent: '*', allow: '/', disallow: '/api/' },
        ...(origin ? { sitemap: `${origin}/sitemap.xml` } : {}),
    };
}
