/**
 * Pure helpers for tabbed `browse_simple` overview blocks (such as Discussions'
 * "My discussions" with Created / Commented tabs): tab normalization, selection,
 * empty-block detection, and building the BlockWrapper header switcher menu.
 */

export type BrowseSimpleEmptyState = {
    icon?: string;
    title?: string;
    text?: string;
    buttons?: Array<{
        title: string;
        link: string;
        style?: 'primary' | 'secondary';
        action?: 'compose' | 'create_menu';
    }>;
    custom?: boolean;
};

export type BrowseSimpleTabPayload = {
    unit?: string;
    module?: string;
    object_id?: string | number;
    view?: string;
    data?: unknown[];
    params?: { view?: string; [key: string]: unknown };
    empty_state?: BrowseSimpleEmptyState | null;
};

export type BrowseSimpleTab = {
    name: string;
    title: string;
    data: BrowseSimpleTabPayload;
};

export type BlockHeaderMenuItem = {
    id?: string | number;
    name: string;
    title: string;
    pressed?: boolean;
    onPress?: () => void;
    [key: string]: unknown;
};

export function normalizeBrowseSimpleTabs(raw: unknown): BrowseSimpleTab[] {
    if (!Array.isArray(raw)) return [];
    const result: BrowseSimpleTab[] = [];
    for (const entry of raw) {
        if (!entry || typeof entry !== 'object') continue;
        const candidate = entry as Record<string, unknown>;
        const name = typeof candidate.name === 'string' ? candidate.name.trim() : '';
        const title = typeof candidate.title === 'string' ? candidate.title.trim() : '';
        if (!name || !title) continue;
        const payload =
            candidate.data && typeof candidate.data === 'object'
                ? (candidate.data as BrowseSimpleTabPayload)
                : { data: [] };
        result.push({ name, title, data: payload });
    }
    return result;
}

export function hasAnyBrowseSimpleItems(tabs: readonly BrowseSimpleTab[]): boolean {
    return tabs.some((tab) => Array.isArray(tab.data.data) && tab.data.data.length > 0);
}

/**
 * Resolves which tab should be active: the requested one when present in `tabs`,
 * otherwise the first tab that has items, otherwise the first tab.
 */
export function pickBrowseSimpleTab(
    tabs: readonly BrowseSimpleTab[],
    requested?: string | null
): BrowseSimpleTab | undefined {
    if (!tabs.length) return undefined;
    if (requested) {
        const match = tabs.find((tab) => tab.name === requested);
        if (match) return match;
    }
    return tabs.find((tab) => Array.isArray(tab.data.data) && tab.data.data.length > 0) ?? tabs[0];
}

/**
 * Returns a shallow copy of `baseBlock` with the switcher tabs prepended to its
 * header menu (`block.menu.items`). Never mutates `baseBlock`.
 */
export function withTabHeaderMenu(
    baseBlock: Record<string, unknown> | undefined,
    tabs: readonly BrowseSimpleTab[],
    activeTabName: string,
    onSelect: (name: string) => void
): Record<string, unknown> | undefined {
    if (!baseBlock || tabs.length < 2) return baseBlock;

    const existingMenu =
        baseBlock.menu && typeof baseBlock.menu === 'object'
            ? (baseBlock.menu as { items?: BlockHeaderMenuItem[]; [key: string]: unknown })
            : undefined;
    const existingItems = Array.isArray(existingMenu?.items) ? existingMenu.items : [];

    const tabItems: BlockHeaderMenuItem[] = tabs.map((tab) => ({
        name: `tab-${tab.name}`,
        title: tab.title,
        pressed: tab.name === activeTabName,
        onPress: () => onSelect(tab.name),
    }));

    return {
        ...baseBlock,
        menu: {
            ...existingMenu,
            items: [...tabItems, ...existingItems],
        },
    };
}
