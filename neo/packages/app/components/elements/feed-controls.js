import { Platform } from 'react-native'
import { useTranslation } from 'react-i18next'
import { BlockWrapper } from 'app/components/block-wrapper'
import { useLayoutSettings } from 'app/context/layout-settings'
import { useScreenTier } from 'app/context/measure'
import { usePref, setPref } from 'app/context/prefs'
import { useCurrentUser } from 'app/context/user'
import { NeoButton, NeoButtonGroup } from 'app/design/controls'
import { View, ScrollView } from 'app/design/view'
import { blockFeeds, pickFeedType, switchedParams, unaDefaultFeed } from 'app/lib/feed-switcher'
import { isHiddenOn } from 'app/lib/hidden-on'
import { appSetting } from 'app/lib/util'

export function FeedSegments({ items, selected, onSelect, label }) {
    const { t } = useTranslation()
    if (items.length < 2) return null
    return (
        <View className="max-w-full">
            <ScrollView horizontal className="scrollbar-hide">
                <NeoButtonGroup controlSize="small" accessibilityLabel={label}>
                    {items.map(item => (
                        <NeoButton key={item.name} label={item.showTitle ? t(item.title) : undefined}
                            accessibilityLabel={t(item.title)} image={item.icon} selected={selected === item.name}
                            onPress={() => onSelect(item.name)} />
                    ))}
                </NeoButtonGroup>
            </ScrollView>
        </View>
    )
}

function FeedDensity({ units, feedUnit, update }) {
    const { t } = useTranslation()
    return (
        <NeoButtonGroup controlSize="small" accessibilityLabel={units.map(unit => t('feed_unit_' + unit)).join(' / ')}>
            {units.map(unit => (
                <NeoButton key={unit} image={unit === 'small' ? 'Rows2' : 'List'}
                    accessibilityLabel={t('feed_unit_' + unit)} selected={feedUnit === unit}
                    onPress={() => update({ feed_unit: unit })} />
            ))}
        </NeoButtonGroup>
    )
}

export function SwitchableFeed({ List, ...props }) {
    const { block, data, legacyFeeds, exProps, blockWrapperProps } = props
    const { currentUser } = useCurrentUser()
    const { feedUnit, updateLayoutSettings } = useLayoutSettings()
    const tier = useScreenTier()
    const saved = usePref('feedByBlock')
    const key = [currentUser?.id ?? 0, props.uri, block.id].join('/')
    const follow = appSetting('feed', 'follow_una') !== false
    const feeds = data.feeds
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
            <View className="py-3 px-4 sm:px-0">
                <BlockWrapper {...blockWrapperProps} listShell contentOnly={false} standaloneActions={actions} />
            </View>
        </>
    )
    const source = legacyFeeds?.[selected]
    const browse = source?.content[0].data ?? data
    const params = source ? browse.params : switchedParams(data.params, feeds, selected)
    const web = Platform.OS === 'web'
    return (
        <>
            {web && header}
            <List {...props} key={key + '/' + selected} data={browse} params={params} unitMode={feedUnit}
                block={source ?? block} blockWrapperProps={{ ...blockWrapperProps, block: source ?? block }}
                exProps={{ ...exProps, headerBlocks: web ? undefined : header }} />
        </>
    )
}
