/** FOR old UNA versions only
 * Full browse block (`browse` in elements/_map).
 *
 * Fetches a paginated UNA list (`useUniListQuery` + UniList). Supports several
 * layouts: virtualized list, sidebar, showcase (one-line), gallery; filter form;
 * realtime feed updates; "Show New" snackbar; optional in-block title / View All.
 *
 * Used for UNA page blocks with content type `browse`, and imported directly by
 * notifications popup and suggestions.
 *
 * Differs from:
 * - browse-list.js — same fetch/realtime pipeline, but list-only (no showcase/gallery/title).
 * - browse-simple.tsx — no API: renders already-loaded `data.data` items.
 */
import Unit from 'app/components/unit'
import {
    useCallback,
    useEffect,
    useMemo,
    useRef,
    useState
} from 'react'
import { View, Row, ScrollView } from 'app/design/view'
import { Platform } from 'react-native'
import UniList from 'app/ui/atoms/unilist'
import { appSetting, isObjectsEqual } from 'app/lib/util'
import { responsiveClasses } from 'app/lib/responsive-classes'
import { Text } from 'app/design/typography'
import { getSkeletonForList, getSkeletonPreview, skeletonPreviewScale } from 'app/lib/skeleton-helpers'
import { useDelayedFlag, useShownWhileLoading } from 'app/lib/hooks/use-delayed-flag'
import { useTranslation } from 'react-i18next'
import { useCurrentUser } from 'app/context/user'
import { layoutForList } from 'app/customization/functions'
import { isUnifiedCardListEndpoint, UNIFIED_CARD_LIST_SURFACE_CLASS } from 'app/lib/list-layout'
import Galery from 'app/ui/molecules/content/gallery'
import { NeoButtonLink } from 'app/design/controls'
import { useWindowHeight } from 'app/context/measure';
import emitter, { EVENTS } from 'app/context/emitter'
import Snackbar from 'app/ui/atoms/snackbar'
import DropdownPopup from 'app/ui/atoms/dropdown-popup'
import { BlockWrapper } from 'app/components/block-wrapper'
import { useIsFocused } from 'app/lib/hooks/router'
import { useGetScrollValue } from 'app/context/jotai/layout'
import { setListScrollOffset } from 'app/lib/cache/list-scroll-cache'
import { resolveBrowseEmptyState, shouldShowEmptyState, showsNextPageSkeleton, socketChannelForList, useUniListQuery } from 'app/lib/browse-query'
import { components } from 'app/components/registry';
import { BrowseItem } from 'app/lib/common-helpers'
import { guestFeaturedPage, matchingMemberPage } from 'app/lib/browse-query/guest-page'
import { useHydrated, useIsDesktop } from 'app/context/measure';
import { BlockTitle } from 'app/ui/molecules/page/page-block'
const blockTheme = appSetting('theme', 'blocks');
const AT_TOP_SCROLL_THRESHOLD = 50;
/** Skeletons show only when the first page takes longer than this. */
const SKELETON_DELAY_MS = 250;
/** Holds the list hidden, drawing nothing, until the skeletons are due. */
const BLANK_PRELOAD = <View />;

import { SwitchableFeed } from './feed-controls'

export default function Browse(props) {
    if (props.legacyFeeds || props.data?.params?.feed_switcher)
        return <SwitchableFeed {...props} List={BrowseList} />
    return <BrowseList {...props} />
}

