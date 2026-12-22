export type LeftColumnBlock = {
    id?: string | number | null;
    data?: {
        hidden_on?: unknown;
        config_api?: {
            use_as_filter?: unknown;
            stack_on_mobile?: unknown;
            use_as_menu?: unknown;
        } | null;
        [key: string]: unknown;
    } | null;
    [key: string]: unknown;
};

export type LeftColumnVisibility = {
    tier?: string | null;
    isApp?: boolean;
};

function isHiddenOnTier(hiddenOn: unknown, tier: string, isApp: boolean): boolean {
    if (!Array.isArray(hiddenOn)) return false;
    return hiddenOn.includes(tier) || (isApp && hiddenOn.includes('mobile-app'));
}

/**
 * Filter left-column blocks by UNA's `hidden_on` (`phone`, `tablet`, `desktop`, `mobile-app`)
 * so blocks hidden at the current screen tier never spawn mobile Filters triggers or dropdowns.
 */
export function filterVisibleLeftColumnItems<T extends LeftColumnBlock>(
    items: readonly T[] | null | undefined,
    { tier, isApp = false }: LeftColumnVisibility = {}
): T[] {
    return (items || []).filter((item) => {
        const hiddenOn = item?.data?.hidden_on;
        if (!Array.isArray(hiddenOn) || !hiddenOn.length) return true;
        if (tier) return !isHiddenOnTier(hiddenOn, tier, isApp);
        return !(isApp && hiddenOn.includes('mobile-app'));
    });
}

/** Left-column blocks visible at the given screen tier (default phone) and not excluded. */
export function filterMobileLeftColumnItems<T extends LeftColumnBlock>(
    items: readonly T[] | null | undefined,
    excludedIds?: ReadonlySet<string | number> | null,
    { tier = 'phone', isApp = false }: LeftColumnVisibility = {}
): T[] {
    return filterVisibleLeftColumnItems(items, { tier, isApp }).filter((item) => {
        if (excludedIds && item?.id != null && excludedIds.has(item.id)) return false;
        return true;
    });
}

/** A filter form (block App config `use_as_filter`, e.g. a Search tab's form). */
export function isLeftColumnFilterFormBlock(item: LeftColumnBlock | null | undefined): boolean {
    return !!item?.data?.config_api?.use_as_filter;
}

/** Keep content above the list when the left panel collapses on web or native. */
export function stacksAboveList(item: LeftColumnBlock | null | undefined): boolean {
    return isLeftColumnFilterFormBlock(item) || !!item?.data?.config_api?.stack_on_mobile;
}

/**
 * Split visible left-column blocks into top-menu dropdowns (`use_as_menu`) vs Filters sheet blocks.
 * Blocks hidden on the current screen tier are dropped first.
 */
export function partitionVisibleLeftColumn<T extends LeftColumnBlock>(
    leftColumnContent: readonly T[] | null | undefined,
    layoutName: string | null | undefined,
    hasDropdownLinks: (item: T) => boolean,
    visibility: LeftColumnVisibility = {}
): { menuBlocks: T[]; filterBlocks: T[] } {
    const visibleItems = filterVisibleLeftColumnItems(leftColumnContent, visibility);
    const menuBlocks = visibleItems.filter(
        (item) =>
            !stacksAboveList(item) &&
            !!item?.data?.config_api?.use_as_menu &&
            hasDropdownLinks(item)
    );
    const filterBlocks = visibleItems.filter((item) => {
        if (stacksAboveList(item)) return false;
        if (layoutName !== 'navigator') return false;
        if (!item?.data?.config_api?.use_as_menu) return true;
        return !hasDropdownLinks(item);
    });
    return { menuBlocks, filterBlocks };
}

/** The server does not know the screen tier. Only the plain profile info
 * block can be shown below the panel breakpoint without guessing visibility. */
export function canStackGuestProfileInfo(items?: readonly LeftColumnBlock[]): boolean {
    if (items?.length !== 1) return false;
    const data = items[0]?.data;
    if (!data || isLeftColumnFilterFormBlock(items[0]) || data.config_api?.use_as_menu) return false;
    if (data.hidden_on && (!Array.isArray(data.hidden_on) || data.hidden_on.length)) return false;
    return Array.isArray(data.content) && data.content.length === 1 && data.content[0]?.type === 'entity_info';
}
