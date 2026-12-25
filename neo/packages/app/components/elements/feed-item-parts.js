
import { filterCompactFeedActionItems } from 'app/lib/compact-feed-row'
import Link from 'app/ui/atoms/link'
import Time from 'app/ui/atoms/time'
import Profile from 'app/ui/molecules/profile/profile'
import ProfileHoverCard from 'app/ui/molecules/profile/profile-hover-card'
import {
    memo,
    useState,
    useEffect,
    useRef,
} from 'react'
import { useCurrentUser } from 'app/context/user'
import {
    appSetting,
    menuItemsByName,
    visibilityById,
    runMenuItemCallback,
    decodeText,
    getDataForMenu,
    isWeb,
} from 'app/lib/util'
import { Text } from 'app/design/typography'
import { View, Row } from 'app/design/view'
import { Platform, StyleSheet } from 'react-native'
import { Modal, NeoButton, NeoButtonLink } from 'app/design/controls'
import Menu from 'app/components/menu'
import DropdownMenu from 'app/ui/atoms/dropdown-menu'
import { fetcher } from 'app/lib/fetcher'
import { components } from 'app/components/registry'
import { CommentsBrowseShort, buildFlatListFromTree } from 'app/components/elements/comments-browse';
import { Pressable } from 'app/design/view'
import { subscribeTimelineEdit } from 'app/lib/timeline-edits'
import { commentsObjectKey, objectStateGeneration, storeObjectsFrom, useObjectState } from 'app/lib/object-state'
import Form from 'app/components/elements/form'
import useFetchForm from 'app/lib/hooks/use-fetch-form'
import { useTranslation } from 'react-i18next'
import Loading from 'app/ui/atoms/loading'
import * as FeedItems from 'app/lib/feed-items'
import { Icon } from 'app/ui/atoms/icon'
import { SafeMenuTrigger } from 'app/ui/atoms/safe-menu-trigger'
import { isDrawnCounter } from 'app/lib/counter-items'
import { countersModeParams, isStatShown, menuCountersMode } from 'app/lib/counters-mode'
import emitter, { EVENTS } from 'app/context/emitter';
import { getQueryClient } from 'app/lib/platform/query-client'
import { replaceItemInFeedListsCache } from 'app/lib/browse-query/helpers'


/**
 * Load the fresh copy of an edited post and tell every list and card about it
 * (EVENTS.feed edited_content). Used after a local edit and after the socket
 * `edited` event, so lists update also where sockets are off.
 */
export async function reloadEditedFeedItem(id) {
    if (id == null) return null
    const generation = objectStateGeneration()
    const result = await fetcher(
        '/api.php?r=' +
        appSetting('urls', 'feed_item') +
        '{"params":{"browse":"id","value":' +
        id +
        '}}'
    )
    if (!result?.data) return null
    // Counters, reactions and comments of the post for every widget,
    // unless the viewer logged out or switched profiles meanwhile.
    if (generation !== objectStateGeneration()) return null
    storeObjectsFrom(result.data)
    // Every list of posts kept in memory, once (mounted or not: an edit on the post's own page too).
    replaceItemInFeedListsCache(getQueryClient(), result.data)
    emitter.emit(EVENTS.feed, { action: 'edited_content', data: result.data })
    return result.data
}

export const FeedEditForm = memo(({ setViewState, viewState, id }) => {
    const { t } = useTranslation()
    const [postData, setPostData] = useState(null)
    const { data: dynamicData } = useFetchForm(
        '/api.php?r=bx_timeline/get_edit_form/&params[]=' + id,
        postData
    )

    const onFormSubmit = (formData, d) => {
        setPostData(formData)
    }

    useEffect(() => {
        if (!dynamicData?.data?.item) return
        setViewState({ view: '' })
        void reloadEditedFeedItem(id)
    }, [dynamicData])

    return (
        // An outside click would lose the edited text: only the popup's own close closes it.
        <Modal
            onVisible={true}
            onClose={() => { setViewState({ view: '' }) }}
            outerClickClose={false}
            transparent={true}
            headerBorder={true}
            padding=" "
        >
            <View className='p-3 flex-auto'>
                <Form
                    {...viewState.data.form}
                    classContainerName="flex-row flex-wrap w-full items-start justify-between"
                    onFormSubmit={onFormSubmit}
                    exProps={{
                        onClose: () => {
                            setViewState({ view: '' })
                        },
                        item: viewState?.data?.item,
                    }}
                />
            </View>
        </Modal>
    )
})