function BrowseList(props) {

    const isWeb = Platform.OS === 'web'
    const { t } = useTranslation()
    const { currentUser } = useCurrentUser();
    const Form = components['element']['form'];
    const isDesktop = useIsDesktop();
    const hydrated = useHydrated();
    const uniRef = useRef()
    const isFocused = useIsFocused();
    const isFocusedRef = useRef(isFocused);
    useEffect(() => {
        isFocusedRef.current = isFocused;
    }, [isFocused]);
    const getScrollValue = useGetScrollValue();
    //updateMode can be action, auto, none
    const updateMode = (props.updateMode || props.data.unit == 'feed') ? 'action' : 'none';
    // Props are read-only: derive a copy instead of rewriting `props.data.unit`.
    const data = useMemo(
        () => (props.data?.unit == 'mixed' ? { ...props.data, unit: 'general-profile-list' } : props.data),
        [props.data]
    );
    const isOneLine = data?.params?.view == 'showcase'
    const isOnePage = props.only_one_page || props.extraProps?.only_one_page || isOneLine;
    // Nested in the conductor list: no height is passed, so a second UniList
    // collapses to 0 on native. Draw the cards in the parent list instead.
    // Not when the list is the page scroller itself (home feed with header blocks).
    const inlineCards = !isWeb && !props.height && !props.isInPanel && !props.exProps?.headerBlocks;
    const isShowTitleInside = props?.showTitleInside || props?.extraProps?.showTitleInside || isOneLine;

    const [defParams, setDefParams] = useState({
        ...(data.params ?? {}),
        ...(props?.params ?? {}),
        moduleName: data.module ?? '',
    });
    const filterForm = data?.filter_form;

    const [showFilters, setShowFilters] = useState(false);
    const [filterValues, setFilterValues] = useState({ modules: filterForm?.data?.inputs?.modules?.value, media: filterForm?.data?.inputs?.media?.value });

    /* unit mode & change unit mode */
    const unitMode = props.unitMode

    const windowHeight = useWindowHeight();

    const numColumns = props.perLine || 1;
    const personListSkeleton = appSetting('browse', 'skeletons')?.[data.unit]
    const isPersonList =
        personListSkeleton === 'bx_persons' ||
        data.module === 'bx_persons' ||
        (data.unit || '').includes('person') ||
        data.unit === 'general-profile-list'



    const handleFilterFormChange = useCallback((values) => {
        if (!isObjectsEqual(filterValues, values)) {

            setFilterValues(values)
            const transformedValues = Object.fromEntries(
                Object.entries(values).map(([key, value]) => [
                    key,
                    Array.isArray(value) ? value.join(',') : value
                ])
            );
            const by_context = transformedValues.by_context ? transformedValues.by_context.split('|') : [];
            const contexts = by_context[0] ? { type: by_context[0], context: by_context[1] } : { type: 'feed', context: '' };

            setDefParams(prev => ({
                ...prev,
                modules: transformedValues.modules,
                media: transformedValues.media,
                ...contexts
            }));
        }
    });

    // Current filter values go into a derived copy of the form config (the
    // page data object itself is never mutated).
    const formProps = useMemo(() => {
        if (!filterForm || !filterValues || !filterForm.data?.inputs) return filterForm;
        const inputs = { ...filterForm.data.inputs };
        for (const key of ['modules', 'media', 'by_context']) {
            if (inputs[key]) inputs[key] = { ...inputs[key], value: filterValues[key] };
        }
        return { ...filterForm, data: { ...filterForm.data, inputs } };
    }, [filterForm, filterValues]);

    const hOffset = isWeb ? 64 : 56

    const styles = isWeb
        ? {}
        : {
            height: defParams?.height
                ? defParams.height
                : windowHeight - hOffset,
        }

    const paramsKey = useMemo(() => {
        const { start, ...rest } = defParams || {}
        return JSON.stringify(rest)
    }, [defParams])

    const qKeyUri = props.uri || ''
    const qKeyRequestUrl = data.request_url || ''
    const qKeyUserId = currentUser?.id
    const qKeyCachePrefix = props?.cachePrefix || ''
    const qKey = useMemo(
        () => [qKeyUri, qKeyRequestUrl, qKeyUserId, qKeyCachePrefix, paramsKey],
        [qKeyUri, qKeyRequestUrl, qKeyUserId, qKeyCachePrefix, paramsKey]
    )

    // The initial guest entry remounts the sidebar below the comments on
    // smaller screens. Use the embedded first page on both sides of that move.
    const guestPage = isWeb && !currentUser && (props.initialGuestEntry || (props.sidebar && !hydrated))
        ? guestFeaturedPage(data, props.block?.source, props.params)
        : undefined;
    // A filter replaces defParams. Never seed the filtered query with the original rows.
    const [original] = useState(() => ({ data, defParams, updatedAt: Date.now() }))
    const memberPage = isWeb && currentUser && data === original.data && defParams === original.defParams
        && !props.params && !filterForm && data.member_first_page_for
        ? matchingMemberPage({ ...data, memberPage: data }, currentUser.id, currentUser.id)
        : undefined
    const {
        status,
        pagesData,
        listItems,
        hasNewData,
        acceptNewData,
        hasNextPage,
        isFetchingNextPage,
        refetch,
        isRefetching,
        handleEndReached,
        listReady,
    } = useUniListQuery({
        queryKey: qKey,
        initialPage: memberPage ?? guestPage,
        initialPageUpdatedAt: memberPage ? original.updatedAt : undefined,
        requestUrl: data.request_url,
        defaultParams: defParams,
        enabled: !!data.request_url,
        deferNewItems: updateMode === 'action',
        refetchOnWindowFocus: updateMode != 'none',
        refetchOnReconnect: updateMode != 'none',
        listenPageReload: true,
        listenFeed: props.data?.unit === 'feed',
        listenTimeline: props.data?.unit === 'feed',
        listenSocket: socketChannelForList(data.module, currentUser?.id),
        canFetchNext: () => isOnePage != true && props.extraProps?.limit != true,
    })

    let sSkeleton = data.module ? data.module : data.unit
    if (props?.skeleton) sSkeleton = props?.skeleton

    if (props.unitType) sSkeleton = [sSkeleton, props.unitType]

    const listCount = listItems.length;
    const renderItem = useCallback(
        ({ item, index }) => {
            return isWeb ? (
                <BrowseItem
                    key={'item' + item.id}
                    item={item}
                    index={index}
                    listCount={listCount}
                    numColumns={numColumns}
                    data={data}
                    unitMode={unitMode}
                    props={props}
                />
            ) : (
                <BrowseItem
                    item={item}
                    index={index}
                    listCount={listCount}
                    numColumns={numColumns}
                    data={data}
                    unitMode={unitMode}
                    props={props}
                />
            );

        },
        [data, unitMode, numColumns, props, listCount]
    )

    const layout = layoutForList(data.module);
    const stackedCards = props.stackFeatured && props.sidebar && !isOneLine;
    // The inside title lines up with the cards: its row takes the list items' spacing classes
    // (container-query paddings and margins from `layoutForList`), without their widths.
    const titleInset = useMemo(
        () => layout.split(/\s+/).filter((c) => c && !/(^|:)w-/.test(c)).join(' '),
        [layout]
    );
    const Preload = useMemo(
        () => getSkeletonForList(sSkeleton, numColumns, true, layout, renderItem),
        [sSkeleton, numColumns, layout, renderItem]
    )
    const skeletonPreview = useMemo(
        () => getSkeletonPreview(sSkeleton, numColumns, layout, renderItem),
        [sSkeleton, numColumns, layout, renderItem]
    )

    // Skeletons while the list loads, from SKELETON_DELAY_MS on: a quicker answer shows its rows
    // or its empty state without them. Once it is done and empty, the empty state goes below the
    // list's header (a feed's composer), which a preload would hide on web; when skeletons were
    // on screen, they gather into its stack.
    const hideEmptyMsg = !!(data?.hide_empty_msg || pagesData?.pages?.[0]?.hideEmptyMsg)
    const emptyState = resolveBrowseEmptyState(data?.empty_state, pagesData?.pages?.[0]?.emptyState)
    const isEmptyList = !hideEmptyMsg && listItems.length === 0
    const isEmptyDone = shouldShowEmptyState({
        hideEmptyMsg,
        hasRequestUrl: Boolean(data?.request_url || props?.url),
        listReady,
        hasNextPage,
        isPending: false,
        isEmpty: listItems.length === 0,
    })
    const isLoadingEmpty = isEmptyList && !isEmptyDone
    const showSkeletons = useDelayedFlag(isLoadingEmpty, SKELETON_DELAY_MS)
    const sawSkeletons = useShownWhileLoading(isLoadingEmpty, showSkeletons)


    // Bottom-tab reselect (same event as Conductor): scroll to top, or reload if already at top.
    useEffect(() => {
        if (props.data?.unit !== 'feed' || isOneLine || isOnePage) return;

        const subscription = emitter.addListener(EVENTS.conductor, (payload) => {
            if (!isFocusedRef.current) return;
            if (payload?.action !== 'reset_to_first') return;

            const requestUrl = data.request_url || props?.url;
            if (getScrollValue() > AT_TOP_SCROLL_THRESHOLD) {
                if (requestUrl) {
                    setListScrollOffset(requestUrl, 0);
                }
                if (uniRef.current?.scrollToOffset) {
                    uniRef.current.scrollToOffset({ offset: 0, animated: true });
                } else {
                    uniRef.current?.scrollToIndex?.({ index: 0, animated: true });
                }
                return;
            }

            refetch();
        });
        return () => subscription.remove();
    }, [props.data?.unit, isOneLine, isOnePage, data.request_url, props?.url, refetch, getScrollValue]);

    const dataItems = listItems

    if (
        dataItems.length == 0 &&
        listReady &&
        status === 'success' &&
        data.unit == 'notifications' && !hasNextPage
    ) {
        
        return (
            <View className="p-8 mt-8">
                <View className="gap-y-2 items-center opacity-80 justify-center  mx-auto my-auto mb-auto py-4 px-8 rounded-2xl  bg-muted-foreground/10 ">
                    <Text className="text-center text-base text-muted-foreground ">
                        No notifications
                    </Text>
                </View>
            </View>
        )
    }

    let contentElement = false;

    if (props.extraProps?.galery) {
        const uniqueItems = dataItems.filter(
            (v, i, a) => a.findIndex((t) => t.id === v.id) === i
        )
        const limitedItems = props.extraProps?.limit
            ? uniqueItems.slice(0, props.extraProps?.limit)
            : uniqueItems

        const items = limitedItems.map((item, index) => (
            <Unit
                key={item.id || item.name || item.url || `gallery-${index}`}
                unit={data.unit ? data.unit : ''}
                mode={unitMode}
                module={data.module ? data.module : ''}
                sidebar={props.sidebar}
                object_id={data.object_id ? data.object_id : ''}
                view={data.view ? data.view : ''}
                {...props}
                data={item}
            />
        ));
        contentElement = items.length == 0
            ? (!listReady ? Preload : null)
            : <Galery items={items} autoscroll={props.extraProps?.autoscroll ?? 5000} />
    }

    if ((props.sidebar && !props.extraProps?.galery) || isOneLine || inlineCards) {
        if (!listReady) {
            contentElement = Preload
        } else {
            const uniqueItems = dataItems.filter(
                (v, i, a) => a.findIndex((t) => t.id === v.id) === i
            )
            const limitedItems = props.extraProps?.limit
                ? uniqueItems.slice(0, props.extraProps?.limit)
                : (isOneLine && !props.noContainer) ? uniqueItems.slice(0, numColumns) : uniqueItems
            const multiColumn = isOneLine && numColumns > 1;
            const margin = multiColumn ? appSetting('browse', 'margin') : '';
            const itemWidth = multiColumn ? 'p-2 w-1/' + numColumns : 'w-full';
            const itemClass = stackedCards ? `${layout} lg:contents` : `${margin} ${data.unit === 'feed' ? '' : itemWidth}`;
            contentElement = limitedItems.map((item, index) => {
                if (props.noContainer) {
                    return (<Unit
                        key={`item${index}`}
                        unit={data.unit ? data.unit : ''}
                        mode={unitMode}
                        module={data.module ? data.module : ''}
                        sidebar={props.sidebar}
                        object_id={data.object_id ? data.object_id : ''}
                        view={data.view ? data.view : ''}
                        listIndex={index}
                        {...props}
                        data={item}
                    />);
                }
                return (
                    <View key={`item${index}`} className={itemClass}>
                        <Unit
                            unit={data.unit ? data.unit : ''}
                            mode={unitMode}
                            module={data.module ? data.module : ''}
                            sidebar={props.sidebar}
                            object_id={data.object_id ? data.object_id : ''}
                            view={data.view ? data.view : ''}
                            listIndex={index}
                            {...props}
                            data={item}
                        />
                    </View>
                )
            })
            if (isOneLine && !props.noContainer) {
                contentElement = isPersonList
                    ? <View className="w-full gap-0.5">{contentElement}</View>
                    : <Row>{contentElement}</Row>
            }
            if (isOneLine && props.noContainer) {
                contentElement = <ScrollView horizontal={true}><Row className='gap-4 pb-8'>{contentElement}</Row></ScrollView>
            }
        }
    }

    const NoContent = components['molecule']['no_content']

    // Until the delay passes, a blank preload: the list (and its header) stays hidden as before.
    let PreloadComponent = null;
    if (isLoadingEmpty) PreloadComponent = showSkeletons ? Preload : BLANK_PRELOAD;
    const EmptyComponent = isEmptyDone
        ? <NoContent endpoint={{ request_url: data.request_url, params: {} }} preview={skeletonPreview} previewScale={skeletonPreviewScale(sSkeleton)} state={emptyState} fromSkeletons={sawSkeletons} />
        : null;


    const handleOpenChange = (open) => {
        setShowFilters(open)
    }

    const filterElement = !!formProps ? (
        <Row className="w-full items-end justify-end mb-3 mt-3 sm:mt-0">
            <DropdownPopup
                buttonProps={{
                    image: 'Settings2',
                    label: !showFilters ? "Show filters" : "Hide filters",
                    classNames: { root: 'self-end' },
                }}
                minPopupWidth={120}
                open={showFilters}
                onOpenChange={handleOpenChange}
            >
                <View className="m-2">
                    <Form
                        {...formProps}
                        key="form"
                        name={formProps.name}
                        onChange={handleFilterFormChange}
                    />
                </View>
            </DropdownPopup>
        </Row>
    ) : false

    let ListHeaderComponent = props.exProps?.headerBlocks
        ? (typeof props.exProps?.headerBlocks === 'function'
            ? props.exProps?.headerBlocks
            : () => props.exProps?.headerBlocks)
        : undefined

    if (filterElement && !isDesktop) {
        ListHeaderComponent = () => filterElement
    }

    const isUnifiedCardList = isWeb && isUnifiedCardListEndpoint(data, unitMode) && numColumns <= 1

    const uniListProps = {
        preloadComponent: PreloadComponent,
        refer: uniRef,
        layout: layout,
        mode: layout == 'w-full' ? 'simple' : '',
        listClassName: isUnifiedCardList ? UNIFIED_CARD_LIST_SURFACE_CLASS : undefined,
        data: dataItems,
        unit: data.unit,
        height: isWeb ? (props?.isInPanel ? windowHeight - 64 : props?.height) : props?.height,
        url: data.request_url || props?.url,
        contentContainerStyle: props?.contentContainerStyle,
        isInPanel: props?.isInPanel,
        maxToRenderPerBatch: 10,
        initialNumToRender: 10,
        ...(guestPage && props.stackFeatured && !props.sidebar ? { initialItemCount: guestPage.data.length } : {}),
        no_scroll: props.no_scroll,
        onRefresh: refetch,
        refreshing: isRefetching,
        renderItem: renderItem,
        onEndReached: handleEndReached,
        ListHeaderComponent: ListHeaderComponent,
        ListEmptyComponent: EmptyComponent,
        ListFooterComponent: showsNextPageSkeleton(dataItems.length, defParams?.per_page, !!(hasNextPage && isFetchingNextPage)) ? Preload : null,
    }

    if (contentElement === null) {
        return
    }

    if (contentElement === false) {
        contentElement = <UniList {...uniListProps} />
    }

    if (!dataItems.length && listReady && isShowTitleInside)
        return null;

    if (!dataItems.length && hideEmptyMsg && !filterElement && !props.exProps?.headerBlocks)
        return null;

    return (
        <BlockWrapper {...props.blockWrapperProps}>
            <View className={`w-full ${isOneLine ? '  ' : 'web:h-full '}`}>
                <View className="w-full" ></View>
                {/* `@container/list`: the title row's item classes query the list's width, like the items. */}
                <View className={`w-full @container/list ${props.showBg ? blockTheme['u-block-bg'] + ' ' + blockTheme['u-block-pad'] + ' ' + blockTheme['u-block-base'] : ''} ${responsiveClasses('rounded', props.blockWrapperProps?.config?.rounded)}`} style={isOneLine || !isWeb ? {} : styles}>
                    {isShowTitleInside && (
                        <Row className={`items-center justify-between gap-2 ${titleInset}`}>
                            <BlockTitle>
                                {t(props.block.title)}
                            </BlockTitle>
                            {!!props.addLink && (
                                <NeoButtonLink
                                    href={props.addLink.url}
                                    style="borderless"
                                    controlSize="small"
                                    borderShape="capsule"
                                    label={t(props.addLink.text)}
                                    classNames={{ root: 'self-center' }}
                                />
                            )}
                            {(isOneLine && data.params.home_url) && (
                                <NeoButtonLink
                                    href={data.params.home_url}
                                    style="borderless"
                                    controlSize="small"
                                    borderShape="capsule"
                                    label={t('View All')}
                                    classNames={{ root: 'self-center' }}
                                />
                            )}

                        </Row>
                    )}
                    {isDesktop && filterElement}
                    <View className={stackedCards ? 'w-full sm:max-lg:flex-row sm:max-lg:flex-wrap lg:gap-0.5' : `w-full ${!isOneLine || numColumns <= 1 ? 'gap-0.5' : ''}`}>
                    {contentElement}
                    </View>
                </View>
                <Snackbar
                    visible={hasNewData}
                    onPress={() => {
                        acceptNewData()
                        if (uniRef.current) {
                            uniRef.current.scrollToIndex?.({
                                index: 0,
                                align: 'end',
                                behavior: 'smooth',
                            })
                        }
                    }}
                    variant="primary"
                    title={t('Show New')}
                    size="sm"
                />
            </View>
        </BlockWrapper>
    )
}
