const PAD = 8;
const GAP = 10;

export function tooltipPosition(
    anchor: Pick<DOMRect, 'top' | 'bottom' | 'left' | 'width'>,
    bubble: Pick<DOMRect, 'width' | 'height'>,
    width: number,
    height: number,
    side: 'top' | 'bottom',
) {
    const above = anchor.top - bubble.height - GAP;
    const below = anchor.bottom + GAP;
    const fitsTop = above >= PAD;
    const fitsBottom = below + bubble.height <= height - PAD;
    if ((!fitsTop && !fitsBottom) || anchor.bottom <= 0 || anchor.top >= height || !anchor.width) return null;

    const top = fitsTop && (side === 'top' || !fitsBottom) ? above : below;
    const centered = anchor.left + (anchor.width - bubble.width) / 2;
    const left = Math.max(PAD, Math.min(centered, width - bubble.width - PAD));
    return { top, left };
}
