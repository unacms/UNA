import { View, Row } from 'app/design/view'
import { Text } from 'app/design/typography'
import Link from 'app/ui/atoms/link'
import Time from 'app/ui/atoms/time'
import Profile from 'app/ui/molecules/profile/profile'
import { LevelBadge } from './reputation-home'
import ReputationAvatar from './reputation-avatar'
import { ActivityIndicator } from 'react-native'
import { InputWithIcons, Modal, NeoButton } from 'app/design/controls'
import { useDebouncedValue } from '@tanstack/react-pacer'
import { SEARCH_DEBOUNCE_MS } from 'app/lib/search-debounce'
import { FeedSegments } from './feed-controls'
import { useState, useCallback, useMemo } from 'react'
import { keepPreviousData, useQueries } from '@tanstack/react-query'
import { useFetch, fetchQueryOptions } from 'app/lib/hooks/use-fetch'
import Tabs from 'app/ui/molecules/tabs/tabs'
import {
    Table,
    TableHeader,
    TableBody,
    TableRow,
    TableHead,
    TableCell,
    TableHeaderText,
    TableCellText,
} from 'app/ui/molecules/page/table'
import Badge from 'app/ui/molecules/profile/badge'
import { Loading } from 'app/customization/loading'
import { renderForm } from 'app/components/elements/form'
import { BlockWrapper } from 'app/components/block-wrapper'
import { useTranslation } from 'react-i18next'
import GuestPaging from './guest-paging'

function PointValue({ value }) {
    const color = Number(value) > 0 ? 'text-teal-700 dark:text-teal-300' : Number(value) < 0 ? 'text-foreground' : 'text-muted-foreground'
    return <Text className={`text-sm tabular-nums font-semibold ${color}`}>{value}</Text>
}

