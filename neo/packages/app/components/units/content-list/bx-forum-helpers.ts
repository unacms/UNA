export type DiscussionAuthorData = {
    id?: string | number;
    display_name?: string;
    name?: string;
    [key: string]: unknown;
};

export type DiscussionLastReply = {
    author_data?: DiscussionAuthorData | null;
    ts?: number | string | null;
};

export type DiscussionReactionCounterItem = {
    name?: string;
    count?: number | string;
};

export type DiscussionReactionData = {
    type?: string;
    system?: string;
    object_id?: string | number;
    ts?: number;
    action?: {
        is_voted?: boolean;
        is_undo?: boolean;
        is_disabled?: boolean;
        reaction?: string;
        reactions?: string[];
        default?: string;
        title?: string;
    };
    counter?: {
        type?: string;
        items?: DiscussionReactionCounterItem[];
    };
    options?: {
        mode?: string;
        default?: string;
        per_user?: number;
    };
};

export type DiscussionScoreData = {
    type?: string;
    system?: string;
    object_id?: string | number;
    ts?: number;
    params?: Record<string, unknown>;
    action?: {
        up?: {
            is_undo?: boolean;
            is_voted?: boolean;
            is_disabled?: boolean;
            title?: string;
        };
        down?: {
            is_undo?: boolean;
            is_voted?: boolean;
            is_disabled?: boolean;
            title?: string;
        };
    };
    counter?: {
        score?: number | string;
        count_up?: number | string;
        count_down?: number | string;
    };
};

export type DiscussionMetaItem = {
    name?: string;
    display_type?: string;
    data?: Record<string, unknown>;
};

export type DiscussionActionItem = {
    name?: string;
    title?: string;
    icon?: string;
    link?: string;
};

export type DiscussionUnitData = {
    id?: string | number;
    module?: string;
    title?: string;
    url?: string;
    added?: number | string;
    date?: number | string;
    created?: number | string;
    author_data?: DiscussionAuthorData | null;
    last_reply?: DiscussionLastReply | null;
    category?: {
        name?: string;
        icon?: string;
    } | null;
    comments_count?: number;
    rvotes?: number;
    votes?: number;
    stick?: number | boolean;
    lock?: number | boolean;
    resolved?: number | boolean;
    resolvable?: number | boolean;
    meta?: {
        items?: DiscussionMetaItem[];
    } | null;
    actions?: DiscussionActionItem[];
    skeleton?: boolean;
};

export type DiscussionActivity = {
    kind: 'reply' | 'post';
    actorName: string;
    ts: number | string | null;
};

export type DiscussionRowMetrics = {
    reactions: DiscussionReactionData | null;
    scores: DiscussionScoreData | null;
    likesCount: number;
    commentsCount: number;
    commentsUrl: string;
    categoryName: string;
    postedTs: number | string | null;
    authorName: string;
    isPinned: boolean;
    isLocked: boolean;
    isResolved: boolean;
};

export type DiscussionMoreMenuItem = {
    id: string;
    name: string;
    title: string;
    icon: string;
    link?: string;
};

function normalizeTs(value: unknown): number | string | null {
    if (typeof value === 'number') return Number.isFinite(value) && value > 0 ? value : null;
    if (typeof value === 'string') {
        const trimmed = value.trim();
        if (!trimmed || trimmed === '0') return null;
        return trimmed;
    }
    return null;
}

function readActorName(author?: DiscussionAuthorData | null): string {
    if (!author || typeof author !== 'object') return '';
    const name = author.display_name || author.name || '';
    return typeof name === 'string' ? name.trim() : '';
}

function toPositiveCount(value: unknown): number {
    const n = Number(value);
    return Number.isFinite(n) && n > 0 ? n : 0;
}

function sumLiveCounter(liveCounter: Record<string, number | string>): number {
    let total = 0;
    for (const [key, value] of Object.entries(liveCounter)) {
        if (key.startsWith('count_') && key !== 'count_default') {
            total += toPositiveCount(value);
        }
    }
    return total;
}

function sumCounterItems(items: DiscussionReactionCounterItem[]): number {
    let total = 0;
    for (const item of items) {
        if (item && item.name !== 'default') {
            total += toPositiveCount(item.count);
        }
    }
    return total;
}

