/**
 * The home feeds and their switcher, as UNA's site shows them.
 *
 * UNA keeps the feeds in one place: the items of the "Timeline view" menu (Studio > Navigation), each
 * with a switch for the site and one for the apps, in the menu's order. The first page of each home
 * feed block carries the items on for the apps as `feeds` (`BxTimelineTemplate::getFeedsSwitcher`):
 * `{ items: [{ name, title }], default }`. One feed means no switcher, on the site and here.
 *
 * NEO names its feeds after its own blocks (`feed.list` in settings): UNA's `feed` is the member's
 * feed block (`account`), `feed_and_hot` is "For you" (`foryou`). A UNA that sends no `feeds` (older
 * than this) keeps `feed.list`, and so does a project that sets `feed.follow_una` to false.
 */

export type FeedListItem = {
    name: string;
    icon?: string;
    title?: string;
    showTitle?: boolean;
};

export type UnaFeeds = {
    items?: { name?: string; title?: string }[];
    default?: string;
};

/** UNA's feed type → NEO's feed name (the key `getTimelineBlock` in the home layout maps to a block). */
export const UNA_FEED_NAMES: Record<string, string> = {
    feed: 'account',
    public: 'public',
    hot: 'hot',
    feed_and_hot: 'foryou',
    channels: 'channels',
};

/** Icons for the feeds a project's `feed.list` doesn't describe. */
export const FEED_ICONS: Record<string, string> = {
    foryou: 'Sparkle',
    account: 'Binoculars',
    hot: 'Flame',
    public: 'Egg',
    channels: 'Hash',
};

/** The `feeds` UNA sent with the first home feed block of the page, if any. */
export function unaFeedsFromPage(data: any): UnaFeeds | null {
    const elements = data?.elements;
    if (!elements || typeof elements !== 'object') return null;

    for (const cell of Object.values(elements)) {
        if (!cell || typeof cell !== 'object') continue;
        for (const el of Object.values(cell as Record<string, any>)) {
            if (!String(el?.source ?? '').startsWith('bx_timeline:')) continue;
            const content = el?.content;
            const items = Array.isArray(content) ? content : (content && typeof content === 'object' ? Object.values(content) : []);
            for (const item of items as any[]) {
                const feeds = item?.data?.feeds;
                if (feeds && Array.isArray(feeds.items)) return feeds;
            }
        }
    }
    return null;
}

/**
 * The feeds to switch between: UNA's, in its order and with its titles, each taking its icon from the
 * project's `feed.list` entry of the same name (else `FEED_ICONS`); `list` when UNA sends none or none
 * NEO can show. Unknown UNA types are left out.
 */
export function resolveFeedList(una: UnaFeeds | null | undefined, list: FeedListItem[], followUna = true): FeedListItem[] {
    if (!followUna || !una || !Array.isArray(una.items)) return list;

    const own = new Map(list.map((item) => [item.name, item]));
    const seen = new Set<string>();
    const out: FeedListItem[] = [];
    for (const item of una.items) {
        const name = UNA_FEED_NAMES[item?.name ?? ''];
        if (!name || seen.has(name)) continue;
        seen.add(name);
        const base = own.get(name);
        out.push({
            name,
            icon: base?.icon ?? FEED_ICONS[name],
            title: item.title || base?.title || name,
            showTitle: base?.showTitle ?? true,
        });
    }

    return out.length ? out : list;
}

/** The feed UNA opens on, in NEO's names; '' when it named none NEO knows. */
export function unaDefaultFeed(una: UnaFeeds | null | undefined): string {
    return UNA_FEED_NAMES[una?.default ?? ''] ?? '';
}

/** The viewer's saved feed while it is still one of the feeds, else the default, else the first. */
export function pickFeedType(saved: string | null | undefined, list: FeedListItem[], fallback: string | null | undefined): string {
    const names = list.map((item) => item.name);
    if (saved && names.includes(saved)) return saved;
    if (fallback && names.includes(fallback)) return fallback;
    return names[0] ?? fallback ?? '';
}

/** After filtering the menu, a Timeline block alone cannot host the home cover or the top blocks. */
export function hasHomeFeed(list: FeedListItem[], timelineBlocks: unknown[], blocks?: Record<string, unknown>): boolean {
    return list.length > 0 && (timelineBlocks.length > 0 || list.some(item => blocks?.[item.name + '_feed']));
}
