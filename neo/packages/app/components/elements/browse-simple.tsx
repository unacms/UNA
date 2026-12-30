/**
 * Static browse renderer (`browse_simple` in elements/_map).
 *
 * Renders UNA paging links when supplied and maps already-loaded `data.data` items to Unit
 * cards. Views: list (default), row, gallery (`BrowseSimpleView`). Optional
 * `limit_by`.
 *
 * Used as a helper by search-sections, tasks-list, tasks-timers, and UNA
 * blocks of type `browse_simple`.
 *
 * Differs from:
 * - browse.js / browse-list.js — those load pages from UNA, virtualize, and
 *   subscribe to realtime updates.
 */
// @ts-nocheck
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import Unit from 'app/components/unit'
import GuestPaging from './guest-paging'
import BrowseRow from './browse-row'
import { SuggestionPreview } from 'app/components/units/suggestion-preview'
import Galery from 'app/ui/molecules/content/gallery'
import EmptyState from 'app/ui/molecules/misc/empty-state'
import { View } from 'app/design/view'
import { layoutForList } from 'app/customization/functions'
import { UNIFIED_CARD_LIST_SURFACE_CLASS } from 'app/lib/list-layout'
import { BlockWrapper } from 'app/components/block-wrapper'
import {
    hasAnyBrowseSimpleItems,
    normalizeBrowseSimpleTabs,
    pickBrowseSimpleTab,
    withTabHeaderMenu,
} from './browse-simple-tabs'

export const BrowseSimpleView = {
    Row: 'row',
    Galery: 'galery',
    Gallery: 'gallery',
    List: 'list'
} as const;

export type BrowseSimpleViewType = typeof BrowseSimpleView[keyof typeof BrowseSimpleView];

interface BrowseProps {
    unitMode?: string;
    data: {
        unit?: string;
        module?: string;
        object_id?: string | number;
        view?: string;
        data: any[];
        active_tab?: string;
        tabs?: Array<{ name: string; title: string; data: any }>;
        empty_state?: any;
    };
    limit_by?: number;
    view?: BrowseSimpleViewType;
    autoscroll?: boolean;
    blockWrapperProps?: any;
    /** Stable row key for lists that remove items locally; defaults to the index. */
    getItemKey?: (item: any) => string | number | null | undefined;
}

export default function Browse({ unitMode, data, limit_by, view, autoscroll, blockWrapperProps, getItemKey }: BrowseProps) {
    const { t } = useTranslation();
    const rawData = data && typeof data === 'object' ? data : {};
    const tabs = normalizeBrowseSimpleTabs(rawData.tabs);
    const hasTabs = tabs.length > 1;
    const [selectedTab, setSelectedTab] = useState<string | undefined>(() =>
        pickBrowseSimpleTab(tabs, rawData.active_tab)?.name
    );

    const activeTab = hasTabs ? pickBrowseSimpleTab(tabs, selectedTab) : undefined;
    const normalizedData = activeTab ? activeTab.data : rawData;
    const sourceItems = Array.isArray(normalizedData.data) ? normalizedData.data : [];
    const normalizedLimit = typeof limit_by === 'number' && limit_by > 0 ? limit_by : undefined;
    const unitType = normalizedData.unit === 'mixed' ? 'general-profile-list' : (normalizedData.unit || '');
    const layout = layoutForList(normalizedData.module, unitMode);
    const limitedData = normalizedLimit ? sourceItems.slice(0, normalizedLimit) : sourceItems;

    // A page block with nothing to list ("Who to follow" with no one to suggest) is left out, as UNA's site leaves
    // out a block without content; its title alone would read as still loading. For a tabbed preview, keep the block
    // while at least one tab has items so switching to an empty tab shows an empty state inside the block.
    if (hasTabs) {
        if (!hasAnyBrowseSimpleItems(tabs) && blockWrapperProps)
            return null;
    } else if (!sourceItems.length && blockWrapperProps) {
        return null;
    }

    const wrapperProps =
        hasTabs && activeTab && blockWrapperProps
            ? {
                  ...blockWrapperProps,
                  block: withTabHeaderMenu(blockWrapperProps.block, tabs, activeTab.name, setSelectedTab),
              }
            : blockWrapperProps;

    const effectiveView = view || normalizedData?.params?.view;
    const isForumList =
        normalizedData.module === 'bx_forum' &&
        effectiveView !== BrowseSimpleView.Row &&
        effectiveView !== BrowseSimpleView.Galery &&
        effectiveView !== BrowseSimpleView.Gallery;
    const isForumRow =
        normalizedData.module === 'bx_forum' &&
        effectiveView === BrowseSimpleView.Row;

    const isSuggestionPreview = unitType === 'general-profile-list' &&
        limitedData.some(item => item?.suggestion_count !== undefined);
    const cards = limitedData.map((item, index) => {
        const unitProps = {
            unit: unitType,
            mode: unitMode,
            module: normalizedData.module || '',
            object_id: normalizedData.object_id || '',
            view: normalizedData.view || '',
            ...(isForumRow ? { unitType: 'small' } : null),
            ...(isForumList ? { inCompactList: true, listIndex: index, listCount: limitedData.length } : null),
            data: item
        };

        // Keep the action state with its profile when a preview rotates.
        const itemKey = getItemKey?.(item) ?? (isSuggestionPreview && item?.id != null ? `${item.module}:${item.id}` : index);
        const unitElement = <Unit key={`item${itemKey}`} {...unitProps} />;

        return { key: String(itemKey), card: unitElement };
    });

    const items = cards.map(({ card }) => card);

    let content;
    if (hasTabs && !sourceItems.length) {
        content = (
            <EmptyState
                state={normalizedData.empty_state}
                fallbackTitle={t('Nothing here yet')}
                fill={false}
            />
        );
    } else if (effectiveView === BrowseSimpleView.Galery || effectiveView === BrowseSimpleView.Gallery) {
        content = <Galery autoscroll={autoscroll} items={items} />;
    } else if (effectiveView === BrowseSimpleView.Row) {
        content = (
            <BrowseRow
                items={cards}
                itemClassName={isForumRow ? 'w-72 sm:w-80 shrink-0 p-2' : (layout || 'w-full')}
                fixedWidth={isForumRow}
            />
        );
    } else if (isSuggestionPreview) {
        content = <SuggestionPreview layout={layout}>{items}</SuggestionPreview>;
    } else if (isForumList) {
        content = (
            <View className={`@container/list ${UNIFIED_CARD_LIST_SURFACE_CLASS}`}>
                {items}
            </View>
        );
    } else {
        content = <View className="w-full gap-0.5">{items}</View>;
    }
    return (
        <BlockWrapper {...wrapperProps}>
            {content}
            {!hasTabs && !normalizedLimit && normalizedData.guest_pagination
                ? <GuestPaging links={normalizedData.guest_pagination} />
                : null}
        </BlockWrapper>
    );
}