export function sumReactionCounterItems(
    items?: DiscussionReactionCounterItem[] | null,
    liveCounter?: Record<string, number | string> | null
): number {
    if (liveCounter && typeof liveCounter === 'object') {
        return sumLiveCounter(liveCounter);
    }
    if (!Array.isArray(items)) {
        return 0;
    }
    return sumCounterItems(items);
}

function seedReactionCounts(
    baseItems: DiscussionReactionCounterItem[],
    liveCounter?: Record<string, number | string> | null
): Record<string, number> {
    const counts: Record<string, number> = {};
    for (const item of baseItems) {
        if (!item?.name || item.name === 'default') continue;
        const raw = liveCounter ? liveCounter['count_' + item.name] : item.count;
        counts['count_' + item.name] = toPositiveCount(raw);
    }
    if (!liveCounter) return counts;
    for (const [k, v] of Object.entries(liveCounter)) {
        if (k.startsWith('count_') && k !== 'count_default') {
            counts[k] = toPositiveCount(v);
        }
    }
    return counts;
}

export function computeOptimisticReactionCounts(
    baseItems: DiscussionReactionCounterItem[],
    liveCounter: Record<string, number | string> | null | undefined,
    mine: string[],
    targetReaction: string,
    had: boolean
): Record<string, number> {
    const counts = seedReactionCounts(baseItems, liveCounter);
    const bump = (name: string, delta: number) => {
        counts['count_' + name] = Math.max(0, (counts['count_' + name] ?? 0) + delta);
    };
    bump(targetReaction, had ? -1 : 1);
    if (!had) {
        for (const prevName of mine) {
            if (prevName !== targetReaction) {
                bump(prevName, -1);
            }
        }
    }
    return counts;
}

export function extractResponseReactions(responseData: {
    reactions?: unknown;
    is_voted?: boolean;
    reaction?: string;
}): string[] {
    if (Array.isArray(responseData.reactions)) {
        return responseData.reactions as string[];
    }
    if (responseData.is_voted && responseData.reaction) {
        return [responseData.reaction];
    }
    return [];
}

export function resolveViewerReactions(
    isVoted: boolean,
    live: { reactions?: unknown; reaction?: string } | null | undefined,
    action: { reactions?: unknown; reaction?: string } | null | undefined
): string[] {
    if (!isVoted) return [];
    if (Array.isArray(live?.reactions)) return live.reactions as string[];
    if (Array.isArray(action?.reactions)) return action.reactions as string[];
    const single = live?.reaction || action?.reaction;
    return single ? [single] : [];
}

export function isDiscussionReactionDisabled(opts: {
    reaction: unknown;
    currentUser: unknown;
    liveDisabled?: boolean;
    actionDisabled?: boolean;
    isVoted: boolean;
    canUndo: boolean;
}): boolean {
    if (!opts.reaction || !opts.currentUser) return true;
    const disabled = opts.liveDisabled ?? opts.actionDisabled === true;
    return disabled && !(opts.isVoted && opts.canUndo);
}

export function resolveTargetReaction(
    isVoted: boolean,
    canUndo: boolean,
    shownReaction: string,
    defaultReaction: string
): string {
    return isVoted && canUndo && shownReaction ? shownReaction : defaultReaction;
}

export function resolveDiscussionActivity(data?: DiscussionUnitData | null): DiscussionActivity {
    const lastReply = data?.last_reply;
    if (lastReply && typeof lastReply === 'object') {
        const replyActor = readActorName(lastReply.author_data);
        const replyTs = normalizeTs(lastReply.ts);
        if (replyActor || replyTs !== null) {
            return {
                kind: 'reply',
                actorName: replyActor,
                ts: replyTs,
            };
        }
    }

    return {
        kind: 'post',
        actorName: readActorName(data?.author_data),
        ts: normalizeTs(data?.date) ?? normalizeTs(data?.added) ?? normalizeTs(data?.created),
    };
}