export function ReputationActions({ data, blockWrapperProps, guest_pagination, headings, legend }) {
    const { t } = useTranslation()
    return (
        <BlockWrapper {...blockWrapperProps} visibleOnEnter={Boolean(guest_pagination)}>
            <Table className="border-0 rounded-none">
                <TableHeader>
                    <TableRow>
                        <TableHead className="flex-2 px-0 h-auto pb-3">
                            <TableHeaderText>{headings?.action ?? t('Action')}</TableHeaderText>
                        </TableHead>
                        {[headings?.active ?? t('Points (active)'), headings?.passive ?? t('Points (passive)')].map((label, index) => (
                            <TableHead key={index} className="flex-1 px-0 h-auto pb-3">
                                <TableHeaderText className="text-center text-xs web:wrap-anywhere">{label}</TableHeaderText>
                            </TableHead>
                        ))}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {data.map((item, index) => (
                        <TableRow key={index} className={index === data.length - 1 ? 'border-b-0' : ''}>
                            <TableCell className="flex-2 px-0 py-2.5 min-w-0">
                                <TableCellText className="flex-1 web:wrap-anywhere">{[item.unit, item.action].filter(Boolean).join(' ')}</TableCellText>
                            </TableCell>
                            <TableCell className="flex-1 px-0 justify-center"><PointValue value={item.points_active} /></TableCell>
                            <TableCell className="flex-1 px-0 justify-center"><PointValue value={item.points_passive} /></TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            {legend ? <Text className="mt-4 text-sm text-muted-foreground web:whitespace-pre-line">{legend}</Text> : null}
            {guest_pagination ? <GuestPaging links={guest_pagination} /> : null}
        </BlockWrapper>
    )
}

export function ReputationSummary({ data, blockWrapperProps }) {
    // The titleless summary card uses the site's total and levels. History and widget tabs keep their detailed view.
    if (Number(blockWrapperProps?.block?.designbox_id) === 13 && data.history_url && data.points_label) {
        return (
            <BlockWrapper {...blockWrapperProps}>
                <View className="items-center gap-2">
                    <Profile {...data.author_data} displayType="unit_wo_info" displaySize="2xl" showOnline />
                    <Text className="text-xl text-center text-secondary-foreground">
                        {data.author_data.display_name}
                    </Text>
                    <Link href={data.history_url}>
                        <Row className="items-baseline gap-2">
                            <Text className="text-2xl font-bold text-secondary-foreground">{data.points}</Text>
                            <Text className="text-secondary-foreground">{data.points_label}</Text>
                        </Row>
                    </Link>
                    <Row className="flex-wrap justify-center gap-4">
                        {data.levels.map((level) => (
                            <Text key={level.name} className="text-secondary-foreground">{level.title}</Text>
                        ))}
                    </Row>
                </View>
            </BlockWrapper>
        )
    }
    if (data.mode === 'simple') {
        return <ReputationSummarySimple data={data} />
    }
    return (
        <View className="flex-auto">
            <ReputationSummarySimple data={data} />
        </View>
    )
}

export function ReputationWidget({ data }) {
    // Tabs without inline `data` load their own; each shows <Loading /> until then.
    const tabQueries = useQueries({
        queries: data.tabs.map((tab) => fetchQueryOptions(tab.data ? null : tab.url)),
    })
    const tabsData = data.tabs.map(({ url, title, data: inline }, index) => ({
        title,
        url,
        index,
        data: inline ?? (tabQueries[index]?.isSuccess ? (tabQueries[index].data?.data?.[0]?.data ?? []) : undefined),
    }))

    // Reorder tabs: leaderboard tabs first, then "You" (summary) tab last
    const reorderedTabs = useMemo(() => {
        const leaderboardTabs = tabsData.filter((item) =>
            item.url.includes('leaderboard')
        )
        const summaryTabs = tabsData.filter(
            (item) => !item.url.includes('leaderboard')
        )
        return [...leaderboardTabs, ...summaryTabs]
    }, [tabsData])

    const preparedTabs = reorderedTabs.map((item) => ({
        ...item,
        key: item.url,
        content: item.url.includes('leaderboard') ? (
            item.data ? (
                <ReputationLeaderboard data={item.data} />
            ) : (
                <View className="h-12">
                    <Loading />
                </View>
            )
        ) : item.data ? (
            <ReputationSummary data={item.data} />
        ) : (
            <View className="h-12">
                <Loading />
            </View>
        ),
    }))

    return (
        <Tabs
            equalWidth
            tabs={preparedTabs}
            size="sm"
            activeTab={reorderedTabs[0]?.url}
        />
    )
}

function ReputationSummarySimple({ data }) {
    const { t } = useTranslation()
    const [isModal, setIsModal] = useState(false)
    const [isModal2, setIsModal2] = useState(false)
    return (
        <View className="w-full">
            <Modal
                scrollable
                title={t('Score rules')}
                onVisible={isModal}
                onClose={() => setIsModal(false)}
            >
                <View className="w-full lg:min-w-md">
                    <ReputationActions data={data.actions_list} />
                </View>
            </Modal>
            <Modal
                scrollable
                title={t('Levels')}
                onVisible={isModal2}
                onClose={() => setIsModal2(false)}
            >
                <View className="w-full lg:min-w-md">
                    <ReputationLevels data={data.levels_list} />
                </View>
            </Modal>
            <View className="flex-auto flex-row gap-3 p-4 w-full ">
                <Profile
                    {...data.author_data}
                    displayType="unit_wo_info"
                    displaySize="xl"
                />

                <View className="flex-auto gap-y-2 justify-center">
                    <Text className="font-semibold text-lg text-foreground">
                        {data.author_data.display_name}
                    </Text>
                    {data.levels.map((item, index) => (
                        <View
                            key={index}
                            className="flex-row gap-3 items-center"
                        >
                            <Badge
                                variant="secondary"
                                data={{ text: item.title, icon: item.icon }}
                            />

                            <NeoButton
                                style="borderless"
                                borderShape="circle"
                                controlSize="mini"
                                image="ListPlus"
                                accessibilityLabel={t('Levels')}
                                classNames={{ root: 'self-center' }}
                                onPress={() => setIsModal2(true)}
                            />
                            <NeoButton
                                style="borderless"
                                borderShape="circle"
                                controlSize="mini"
                                image="Info"
                                accessibilityLabel={t('Score rules')}
                                classNames={{ root: 'self-center' }}
                                onPress={() => setIsModal(true)}
                            />
                        </View>
                    ))}
                </View>
            </View>
            <View className="flex-row gap-3 flex-auto flex-wrap px-2">
                <View className="flex-1   border border-border/60 rounded-xl px-4 py-3">
                    <Text className="text-sm text-muted-foreground mb-1">
                        Total
                    </Text>
                    <Text className="text-2xl font-bold text-foreground">
                        {data.points || 0}
                    </Text>
                </View>
                <View className="flex-1  border border-border/60 rounded-xl px-4 py-3">
                    <Text className="text-sm text-muted-foreground mb-1">
                        7 Days
                    </Text>
                    <Text className="text-2xl font-bold text-foreground">
                        {data.points_7d || 0}
                    </Text>
                </View>
                <View className="flex-1   border border-border/60 rounded-xl px-4 py-3">
                    <Text className="text-sm text-muted-foreground mb-1">
                        30 Days
                    </Text>
                    <Text className="text-2xl font-bold text-foreground">
                        {data.points_30d || 0}
                    </Text>
                </View>
            </View>
        </View>
    )
}

export function ReputationLeaderboard({ data, blockWrapperProps }) {
    // Widget tabs and older sites still supply a plain list.
    if (!data.periods) return <LeaderboardList data={data} />
    return <Standings data={data} blockWrapperProps={blockWrapperProps} />
}

function Standings({ data, blockWrapperProps }) {
    const { t } = useTranslation()
    const [period, setPeriod] = useState(String(data.days))
    const [search, setSearch] = useState('')
    const [term] = useDebouncedValue(search.trim(), { wait: SEARCH_DEBOUNCE_MS })
    const url = period !== String(data.days) || term
        ? data.request_url + encodeURIComponent(JSON.stringify({
            standings: true, context_id: data.context_id, days: Number(period), username: term,
        }))
        : null
    const { data: response, isFetching, isError } = useFetch(url, { placeholderData: keepPreviousData })
    const result = url ? response?.data ?? (isFetching ? data : undefined) : data
    const { labels } = data
    const { profiles } = result ?? {}
    const viewer = result?.viewer ?? (data.viewer ? { rank: '—', points: '—' } : null)

    return (
        <BlockWrapper {...blockWrapperProps}>
            <View className="w-full max-w-3xl mx-auto gap-4">
                <FeedSegments
                    stretch
                    label={labels.title}
                    items={data.periods.map(({ period, title }) => ({ name: String(period), title, showTitle: true }))}
                    selected={period}
                    onSelect={setPeriod}
                />
                {viewer && (
                    <Row className="items-center justify-between rounded-xl bg-teal-600/10 p-4">
                        {[[labels.rank, viewer.rank], [labels.points, viewer.points]].map(([label, value], index) => (
                            <View key={label} className={index ? 'items-end gap-1' : 'gap-1'}>
                                <Text className="text-sm text-teal-700 dark:text-teal-300">{label}</Text>
                                <Text className="text-2xl font-bold text-teal-700 dark:text-teal-300 tabular-nums">{value}</Text>
                            </View>
                        ))}
                    </Row>
                )}
                <InputWithIcons
                    size="regular" startDecorator="Search" placeholder={labels.search} accessibilityLabel={labels.search}
                    value={search} onChangeText={setSearch} autoCapitalize="none" autoCorrect={false} returnKeyType="search"
                />
                {isFetching && <ActivityIndicator />}
                {isError && <Text className="text-muted-foreground">{t('Something went wrong')}</Text>}
                {profiles?.length === 0 && <Text className="text-muted-foreground">{labels.empty}</Text>}
                <View>
                    {profiles?.map(({ position, unit, me, sign, points, percent }) => (
                        <Row key={unit.id} className={`items-center gap-3.5 rounded-xl px-2 py-3 ${me ? 'bg-teal-600/10' : ''}`}>
                            <ReputationAvatar profile={unit} position={position} />
                            <View className="flex-1 min-w-0 gap-1.5">
                                <Row className="items-center gap-1.5">
                                    <View className="shrink min-w-0">
                                        <Link href={unit.url}>
                                            <Text numberOfLines={1} className={`text-sm font-medium ${me ? 'text-teal-700 dark:text-teal-300' : 'text-foreground'}`}>
                                                {unit.display_name}
                                            </Text>
                                        </Link>
                                    </View>
                                    {me && <Text className="text-xs text-teal-700 dark:text-teal-300">{labels.you}</Text>}
                                </Row>
                                <View className="h-1 rounded-full bg-border/60">
                                    <View className="h-1 rounded-full bg-teal-700/65 dark:bg-teal-300/65" style={{ width: `${percent}%` }} />
                                </View>
                            </View>
                            <Text className={`text-sm font-semibold tabular-nums ${me ? 'text-teal-700 dark:text-teal-300' : 'text-foreground'}`}>{sign}{points}</Text>
                        </Row>
                    ))}
                </View>
            </View>
        </BlockWrapper>
    )
}

function LeaderboardList({ data }) {
    const { t } = useTranslation()
    // Filtered list: the latest search wins even if an older response lands later;
    // the previous result stays on screen while the next one loads.
    const [searchUrl, setSearchUrl] = useState(null)
    const { data: searchResponse } = useFetch(searchUrl, { keepPreviousData: true })
    const profilesList = (searchUrl && searchResponse?.data?.profiles) || data.profiles

    const onFormChange = useCallback((values) => {
        const transformedValues = Object.fromEntries(
            Object.entries(values).map(([key, value]) => [
                key,
                Array.isArray(value) ? value.join(',') : value,
            ])
        )
        setSearchUrl(data?.request_url + JSON.stringify(transformedValues))
    }, [data?.request_url])

    const searchForm = useMemo(() => {
        const form = data?.filter_form
        if (!form) return null
        const inputs = { ...form.data?.inputs }
        if (inputs.days) inputs.days = { ...inputs.days, mode: 'buttons', caption: '' }
        if (inputs.username) inputs.username = { ...inputs.username, placeholder: t('Search by name'), caption: '' }
        return renderForm({
            ...form,
            data: { ...form.data, inputs },
            layout: 'hor',
            name: 'reputation_filter_form',
        }, onFormChange)
    }, [data?.filter_form, onFormChange, t])

    return (
        <>
            {!!searchForm && (
                <View className="mb-8 max-w-xl mx-auto w-full">
                    {searchForm}
                </View>
            )}
            <View className="items-center w-full flex-col gap-3 p-3 max-w-xl mx-auto">
                {profilesList.map((item, index) => (
                    <Row
                        className="w-full justify-between items-center "
                        key={index}
                    >
                        <Row className="flex-1 min-w-0 items-center gap-3">
                            <ReputationAvatar profile={item.unit} position={item.position} />
                            <Text numberOfLines={1} className="flex-1 text-sm text-muted-foreground">
                                {item.unit.display_name}
                            </Text>
                        </Row>
                        <Text className="text-base font-bold text-muted-foreground">
                            {item.sign}
                            {item.points}
                        </Text>
                    </Row>
                ))}
            </View>
        </>
    )
}

export function ReputationHistory({ data, blockWrapperProps }) {
    const { t } = useTranslation()
    return (
        <BlockWrapper {...blockWrapperProps}>
            <Table className="border-0 rounded-none">
                <TableHeader>
                    <TableRow>
                        <TableHead className="flex-2 px-0"><TableHeaderText>{t('Date')}</TableHeaderText></TableHead>
                        <TableHead className="flex-3 px-0"><TableHeaderText>{t('Action')}</TableHeaderText></TableHead>
                        <TableHead className="flex-none w-16 px-0 items-end"><TableHeaderText>{t('Points')}</TableHeaderText></TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {data.map((item, index) => (
                        <TableRow key={index} className={index === data.length - 1 ? 'border-b-0' : ''}>
                            <TableCell className="flex-2 min-w-0 px-0">
                                <View className="flex-1 pe-2"><Time stylesName="" ts={item.date} format="datetime" /></View>
                            </TableCell>
                            <TableCell className="flex-3 min-w-0 px-0 py-2.5">
                                <TableCellText className="flex-1 web:wrap-anywhere">{item.unit} {item.action}</TableCellText>
                            </TableCell>
                            <TableCell className="flex-none w-16 px-0 justify-end"><PointValue value={item.points} /></TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </BlockWrapper>
    )
}

export function ReputationLevels({ data, blockWrapperProps }) {
    return (
        <BlockWrapper {...blockWrapperProps}>
            {data.map((item, index) => (
                <Row key={item.id} className={`items-center gap-3 ${index ? 'border-t border-border pt-2.5' : ''} ${index < data.length - 1 ? 'pb-2.5' : ''}`}>
                    <LevelBadge data={item} />
                    <Text className="flex-1 text-foreground text-sm font-semibold">{item.title}</Text>
                    <Text className="text-sm tabular-nums text-muted-foreground">{item.points_in}+</Text>
                </Row>
            ))}
        </BlockWrapper>
    )
}
