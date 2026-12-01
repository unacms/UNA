/**
 * NEO's sitemap is UNA's (`BxDolSitemap`, served at UNA's `/sitemap.xml`) with every link moved
 * from UNA's site to NEO's: NEO's page paths are UNA's relative URLs. No imports, so
 * `node --test` runs the tests without the app's path aliases.
 */

/** NEO path of a UNA URL, or null when it isn't one of UNA's pages (`unaAppPath`). */
export type UnaPathMapper = (url: string, unaBase: string) => string | null;

const LOC = /<loc>([\s\S]*?)<\/loc>/;
const LOCS = /<loc>([\s\S]*?)<\/loc>/g;
const ENTRY = /<(url|sitemap)\b[^>]*>[\s\S]*?<\/\1>/g;
const ROOT = /<(urlset|sitemapindex)\b/;

const ENTITIES: Record<string, string> = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'" };

function decodeXml(text: string): string {
    return text.trim().replace(/&(amp|lt|gt|quot|apos);/g, (_, name: string) => ENTITIES[name] ?? '');
}

function escapeXml(text: string): string {
    return text
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&apos;');
}

function originOf(url: string): string | null {
    try {
        const parsed = new URL(url);
        return parsed.protocol === 'http:' || parsed.protocol === 'https:' ? parsed.origin : null;
    } catch {
        return null;
    }
}

/**
 * The UNA URL to read the links against. UNA writes them from its own site URL
 * (`BX_DOL_URL_ROOT`), which can differ from the one NEO calls it by (`localhost` and a LAN name,
 * an internal host): when every link shares one other origin, that origin with `unaBase`'s path.
 */
export function sitemapBase(xml: string, unaBase: string): string {
    const origins = new Set<string | null>();
    for (const match of xml.matchAll(LOCS)) origins.add(originOf(decodeXml(match[1] ?? '')));
    const base = (() => {
        try {
            return new URL(unaBase);
        } catch {
            return null;
        }
    })();
    const [only] = origins;
    if (!base || origins.size !== 1 || !only || only === base.origin) return unaBase;
    return only + base.pathname;
}

/**
 * UNA's sitemap (a `urlset` or a `sitemapindex`) with each `<loc>` on `neoOrigin`, or null when
 * the text isn't a sitemap (an older UNA answers `/sitemap.xml` with a page). An entry whose link
 * isn't a UNA page, or is a `.php` script (NEO's proxy hands those to UNA), is left out.
 */
export function neoSitemap(xml: string, unaBase: string, neoOrigin: string, toPath: UnaPathMapper): string | null {
    if (!ROOT.test(xml)) return null;
    const base = sitemapBase(xml, unaBase);
    let origin = neoOrigin;
    while (origin.endsWith('/')) origin = origin.slice(0, -1);
    return xml.replace(ENTRY, (entry) => {
        const loc = LOC.exec(entry);
        const path = loc ? toPath(decodeXml(loc[1] ?? ''), base) : null;
        // proxy.js sends every path with `.php` in it to UNA.
        if (!path || (path.split(/[?#]/)[0] ?? '').includes('.php')) return '';
        return entry.replace(LOC, () => '<loc>' + escapeXml(origin + path) + '</loc>');
    });
}
