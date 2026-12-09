/**
 * Resolves how a reaction is drawn in NEO from UNA's global `sys_vote_reactions_display`
 * setting (`options.display`: `'icon' | 'emoji' | 'custom'`) and each reaction's icon,
 * emoji, and optional custom SVG/image, with fallback to NEO's local `social_actions.reaction`
 * settings for older backends.
 */

export type ReactionDisplay = 'icon' | 'emoji' | 'custom';
export type ReactionUse = 'icon' | 'emoji' | 'image';

export type ReactionIconEntry = {
    name: string;
    emoji?: string;
    icon?: string;
    color?: string;
    color_dark?: string;
    use?: string;
    image?: string;
};

export type ReactionIconsetPlatform = Record<string, { svg?: string; emoji?: string } | undefined>;
export type ReactionIconset = {
    web?: ReactionIconsetPlatform;
    native?: ReactionIconsetPlatform;
};

const DISPLAY_VALUES: readonly ReactionDisplay[] = ['icon', 'emoji', 'custom'];
const USE_VALUES: readonly ReactionUse[] = ['icon', 'emoji', 'image'];

export function normalizeReactionDisplay(value: unknown): ReactionDisplay | undefined {
    return typeof value === 'string' && DISPLAY_VALUES.includes(value as ReactionDisplay)
        ? (value as ReactionDisplay)
        : undefined;
}

export function normalizeReactionUse(value: unknown): ReactionUse | undefined {
    return typeof value === 'string' && USE_VALUES.includes(value as ReactionUse)
        ? (value as ReactionUse)
        : undefined;
}

export function isReactionImageUrl(value: unknown): value is string {
    return typeof value === 'string' && /^https?:\/\//i.test(value.trim());
}

export function isReactionSvg(value: unknown): value is string {
    return typeof value === 'string' && value.trim().toLowerCase().startsWith('<svg');
}

function resolveRemoteIcon(raw: string | undefined, mapRemoteIcon: (s: string) => string): string {
    const trimmed = typeof raw === 'string' ? raw.trim() : '';
    if (!trimmed) return '';
    return mapRemoteIcon(trimmed) || '';
}

export function resolveReactionIcon({
    name,
    item,
    display,
    platform,
    iconTypeFallback,
    iconset,
    mapRemoteIcon,
    emojiFromCode,
}: {
    name: string;
    item?: ReactionIconEntry;
    display?: ReactionDisplay;
    platform: 'web' | 'native';
    iconTypeFallback?: string;
    iconset?: ReactionIconset;
    mapRemoteIcon: (s: string) => string;
    emojiFromCode: (code: string) => string | null | undefined;
}): string {
    const platformSet = iconset?.[platform];
    const webSet = iconset?.web;
    const set = platformSet?.[name];
    const freeEmoji = emojiFromCode(name);

    let effectiveUse: ReactionUse;
    if (display) {
        const itemUse = normalizeReactionUse(item?.use);
        if (itemUse) effectiveUse = itemUse;
        else if (freeEmoji) effectiveUse = 'emoji';
        else if (display === 'icon') effectiveUse = 'icon';
        else if (display === 'emoji') effectiveUse = 'emoji';
        else effectiveUse = iconTypeFallback === 'svg' ? 'icon' : 'emoji';
    } else {
        effectiveUse = iconTypeFallback === 'svg' ? 'icon' : 'emoji';
    }

    if (effectiveUse === 'image') {
        const image = item?.image?.trim();
        if (image && (isReactionSvg(image) || isReactionImageUrl(image))) {
            return image;
        }
        effectiveUse = 'icon';
    }

    if (effectiveUse === 'icon') {
        const remote = resolveRemoteIcon(item?.icon, mapRemoteIcon);
        if (remote) return remote;
        if (set?.svg) return set.svg;
        if (webSet?.[name]?.svg) return webSet[name].svg;
    }

    if (item?.emoji) return item.emoji;
    if (set?.emoji) return set.emoji;
    if (webSet?.[name]?.emoji) return webSet[name].emoji;
    return freeEmoji ?? platformSet?.default?.emoji ?? webSet?.default?.emoji ?? '🙂';
}

/**
 * Outline icon shown on the unvoted reaction button (never a coloured emoji,
 * which would read as already reacted). Follows UNA's custom icon or SVG for
 * the default reaction when configured.
 */
export function resolveDefaultOutlineIcon({
    defaultName,
    defaultItem,
    platform,
    iconset,
    mapRemoteIcon,
}: {
    defaultName: string;
    defaultItem?: ReactionIconEntry;
    platform: 'web' | 'native';
    iconset?: ReactionIconset;
    mapRemoteIcon: (s: string) => string;
}): string | undefined {
    if (!defaultName) return undefined;

    if (normalizeReactionUse(defaultItem?.use) === 'image') {
        const image = defaultItem?.image?.trim();
        if (image && (isReactionSvg(image) || isReactionImageUrl(image))) {
            return image;
        }
    }

    const remote = resolveRemoteIcon(defaultItem?.icon, mapRemoteIcon);
    if (remote) return remote;

    return iconset?.[platform]?.[defaultName]?.svg || iconset?.web?.[defaultName]?.svg || undefined;
}

/**
 * Light- or dark-mode tuned hex color for a reaction icon from UNA (`sys_colors` palette
 * configured per reaction in Studio > Forms > Data Lists > Reactions). Returns `undefined`
 * when monochrome / unset.
 */
export function resolveReactionColor(
    item: ReactionIconEntry | undefined,
    isDark: boolean
): string | undefined {
    const raw = isDark ? (item?.color_dark || item?.color) : item?.color;
    const trimmed = typeof raw === 'string' ? raw.trim() : '';
    return trimmed || undefined;
}

/** Convert `#rgb` / `#rrggbb` hex to `rgba(r, g, b, alpha)` for soft voted pill backgrounds. */
export function hexToRgba(hex: string | undefined, alpha: number): string | undefined {
    if (!hex) return undefined;
    const clean = hex.trim().replace(/^#/, '');
    if (!/^[0-9a-f]{3}$|^[0-9a-f]{6}$/i.test(clean)) return undefined;
    const full = clean.length === 3 ? clean.split('').map((c) => c + c).join('') : clean;
    const r = parseInt(full.slice(0, 2), 16);
    const g = parseInt(full.slice(2, 4), 16);
    const b = parseInt(full.slice(4, 6), 16);
    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}
