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
    items?: { name?: string; title?: string; icon?: string }[];
    page_sizes?: Record<string, number>;
    default?: string;
};

/** UNA's feed type → NEO's feed name (the key for a legacy source). */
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
            icon: item.icon || (base?.icon ?? FEED_ICONS[name]),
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

/** Resolve each combined block separately. An explicitly empty menu disables it. */
export function blockFeeds(feeds: UnaFeeds | null | undefined, list: FeedListItem[], follow: boolean) {
    if (!Array.isArray(feeds?.items)) return list;
    const allowed = new Map(feeds.items.map(item => [UNA_FEED_NAMES[item.name ?? ''], item]));
    return resolveFeedList(feeds, list, follow)
        .filter(item => allowed.has(item.name))
        .map(item => follow ? { ...item, icon: allowed.get(item.name)?.icon, showTitle: true } : item);
}

export function switchedParams(params: Record<string, unknown>, feeds: UnaFeeds | null | undefined, name: string) {
    const type = feeds?.items?.find(item => UNA_FEED_NAMES[item.name ?? ''] === name)?.name;
    if (!type || type === params.type) return params;
    const size = feeds?.page_sizes?.[type];
    return { ...params, type, start: 0, ...(size ? { per_page: size, per_page_default: size } : {}) };
}

// Before the combined app block, Home shipped five unboxed, order-zero sources.
// These are data for one list after the composer. Leave individually placed blocks alone.
const legacySources: Record<string, string> = {
    'bx_timeline:get_block_view_feed_and_hot': 'foryou',
    'bx_timeline:get_block_view_account': 'account',
    'bx_timeline:get_block_view_hot': 'hot',
    'bx_timeline:get_block_view_home': 'public',
    'bx_timeline:get_block_view_channels': 'channels',
};

// Sidebars are not Home content. On a phone neither one is visible.
export function emptyHomeState({ ready, hasCover, hasBlocks, operator }: {
    ready: boolean;
    hasCover: boolean;
    hasBlocks: boolean;
    operator: boolean;
}): 'operator' | 'empty' | null {
    if (!ready || hasCover || hasBlocks) return null;
    return operator ? 'operator' : 'empty';
}

type HomeBlock = {
    source: string;
    designbox_id?: number;
    content?: { type?: string; data?: { unit?: string; params?: { feed_switcher?: boolean } } }[];
};

export function homeFeedBlocks<T extends HomeBlock>(blocks: T[], visible: (block: T) => boolean): { block: T; legacy?: Record<string, T> }[] {
    const candidates = blocks.filter(b => legacySources[b.source] && Number(b.designbox_id) === 0 &&
        b.content?.[0]?.type === 'browse' && b.content[0].data?.unit === 'feed');
    const rows = blocks.filter(visible);
    if (candidates.length < 2 || blocks.some(b => b.content?.[0]?.data?.params?.feed_switcher) ||
        new Set(candidates.map(b => b.source)).size !== candidates.length) {
        return rows.map(block => ({ block }));
    }
    const members = rows.filter(b => candidates.includes(b));
    const other = rows.filter(b => !candidates.includes(b)).map(block => ({ block }));
    if (!members.length) return other;
    const legacy = Object.fromEntries(members.map(b => [legacySources[b.source], b]));
    return [...other, { block: members[0]!, legacy }];
}