export const CommentsSection = memo(
    ({
        isCommentsModal,
        commentsDataInline,
        data,
        isShowMoreComments,
        showCommentsModal,
        url,
        t,
    }) => {
        return (
            <View className="border-t border-border/40 p-1 lg:p-2 ">
                
                    {isShowMoreComments && (
                        <View className="p-0.5 me-auto">
                            {isCommentsModal ? (
                                <NeoButton
                                    style="borderless"
                                    controlSize="mini"
                                    label={t('View more comments...')}
                                    onPress={() => {
                                        showCommentsModal()
                                    }}
                                />
                            ) : (
                                <NeoButtonLink
                                    href={url}
                                    style="borderless"
                                    controlSize="mini"
                                    label={t('View more comments...')}
                                />
                            )}
                        </View>
                    )}
                <View className="px-2 ">
                <CommentsBrowseShort
                    contentUrl={url}
                    browseData={commentsDataInline?.data}
                    module={data?.cmts.module}
                    handleReply={isCommentsModal ? showCommentsModal : 'link'}
                /></View>
            </View>
        )
    }
)

export const MainContent = memo(({ url, data, fulltext, compact = false }) => {
    const bIsTitle =
        data?.content?.title && data?.content?.title?.trim() != ''
            ? true
            : false

    let content_attach = []
    if (data?.content?.images_attach && data?.content?.images_attach?.length > 0) {
        content_attach = content_attach.concat(data.content.images_attach)
    }
    if (data?.content?.videos_attach && data?.content?.videos_attach?.length > 0) {
        content_attach = content_attach.concat(data.content.videos_attach)
    }
    let files_attach = []
    if (data?.content?.files_attach && data?.content?.files_attach.length > 0) {
        files_attach = files_attach.concat(data.content.files_attach)
    }

    const styles = StyleSheet.create(
        Platform.OS !== 'web'
            ? {
                card_image: {
                    borderRadius: 0,
                },
            }
            : {}
    )

    const commonProps = {
        isCompact: false,
        content_attach,
        url,
        data,
        styles,
        bIsTitle,
        fulltext,
    }

    const unitTypes = appSetting('feed', 'units')
    const contentType = data?.type
    const componentName = unitTypes[contentType] ?? (data.content?.context_card ? 'GroupView' : undefined)

    const ContentComponent = FeedItems[componentName]

    if (compact && ContentComponent === FeedItems.GroupView) return <ContentComponent {...commonProps} isCompact />
    if (compact) return <FeedItems.CompactView {...commonProps} />

    return ContentComponent ? (
        <ContentComponent {...commonProps} />
    ) : (
        <FeedItems.DefaultView
            {...commonProps}
            files_attach={files_attach}
            bIsTimelineContent={
                data?.type?.includes('timeline') || data?.type === 'bx_channels'
            }
        />
    )
})

export function prepareData(data) {
    const url = data?.url?.includes('://') ? data?.url : (data?.url?.startsWith('/') ? data?.url : '/' + data?.url)
    let commentsData = null
    let isShowMoreComments = false
    if (data?.cmts?.data?.length > 0) {
        commentsData = {
            id: 'cmt_list',
            insert: 'before',
            type: 'browse',
            data: data?.cmts,
        }
        // Compare with what is shown: UNA may return fewer comments than count_in_feed.
        const maxCount = appSetting('comments', 'count_in_feed')
        const shownCount = buildFlatListFromTree(data.cmts.data, data.cmts.view).length
        if (data.cmts.total_count > (maxCount ? Math.min(shownCount, maxCount) : shownCount)) {
            isShowMoreComments = true
        }
    }

    return { url, commentsData, isShowMoreComments }
}

// `feed_type_*` translations wrap the noun in <b>…</b>; split() keeps it at odd indexes.
const ACTION_NOUN = /<b>([\s\S]*?)<\/b>/;

