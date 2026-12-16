export interface EmptyStateVisibilityInput {
    hideEmptyMsg?: boolean;
    hasRequestUrl?: boolean;
    listReady?: boolean;
    hasNextPage?: boolean;
    isPending?: boolean;
    isEmpty?: boolean;
    isBlankTab?: boolean;
}

export interface BrowseEmptyStateData {
    custom?: boolean;
    icon?: string;
    title?: string;
    text?: string;
    buttons?: Array<Record<string, unknown>>;
    [key: string]: unknown;
}

/**
 * Whether a browse list should render its empty state ("Nothing here yet").
 * Checks `hasNextPage !== true` instead of strict `hasNextPage === false` so a
 * settled query where TanStack left `hasNextPage` undefined (e.g. error or
 * cursorless empty response) still reveals the empty state instead of hanging.
 */
export function shouldShowEmptyState({
    hideEmptyMsg = false,
    hasRequestUrl = false,
    listReady = false,
    hasNextPage,
    isPending = false,
    isEmpty = false,
    isBlankTab = false,
}: EmptyStateVisibilityInput): boolean {
    if (hideEmptyMsg) return false;
    if (isBlankTab) return true;
    return Boolean(hasRequestUrl && listReady && hasNextPage !== true && !isPending && isEmpty);
}

/**
 * Pick the empty state descriptor: a block's custom Studio override wins over
 * later API responses, otherwise the latest API response wins over the initial
 * page block descriptor.
 */
export function resolveBrowseEmptyState(
    pageEmptyState?: BrowseEmptyStateData | null,
    responseEmptyState?: BrowseEmptyStateData | null,
): BrowseEmptyStateData | null {
    if (pageEmptyState?.custom) return pageEmptyState;
    return responseEmptyState ?? pageEmptyState ?? null;
}

/** An explicit empty first page, never a missing payload or an empty slice of a longer thread. */
export function hasEmptyCommentPage(page?: { total_count?: unknown; data?: unknown } | null): boolean {
    return page?.total_count === 0 && Array.isArray(page.data) && page.data.length === 0;
}
