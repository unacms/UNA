/**
 * Pure helpers for the collapsible, horizontally scrollable EditorToolbar.
 * Kept framework-free so they can be unit-tested with `node --test`.
 */

export type ToolbarScrollEdges = {
    canScrollStart: boolean
    canScrollEnd: boolean
}

const SCROLL_EDGE_EPSILON = 2

/**
 * Resolve whether the formatting bar should be visible.
 * Controlled `open` wins over internal `uncontrolledOpen`; active HTML source
 * view forces the bar open so the user can always toggle back out of source mode.
 */
export function resolveToolbarOpen({
    open,
    uncontrolledOpen,
    sourceActive = false,
}: {
    open?: boolean
    uncontrolledOpen: boolean
    sourceActive?: boolean
}): boolean {
    if (sourceActive) return true
    return typeof open === 'boolean' ? open : uncontrolledOpen
}

/**
 * Determine which horizontal edges of the scrollable toolbar currently overflow.
 */
export function getToolbarScrollEdges(
    scrollLeft: number,
    scrollWidth: number,
    clientWidth: number,
): ToolbarScrollEdges {
    if (scrollWidth <= clientWidth + SCROLL_EDGE_EPSILON) {
        return { canScrollStart: false, canScrollEnd: false }
    }
    const maxScroll = scrollWidth - clientWidth
    return {
        canScrollStart: scrollLeft > SCROLL_EDGE_EPSILON,
        canScrollEnd: scrollLeft < maxScroll - SCROLL_EDGE_EPSILON,
    }
}

/**
 * Build a CSS `mask-image` gradient that softly fades only the overflowing edge(s)
 * of the scrollable toolbar. Works cleanly on both light/dark and translucent glass surfaces.
 */
export function getToolbarScrollMask({ canScrollStart, canScrollEnd }: ToolbarScrollEdges): string | undefined {
    if (!canScrollStart && !canScrollEnd) return undefined
    if (canScrollStart && canScrollEnd) {
        return 'linear-gradient(to right, transparent 0, black 20px, black calc(100% - 20px), transparent 100%)'
    }
    if (canScrollStart) {
        return 'linear-gradient(to right, transparent 0, black 20px, black 100%)'
    }
    return 'linear-gradient(to right, black 0, black calc(100% - 20px), transparent 100%)'
}
