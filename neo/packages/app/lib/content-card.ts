import type { GuestCardPriority } from './browse-query/guest-page';

/**
 * What a content card (a post, an ad, a poll, a product, a file, a photo, an album, a video) shows, out of the data
 * UNA sends for it. The card itself is `UnitContentCard` in `components/units/helpers.js`; UNA's site draws the same
 * card (`modules/base/general/template/css/unit_content_card.css`).
 */
export type ContentImage = { src?: unknown; [key: string]: unknown };

export type ContentCardData = {
    image?: ContentImage | null | false | '';
    cover?: ContentImage | null | false | '';
    price_text?: unknown;
    summary_plain?: unknown;
    date?: unknown;
    added?: unknown;
    created?: unknown;
    [key: string]: unknown;
} | null | undefined;

function hasSrc(image: ContentImage | null | undefined | false | ''): image is { src: string; [key: string]: unknown } {
    return !!image && typeof image === 'object' && typeof image.src === 'string' && image.src !== '';
}

/**
 * The card's picture: the item's image, else its cover (a product's), else none. A card without one is a text card:
 * it draws no empty box in the picture's place.
 */
export function getContentCardImage(data: ContentCardData): { src: string; [key: string]: unknown } | null {
    if (hasSrc(data?.image)) return data.image;
    if (hasSrc(data?.cover)) return data.cover;
    return null;
}

/** The price as UNA formats it (the seller's currency, or "Free"); '' for an item that has none. */
export function getContentCardPrice(data: ContentCardData): string {
    const price = data?.price_text;
    return typeof price === 'string' ? price.trim() : '';
}

/** The summary in one line of text; '' for none. */
export function getContentCardSummary(data: ContentCardData): string {
    const text = data?.summary_plain;
    return typeof text === 'string' ? text.replace(/\s+/g, ' ').trim() : '';
}

/** When it was posted, in seconds; 0 for unknown. */
export function getContentCardTime(data: ContentCardData): number {
    for (const value of [data?.date, data?.added, data?.created]) {
        const ts = Number(value);
        if (Number.isFinite(ts) && ts > 0) return ts;
    }
    return 0;
}

/**
 * Some modules send a snippet menu with no API byline support. Preserve the flat
 * fields unless the menu supplies author or date. Once either is present, honor
 * the filtered menu alone, including missing or unavailable profile data.
 */
export function getContentCardByline(data: ContentCardData, respectMenu: boolean) {
    const menu = data?.meta;
    const items = respectMenu && menu && typeof menu === 'object' && 'items' in menu ? menu.items : null;
    if (!Array.isArray(items) || !items.some(item => item?.name === 'author' || item?.name === 'date')) {
        return { author: data?.author_data, ts: getContentCardTime(data), dateFirst: false };
    }

    const authorIndex = items.findIndex(item => item?.name === 'author' && item.content_type === 'profile');
    const dateIndex = items.findIndex(item => item?.name === 'date' && item.content_type === 'time');
    const author = items[authorIndex]?.data;
    return {
        author: typeof author?.display_name === 'string' && author.display_name ? author : undefined,
        ts: getContentCardTime({ date: items[dateIndex]?.title }),
        dateFirst: dateIndex >= 0 && dateIndex < authorIndex,
    };
}

/** Default `sizes` for browse grids: 2 / 3 / 4 columns, then a 320px desktop cap. */
export function cardImageSizes(rowWidth = 0, gridFrom = 0): string {
    const hasRow = Number.isFinite(rowWidth) && rowWidth > 0 && Number.isFinite(gridFrom) && gridFrom > 0;
    const perLine = [
        { width: 1280, count: 4 },
        { width: 1024, count: 4 },
        { width: 768, count: 3 },
        { width: 640, count: 2 },
    ];

    const sorted = perLine
        .filter((x) => x?.width && x?.count > 0)
        .sort((a, b) => a.width - b.width);

    if (!sorted.length) return '100vw';

    const parts = sorted.map(({ width, count }) => {
        // Next uses bare vw values to prune srcSet, losing small fixed-width row images.
        // Express grid columns as fractions when the same image also serves a phone row.
        const slot = hasRow ? `calc(100vw / ${count})` : `${Math.floor(100 / count)}vw`;
        return `(max-width: ${width}px) ${slot}`;
    });

    if (hasRow) parts.unshift(`(width < ${gridFrom}px) ${rowWidth}px`);

    const last = sorted[sorted.length - 1];
    parts.push(`${Math.max(256, Math.floor(1280 / last!.count))}px`);
    return parts.join(', ');
}

// Only lazy guest images can use the rendered width. A preload needs the
// same viewport estimate as its image, including tablet-only hints.
export function resolveCardImageSizes(
    fallback: string, guestWeb: boolean, priority?: boolean | 'high' | GuestCardPriority,
): string {
    if (!guestWeb) return 'auto';
    return priority ? fallback : `auto, ${fallback}`;
}