export const ItemInfo = memo(({ data, t }) => {
    const [showContextList, setShowContextList] = useState(false)
    const owners = data.owners
        ? data.owners.filter(
            (item) => item.author_data?.id != data.context_data?.id
        )
        : []
    const OwnersList = () =>
        owners?.length > 0 ? (
            owners?.length == 1 ? (
                <>

                    <Icon className="text-muted-foreground" icon='Dot' size={14} />

                    <Link href={data.owners[0].url} emulate={true}>
                        <Text className=" text-secondary-foreground web:hover:text-accent-foreground font-normal text-sm leading-5 ">
                            {owners[0].title}
                        </Text>
                    </Link>
                </>
            ) : (
                <>
                    <Icon className="text-muted-foreground" icon='Dot' size={14} />
                    <Pressable
                        onPress={() => {
                            setShowContextList(true)
                        }}
                    >
                        <Text className=" bg-muted px-1.5 leading-5 items-center justify-text-center justify-center h-5 rounded-md text-muted-foreground web:hover:text-accent-foreground text-sm font-normal">
                            {owners[0].title} + {owners.length - 1}
                        </Text>
                    </Pressable>
                    <Modal
                        onVisible={showContextList}
                        onClose={() => {
                            setShowContextList(false)
                        }}
                        transparent={true}
                        headerBorder={true}
                        title={t('Posted to')}
                    >
                        <View className="gap-x-2 mb-2">
                            {owners.map((item, index) => (
                                <Row
                                    className="items-center py-1 pl-2 my-1 border border-border/60  rounded-lg web:hover:bg-primary/10 active:bg-primary/20 "
                                    key={'chk' + index}
                                >
                                    <Link
                                        key={`link-{$index}`}
                                        href={item.url}
                                        emulate={true}
                                    >
                                        <Text className="text-muted-foreground  text-sm">
                                            {' '}
                                            {item.title}
                                        </Text>
                                    </Link>
                                </Row>
                            ))}
                        </View>
                    </Modal>
                </>
            )
        ) : (
            <></>
        )

    const statusFlags = []
    if (Number(data.pinned) > 0)
        statusFlags.push({ key: 'pinned', icon: 'Pin' })
    if (Number(data.promoted) > 0)
        statusFlags.push({ key: 'promoted', icon: 'Flame' })
    if (Number(data.sticked) > 0)
        statusFlags.push({ key: 'sticked', icon: 'Pin' })
    

    const FeedType = () => {
        const typeKey = 'feed_type_' + data.type
        let l = t(typeKey)
       
        if (l === typeKey) {
            // A type with no `item_*` label shows no action text rather than its raw key.
            const itemKey = 'item_' + data.type
            const item = t(itemKey)
            l = item === itemKey ? '' : t('added a') + ' <b>' + item + '</b>'
        }
        if (data.type == 'timeline_common_repost') {
            l += ' <b>' + data.content.owner_name + "'s " + data.content.parse_type + '</b>'
        }
        // The action reads regular, the thing it names semibold: "added a <b>Discussion</b>".
        const parts = l ? l.split(ACTION_NOUN) : []
        return (
            l && (
                <>

                    <Icon className="text-muted-foreground" icon='Dot' size={14} />

                    <Text className="text-secondary-foreground font-normal text-sm leading-5 ">
                        {parts.map((part, i) => i % 2
                            ? <Text key={i} className="font-semibold">{part}</Text>
                            : decodeText(part))}
                    </Text>
                </>
            )
        )
    }

    return (
        <>
            <FeedType />
            <OwnersList />
            {statusFlags.map(({ key, icon }) => (
                <Row key={key} className="items-center">
                    <Icon className="text-muted-foreground" icon="Dot" size={14} />
                    <Icon className="text-secondary-foreground" icon={icon} width={14} height={14} />
                </Row>
            ))}
        </>
    )
})

/**
 * The post's "…" menu as shown, given or loaded on tap. A project may wrap it: a molecule named
 * `feed_manage_menu` in `customization/molecules/_map.js` gets `{ id, menu, setViewState,
 * defaultOpen, Menu }` and renders `<Menu {...props} menu={...} />` with the items it keeps (it may
 * use hooks). Without one, the menu shows as UNA sends it.
 */
const ManageMenuShown = (props) => {
    const Wrapper = components.molecule?.feed_manage_menu
    return Wrapper ? <Wrapper {...props} Menu={MenuManage_} /> : <MenuManage_ {...props} />
}

