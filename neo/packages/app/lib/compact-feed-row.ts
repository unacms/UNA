/**
 * Pure layout & data helpers for Discussions-style compact feed list rows (`feed_unit: 'small'`).
 * Zero `app/...` imports so `node --test packages/app/lib/compact-feed-row.test.ts` runs standalone.
 */

export type CompactFeedRowSurfaceOptions = {
    listIndex?: number;
    listCount?: number;
};

/**
 * Stitches consecutive compact feed rows into one unified rounded card with hairline dividers
 * (matching Discussions list rows in `bx-forum-helpers.ts`).
 */
export function compactFeedRowSurfaceClass(opts: CompactFeedRowSurfaceOptions): string {
    const isFirst = opts.listIndex === 0 || opts.listIndex === undefined;
    const isLast =
        opts.listCount === undefined ||
        (typeof opts.listCount === 'number' && opts.listCount > 0 && opts.listIndex === opts.listCount - 1);

    const classes = ['bg-card/60', 'shadow-card-outline', 'dark:shadow-card-outline-deep', 'overflow-hidden'];
    if (isFirst) {
        classes.push('rounded-t-card');
    }
    if (isLast) {
        classes.push('rounded-b-card');
    } else {
        classes.push('border-b', 'border-b-border/60');
    }
    return classes.join(' ');
}

export type CompactFeedPreview = {
    primaryText: string;
    excerpt: string;
    hasTitle: boolean;
    thumb: Record<string, unknown> | null;
};

type FeedLikeContent = {
    title?: string | null;
    text?: string | null;
    images?: Array<Record<string, unknown>> | null;
    images_attach?: Array<Record<string, unknown>> | null;
    videos_attach?: Array<Record<string, unknown>> | null;
};

export type CompactFeedItemData = {
    mainImage?: Record<string, unknown> | null;
    content?: FeedLikeContent | null;
    author_data?: { display_name?: string | null; name?: string | null } | null;
    context_data?: { display_name?: string | null; name?: string | null } | null;
    object_privacy_view?: number | null;
    feed_type?: string | null;
};

export type CompactFeedExtractDeps = {
    stripTags?: (html: string) => string;
    decodeText?: (text: string) => string;
    toDisplayImage?: (item: Record<string, unknown>) => Record<string, unknown> | null;
};

const DISPLAY_IMAGE_KEYS = ['src', 'medium', 'small', 'thumb', 'file'] as const;

function fallbackStripTags(html: string): string {
    return html.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ');
}

function fallbackDecodeText(text: string): string {
    return text
        .replace(/&amp;/g, '&')
        .replace(/&lt;/g, '<')
        .replace(/&gt;/g, '>')
        .replace(/&quot;/g, '"')
        .replace(/&#039;|&#39;/g, "'")
        .replace(/&nbsp;/g, ' ');
}

function fallbackDisplayImage(item: Record<string, unknown>): Record<string, unknown> | null {
    for (const key of DISPLAY_IMAGE_KEYS) {
        const val = item[key];
        if (typeof val === 'string' && val.trim().length > 0) {
            return { src: val.trim() };
        }
    }
    return null;
}

/**
 * Extracts compact list-row display text and thumbnail from a timeline entry.
 * Uses only transcoded UNA display URLs, never `src_orig`.
 */
export function extractCompactFeedPreview(
    data: CompactFeedItemData | null | undefined,
    deps: CompactFeedExtractDeps = {}
): CompactFeedPreview {
    const cleanText = (raw: string | null | undefined): string => {
        const stripped = (deps.stripTags || fallbackStripTags)(raw || '');
        return (deps.decodeText || fallbackDecodeText)(stripped).trim();
    };

    const rawTitle = cleanText(data?.content?.title);
    const rawText = cleanText(data?.content?.text);
    const hasTitle = rawTitle.length > 0;
    const primaryText = hasTitle ? rawTitle : rawText;
    const excerpt = hasTitle && rawText.length > 0 && rawText !== rawTitle ? rawText : '';

    const picture =
        data?.mainImage ||
        data?.content?.images?.[0] ||
        data?.content?.images_attach?.[0] ||
        data?.content?.videos_attach?.[0] ||
        null;

    const toDisplay = deps.toDisplayImage || fallbackDisplayImage;
    let thumb: Record<string, unknown> | null = picture ? toDisplay(picture) : null;
    if (!thumb && picture && typeof picture.src_poster === 'string' && picture.src_poster.length > 0) {
        thumb = { src: picture.src_poster };
    }

    return { primaryText, excerpt, hasTitle, thumb };
}

const COMPACT_HIDDEN_ACTIONS = new Set(['item-share', 'item-repost']);

/**
 * Keeps only interactive reaction/vote/score and comment actions in compact list rows
 * (matching Discussions list rows: Like + Comment + Manage trigger).
 */
export function filterCompactFeedActionItems<T extends { name?: string }>(items: readonly T[] | null | undefined): T[] {
    if (!Array.isArray(items) || items.length === 0) return [];
    return items.filter((item) => !COMPACT_HIDDEN_ACTIONS.has(String(item?.name || '')));
}
