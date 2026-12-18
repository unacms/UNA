type Insets = { top?: number; right?: number; bottom?: number; left?: number };

/**
 * RN 0.88 (Fabric) accepts `hitSlop` only as an insets object with numeric sides: a number, or a
 * side left `undefined`, is logged as "Unsupported EdgeInsets type" and the whole hitSlop is dropped.
 * A number becomes insets; sides without a number are left out.
 */
export function normalizeHitSlop(hitSlop: unknown): Insets | undefined {
    if (hitSlop == null) return undefined;
    if (typeof hitSlop === 'number') {
        return { top: hitSlop, right: hitSlop, bottom: hitSlop, left: hitSlop };
    }
    if (typeof hitSlop !== 'object') return undefined;
    const source = hitSlop as Record<string, unknown>;
    const sides: Insets = {};
    for (const side of ['top', 'right', 'bottom', 'left'] as const) {
        const value = source[side];
        if (typeof value === 'number') sides[side] = value;
    }
    return Object.keys(sides).length ? sides : undefined;
}
