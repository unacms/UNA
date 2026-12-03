/**
 * What search engines may do with the site and with one page.
 *
 * - `NEO_NOINDEX` (`1`, `true`, `yes`, `on`) keeps the whole site out of search: demo, CI and
 *   preview deploys that serve the same content as the real site. Every page says `noindex`
 *   (metadata and an `X-Robots-Tag` header from next.config.js), and robots.txt names no sitemap.
 *   robots.txt still lets crawlers in, so they can read the `noindex` and drop pages they
 *   already have.
 * - A page's own rule comes from UNA (Studio > Pages > page > "Robots meta", sent as
 *   `meta.robots`): sign in, sign up and forgot password say `noindex` as installed.
 */

type Env = Record<string, string | undefined>;

const ON = ['1', 'true', 'yes', 'on'];

/** Whether the whole site is kept out of search (`NEO_NOINDEX`). */
export function isSiteNoindex(env: Env = process.env): boolean {
    return ON.includes(String(env.NEO_NOINDEX || '').trim().toLowerCase());
}

export type PageRobots = { index: boolean; follow: boolean };

/**
 * The robots rule of a page: UNA's `meta.robots` text (`noindex`, `noindex, nofollow`,
 * `none` ...) and the site's switch. Null when both allow everything, so Next prints no tag.
 */
export function pageRobots(metaRobots: unknown, siteNoindex = false): PageRobots | null {
    const words = typeof metaRobots === 'string'
        ? metaRobots.toLowerCase().split(/[\s,]+/).filter(Boolean)
        : [];
    const none = words.includes('none');
    const index = !siteNoindex && !none && !words.includes('noindex');
    const follow = !none && !words.includes('nofollow');
    return index && follow ? null : { index, follow };
}
