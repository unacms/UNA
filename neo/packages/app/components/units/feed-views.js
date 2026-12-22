import { useHydrated } from 'app/context/measure'
import Image from 'app/ui/atoms/image'
import Link from 'app/ui/atoms/link'
import Embed from 'app/ui/molecules/content/embed'
import { memo, useEffect, useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import { Text } from 'app/design/typography'
import { View, Row } from 'app/design/view';
import { fetcher } from 'app/lib/fetcher'
import { Icon } from 'app/ui/atoms/icon'
import { Pressable } from 'app/design/view'
import { ContentMore } from 'app/ui/molecules/content/content-more'
import { toUnaDisplayImageItem } from 'app/lib/image-helpers'
import { appSetting, formatDateInterval, LAYOUT_BREAKPOINTS, stripTags, useDateLocaleTag } from 'app/lib/util'
import Carousel from 'app/ui/molecules/content/carousel'
import { PollItem } from 'app/components/elements/entity-poll'
import Html from 'app/ui/atoms/html'
import Video from 'app/ui/atoms/video';
import LinkOrModal from 'app/ui/molecules/dialogs/link-or-modal'

const PRICE_PILL_CLASS = 'mr-auto bg-accent text-accent-foreground rounded-md px-2 py-0.5 text-xs font-semibold flex-none'
// 12px from card edges (-mx-1 inside px-4 body) to align with p-3 action buttons;
// p-1 (4px) inner padding aligns inner media/content at 16px with the card's main text.
const EMBED_WELL_CLASS = 'overflow-hidden rounded-xl bg-embed p-1'

export const LinkContent = memo(({ url, data }) => (
    <LinkOrModal href={url} showInModal={appSetting('browse', 'show_in_modal', data.type)} className=" ">
        <Text className={PRICE_PILL_CLASS}>
            {data.content?.price
                ? data.content.price.replace('&#36;', '$')
                : 'Free'}
        </Text>
        <Text
            numberOfLines={2}
            className="text-foreground web:hover:text-primary text-lg font-semibold tracking-tight"
        >
            {data.content?.title || ''}
        </Text>
    </LinkOrModal>
))

export const UnitImages = memo(({ images, eagerFirstRow = false }) => {
    const aImg = useMemo(() => {
        if (!images?.length) return []

        const photo = images
            .map((obj) => toUnaDisplayImageItem(obj))
            .filter(Boolean)

        const video = images
            .filter((item) => item.src_poster)
            .map((obj) => ({
                src: obj.src_mp4 || obj.src_mp4_hd,
                poster: obj.src_poster,
                type: 'video',
            }))

        return [...photo, ...video]
    }, [images])

    if (aImg.length === 0) return null // Or <></>

    return (
        <View className="w-full">
            <Carousel data={aImg} eagerFirstRow={eagerFirstRow} />
        </View>
    )
})

export const GroupView = memo(({ data, styles, url, isCompact }) => {
    const { t } = useTranslation()
    const hydrated = useHydrated()
    const dateLocaleTag = useDateLocaleTag()
    return (
        <View
            className={
                isCompact
                    ? `flex-row gap-3 2xl:gap-4 mx-3 ${EMBED_WELL_CLASS}`
                    : `flex-col md:flex-row gap-3 2xl:gap-4 -mx-1 ${EMBED_WELL_CLASS}`
            }
        >
            {data.mainImage && (
                <View className={isCompact ? 'w-64' : 'w-full md:w-1/3'}>
                    <View
                        className="w-full aspect-video overflow-hidden rounded-lg"
                        style={styles.card_image}
                    >
                        <Image
                            {...data.mainImage}
                            alt={data.title}
                            view="cover"
                            className="u-cover"
                            sizes={LAYOUT_BREAKPOINTS.md}
                        />
                    </View>
                </View>
            )}
            <View className="flex-auto my-auto flex-col px-2 py-1 md:ps-0 md:pe-3">
               <LinkOrModal href={url} showInModal={appSetting('browse', 'show_in_modal', data.type)} className=" ">
                    {data.content?.date_start ? (
                        <Row className="items-center gap-1 min-w-0">
                            <Icon icon="Calendar" size={13} className="text-muted-foreground flex-none" />
                            <Text
                                numberOfLines={1}
                                className="text-muted-foreground text-xs uppercase tracking-tight overflow-hidden flex-1 min-w-0"
                            >
                                {formatDateInterval(
                                    data.content.date_start,
                                    data.content.date_end || data.content.date_start,
                                    t,
                                    dateLocaleTag,
                hydrated ? undefined : 'UTC',
                                    hydrated ? undefined : 'UTC'
                                )}
                            </Text>
                        </Row>
                    ) : null}
                    <Text
                        numberOfLines={2}
                        className=" text-foreground web:hover:text-primary text-lg font-semibold tracking-tight"
                    >
                        {data.content?.title || ''}
                    </Text>
                </LinkOrModal>

                <Text
                    className="text-card-foreground text-base leading-6"
                    numberOfLines={3}
                >
                    {stripTags(data.content?.text || '')}
                </Text>

            </View>
        </View>
    )
})

export const AdView = memo(({ data, styles, url, isCompact }) => {
    useEffect(() => {
        ; (async () => {
            if (data?.content?.register_impression) {
                await fetcher('/api.php?r=' + data.content.register_impression)
            }
        })()
    }, [])

    return (
        <View className={`flex-col md:flex-row gap-3 -mx-1 ${EMBED_WELL_CLASS}`}>
            {data.mainImage && (
                <View className="w-full md:w-1/3 overflow-hidden rounded-lg">
                    <View
                        className="w-full aspect-video overflow-hidden rounded-lg"
                        style={styles.card_image}
                    >
                        <Image
                            {...data.mainImage}
                            alt={data.title}
                            view="cover"
                            className="u-cover"
                            sizes={LAYOUT_BREAKPOINTS.md}
                        />
                    </View>
                </View>
            )}
            <View className="flex-auto px-2 py-1 md:ps-0 md:pe-3 my-auto flex-col">
                {data?.content?.register_click ? (
                    <Pressable
                        onPress={async () => {
                            if (data.content?.register_click) {
                                await fetcher(
                                    '/api.php?r=' + data.content.register_click
                                )
                            }
                        }}
                    >
                        <LinkContent url={url} data={data} />
                    </Pressable>
                ) : (
                    <LinkContent url={url} data={data} />
                )}
                <View>
                    <View>
                        <Text
                            className="text-secondary-foreground  pb-4 text-base leading-6"
                            numberOfLines={3}
                        >
                            {data.content?.text || ''}
                        </Text>
                    </View>
                </View>
            </View>
        </View>
    )
})

export const MarketView = memo(({ data, styles, url, isCompact }) => {
    return (
        <View className={`flex-col md:flex-row gap-3 -mx-1 ${EMBED_WELL_CLASS}`}>
            {data.mainImage && (
                <View className="w-full md:w-1/3">
                    <View
                        className="w-full aspect-video overflow-hidden rounded-lg"
                        style={styles.card_image}
                    >
                        <Image
                            {...data.mainImage}
                            alt={data.title}
                            view="cover"
                            className="u-cover"
                            sizes={LAYOUT_BREAKPOINTS.md}
                        />
                    </View>
                </View>
            )}
            <View className="flex-auto px-2 py-1 md:ps-0 md:pe-3 my-auto flex-col">
                <LinkOrModal href={url} showInModal={appSetting('browse', 'show_in_modal', data.type)} className=" ">
                    <Text className={PRICE_PILL_CLASS}>
                        {(data.content?.price_recurring || 0) > 0
                            ? (data.content?.price_recurring || 0) +
                            '$/' +
                            (data.content?.duration_recurring || '')
                            : (data.content?.price_single || 0) > 0
                                ? (data.content?.price_single || 0) + '$'
                                : 'Free'}
                    </Text>

                    <Text
                        numberOfLines={2}
                        className=" text-foreground web:hover:text-primary  text-lg font-semibold tracking-tight"
                    >
                        {data.content?.title || ''}
                    </Text>
                </LinkOrModal>
                <View>
                    <View>
                        <Text
                            className="text-secondary-foreground  pb-4 text-base leading-6"
                            numberOfLines={3}
                        >
                            {data.content?.text || ''}
                        </Text>
                    </View>
                </View>
            </View>
        </View>
    )
})

export const PostsView = memo(({ data, styles, url, isCompact, content_attach, fulltext }) => {
    const imgs = content_attach
    return (
        <View className={isCompact ? 'flex-row-reverse gap-x-3' : 'w-full gap-y-3'}>
            {data.mainImage && (
                <View className={isCompact ? 'w-28 flex-none' : '-mx-1 mb-1'}>
                    <View
                        className="w-full aspect-video rounded-xl overflow-hidden"
                        style={styles.card_image}
                    >
                        <Image
                            {...data.mainImage}
                            alt={data.title}
                            view="cover"
                            className="u-cover"
                            sizes={LAYOUT_BREAKPOINTS.md}
                        />
                    </View>
                </View>
            )}
            <View className="flex-auto gap-y-1">
                {data.content?.title && (
                    <LinkOrModal href={url} showInModal={appSetting('browse', 'show_in_modal', data.type)}>
                        <Text
                            numberOfLines={isCompact ? 3 : 2}
                            className="text-card-foreground web:hover:text-foreground text-lg font-semibold leading-tight font-title tracking-tight"
                        >
                            {data.content.title}
                        </Text>
                    </LinkOrModal>
                )}
                {data.content?.text ? (
                    fulltext ? (
                        <Html data={data.content.text} />
                    ) : (
                        <ContentMore
                            id={'feed-' + data.id}
                            showLink={!data.mainImage}
                            content={data.content.text}
                            numberOfLines={isCompact ? 2 : 4}
                            numberOfSymbols={400}
                            openSmall={false}
                            showLess={true}
                            customClassName="u-vanilla-html-small"
                        />
                    )
                ) : null}
                {!!data.content?.embed && (
                    <View className="rounded-xl overflow-hidden -mx-1">
                        <Embed data={typeof data.content.embed !== 'string' ? data.content.embed : { url: data.content.embed }} />
                    </View>
                )}
                {!isCompact && <UnitImages images={imgs} />}
            </View>
        </View>
    )
})

export const DefaultView = memo(
    ({
        data,
        styles,
        bIsTitle,
        bIsTimelineContent,
        content_attach,
        files_attach,
        url,
        isCompact,
        fulltext,
    }) => {
        const imgs = content_attach
        return (

            <View className={isCompact ? 'flex-row-reverse' : ' w-full gap-y-3'}>
                {data.mainImage && (
                    <View
                        className={
                            isCompact
                                ? ' w-48 mb-auto pr-4'
                                : '-mx-1 mb-1'
                        }
                    >
                        <View
                            className="w-full aspect-video rounded-xl overflow-hidden"
                            style={styles.card_image}
                        >
                            <Image
                                {...data.mainImage}
                                alt={data.title}
                                view="cover"
                                className="u-cover"
                                sizes={LAYOUT_BREAKPOINTS.md}
                            />
                        </View>
                    </View>
                )}

                {bIsTitle && (
                    <LinkOrModal href={url} showInModal={appSetting('browse', 'show_in_modal', data.type)} className=" ">
                        <Text
                            numberOfLines={3}
                            className=" text-card-foreground web:hover:text-foreground text-lg font-semibold leading-tight font-title tracking-tight"
                        >
                            {data.content?.title || ''}
                        </Text>
                    </LinkOrModal>
                )}

                {bIsTimelineContent && (
                    <View className="max-w-full">
                        {fulltext ? (
                            <Html
                                data={
                                    data.content?.text
                                        ? data.content.text
                                        : ''
                                }
                            />
                        ) : (
                            <ContentMore
                                id={'feed-' + data.id}
                                showLink={
                                    data?.content?.images_attach
                                        ?.length == 0
                                }
                                content={
                                    data.content?.text
                                        ? data.content.text
                                        : ''
                                }
                                numberOfLines={5}
                                numberOfSymbols={600}
                                openSmall={false}
                                showLess={true}
                                customClassName="u-vanilla-html-small"
                            />
                        )}

                    </View>
                )}
                {!bIsTimelineContent && (
                    <Text
                        className="text-secondary-foreground text-sm"
                        numberOfLines={3}
                    >
                        {stripTags(data.content?.text || '')}
                    </Text>
                )}
                {!!data.content?.embed && (
                    <View className="rounded-xl overflow-hidden -mx-1">
                        <Embed data={typeof data.content.embed !== 'string' ? data.content.embed : { url: data.content.embed }} />
                    </View>
                )}
                {(data.content?.videos?.length > 0 && data.content?.videos[0]?.src_mp4) && (
                    <View className="-mx-1 aspect-video rounded-xl overflow-hidden">
                        <Video poster={data.content?.videos[0].src_poster} src={data.content?.videos[0].src_mp4} cover={true} controls={true} muted={"muted"} />
                    </View>
                )}
                {data.content?.polls_attach &&
                    data.content.polls_attach.map((item, index) => {
                        return (
                            <View className="mt-4" key={'att' + index}>
                                <PollItem
                                    results_url="/api.php?r=bx_timeline/get_block_poll_results"
                                    data={item}
                                    showTitle={true}
                                />
                            </View>
                        )
                    })}
                {bIsTimelineContent && imgs?.length > 0 && (
                    <View className="-mx-1">
                        <UnitImages images={imgs} />
                    </View>
                )}
                {files_attach.map((item, index) => {
                    return (
                        <Link
                            key={'att' + index}
                            target="_blank"
                            href={item.url}
                        >
                            <Row className="gap-2 items-center p-2.5 -mx-1 bg-embed rounded-xl mt-1">
                                <Text className="text-sm text-muted-foreground ">
                                    <Icon
                                        icon="File"
                                        className="w-6 h-6"
                                        size={24}
                                    />
                                </Text>
                                <Text className="text-sm text-muted-foreground ">
                                    {item.title}
                                </Text>
                            </Row>
                        </Link>
                    )
                })}
            </View>
        )
    }
)

/**
 * The compact feed (`feed_unit: small`, the dashboard's Feed setting): the title and two or three lines of plain
 * text, with the first picture as a small thumbnail at the end. Media, polls and files stay on the post's page.
 */
export const CompactView = memo(function CompactView({ data, url, bIsTitle }) {
    const text = stripTags(data.content?.text || '').trim()
    const picture = data.mainImage || data.content?.images_attach?.[0] || data.content?.videos_attach?.[0] || null
    let thumb = picture ? toUnaDisplayImageItem(picture) : null
    if (!thumb && picture?.src_poster) thumb = { src: picture.src_poster }
    if (!bIsTitle && !text && !thumb) return null

    return (
        <LinkOrModal href={url} showInModal={appSetting('browse', 'show_in_modal', data.type)}>
            <Row className="w-full gap-3 items-start">
                <View className="flex-1 min-w-0 gap-1">
                    {bIsTitle && (
                        <Text
                            numberOfLines={2}
                            className="text-card-foreground web:hover:text-foreground text-base font-semibold leading-tight font-title tracking-tight"
                        >
                            {data.content.title}
                        </Text>
                    )}
                    {!!text && (
                        <Text className="text-secondary-foreground text-sm" numberOfLines={bIsTitle ? 2 : 3}>
                            {text}
                        </Text>
                    )}
                </View>
                {thumb && (
                    <View className="flex-none w-16 h-16 rounded-xl overflow-hidden bg-muted">
                        <Image {...thumb} alt="" view="cover" className="u-cover w-full h-full" sizes="64px" />
                    </View>
                )}
            </Row>
        </LinkOrModal>
    )
})

export const PollView = memo(
    ({
        data,
        styles,
        bIsTitle,
        bIsTimelineContent,
        content_attach,
        files_attach,
        url,
        isCompact,
    }) => {
        return (
            <>
                <View className={isCompact ? 'flex-row-reverse' : ' flex-col '}>
                    {data.mainImage && (
                        <View
                            className={
                                isCompact ? ' w-48 mb-auto pr-4' : 'w-full mt-3'
                            }
                        >
                            <View
                                className="w-full aspect-video rounded-xl overflow-hidden"
                                style={styles.card_image}
                            >
                                <Image
                                    {...data.mainImage}
                                    alt={data.title}
                                    view="cover"
                                    className="u-cover"
                                    sizes={LAYOUT_BREAKPOINTS.md}
                                />
                            </View>
                        </View>
                    )}
                    {bIsTitle && (
                        <Link href={url} className="mb-3">
                            <Text
                                numberOfLines={3}
                                className="text-secondary-foreground web:hover:text-foreground text-lg tracking-tight font-semibold"
                            >
                                {data.content?.title || ''}
                            </Text>
                        </Link>
                    )}
                    <PollItem data={data.content} />
                </View>
            </>
        )
    }
)
