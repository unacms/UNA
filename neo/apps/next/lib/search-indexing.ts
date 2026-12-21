/**
 * What search engines may do with the site and with one page.
 *
 * - `NEO_NOINDEX` (`1`, `true`, `yes`, `on`) keeps the whole site out of search: demo, CI and
 *   preview deploys that serve the same content as the real site. Every page says `noindex`
 *   (metadata and an `X-Robots-Tag` header from next.config.js), and robots.txt names no sitemap.
 *   robots.txt still lets crawlers in, so they can read the `noindex` and drop pages they
 *   already have.
 * - A page's own rule comes from UNA (Studio > Pages > page > "Robots meta", free text sent as
 *   `meta.robots`): sign in, sign up and forgot password say `noindex` as installed. It is
 *   printed as UNA's site prints it, so `nosnippet`, `max-snippet:0` and the like apply too.
 */

type Env = Record<string, string | undefined>;

const ON = ['1', 'true', 'yes', 'on'];

/** The one hostname allowed through the deployment-wide rule. Reject patterns, ports and URLs. */
function indexHost(env: Env): string {
    const host = (env.NEO_INDEX_HOST ?? '').trim().toLowerCase();
    return /^[a-z0-9-]+(?:\.[a-z0-9-]+)*$/.test(host) ? host : '';
}

/** A host exception never overrides a page-level robots directive. */
export function isSiteNoindex(env: Env = process.env, host?: string | null): boolean {
    const allowed = indexHost(env);
    if (allowed) return host?.split(':')[0]?.toLowerCase() !== allowed;
    return Boolean(env.NEO_INDEX_HOST) || ON.includes(String(env.NEO_NOINDEX || '').trim().toLowerCase());
}

/** Next matches host values as regular expressions without the port. */
export function indexingHeaders(env: Env = process.env) {
    if (!isSiteNoindex(env)) return [];
    const allowed = indexHost(env);
    return [{
        source: '/:path*',
        ...(allowed ? { missing: [{ type: 'host', value: allowed.replaceAll('.', '\\.') }] } : {}),
        headers: [{ key: 'X-Robots-Tag', value: 'noindex' }],
    }];
}

/**
 * The robots meta of a page: UNA's `meta.robots` directives, comma-separated, with `noindex`
 * added when the site is kept out of search. `index`, `follow` and `all` are the default and
 * left out. Null when nothing is left, so Next prints no tag.
 */
export function pageRobots(metaRobots: unknown, siteNoindex = false): string | null {
    const directives = typeof metaRobots === 'string'
        ? metaRobots.split(',').map((d) => d.trim().replace(/\s*:\s*/, ':').toLowerCase()).filter(Boolean)
        : [];
    const kept = [...new Set(directives)].filter((d) => !['index', 'follow', 'all'].includes(d));
    if (siteNoindex && !kept.includes('noindex') && !kept.includes('none')) kept.unshift('noindex');
    return kept.length ? kept.join(', ') : null;
}

/** UNA only sends a canonical source for a guest-visible, public entry.
 * Keep the current web origin even when the backing site lives elsewhere. */
export function guestCanonicalPath(value: unknown, user: unknown): string | undefined {
    if (user || typeof value !== 'string') return;
    // A legacy page request carries its entry ID outside the path. Only
    // retain that exact shape, never arbitrary query or fragment data.
    const legacy = /^\/page\.php\?i=([\w-]+)&id=([1-9]\d*)$/.exec(value);
    if (legacy) return `/page/${legacy[1]}?id=${legacy[2]}`;
    if (/^\/(?:page\/)?[\w-]+\?id=[1-9]\d*$/.test(value)) return value;
    if (!/^\/[^/?#\\\s][^?#\\\s]*$/u.test(value)) return;
    try {
        const path = decodeURIComponent(value);
        if (/[\\?#\p{Cc}]/u.test(path) || path.includes('//') || path.split('/').some(part => part === '.' || part === '..')) return;
        return value;
    } catch {
        return;
    }
}

/** Use UNA's normalized browse query only when supplied. An empty string means page one. */
export function browseCanonical(url: string, query: unknown, user: unknown): string {
    if (user || typeof query !== 'string') return url;
    const keys = new Set(['category', 'start', 'per_page']);
    const entries = new URLSearchParams(query);
    for (const [key, value] of entries) {
        if (!keys.delete(key) || !/^[1-9]\d*$/.test(value)) return url;
    }
    const [path, current] = url.split('?');
    const params = new URLSearchParams(current);
    if (params.has('search') || params.has('_q') || params.get('type')) return url;
    for (const key of ['category', 'start', 'per_page', 'type']) params.delete(key);
    entries.forEach((value, key) => params.append(key, value));
    return params.size ? path + '?' + params.toString() : path;
}
