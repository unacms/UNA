/** Looks of a text tile of a bento grid, kept in its `content_data` as `{size, color}`. No value is the plain look. */
export const BENTO_TEXT_SIZES = ['regular', 'large', 'xlarge'] as const;
export const BENTO_TEXT_COLORS = ['plain', 'accent', 'bright', 'contrast'] as const;

export type BentoTextSize = (typeof BENTO_TEXT_SIZES)[number];
export type BentoTextColor = (typeof BENTO_TEXT_COLORS)[number];
export type BentoTextLook = { size: BentoTextSize; color: BentoTextColor };

const SIZE_CLASSES: Record<BentoTextSize, string> = {
    regular: 'text-lg',
    large: 'text-2xl font-semibold tracking-tight text-center',
    xlarge: 'text-4xl font-bold tracking-tight text-center',
};

const TILE_CLASSES: Record<BentoTextColor, string> = {
    plain: '',
    accent: 'bg-accent',
    bright: 'bg-primary',
    contrast: 'bg-foreground',
};

const TEXT_CLASSES: Record<BentoTextColor, string> = {
    plain: 'text-card-foreground',
    accent: 'text-accent-foreground',
    bright: 'text-primary-foreground',
    contrast: 'text-background',
};

function oneOf<T extends string>(value: unknown, values: readonly T[], fallback: T): T {
    return values.find((item) => item === value) ?? fallback;
}

export function bentoTextLook(contentData: unknown): BentoTextLook {
    const data = (contentData && typeof contentData === 'object' ? contentData : {}) as Record<string, unknown>;
    return {
        size: oneOf(data.size, BENTO_TEXT_SIZES, 'regular'),
        color: oneOf(data.color, BENTO_TEXT_COLORS, 'plain'),
    };
}

/** Classes of the tile and of the text in it. Large text stands in the middle, regular text reads from the top. */
export function bentoTextClasses({ size, color }: BentoTextLook): { tile: string; text: string } {
    const place = size === 'regular' ? 'items-start justify-start py-2 px-4' : 'items-center justify-center p-4';
    return {
        tile: `${place} ${TILE_CLASSES[color]}`,
        text: `${SIZE_CLASSES[size]} ${TEXT_CLASSES[color]}`,
    };
}