export const MenuManage = ({ id, menu, setViewState, data }) => {
    const { t } = useTranslation()
    const [menuData, setMenuData] = useState(false)
    const fetchedRef = useRef(false)
    const dataRef = useRef(data)

    useEffect(() => {
        if (dataRef.current === data) return
        dataRef.current = data
        if (!fetchedRef.current || !menu?.object || menu.items) return
        getDataForMenu(menu, setMenuData)
    }, [data, menu])

    if (!menu?.object) return null

    if (menu.items)
        return <ManageMenuShown id={id} menu={menu} setViewState={setViewState} />

    if (!menuData)
        return (
            <SafeMenuTrigger>
                <NeoButton
                    style="borderless"
                    controlSize="small"
                    borderShape="circle"
                    image="Ellipsis"
                    accessibilityLabel={t('More options')}
                    expoUI={false}
                    classNames={{ root: 'self-center' }}
                    onPress={() => {
                        fetchedRef.current = true
                        if (Platform.OS === 'web')
                            setMenuData({
                                ...menu,
                                items: [{ name: 'loader' }],
                            })
                        getDataForMenu(menu, setMenuData)
                    }}
                />
            </SafeMenuTrigger>
        )

    return (
        <ManageMenuShown
            id={id}
            menu={menuData}
            defaultOpen={true}
            setViewState={setViewState}
        />
    )
}

const MenuManage_ = memo(({ id, menu, setViewState, defaultOpen }) => {
    const { t } = useTranslation()
    const { currentUser } = useCurrentUser()
    const handleMenuManageSelect = async (oItem, event) => {
        switch (oItem.name) {
            case 'item-edit':
                const oResultEdit = await fetcher(
                    '/api.php?r=bx_timeline/get_edit_form/&params[]=' + id
                )
                setViewState({ view: 'edited', data: oResultEdit.data })
                break

            case 'item-delete':
                await fetcher(
                    '/api.php?r=bx_timeline/delete/&params[]=' + id
                )
                emitter.emit(EVENTS.feed, { action: 'remove_content', id: id });
                break

            default:
                await runMenuItemCallback(oItem)
                break
        }
    }

    let oReport = undefined
    const aMenuManageItems = !!currentUser
        ? menu &&
        menuItemsByName(menu?.object, menu?.items, currentUser).map(
            (aItem) => {
                let sTitle = aItem.title
                if (!!aItem.display_type && aItem.display_type == 'element') {
                    const Element = components['molecule'][String(aItem.data.type)]
                    if (!!Element) {
                        sTitle = (
                            <Element
                                mode="dropdown-menu"
                                key={aItem.id ? aItem.id : aItem.name}
                                {...aItem.data}
                            />
                        )
                    }
                }

                if (aItem.name == 'loader') {
                    sTitle = <Loading size="small" />
                }

                return {
                    id: aItem.id ? aItem.id : aItem.name,
                    name: aItem.name,
                    link: aItem.link,
                    title: sTitle,
                    icon: aItem.icon,
                    image: aItem.image,
                    data: aItem.data,
                }
            }
        )
        : []

    return (
        aMenuManageItems?.length > 0 && (
            <>
                <View className="flex-none" aria-label={t('Manage menu')}>
                    <DropdownMenu
                        mode="popup"
                        items={aMenuManageItems}
                        defaultOpen={defaultOpen}
                        onSelect={handleMenuManageSelect}
                        buttonProps={{
                            style: 'borderless',
                            controlSize: 'small',
                            borderShape: 'circle',
                            image: 'Ellipsis',
                            accessibilityLabel: t('More options'),
                        }}
                    />
                </View>
                {!!oReport && oReport}
            </>
        )
    )
})

// noCommentsLink: the detailed post already shows its comments, so the comments counter is not a link.
const withNoCommentsLink = (settings, noCommentsLink) => (settings && noCommentsLink ? { ...settings, comments_no_link: true } : settings)

