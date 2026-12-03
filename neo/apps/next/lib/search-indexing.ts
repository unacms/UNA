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

/** Whether the whole site is kept out of search (`NEO_NOINDEX`). */
export function isSiteNoindex(env: Env = process.env): boolean {
    return ON.includes(String(env.NEO_NOINDEX || '').trim().toLowerCase());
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
