/** Switch tracks are in logical px, independent of the page's compact spacing scale. */
const tracks = {
    regular: { width: 64, height: 28, inset: 3, thumb: 32 },
    regularCompact: { width: 55, height: 24, inset: 3, thumb: 28 },
    small: { width: 46, height: 20, inset: 2, thumb: 24 },
    smallCompact: { width: 37, height: 16, inset: 2, thumb: 19 },
    large: { width: 64, height: 32, inset: 4, thumb: 32 },
};

export function switchGeometry(size: string, compact: boolean) {
    const track = size === 'small' ? (compact ? tracks.smallCompact : tracks.small)
        : size === 'large' ? (compact ? tracks.regular : tracks.large)
        : compact ? tracks.regularCompact : tracks.regular;
    const { width, height, inset, thumb } = track;
    return { ...track, thumbHeight: height - inset * 2, travel: width - thumb - inset * 2 };
}

export function switchGlass(style: string | undefined, effect: 'liquid' | 'standard') {
    return style === 'glass' || (!style && effect === 'liquid');
}
