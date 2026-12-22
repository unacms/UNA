import { View, Row } from 'app/design/view'
import { Text } from 'app/design/typography'
import Link from 'app/ui/atoms/link'
import Time from 'app/ui/atoms/time'
import Profile from 'app/ui/molecules/profile/profile'
import { Icon } from 'app/ui/atoms/icon'
import ReputationAvatar from './reputation-avatar'
import { Modal, NeoButton } from 'app/design/controls'
import { useState, useCallback, useMemo } from 'react'
import { useQueries } from '@tanstack/react-query'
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

export function ReputationActions({ data, blockWrapperProps, guest_pagination, headings, legend }) {
    // Localized headers include the legend markers. Let them wrap inside narrow blocks.
    const actionColumn = headings ? 'flex-2 px-2' : 'flex-3'
    const scoreColumn = headings ? 'flex-1 px-2 justify-center' : 'flex-1 justify-center'
    const header = headings ? 'h-auto min-h-12 py-2' : ''
    const scoreLabel = headings ? 'text-center web:wrap-anywhere' : ''

    return (
        <BlockWrapper {...blockWrapperProps} visibleOnEnter={Boolean(guest_pagination)}>
            <Table className="w-full">
                <TableHeader>
                    <TableRow>
                        <TableHead className={`${actionColumn} ${header}`}>
                            <TableHeaderText className={headings ? 'web:wrap-anywhere' : ''}>{headings?.action ?? 'Action'}</TableHeaderText>
                        </TableHead>
                        <TableHead className={`${scoreColumn} ${header}`}>
                            <TableHeaderText className={scoreLabel}>{headings?.active ?? 'Points (active)'}</TableHeaderText>
                        </TableHead>
                        <TableHead className={`${scoreColumn} ${header}`}>
                            <TableHeaderText className={scoreLabel}>{headings?.passive ?? 'Points (passive)'}</TableHeaderText>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {data.map((item, index) => (
                        <TableRow key={index}>
                            <TableCell className={actionColumn}>
                                <TableCellText>
                                    {item.unit} {item.action}
                                </TableCellText>
                            </TableCell>
                            <TableCell className={scoreColumn}>
                                <TableCellText className="font-medium">
                                    {item.points_active}
                                </TableCellText>
                            </TableCell>
                            <TableCell className={scoreColumn}>
                                <TableCellText className="font-medium">
                                    {item.points_passive}
                                </TableCellText>
                            </TableCell>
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

export function ReputationLeaderboard({ data }) {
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

export function ReputationHistory({ data }) {
    return (
        <Table className="w-full">
            <TableHeader>
                <TableRow>
                    <TableHead className="flex-1">
                        <TableHeaderText>Date</TableHeaderText>
                    </TableHead>
                    <TableHead className="flex-3">
                        <TableHeaderText>Action</TableHeaderText>
                    </TableHead>
                    <TableHead className="flex-1 ">
                        <TableHeaderText>Points</TableHeaderText>
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {data.map((item, index) => (
                    <TableRow key={index}>
                        <TableCell className="flex-1 ">
                            <Time
                                stylesName=""
                                ts={item.date}
                                format="datetime"
                            />
                        </TableCell>
                        <TableCell className="flex-3">
                            <TableCellText>
                                {item.unit} {item.action}
                            </TableCellText>
                        </TableCell>
                        <TableCell className="flex-1 ">
                            <TableCellText className="font-medium">
                                {item.points}
                            </TableCellText>
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    )
}

export function ReputationLevels({ data, blockWrapperProps }) {
    return (
        <BlockWrapper {...blockWrapperProps}>
            <Table className="w-full">
                <TableBody>
                    {data.map((item, index) => (
                        <TableRow key={index} className="border-b-0">
                            <TableCell className="flex-auto">
                                <Row className="gap-x-2 items-center">
                                    <Icon icon={item.icon} size={24} />
                                    <TableCellText>{item.title}</TableCellText>
                                </Row>
                            </TableCell>
                            <TableCell className="flex-none">
                                <TableCellText className="text-muted-foreground font-bold">
                                    {item.points_in}
                                </TableCellText>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </BlockWrapper>
    )
}
