import type { ComponentType } from 'react'
import type { ElementProps } from 'app/components/block'
import type { FeedListItem, UnaFeeds } from 'app/lib/feed-switcher'
import { Platform } from 'react-native'
import { useTranslation } from 'react-i18next'
import { BlockWrapper } from 'app/components/block-wrapper'
import { useLayoutSettings } from 'app/context/layout-settings'
import { useScreenTier } from 'app/context/measure'
import { usePref, setPref } from 'app/context/prefs'
import { useCurrentUser } from 'app/context/user'
import { SegmentTrack, SelectionItem } from 'app/design/controls/selection-control'
import { View, ScrollView } from 'app/design/view'
import { blockFeeds, pickFeedType, switchedParams, unaDefaultFeed } from 'app/lib/feed-switcher'
import { isHiddenOn } from 'app/lib/hidden-on'
import { appSetting } from 'app/lib/util'

type SegmentProps = {
    items: FeedListItem[]
    selected: string
    onSelect: (name: string) => void
    label?: string
    stretch?: boolean
}

export function FeedSegments({ items, selected, onSelect, label, stretch }: SegmentProps) {
    const { t } = useTranslation()
    if (items.length < 2) return null
    const track = (
        <SegmentTrack label={label} stretch={stretch}>
            {items.map(item => (
                <SelectionItem key={item.name} label={item.showTitle ? t(item.title ?? item.name) : undefined}
                    accessibilityLabel={t(item.title ?? item.name)} icon={item.icon} selected={selected === item.name}
                    stretch={stretch} onPress={() => onSelect(item.name)} />
            ))}
        </SegmentTrack>
    )
    if (stretch) return track
    return (
        <View className="max-w-full">
            <ScrollView horizontal className="scrollbar-hide -m-1" contentContainerClassName="p-1">
                {track}
            </ScrollView>
        </View>
    )
}

function FeedDensity({ units, feedUnit, update }: {
    units: string[]
    feedUnit: string
    update: (next: { feed_unit: string }) => void
}) {
    const { t } = useTranslation()
    return (
        <SegmentTrack label={units.map(unit => t('feed_unit_' + unit)).join(' / ')}>
            {units.map(unit => (
                <SelectionItem key={unit} icon={unit === 'small' ? 'Rows2' : 'LayoutList'}
                    accessibilityLabel={t('feed_unit_' + unit)} selected={feedUnit === unit}
                    onPress={() => update({ feed_unit: unit })} />
            ))}
        </SegmentTrack>
    )
}

type FeedData = { params: Record<string, unknown>; feeds?: UnaFeeds | null }
type FeedProps = Omit<ElementProps, 'data'> & {
    List: ComponentType<ElementProps>
    legacyFeeds?: Record<string, ElementProps['block'] & { content: [{ data: FeedData }] }>
    data: FeedData
}

export function SwitchableFeed({ List, ...props }: FeedProps) {
    const { block, data, legacyFeeds, exProps, blockWrapperProps } = props
    const { currentUser } = useCurrentUser()
    const { feedUnit, updateLayoutSettings } = useLayoutSettings()
    const tier = useScreenTier()
    const saved = usePref('feedByBlock')
    const key = [currentUser ? currentUser.id : 0, props.uri, block.id].join('/')
    const follow = appSetting('feed', 'follow_una') !== false
    const feeds: FeedData['feeds'] = data.feeds
    const items = blockFeeds(feeds, appSetting('feed', 'list'), follow)
        .filter(item => !legacyFeeds || legacyFeeds[item.name])
    if (!items.length || isHiddenOn(block.hidden_on, tier, Platform.OS !== 'web')) return exProps?.headerBlocks ?? null

    const defaultFeed = follow && feeds ? unaDefaultFeed(feeds) : appSetting('feed', 'default_feed')
    const selected = pickFeedType(saved[key], items, defaultFeed)
    const units = appSetting('layout', 'avaliable_feed_units') ?? []
    const actions = items.length > 1 || units.length > 1 ? (
        <>
            <FeedSegments items={items} selected={selected} label={block.title}
                onSelect={name => setPref('feedByBlock', { ...saved, [key]: name })} />
            {units.length > 1 && <FeedDensity units={units} feedUnit={feedUnit} update={updateLayoutSettings} />}
        </>
    ) : null
    const header = (
        <>
            {exProps?.headerBlocks}
            <BlockWrapper {...blockWrapperProps} listShell contentOnly={false} standaloneActions={actions} />
        </>
    )
    const source = legacyFeeds?.[selected]
    const browse = source?.content[0].data ?? data
    const params = source ? browse.params : switchedParams(data.params, feeds, selected)
    // Only a primary native list owns the scroll surface. Nested lists must
    // keep Browse's inline card path, including a second feed on the same page.
    const listOwnsHeader = Platform.OS !== 'web' && !!exProps?.headerBlocks
    return (
        <>
            {!listOwnsHeader && header}
            <List {...props} key={key + '/' + selected} data={browse} params={params} unitMode={feedUnit}
                block={source ?? block} blockWrapperProps={{ ...blockWrapperProps, block: source ?? block }}
                exProps={{ ...exProps, headerBlocks: listOwnsHeader ? header : undefined }} />
        </>
    )
}