export const ActionMenu = memo(({ data, noCommentsLink, compact = false }) => {
    const settings = withNoCommentsLink(appSetting('feed', 'actions_menu'), noCommentsLink);
    // The menu's Counters from UNA (Studio > Navigation): labels, counts or button groups; the feed's own
    // settings where UNA sends none. Compact rows reuse the exact same button sizing, icon size, shape, and
    // padding as regular feed cards — only omitting secondary share/repost items to fit on one list row.
    const mode = menuCountersMode(data)
    const params = settings && mode ? { ...settings, ...countersModeParams(mode) } : settings

    const sourceItems = compact
        ? filterCompactFeedActionItems(data?.items)
        : data?.items

    // From the third item on, titles show from `sm` up. Items are copied, never written to, and keep UNA's
    // own params (`is_voted`, `t`).
    // Beside counts (`count`), an action without a count (Share) is its icon alone, as the counted ones are at 0.
    const iconOnly = mode === 'count'
    const items = sourceItems?.length > 2 || iconOnly
        ? sourceItems.map((item, i) => {
            // An object's element (reactions, comments) draws its own count; any other item is a plain action.
            if (iconOnly && item.display_type !== 'element')
                return { ...item, button_icon_only: true } // an item's own flag: Menu gives every item the menu's params
            if (item.data)
                return i < 2 || iconOnly ? item : { ...item, data: { ...item.data, params: { ...(item.data.params || {}), button_show_title_from_size: 'sm' } } }
            return i < 2 ? item : { ...item, params: { ...(item.params || {}), button_show_title_from_size: 'sm' } }
        })
        : sourceItems

    const primaryItems = items?.filter(item => item.class == " bx-mi-primary" || item.primary == 1) || [];
    const otherItems = items?.filter(item => item.class != " bx-mi-primary" && item.primary != 1) || [];

    if (!params || (!primaryItems.length && !otherItems.length)) return null;

    if (!primaryItems.length || !otherItems.length) {
        return <Menu {...data} items={primaryItems.length ? primaryItems : otherItems} displayType="button" params={params} />;
    }

    return (
        <Row className="justify-between gap-1">
            <Menu {...data} items={primaryItems} displayType="button" params={params} />
            <Menu {...data} items={otherItems} displayType="button" params={params} />
        </Row>
    );
})

/**
 * A feed item's stats (`menu_counters`), beside its actions, whose Counters say what is left to show here
 * (`isStatShown`): every count beside labels, the reactions summary beside counts, nothing beside button groups.
 */
export const CounterMenu = memo(({ data, actions, noCommentsLink }) => {
    const settings = withNoCommentsLink(appSetting('feed', 'counters_menu'), noCommentsLink)
    const mode = menuCountersMode(actions)
    // Items the app never draws are left out. A counter at zero stays mounted so its widget follows
    // live object state (the first reaction makes it appear); `bare_items` renders widgets directly
    // into the flex-gap row so zero-count widgets return `null` with no empty wrapper or trailing margin.
    const items = data?.items?.filter(item => isDrawnCounter(item) && isStatShown(item, mode)) || []
    if (!settings || !items.length) return null

    return <Menu {...data} items={items} displayType="button" params={settings} />
})

/**
 * A feed item's actions and stats on one line: actions at the start, stats at the end; when both don't fit,
 * the stats go above the actions (wrap-reverse).
 */
export const ActionsAndStats = memo(function ActionsAndStats({ actions, counters, className = '', noCommentsLink = false }) {
    return (
        <Row className={'flex-wrap-reverse items-center justify-between gap-x-2 gap-y-2 ' + className}>
            <ActionMenu data={actions} noCommentsLink={noCommentsLink} />
            {!!counters?.items?.length && <CounterMenu data={counters} actions={actions} noCommentsLink={noCommentsLink} />}
        </Row>
    )
})

export const VisibilityInfo = memo(({ data }) => {
    const { t } = useTranslation()

    if (data.feed_type == 'owner') return null

    const visibilityData = visibilityById(data.object_privacy_view, t)
    const icon = visibilityData ? visibilityData.icon : ''
    const text = visibilityData ? visibilityData.text : ''
    const isUser = data.object_privacy_view < 0

    return (
        <View className="gap-1 flex-row items-center ">
            {isUser ? (
                <Profile
                    {...data.author_data}
                    displayType="unit_wo_info"
                    displaySize="2xs"
                />
            ) : icon ? (
                <Icon className="text-secondary-foreground" icon={icon} width={14} height={14} />
            ) : null}
            <Text className="text-secondary-foreground text-sm font-normal leading-5">
                {isUser ? data.author_data.display_name : text}
            </Text>
        </View>

    )
})

export const AuthorActions = memo(({ data }) => {
    if (!data.author_actions?.length) return null

    return data.author_actions.map((item) => {
        const Element = components['molecule'][String(item.type)]
        if (!Element)
            return null
        return (
            <Element
                key={`action-${item.cid}-${item.iid}`}
                params={{
                    button_style: 'link',
                    button_size: 'small',
                    button_border_shape: 'capsule',
                    hide_icon: true,
               
                }}
                {...item}
            />
        )
    })
})