export function resolveDiscussionRowMetrics(data?: DiscussionUnitData | null): DiscussionRowMetrics {
    const metaItems = Array.isArray(data?.meta?.items) ? data.meta.items : [];
    const reactionsItem = metaItems.find(
        (item) => item?.name === 'reactions' && item?.display_type === 'element' && item?.data
    );
    const scoresItem = metaItems.find(
        (item) => (item?.name === 'scores' || item?.name === 'score') && item?.display_type === 'element' && item?.data
    );
    const commentsItem = metaItems.find(
        (item) => item?.name === 'comments' && item?.display_type === 'element' && item?.data
    );

    const reactions = (reactionsItem?.data as DiscussionReactionData | undefined) ?? null;
    const scores = (scoresItem?.data as DiscussionScoreData | undefined) ?? null;

    const likesCount = reactions?.counter?.items
        ? sumReactionCounterItems(reactions.counter.items)
        : Math.max(0, Number(data?.rvotes ?? data?.votes ?? 0) || 0);

    const metaCommentsCount = (commentsItem?.data as { counter?: { count?: number | string } } | undefined)?.counter?.count;
    const rawCommentsCount =
        typeof data?.comments_count === 'number'
            ? data.comments_count
            : Number(metaCommentsCount ?? 0);
    const commentsCount = Number.isFinite(rawCommentsCount) && rawCommentsCount > 0 ? Math.floor(rawCommentsCount) : 0;

    const actionLink = (commentsItem?.data as { action?: { link?: string } } | undefined)?.action?.link;
    const commentsUrl =
        (typeof actionLink === 'string' && actionLink.trim()) ||
        (typeof data?.url === 'string' ? data.url.trim() : '');

    const categoryName = typeof data?.category?.name === 'string' ? data.category.name.trim() : '';
    const postedTs = normalizeTs(data?.date) ?? normalizeTs(data?.added) ?? normalizeTs(data?.created);
    const authorName = readActorName(data?.author_data);

    return {
        reactions,
        scores,
        likesCount,
        commentsCount,
        commentsUrl,
        categoryName,
        postedTs,
        authorName,
        isPinned: Boolean(Number(data?.stick)),
        isLocked: Boolean(Number(data?.lock)),
        isResolved: Boolean(Number(data?.resolvable)) && Boolean(Number(data?.resolved)),
    };
}

const ACTION_ICON_MAP: Record<string, string> = {
    'edit-discussion': 'PencilLine',
    'delete-discussion': 'Trash2',
};

export function buildDiscussionMoreItems(
    data: DiscussionUnitData | null | undefined,
    copyLinkLabel: string
): DiscussionMoreMenuItem[] {
    const items: DiscussionMoreMenuItem[] = [];
    const url = typeof data?.url === 'string' ? data.url.trim() : '';

    if (url) {
        items.push({
            id: 'copy-link',
            name: 'copy-link',
            title: copyLinkLabel,
            icon: 'Link',
        });
    }

    if (Array.isArray(data?.actions)) {
        for (const action of data.actions) {
            if (!action?.name || !action?.title || !action?.link) continue;
            items.push({
                id: action.name,
                name: action.name,
                title: action.title,
                icon: ACTION_ICON_MAP[action.name] || 'Ellipsis',
                link: action.link,
            });
        }
    }

    return items;
}

export function discussionRowSurfaceClass(opts: {
    inCompactList?: boolean;
    listIndex?: number;
    listCount?: number;
}): string {
    if (opts.inCompactList) return '';

    const isFirst = opts.listIndex === 0;
    const isLast = typeof opts.listCount === 'number' && opts.listCount > 0 && opts.listIndex === opts.listCount - 1;
    if (isFirst && isLast) {
        return 'bg-card/60 rounded-card shadow-card-outline dark:shadow-card-outline-deep overflow-hidden';
    }

    // Native / non-wrapped stack: avoid full-perimeter `shadow-card-outline` on every row
    // (which doubles the inset highlight between stacked rows); draw clean single-pixel edges instead.
    const classes = ['bg-card/60', 'border-x', 'border-border/60', 'overflow-hidden'];
    if (isFirst) {
        classes.push('rounded-t-card', 'border-t', 'border-t-border/60');
    }
    if (isLast) {
        classes.push('rounded-b-card', 'border-b', 'border-b-border/60');
    } else {
        classes.push('border-b', 'border-b-border/60');
    }
    return classes.join(' ');
}
