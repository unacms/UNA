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
    likesCount: number;
    commentsCount: number;
    commentsUrl: string;
    categoryName: string;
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

export function sumReactionCounterItems(
    items?: DiscussionReactionCounterItem[] | null,
    liveCounter?: Record<string, number | string> | null
): number {
    if (liveCounter && typeof liveCounter === 'object') {
        let total = 0;
        for (const [key, value] of Object.entries(liveCounter)) {
            if (!key.startsWith('count_') || key === 'count_default') continue;
            const n = Number(value);
            if (Number.isFinite(n) && n > 0) total += n;
        }
        return total;
    }
    if (!Array.isArray(items)) return 0;
    let total = 0;
    for (const item of items) {
        if (!item || item.name === 'default') continue;
        const n = Number(item.count);
        if (Number.isFinite(n) && n > 0) total += n;
    }
    return total;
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
    const commentsItem = metaItems.find(
        (item) => item?.name === 'comments' && item?.display_type === 'element' && item?.data
    );

    const reactions = (reactionsItem?.data as DiscussionReactionData | undefined) ?? null;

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

    return {
        reactions,
        likesCount,
        commentsCount,
        commentsUrl,
        categoryName,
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

    const classes = ['bg-card', 'border-x', 'border-border/70', 'border-b', 'border-b-border/60'];
    if (opts.listIndex === 0) {
        classes.push('border-t', 'rounded-t-xl');
    }
    if (typeof opts.listCount === 'number' && opts.listCount > 0 && opts.listIndex === opts.listCount - 1) {
        classes.push('rounded-b-xl');
    }
    return classes.join(' ');
}