export const Author = memo(({ data, url, t }) => {
    const Badges = components['molecule']['badges']

    const dataIcon =
        data.object_privacy_view < 0 && data.feed_type != 'owner'
            ? data.context_data
            : data.author_data
    const shouldShowVisibilityInfo =
        data.feed_type != 'owner' &&
        (data.object_privacy_view < 0 || !!visibilityById(data.object_privacy_view, t))

    // Create a hover card wrapper function that only wraps avatar/name
    const hoverCardWrapper = (content) => (
        <ProfileHoverCard profileData={dataIcon}>
            {content}
        </ProfileHoverCard>
    );

    const TimestampLink = (
        <Link
            href={url}
            {...(isWeb
                ? { emulate: false }
                : {
                      mode: 'text',
                      hitSlop: { top: 8, bottom: 8, left: 8, right: 8 },
                  })}
            size="sm"
            variant="secondary"
            // At least 24 × 24px to tap (WCAG 2.5.8; "3d" alone is 17 × 20). The padding is
            // taken back by negative margins, so the row doesn't move, and grows down, away
            // from the author's name above.
            className="font-normal web:px-1.5 web:-mx-1.5 web:pb-1 web:-mb-1"
        >
            <Time ts={data.date} className="text-secondary-foreground" />
        </Link>
    );

    return (
        <View className="flex-auto">
            <Profile
                {...dataIcon}
                displayType="unit"
                displaySize="base"
                showOnline
                showInfo={
                    <Row className="items-center flex-wrap min-h-5">
                        {TimestampLink}
                        {shouldShowVisibilityInfo && (
                            <>
                                <Icon className="text-muted-foreground" icon='Dot' size={14} />
                                <VisibilityInfo data={data} />
                            </>
                        )}
                        <ItemInfo data={data} t={t} />
                    </Row>
                }
                showInfo2={<Badges badges={data.author_badges} size="3xs" />}
                hoverCardWrapper={hoverCardWrapper}
            />
        </View>
    )
})

const cmtsFromProps = (cmts) => cmts

/** Card fields derived from a timeline item (first image, first comments). */
function enrichFeedItem(data) {
    const mainImage = data?.content?.images?.length > 0 ? data.content.images[0] : null;
    const comments = data?.cmts?.data?.length > 0
        ? data.cmts.data[0][Object.keys(data.cmts.data[0])[0]].data
        : null;
    return { ...data, mainImage, comments, showMore: true };
}

export const UnitFeed = ({ data, mode, DefaultUnit, SmallUnit, feed_type, listIndex, listCount }) => {
    // Only the first item seeds the state; later edits arrive through setDatas.
    const [datas, setDatas] = useState(() => enrichFeedItem(data))
    const itemId = datas?.id

    // Comments preview shared through the object store: a reload after a socket
    // edit outlives the card, so the list cache doesn't bring back old comments.
    const cmtsKey = datas?.cmts?.unit === 'comments' && datas.cmts.object_id != null
        ? commentsObjectKey(datas.cmts.module, datas.cmts.object_id)
        : null
    const [cmts] = useObjectState(cmtsKey, datas?.cmts, cmtsFromProps)
    const shown = cmts === datas?.cmts ? datas : enrichFeedItem({ ...datas, cmts })

    // Reload the card when its post is edited. The edited item is enriched like
    // the initial one: without `mainImage` the card dropped its picture.
    useEffect(() => {
        if (itemId == null) return undefined
        return subscribeTimelineEdit(itemId, () => reloadEditedFeedItem(itemId))
    }, [itemId])

    // Any edit of this post (here, in another tab, by the socket) arrives as EVENTS.feed edited_content
    useEffect(() => {
        if (itemId == null) return undefined
        const subscription = emitter.addListener(EVENTS.feed, (event) => {
            if (event?.action == 'edited_content' && event.data?.id == itemId)
                setDatas(enrichFeedItem(event.data))
        })
        return () => subscription.remove()
    }, [itemId])

    return mode == 'small' ? (
        <SmallUnit data={shown} listIndex={listIndex} listCount={listCount} />
    ) : (
        <DefaultUnit data={shown} />
    )
}
