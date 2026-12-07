/**
 * A grid item shorter than this is still empty (its lazy unit chunk is loading
 * and only the `min-h-px` wrapper or cell padding is measured).
 */
export const EMPTY_GRID_ITEM_PX = 24;

/**
 * Height delta large enough to warrant asking VirtuosoGrid to re-measure its
 * first item dimensions once its dynamic unit chunk finishes hydrating.
 */
export const GRID_HEIGHT_CHANGE_THRESHOLD_PX = 8;

/** Whether a measured grid cell height represents a real hydrated card. */
export function hasMeasuredGridItem(height: number): boolean {
    return Number.isFinite(height) && height >= EMPTY_GRID_ITEM_PX;
}

/**
 * Whether a grid cell's height transition means VirtuosoGrid cached stale
 * dimensions (for example, `1px` while hidden/unhydrated) and needs a layout
 * re-measure so Column 1 is never left blank until a viewport resize.
 */
export function shouldTriggerGridRemeasure(prevHeight: number, nextHeight: number): boolean {
    if (!hasMeasuredGridItem(nextHeight)) return false;
    if (!hasMeasuredGridItem(prevHeight)) return true;
    return Math.abs(nextHeight - prevHeight) >= GRID_HEIGHT_CHANGE_THRESHOLD_PX;
}
