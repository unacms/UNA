import { useState } from 'react'
import { Platform } from 'react-native'
import { useLayoutSettings } from 'app/context/layout-settings'
import { useScreenTier } from 'app/context/measure'
import { isHiddenOn } from 'app/lib/hidden-on'
import ReputationAvatar from './reputation-avatar'
import { FeedSegments } from './feed-controls'
import { Row, View } from 'app/design/view'
import { Text } from 'app/design/typography'
import { Icon } from 'app/ui/atoms/icon'
import Image from 'app/ui/atoms/image'
import Link from 'app/ui/atoms/link'
import { BlockWrapper } from 'app/components/block-wrapper'

const accent = 'text-teal-700 dark:text-teal-300'
const action = `text-sm font-semibold ${accent}`

const metals = {
    bronze: ['#f7ddc6', '#8b431d'],
    silver: ['#dfe6ef', '#465970'],
    gold: ['#ffe49c', '#805005'],
}

export function LevelBadge({ data }) {
    const { densityPref } = useLayoutSettings()
    const badgeSize = densityPref === 'compact' ? 40 : 44
    const [backgroundColor, color] = metals[data.metal] ?? ['#e8e9ed', '#454854']
    return (
        <View
            className="shrink-0 rounded-full items-center justify-center"
            style={{ backgroundColor, width: badgeSize, height: badgeSize }}
        >
            {data.image ? (
                <Image src={data.image} alt="" className="w-6 h-6" view="contain" />
            ) : (
                <Icon icon={data.icon} size={24} color={color} />
            )}
        </View>
    )
}

export function HomeScore({ data, blockWrapperProps }) {
    const [narrow, setNarrow] = useState(true)
    return (
        <BlockWrapper {...blockWrapperProps}>
            <View className="gap-4" onLayout={({ nativeEvent }) => setNarrow(nativeEvent.layout.width < 240)}>
                <Row className="items-center gap-3">
                    <LevelBadge data={data} />
                    <View className="flex-1">
                        <Text className="text-lg font-semibold text-foreground">{data.level}</Text>
                        <Text className="text-sm text-muted-foreground">{data.name}</Text>
                    </View>
                </Row>
                <Row>
                    {data.counts.map(({ title, score }, index) => (
                        <View key={title} className="flex-1 min-w-0">
                            <View className={index ? (narrow ? 'border-s border-border ps-1' : 'border-s border-border ps-3') : ''}>
                                <Text className="text-xs text-muted-foreground">{title}</Text>
                                <Text adjustsFontSizeToFit className={`font-bold tabular-nums ${score.length > 5 ? 'text-base' : narrow ? 'text-lg' : 'text-2xl'} ${index ? accent : 'text-foreground'}`}>
                                    {score}
                                </Text>
                            </View>
                        </View>
                    ))}
                </Row>
                {!!data.progress && (
                    <View className="gap-2 rounded-xl bg-teal-600/10 p-3">
                        <View className="h-2 rounded-full bg-teal-600/15">
                            <View className="h-2 rounded-full bg-teal-700 dark:bg-teal-300" style={{ width: `${data.percent}%` }} />
                        </View>
                        <Text className="text-sm font-semibold text-foreground">{data.progress}</Text>
                    </View>
                )}
                <Row className="justify-between flex-wrap gap-2 border-t border-border pt-3">
                    <Link href={data.history_url}><Text className={action}>{data.history}</Text></Link>
                    <Link href={data.levels_url}><Text className={action}>{data.levels}</Text></Link>
                </Row>
            </View>
        </BlockWrapper>
    )
}

export function HomeLeaders({ data, blockWrapperProps }) {
    const [selected, setSelected] = useState(0)
    const tier = useScreenTier()
    if (isHiddenOn(data.hidden_on, tier, Platform.OS !== 'web')) return null
    const rows = data.tabs[selected].rows
    return (
        <BlockWrapper
            {...blockWrapperProps}
            config={{
                header_more_url: data.url,
                header_more_text: data.more,
                ...blockWrapperProps.config,
            }}
        >
            <View className="gap-4">
                <FeedSegments
                    stretch
                    label={data.title}
                    items={data.tabs.map(({ title }, index) => ({ name: String(index), title, showTitle: true }))}
                    selected={String(selected)}
                    onSelect={name => setSelected(Number(name))}
                />
                {!rows.length && <Text className="text-muted-foreground">{data.empty}</Text>}
                {rows.map(({ profile, position, label, score, me }, index) => (
                    <Row key={profile.id} className={`gap-3 items-center ${index === 3 ? 'border-t border-border pt-4' : ''}`}>
                        <ReputationAvatar profile={profile} position={position} />
                        <View className="flex-1 min-w-0">
                            <Link href={profile.url}>
                                <Text numberOfLines={1} className={me ? action : 'text-sm text-foreground'}>{label}</Text>
                            </Link>
                        </View>
                        <Text className={me ? action : 'text-sm font-semibold text-foreground'}>{score}</Text>
                    </Row>
                ))}
            </View>
        </BlockWrapper>
    )
}
