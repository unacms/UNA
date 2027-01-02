import { SelectionGroup } from 'app/design/controls/selection-slide'
import { SelectionItem } from 'app/design/controls/selection-control'
import { useCallback, useState, useEffect, useLayoutEffect, useRef, useMemo, memo, createContext, useContext } from 'react'
import { Text, headingProps } from 'app/design/typography'
import { View, Row, Pressable } from 'app/design/view'
import { Icon } from 'app/ui/atoms/icon'
import { SidebarTitle } from 'app/ui/molecules/sidebar-title'
import { buildMenuSections, hasMenuSections } from 'app/lib/menu-sections'
import {
    appSetting,
    LAYOUT_BREAKPOINTS,
    decodeTextNode,
    getBreakpoint,
    getMenuSettings,
    getMenuSectionNav,
    menuItemsFilter,
} from 'app/lib/util'
import { usePref, setPref, usePrefsStore } from 'app/context/prefs'
import {
    getAddon,
    hasConductorSubitems,
    conductorHref,
    conductorListQueryKey,
    processUrl,
    listBlockShell,
    buildConductorSidebarExpandedMap,
    mergeConductorSidebarExpandedMap,
    getConductorRouteChildren,
    getConductorSidebarRootRoutes,
    getConductorDepthClassName,
    getConductorLayoutCols,
    getConductorColumnsConfig,
    registeredComponent,
} from './helpers'
import {
    getNavigatorBlockInset,
} from './layout-spacing'
import {
    LeftColumnMenuDropdown,
    Addon,
    TabItem,
    useGuestTabHref,
    TabList,
    ListScene,
    FiltersButton,
} from './shared-ui'
import { canStackGuestProfileInfo } from 'app/lib/conductor-left-column'
import { guestListInitialCount } from 'app/lib/list-layout'
import { LeadCardProvider } from 'app/context/lead-card'
import { memberTabUpdatedAt, guestTabUpdatedAt, guestGalleryLead, guestProfileScene, isStaticGallery, matchingGuestPage, matchingMemberPage } from 'app/lib/browse-query/guest-page'
import { profileListSections } from './guest-profile-lists'
import { useConductorList } from './use-conductor-list'
import { SectionIcon, useSectionIcon } from 'app/ui/molecules/section-icon'
import { NeoButton, NeoButtonLink } from 'app/design/controls'
import Link from 'app/ui/atoms/link'
import GuestPaging from 'app/components/elements/guest-paging'
import { MENU_HIGHLIGHT_CLASS, useMenuHighlight } from 'app/ui/atoms/menu-highlight'
import { useInplacePage } from 'app/context/inplace-edit'
import { inplaceItemMarks, inplaceMenuMarks } from 'app/components/elements/inplace-edit/inplace-marks'
import { getSkeletonForList, skeletonSlotsForLayout } from 'app/lib/skeleton-helpers'
import { showsNextPageSkeleton } from 'app/lib/browse-query'
import { useTranslation } from 'react-i18next'
import { useCurrentUser } from 'app/context/user'
import Search from 'app/ui/molecules/sections/search'
import DynamicMenu from 'app/components/nav/menu-dynamic'
import { layoutForList } from 'app/customization/functions'
import FormModal, { handleFormModal } from 'app/ui/molecules/dialogs/form-modal'
import emitter, { EVENTS } from 'app/context/emitter'
import CoverMorph from 'app/components/elements/covers/cover-morph'
import { CoverMenuMore, CoverMenu } from 'app/components/elements/covers/menu-cover'
import {
    Panel,
    PanelGroup,
    PanelHandler,
    resolvePanelProps,
} from 'app/ui/molecules/page/resizable-panels'
import { useScreenTier, useHydrated, useIsDesktop, useBreakpoint, useBreakpointName, useMeasureStore } from 'app/context/measure'
import Snackbar from 'app/ui/atoms/snackbar'
import { useHeaderHeight } from 'app/context/jotai/layout'
import { ItemRenderer } from 'app/components/item-renderer'
import { BlockByName } from 'app/components/block'
import { measureHeaderFixedOffset } from 'app/lib/hooks/use-sticky-header-offset'

const conductorTheme = appSetting('theme', 'conductor')

/*
 * ============================================================================
 * Web presentation layer for the Conductor. Wired from `index.web.js`; nothing
 * here owns routes or list state.
 *
 * Roughly top to bottom on screen:
 *   HeaderContainer  cover + tab bar, sticky at the top
 *     └ TopSidebar   the bar itself (title, tabs, add buttons)
 *       └ TabBar → TabMenu → TabList/CompactNav  (shared-ui)
 *   TabSceneHeader   optional page title / counter
 *   TabSceneColumns  resizable left / center / right panels
 *     ├ LeftColumnContainer   nav + filter blocks
 *     ├ TabScene              the list (owns its own query)
 *     └ RightColumnContainer  sidebar blocks
 * ============================================================================
 */

/**
 * Cover collapse state, shared between HeaderContainer (which reports it) and
 * the tab-switch scroll below (which reads it).
 *
 * Module-level on purpose: the two live in different subtrees with no common
 * provider. The trade-off is that a second Conductor on the same page would
 * share it — acceptable today, since the layouts never mount two.
 *
 * `hold` marks the short window right after a tab switch, so the cover does not
 * treat our programmatic scroll as a user gesture and re-expand.
 */
const coverTabScroll = { collapsed: false, hold: false }

/**
 * Put the new tab at the top of the viewport.
 *
 * Expanded cover → plain scroll to 0. Collapsed cover → scroll to just below
 * the sticky header instead, so the cover stays collapsed rather than snapping
 * open and pushing the content down.
 */
function scrollTabToStart() {
    if (typeof window === 'undefined') return
    if (!coverTabScroll.collapsed) {
        window.scrollTo({ top: 0, left: 0, behavior: 'auto' })
        return
    }
    coverTabScroll.hold = true
    const content = document.querySelector('.conductor-tab-content')
    const headerOffset = measureHeaderFixedOffset()
    if (!content || headerOffset <= 0) return
    const top = Math.max(0, Math.round(window.scrollY + content.getBoundingClientRect().top - headerOffset))
    window.scrollTo({ top, left: 0, behavior: 'auto' })
}

// A single endpoint represents one list, never the whole profile tab.
// Reuse the ordinary web list for every sibling, including its guest rows,
// paging, empty state and Studio shell. Keep the surrounding columns once.
export function TabScene(props) {
    const { pageRoute, layoutName } = props
    const { currentUser } = useCurrentUser()
    const tier = useScreenTier()
    const routes = useMemo(() => {
        const page = pageRoute?.pageData
        if (currentUser || page?.user || layoutName !== 'profile' || !page?.layout_parsed) return null
        const cells = page.elements
        const plan = profileListSections(cells?.cell_center, tier)
        if (!plan) return null
        const { sections, standalone, primary } = plan
        // ListScene reads route.data. Only carry the blocks in this section.
        const sectionRoute = elements => {
            const { content, ...parsed } = processUrl({ ...page, elements })
            return { ...pageRoute, ...parsed, data: content }
        }
        if (!sections.length) return [sectionRoute({ ...cells, cell_center: standalone })]

        return sections.map(({ list, before, after }, index) => {
            const last = index === sections.length - 1
            const elements = {
                cell_top: index === 0 ? cells.cell_top : [],
                cell_left: index === 0 ? cells.cell_left : [],
                cell_center: [...before, list],
                cell_bottom: last ? [...after, ...(cells.cell_bottom || [])] : after,
                cell_right: last ? cells.cell_right : [],
            }
            const parsed = sectionRoute(elements)
            // Preserve filter changes already made on the original endpoint.
            const endpoint = list === primary ? pageRoute.endpoint : parsed.endpoint
            return { ...parsed, endpoint: { ...endpoint, block: listBlockShell(list) } }
        })
    }, [pageRoute, layoutName, currentUser, tier])

    if (!routes) return <TabListScene {...props} />
    return routes.map(route => (
        <TabListScene key={route.endpoint?.block?.id ?? 'static'} {...props} pageRoute={route} />
    ))
}

/**
 * The center list for one tab, including its own TanStack query.
 *
 * Unlike native — where the shell owns the query so pull-to-refresh and sockets
 * can share it — web keeps it here, so an unmounted tab drops its query with it.
 *
 * `deferNewItems` is on: new rows arriving mid-scroll are held back behind a
 * "Show New" snackbar instead of shifting the page under the reader.
 *
 * @param {object}   props
 * @param {object}   props.pageRoute  Active route; `endpoint` drives the query.
 * @param {boolean}  props.isInited   Route has its page JSON (else: skeletons).
 * @param {string}   [props.skeleton] Skeleton override.
 * @param {string}   [props.keyword]  Search term, part of the query key.
 * @param {*}        [props.ts]       Soft-refresh token, part of the query key.
 * @param {number}   [props.timestamp] Mount token, part of the query key.
 * @param {Function} [props.onFormChangedValues] Filter form change handler.
 * @param {Set|null} [props.leftColumnExcludedFromMainIds] Blocks already shown
 *        in the left column, so the list must not repeat them.
 * @param {boolean}  [props.fillViewport=false]  Pin the scene to the parent
 *        height and skip window-scroll UniList (tasks-home).
 * @param {boolean}  [props.isLeftColumnShown]  Left panel is on screen; when
 *        not, its blocks render above the list. Defaults to desktop.
 * @param {boolean}  [props.isRightColumnShown] Right panel is on screen; when
 *        not, its blocks are appended to the list. Defaults to desktop.
 * @param {string}   [props.layoutName]  As TabSceneColumns': on a section's list
 *        (`navigator` with a list) the column has no padding of its own, so
 *        the page blocks among the rows take the 16px the list's cards have.
 */
const TabListScene = ({
    pageRoute,
    isInited,
    skeleton,
    keyword,
    ts,
    timestamp,
    initialMemberPage,
    onFormChangedValues,
    leftColumnExcludedFromMainIds = null,
    fillViewport = false,
    initialProfile,
    leftBreakpoint,
    isLeftColumnShown,
    isRightColumnShown,
    layoutName,
}) => {
    const isDesktop = useIsDesktop()
    const { side: blockClassName, top: blockTopClassName } = getNavigatorBlockInset(
        layoutName,
        Boolean(pageRoute?.endpoint?.request_url)
    )
    const showLeftColumnInList = !(isLeftColumnShown ?? isDesktop)
    const showSidebarInList = !(isRightColumnShown ?? isDesktop)
    const uniRef = useRef()
    const { t } = useTranslation()
    const layout = layoutForList(pageRoute?.endpoint)
    const { currentUser } = useCurrentUser()
    const hydrated = useHydrated()
    const seededPage = currentUser ? undefined : matchingGuestPage(pageRoute?.endpoint, pageRoute?.pageData?.url)
    // Lazy profile tabs can seed each independent list from the same response.
    // Filters change the endpoint params. A refresh changes the revision.
    const guestPageUpdatedAt = guestTabUpdatedAt(pageRoute, layoutName, keyword, ts)
    const memberUpdatedAt = initialMemberPage ? timestamp : memberTabUpdatedAt(pageRoute, currentUser?.id, ts)
    const memberPage = memberUpdatedAt !== undefined && currentUser && !keyword
        ? matchingMemberPage(pageRoute?.endpoint, currentUser.id, pageRoute?.pageData?.user?.id)
        : undefined
    const firstPage = memberPage ?? (!hydrated || guestPageUpdatedAt !== undefined ? seededPage : undefined)

    const qKey = useMemo(
        () => [...conductorListQueryKey({
            requestUrl: pageRoute?.endpoint?.request_url,
            tabId: pageRoute?.link,
            keyword,
            params: pageRoute?.endpoint?.params ?? null,
            ts,
            timestamp,
        }), currentUser?.id ?? null],
        [
            currentUser?.id,
            pageRoute?.endpoint?.request_url,
            pageRoute?.link,
            keyword,
            pageRoute?.endpoint?.params,
            ts,
            timestamp,
        ]
    )

    const {
        listItems,
        hasNewData,
        acceptNewData,
        hasNextPage,
        isFetching,
        isPending,
        refetch,
        isRefetching,
        handleEndReached,
        listReady,
        skipToastRef,
        hideEmptyMsg,
        emptyState,
    } = useConductorList({
        route: pageRoute,
        queryKey: qKey,
        initialPage: firstPage,
        initialPageUpdatedAt: memberPage ? memberUpdatedAt : guestPageUpdatedAt,
        enabled: !!pageRoute?.endpoint?.request_url,
        deferNewItems: true,
        refetchOnWindowFocus: true,
        listenPageReload: true,
    })

    /**
     * Rendered below the list: the "more is coming" skeletons for infinite
     * scroll, plus the deferred-new-rows snackbar. `scene` comes from
     * `useListScene`, so the skeletons match the real rows exactly.
     */
    const afterList = useCallback((scene) => (
        <>
            {pageRoute?.endpoint?.request_url
                && showsNextPageSkeleton(listItems?.length ?? 0, pageRoute?.endpoint?.params?.per_page, !!hasNextPage)
                ? getSkeletonForList(
                    scene.skeletonKey,
                    skipToastRef.current.skipToast ? 0 : skeletonSlotsForLayout(scene.layout),
                    false,
                    scene.layout,
                    scene.renderItem,
                    scene.paddings
                )
                : null}
            {seededPage?.guest_pagination && !keyword && <GuestPaging links={seededPage.guest_pagination} />}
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
        </>
    ), [
        seededPage,
        keyword,
        pageRoute?.endpoint?.request_url,
        pageRoute?.endpoint?.params?.per_page,
        listItems?.length,
        hasNextPage,
        hasNewData,
        acceptNewData,
        skipToastRef,
        t,
    ])

    // Static sections have no query. A browse section needs its matching first
    // page, otherwise its blocks still belong to the loading state.
    const guestGallery = !currentUser && !fillViewport && layoutName !== 'profile' && isStaticGallery(pageRoute)
    // Phone cards can wrap onto a second line. Measure each row rather than
    // extrapolating the first card's height all the way to the sidebar.
    const phone = useBreakpoint() < LAYOUT_BREAKPOINTS.sm
    const guestGrid = !currentUser && !fillViewport && !guestGallery && layout !== 'w-full'
    const gridMode = guestGrid && phone ? 'stacked' : ''
    // Phone hydration replaces VirtuosoGrid with Virtuoso. Seed the replacement
    // too, or the blocks below the grid take its place until it measures a row.
    const renderGuestRows = !currentUser && !fillViewport && !guestGallery
        && (!hydrated || gridMode === 'stacked') && (!!seededPage || !pageRoute?.endpoint?.request_url)
    const uniListProps = useMemo(() => ({
        listState: pageRoute?.state,
        mode: layout === 'w-full' ? 'simple' : gridMode,
        storagekey: pageRoute?.storageKeyValue,
        // Viewport-locked pages (tasks-home) own their own scroller; skip
        // Virtuoso so the single page block can fill and scroll internally.
        useWindowScroll: !fillViewport,
        // Keep the gallery in the initial document with the surrounding Studio blocks.
        no_scroll: fillViewport || guestGallery,
        flowLayout: guestGallery,
        // Virtuoso otherwise renders zero rows on the server, even with initial query data.
        ...(renderGuestRows ? { initialItemCount: guestListInitialCount(seededPage, skeletonSlotsForLayout(layout)) } : null),
    }), [pageRoute?.state, layout, pageRoute?.storageKeyValue, fillViewport, renderGuestRows, seededPage, guestGallery, gridMode])

    const sceneRoute = useMemo(() => {
        if (guestGallery) return { ...pageRoute, guestGallery }
        if (!currentUser && layoutName === 'profile') return guestProfileScene(pageRoute, initialProfile)
        return pageRoute
    }, [pageRoute, currentUser, layoutName, initialProfile, guestGallery])

    // Mirror the side panel's responsive visibility for the first paint.
    // Once the tier is known the normal Studio filtering takes over.
    const stackInfo = !hydrated && sceneRoute?.initialGuestProfile && Object.hasOwn(LAYOUT_BREAKPOINTS, leftBreakpoint)
        && canStackGuestProfileInfo(sceneRoute.leftbar?.content)
    // ListScene defaults an undefined left column to the right sidebar.
    // A guest section without a profile must explicitly decline that copy.
    const mobileLeft = showLeftColumnInList || stackInfo
    const scene = (
        <ListScene
            route={sceneRoute}
            separateGridBlocks={guestGrid}
            flatListTitle={!currentUser && !pageRoute?.pageData?.user && layoutName !== 'profile' && !pageRoute?.endpoint?.block
                ? pageRoute?.endpoint?.titleBlock
                : undefined}
            guestLeadPage={layoutName === 'profile' ? undefined : seededPage}
            skeleton={skeleton}
            skeletonCount={skeletonSlotsForLayout(layout)}
            listItems={listItems}
            includeSidebar={showSidebarInList}
            showMobileLeftColumn={currentUser ? mobileLeft : Boolean(mobileLeft)}
            leftColumnExcludedFromMainIds={leftColumnExcludedFromMainIds}
            onFormChangedValues={onFormChangedValues}
            // Same bottom spacing as the list rows below (see item-renderer).
            leftColumnClassName={`gap-y-4 mb-0.5 sm:mb-4${stackInfo ? ` ${leftBreakpoint}:hidden` : ''}`}
            blockClassName={blockClassName}
            blockTopClassName={blockTopClassName}
            isInited={isInited}
            listReady={listReady}
            refreshing={isRefetching}
            hasNextPage={hasNextPage}
            isPending={isPending}
            isFetching={isFetching}
            hideEmptyMsg={hideEmptyMsg}
            emptyState={emptyState}
            showListPreload
            listRef={uniRef}
            handleEndReached={handleEndReached}
            onRefresh={refetch}
            afterList={afterList}
            uniListProps={uniListProps}
        />
    )

    const lead = guestGallery && guestGalleryLead(pageRoute)
    if (lead) return <LeadCardProvider item={lead} priority="all">{scene}</LeadCardProvider>
    if (!fillViewport) return scene
    return <View className="h-full min-h-0">{scene}</View>
};

/**
 * The three-column frame: left nav / center list / right sidebar, as resizable
 * panels. Which columns exist is decided by the caller (it passes `null` for
 * the ones it does not want); this component only lays them out.
 *
 * Sizes come from UNA settings under `layouts` — keyed by page uri first, then
 * by the column combination (`cols-l-c-r`, `cols-c-r`, …), with per-breakpoint
 * overrides. When the config is `sizable`, the user's own drag is stored in
 * local storage and wins over the default on the next visit.
 *
 * @param {object}   props
 * @param {object}   props.pageRoute   Route the columns render from.
 * @param {string}   props.layoutName  Drives the center column's padding.
 * @param {number}   props.tabIndex    Active tab; changing it scrolls to top.
 * @param {node}     [props.leftColumn]
 * @param {node}     [props.rightColumn]
 * @param {node}     props.children    The center column (TabScene).
 * @param {boolean}  [props.fillViewport=false]  Stretch columns to the parent
 *        height so the center list can scroll internally (tasks-home).
 */
export const TabSceneColumns = ({
    pageRoute,
    layoutName,
    tabIndex,
    leftColumn,
    rightColumn,
    children,
    fillViewport = false,
}) => {
    const pageData = pageRoute?.pageData

    const currentBreakpointName = useBreakpointName()

    const isRightColumn = !!rightColumn
    const isLeftColumn = !!leftColumn

    const groupRef = useRef(null)

    const layoutCols = getConductorLayoutCols(isLeftColumn, isRightColumn)

    // A page can override the column sizes for itself; otherwise fall back to
    // the generic config for this column combination.
    const cellsCustomConfig = useMemo(
        () => getConductorColumnsConfig(pageRoute?.pageData?.uri, layoutCols),
        [pageRoute?.pageData?.uri, layoutCols]
    )


    /** Identity of this arrangement: remounts the group when the shape changes. */
    const panelLayoutKey = `${layoutCols}-${pageData?.menu?.object || pageData?.uri || 'default'}`

    // Each cell config splits into: `breakpoint` (below it the column is hidden),
    // `responsive` (per-breakpoint overrides) and the base panel props.
    const { cells = {} } = cellsCustomConfig || {}

    // LEFT
    const {
        breakpoint: leftBreakpoint,
        responsive: leftResponsive,
        ...leftBase
    } = cells.left ?? {}
    const leftPanelProps = resolvePanelProps(
        leftBase,
        leftResponsive,
        currentBreakpointName
    )

    // CENTER
    const {
        breakpoint: centerBreakpoint,
        responsive: centerResponsive,
        ...centerBase
    } = cells.center ?? {}
    const centerPanelProps = resolvePanelProps(
        centerBase,
        centerResponsive,
        currentBreakpointName
    )

    // RIGHT
    const {
        breakpoint: rightBreakpoint,
        responsive: rightResponsive,
        ...rightBase
    } = cells.right ?? {}
    const rightPanelProps = resolvePanelProps(
        rightBase,
        rightResponsive,
        currentBreakpointName
    )

    /** Storage id for the user's dragged sizes; undefined when not resizable. */
    const asId = cellsCustomConfig.sizable
        ? `cells-${panelLayoutKey}`
        : undefined

    /** Configured sizes, in panel order; null when the config sets none. */
    const defaultLayouts = useMemo(() => {
        const layouts = []
        if (isLeftColumn && leftPanelProps.defaultSize) {
            layouts.push(leftPanelProps.defaultSize)
        }
        if (centerPanelProps.defaultSize) {
            layouts.push(centerPanelProps.defaultSize)
        }
        if (isRightColumn && rightPanelProps.defaultSize) {
            layouts.push(rightPanelProps.defaultSize)
        }
        return layouts.length > 0 ? layouts : null
    }, [
        isLeftColumn,
        isRightColumn,
        leftPanelProps.defaultSize,
        centerPanelProps.defaultSize,
        rightPanelProps.defaultSize,
    ])

    /**
     * User dragged a handle: remember the sizes (per breakpoint) unless they
     * are just the defaults, and let width-aware children re-measure.
     */
    const panelSizes = usePref('panelSizes')
    const panelSizesKey = asId + '-' + currentBreakpointName
    const onLayout = useCallback((sizes) => {
        if (
            asId && defaultLayouts &&
            // When constraints change, the panels may report a clamped size to
            // the previous breakpoint's callback before the new layout applies.
            currentBreakpointName === getBreakpoint(useMeasureStore.getState().currentBreakpoint) &&
            JSON.stringify(sizes) !== JSON.stringify(defaultLayouts)
        ) {
            // Read the latest map from the store (not the render closure) to avoid clobbering other keys.
            setPref('panelSizes', { ...usePrefsStore.getState().persisted.panelSizes, [panelSizesKey]: sizes })
        }
        setTimeout(() => window.dispatchEvent(new Event('resize_panel')), 100)
    }, [asId, panelSizesKey, defaultLayouts, currentBreakpointName])

    // Apply the current breakpoint's sizes before the server layout gives
    // way to the resizable panels, including when saved sizes arrive later.
    const storedSizes = panelSizes[panelSizesKey]
    useLayoutEffect(() => {
        if (typeof window === 'undefined') return
        // Sizes fit only the same panels: a page whose cell came back empty (or a size saved for
        // another set of panels) would throw "Invalid N panel layout", so the panels keep their own sizes.
        const panelCount = 1 + (isLeftColumn ? 1 : 0) + (isRightColumn ? 1 : 0)
        const fits = (sizes) => Array.isArray(sizes) && sizes.length === panelCount &&
            Math.abs(sizes.reduce((sum, size) => sum + Number(size), 0) - 100) < 1
        if (fits(storedSizes)) groupRef.current?.setLayout(storedSizes)
        else if (fits(defaultLayouts)) groupRef.current?.setLayout(defaultLayouts)
    }, [storedSizes, defaultLayouts, pageRoute, isLeftColumn, isRightColumn])

    // Scroll the new tab into view. Runs twice — synchronously and on the next
    // frame — because the list height is not final until it has painted.
    // `tabIndex` changes on click; `pageRoute.index` when the new tab mounts.
    useLayoutEffect(() => {
        if (typeof window === 'undefined') return
        scrollTabToStart()
        const frame = requestAnimationFrame(() => scrollTabToStart())
        const releaseHold = setTimeout(() => {
            coverTabScroll.hold = false
        }, 80)
        return () => {
            cancelAnimationFrame(frame)
            clearTimeout(releaseHold)
        }
    }, [tabIndex, pageRoute?.index, pageRoute?.inited])

    return (
        <PanelGroup
            ref={groupRef}
            key={`${panelLayoutKey}-pnl2-${cellsCustomConfig.sizable ? 'sizable' : 'static'
                }`}

            direction="horizontal"
            className={fillViewport ? 'h-full min-h-0' : 'h-full flex-auto'}
            // Default panel-group overflow:hidden creates a scrollport and breaks
            // window-scroll sticky. clip still contains resize overflow without that.
            // Viewport-locked pages need a real hidden overflow so the list, not
            // the document, is the scroller.
            style={{ overflow: fillViewport ? 'hidden' : 'clip' }}
            onLayout={onLayout}
        >
            {isLeftColumn && (
                <>
                    <Panel
                        className={`hidden ${leftBreakpoint}:block`}
                        sizes={{ base: leftBase, responsive: leftResponsive }}
                        {...leftPanelProps}
                    >
                        {leftColumn}
                    </Panel>
                    <PanelHandler
                        gap={`hidden ${leftBreakpoint}:block`}
                        sizable={cellsCustomConfig.sizable}
                        panelLine={cellsCustomConfig['panel-line']}
                    />
                </>
            )}
            <Panel
                sizes={{ base: centerBase, responsive: centerResponsive }}
                {...centerPanelProps}
                className={fillViewport ? 'h-full min-h-0' : undefined}
            >
                <View
                    className={`${isRightColumn ? 'flex-auto' : 'w-full mx-auto'
                        } ${layoutName !== 'navigator' || !pageRoute?.endpoint?.request_url
                            // The page's 16px sides and the 16px above the first block, as on UNA's site
                            // (.bx-page-wrapper px-4, .bx-content-main my-4). No bottom padding: the last block's own
                            // 16px (item-renderer) is the space above the footer. No gap above the first block on
                            // phones: it meets the cover or tab row, as on native. A section's list (navigator with a
                            // list) has none: its cards and blocks inset themselves 16px (paddingForList, TabScene).
                            ? 'sm:px-4 sm:pt-4'
                            : ''
                        }${fillViewport ? ' h-full min-h-0 overflow-hidden' : ''}`}
                >
                    {children}
                </View>
            </Panel>
            {isRightColumn && (
                <>
                    <PanelHandler
                        gap={`hidden ${rightBreakpoint}:block`}
                        sizable={cellsCustomConfig.sizable}
                        panelLine={cellsCustomConfig['panel-line']}
                    />
                    <Panel
                        className={`hidden ${rightBreakpoint}:block `}
                        sizes={{ base: rightBase, responsive: rightResponsive }}
                        {...rightPanelProps}
                    >
                        {rightColumn}
                    </Panel>
                </>
            )}
        </PanelGroup>
    )
}



/*
 * ============================================================================
 * "Add" buttons — the create / search actions next to the tab bar or in the
 * left column, e.g. "+ Post", "Search" on a module's browse page.
 * ============================================================================
 */

/**
 * Action buttons for a module menu.
 *
 * Configured list first (`menuSettings.add`, minus the ones flagged by
 * `filter` — 'hideInTopBar' / 'hideInSideBar'). When nothing is configured,
 * fall back to the module's own `add_url` ("Add") and a section search.
 * UNA sends `add_allowed: false` when the viewer may not create that item
 * type (the section's Search stays) and `add_title` ("Add organization"), the
 * button's name, tooltip and (with `labelled`) label, and `add_icon`, the
 * module's own add icon (its create item in its "My" menu, a Lucide name); the
 * site draws the same button from the same data.
 *
 * @param {object} menu        UNA menu JSON.
 * @param {string} filter      Flag name that hides an item at this placement.
 * @param {object} currentUser Guests never get an "Add".
 */
function getAddMenuItems(menu, filter, currentUser) {
    const menuSettings = getMenuSettings(menu.object, menu.config)
    let items = menuSettings?.add?.filter((item) => item[filter] !== true)
    items = menuItemsFilter(items, currentUser)

    if (!items) {
        items = []
        if (menu.add_url && currentUser && menu.add_allowed !== false) {
            items.push({
                icon: menu.add_icon || 'Plus',
                name: 'Add',
                // The item type's add label: its name and tooltip, and its label where AddMenu is `labelled`.
                tooltip: menu.add_title || 'Add',
                link: menu.add_url,
            })
        }
        // The page's Search (UNA's `search`: the section's module, or a context): the search window with that scope.
        // An older UNA sends none: its section's Search came with its add page.
        const search = menu.search !== undefined ? menu.search : (menu.name && menu.add_url ? { section: menu.name } : null)
        if (search) {
            items.push({
                icon: 'Search',
                name: 'Search',
                link: '',
                tooltip: search.title || 'Search',
                section: search.section || 'scope',
                scope: search,
            })
        }
    }
    return items
}

/**
 * Renders `getAddMenuItems` as buttons. Three kinds:
 * - `section` set → an inline Search trigger
 * - "Add" → opens the create form in a modal (one FormModal for all buttons);
 *   `actionStyle` draws it (and other actions) apart from Search: glass prominent
 *   (the accent) beside the glass tabs, as UNA's site draws its add button;
 *   `labelled` draws it as a pill with its label (desktop), else round and icon-only
 * - anything else with a link → plain navigation
 */
const AddMenu = ({ menu, filter, only, style = 'glass', actionStyle = style, controlSize = 'small', labelled = false }) => {
    // false = closed, 'loading' while the form JSON is fetched, then the form.
    const [pageData, setPageData] = useState(false)
    const { currentUser } = useCurrentUser()
    const { t } = useTranslation()
    // `only`: 'search' keeps the Search trigger, 'actions' everything else (a section's two-line header splits them).
    const addButtonsSet = getAddMenuItems(menu, filter, currentUser).filter((button) => (
        !only || (only === 'search') === !!button.section
    // Search before Add, as on the site
    )).sort((a, b) => (b.section ? 1 : 0) - (a.section ? 1 : 0))
    if (only && !addButtonsSet.length) return null

    return (
        <Row className="gap-x-2">
            {addButtonsSet.map((button) => {
                let btn
                if (button.section) {
                    btn = (
                        <Search
                            scope={button.scope}
                            labelled={labelled}
                            params={{
                                trigger: {
                                    style,
                                    controlSize,
                                },
                            }}
                        />
                    )
                } else {
                    btn = (
                        <NeoButton
                            label={t(button.title || (labelled ? button.tooltip : undefined))}
                            tooltip={button.tooltip ? t(button.tooltip) : undefined}
                            accessibilityLabel={button.tooltip ? t(button.tooltip) : undefined}
                            image={button.icon}
                            style={actionStyle}
                            controlSize={controlSize}
                            // `labelled`: a pill with the icon and the label; otherwise round, icon-only.
                            borderShape={labelled ? 'capsule' : 'circle'}
                            onPress={() => {
                                setPageData('loading')
                                handleFormModal(button, null, setPageData)
                            }}
                        />
                    )
                    if (button.link && button.name != 'Add') {
                        btn = <Link href={button.link}>{btn}</Link>
                    }
                }

                return (
                    <View key={`add-${button.icon}-${button.name}`}>
                        {btn}
                    </View>
                )
            })}
            <FormModal
                pageData={pageData}
                setPageData={setPageData}
            />
        </Row>
    )
}

/*
 * ============================================================================
 * Top tab bar. Two render modes, picked by `conductorTheme.menu_is_dynamic`:
 *   static  → TabList (shared-ui) — all pills inline, horizontally scrollable
 *   dynamic → DynamicMenu — pills that fit stay inline, the rest collapse into
 *             a "▾" overflow dropdown as the viewport narrows
 *
 * DynamicMenu renders its items through the three `*Ex` components below and
 * does not pass props through, hence TabMenuContext.
 * ============================================================================
 */

/** `{ selectedIndex, onSelect }` for the DynamicMenu item components. */
const TabMenuContext = createContext(null)

/** Inline pill inside DynamicMenu. */
function TabMenuItem({ item, visibleItemsCount }) {
    const { selectedIndex, onSelect } = useContext(TabMenuContext)
    return (
        <TabItem
            item={item}
            selectedIndex={selectedIndex < visibleItemsCount ? selectedIndex : -1}
            onPress={onSelect}
        />
    )
}

/** Row inside the "▾" overflow dropdown; closes the dropdown on select. */
const TabMenuItemEx = memo(function TabMenuItemEx({ item }) {
    const { onSelect } = useContext(TabMenuContext)
    const href = useGuestTabHref(item)
    const { t } = useTranslation()
    const { title, icon, menu_settings } = item
    const itemClassName = menu_settings?.class ? ` ${menu_settings.class}` : ''
    const translatedTitle = (
        <Text className="text-muted-foreground web:hover:text-secondary-foreground leading-6 font-medium text-base">
            {t(title)}
        </Text>
    )
    const addonContent = <Addon item={item} />

    const handlePress = () => {
        emitter.emit(EVENTS.dynamicMenu, { action: 'hide' })
        onSelect(item)
    }

    if (icon === '*') {
        return (
            <Pressable
                className={itemClassName}
                href={href}
                accessibilityRole="link"
                accessibilityLabel={decodeTextNode(title)}
                onPress={handlePress}
            >
                <Row className="justify-between items-center min-w-200">
                    {translatedTitle}
                    {addonContent}
                </Row>
            </Pressable>
        )
    }

    return (
        <Pressable
            className={itemClassName}
            href={href}
            onPress={handlePress}
        >
            <Row className="web:hover:cursor-pointer justify-between flex flex-row h-10 px-3 text-base rounded-xl web:hover:bg-muted items-center ">
                {translatedTitle}
                {addonContent}
            </Row>
        </Pressable>
    )
})

/** The "▾" trigger; shown pressed when the selected tab is hidden in overflow. */
const TabMenuButtonEx = memo(function TabMenuButtonEx({ visibleItemsCount }) {
    const { selectedIndex } = useContext(TabMenuContext)
    return (
        <View className="pr-3 web:z-auto">
            <SelectionItem section dropdown icon="ChevronDown" selected={visibleItemsCount <= selectedIndex} />
        </View>
    )
})

/**
 * The tab pills. This is the one place on web where a tab click turns into a
 * URL: `onSelect` does the `pushState`, the shell only learns about it through
 * `setIndex` / `onChangeRoute`.
 */
const TabMenu = function TabMenu({
    menu,
    routes,
    index,
    setIndex,
    onChangeRoute,
}) {
    const { t } = useTranslation()
    const isDesktop = useIsDesktop()
    const isDynamicMenu = !!conductorTheme.menu_is_dynamic
        && (isDesktop || !conductorTheme.menu_dynamic_desktop_only)
    const name = 'cnd-main-menu'
    const useCompactNav = hasConductorSubitems(routes)
    const filteredItems = routes.filter((aItem) => aItem.hideInTop != true)
    const menuClasses = conductorTheme.menu_cnt
    // The operator's edit mode marks the section's menu for its overlay (its tabs mark themselves, TabItem).
    const menuMarks = useInplacePage() ? inplaceMenuMarks(menu) : {}
    // A hidden tab may be selected (deep link); the flat bar then shows none pressed.
    const selectedIndex = !useCompactNav && index >= filteredItems.length ? 0 : index

    /** Switch tab + update the address bar without a navigation. */
    const onSelect = useCallback((item) => {
        setIndex(item.index)
        const rawHref = item.canNavigate === false ? '' : item.link || item.key
        const href = conductorHref(rawHref)
        if (typeof window !== 'undefined') {
            window.history.pushState({}, '', href || `/${item.key}`)
        }
        onChangeRoute?.(item)
    }, [setIndex, onChangeRoute])

    const scrollerRef = useRef(null)
    const menuContext = useMemo(
        () => ({ selectedIndex, onSelect }),
        [selectedIndex, onSelect]
    )

    // Keep the active pill visible on narrow viewports (e.g. deep-linking to /friends, /followers).
    useEffect(() => {
        const scroller = scrollerRef.current
        if (!scroller || typeof scroller.querySelector !== 'function') return
        const activeEl = scroller.querySelector('[aria-current="page"], [aria-pressed="true"], [aria-selected="true"]')
        if (activeEl && typeof activeEl.scrollIntoView === 'function') {
            activeEl.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'nearest' })
        }
    }, [selectedIndex, routes])

    return (
        <TabMenuContext.Provider value={menuContext}>
            <SelectionGroup>
                {!isDynamicMenu ? (
                    <View ref={scrollerRef} className="w-full min-w-0 overflow-x-auto web:scrollbar-none">
                        <View className={menuClasses} {...menuMarks}>
                            <TabList
                                routes={routes}
                                index={selectedIndex}
                                onSelect={onSelect}
                                itemWrapperClassName=""
                            />
                        </View>
                    </View>
                ) : (
                    <DynamicMenu
                        name={name}
                        offsetWidth={80}
                        ButtonEx={TabMenuButtonEx}
                        MenuItemEx={TabMenuItemEx}
                        MenuItem={TabMenuItem}
                        containerClasses="w-full justify-between "
                        items={filteredItems}
                        isButtonOutside={false}
                        menuClasses={`${menuClasses} web:z-auto`}
                        itemWrapperClassName="web:z-auto"
                        menuExClasses="mr-auto ml-4 items-end"
                        triggerAccessibilityLabel={t('More options')}
                        triggerClassName={appSetting('theme', 'selection').target}
                    />
                )}
            </SelectionGroup>
        </TabMenuContext.Provider>
    )
}

/*
 * ============================================================================
 * Left column (navigator layout): the section tree.
 * ============================================================================
 */

/**
 * Collapsible tree of routes for menus that have sub-items.
 *
 * A parent without its own link toggles open/closed; one with a link navigates.
 * Ancestors of the selected tab are always expanded, so a deep link opens the
 * tree to the right place — the user can still collapse the rest.
 *
 * @param {object}   props
 * @param {array}    props.routes   Flat route list (tree is in `childIndices`).
 * @param {number}   props.index    Selected route index.
 * @param {Function} props.onSelect Called with the route; caller does the URL.
 */
export function SidebarNav({ routes, index, onSelect }) {
    const MenuItemSidebarWithWrapper = registeredComponent('menu-item', 'sidebar_with_wrapper')
    const highlightRef = useMenuHighlight()
    const isInplace = !!useInplacePage()
    // Which parents are open, keyed by route index.
    const [expandedMap, setExpandedMap] = useState(() => (
        buildConductorSidebarExpandedMap(routes, index)
    ))

    // Selection moved: make sure its ancestors are open (never closes anything).
    useEffect(() => {
        setExpandedMap((prev) => mergeConductorSidebarExpandedMap(prev, routes, index))
    }, [index, routes])

    const toggleExpanded = (itemIndex) => {
        setExpandedMap((prev) => ({ ...prev, [itemIndex]: !prev[itemIndex] }))
    }

    const renderRoute = (route) => {
        const children = getConductorRouteChildren(route, routes)
        const hasChildren = children.length > 0
        const isExpanded = Boolean(expandedMap[route.index])
        const canNavigate = Boolean(route.canNavigate)
        const isActive = route.index === index
        const href = conductorHref(route.link || route.key)
        const icon = route.image || route.icon || ''

        return (
            <View key={`lmenu-${route.index}`} className="w-full gap-1" {...(isInplace && !route.depth ? inplaceItemMarks(route.item) : {})}>
                {/* Indent on a wrapper: on the button it loses to the inline contentInsets padding. */}
                <View className={getConductorDepthClassName(route.depth)}>
                <MenuItemSidebarWithWrapper
                    link={canNavigate ? href : undefined}
                    title={route.title}
                    icon={icon}
                    iconEnd={
                        !canNavigate && hasChildren
                            ? (isExpanded ? 'ChevronDown' : 'ChevronRight')
                            : undefined
                    }
                    isActive={isActive}
                    onPress={
                        !canNavigate && hasChildren
                            ? () => toggleExpanded(route.index)
                            : (event) => {
                                event?.preventDefault?.()
                                onSelect(route)
                            }
                    }
                />
                </View>
                {hasChildren && isExpanded ? (
                    <View className="gap-1">
                        {children.map((child) => renderRoute(child))}
                    </View>
                ) : null}
            </View>
        )
    }

    const roots = getConductorSidebarRootRoutes(routes)

    if (!roots.length) return null

    return (
        <View ref={highlightRef} className={`${MENU_HIGHLIGHT_CLASS} w-full gap-1`}>
            {roots.map((route) => renderRoute(route))}
        </View>
    )
}

/**
 * One flat sidebar link (menus without sub-items).
 *
 * `icon: '*'` is UNA's marker for an external / full-page link: it renders as
 * a real anchor and is *not* intercepted, so the page actually navigates.
 * Everything else switches the tab in place and only pushes the URL.
 */
function NavigatorMenuLink({ item, index, setIndex, danger = false }) {
    const MenuItemSidebar = registeredComponent('menu-item', 'sidebar')
    const marks = useInplacePage() ? inplaceItemMarks(item.item) : {}
    const isActive = item.index === index
    const isStar = item?.icon == '*'
    const href = isStar ? item.link : conductorHref(item.key || item.link)
    const btn = (
        <MenuItemSidebar
            addon={getAddon(item.addon)}
            title={item.title}
            icon={item.icon || ''}
            isActive={isActive}
            danger={danger}
        />
    )

    const link = (
        <NeoButtonLink
            href={href || item.key}
            alt={item.title}
            style="borderless"
            controlSize="regular"
            width="fill"
            align="start"
            contentInsets={item.icon && !isStar ? { left: 8, right: 12 } : { x: 12 }}
            selected={isActive}
            selectedState="pressedToggle"
            className={
                isStar
                    ? `group ${isActive ? 'neo-menu-current' : ''} ${danger ? 'neo-menu-destructive' : ''}`.trim()
                    : `group ${isActive ? 'neo-menu-current' : ''} ${danger ? 'neo-menu-destructive' : ''} ${item.ident ? conductorTheme.menu_categ_indent : ''}`.trim()
            }
            onPress={
                isStar
                    ? undefined
                    : (event) => {
                        setIndex(item.index)
                        if (href) window.history.pushState({}, '', href)
                        event.preventDefault()
                    }
            }
        >
            {btn}
        </NeoButtonLink>
    )
    // The operator's edit mode marks the link for its overlay.
    return marks['data-inplace-item'] ? <View className="w-full" {...marks}>{link}</View> : link
}

/** The flat sidebar links: in sections where the menu has them (Settings, `lib/menu-sections.ts`), else one list. */
function SidebarNavLinks({ routes, index, setIndex }) {
    const shown = routes.filter((aItem) => aItem.hideInTop != true)
    if (hasMenuSections(shown.map((route) => route.item))) {
        return <SidebarNavSections routes={shown} index={index} setIndex={setIndex} />
    }
    return shown.map((item) => (
        <NavigatorMenuLink
            key={`lmenu-${item.index}`}
            item={item}
            index={index}
            setIndex={setIndex}
        />
    ))
}

/**
 * The flat sidebar links of a menu in sections (Settings), as the phone list shows them (`lib/menu-sections.ts`,
 * `settings-menu.tsx`): under the titles UNA gives its items without a link ("Account", the current profile's name),
 * the items outside them, and the dangerous ones in the destructive colour.
 */
function SidebarNavSections({ routes, index, setIndex }) {
    const { t } = useTranslation()
    const { currentUser } = useCurrentUser()
    // An older UNA's groups have no titles of their own.
    const sections = buildMenuSections(routes, (route) => route.item, { account: t('Account'), profile: currentUser?.display_name || '' })

    return (
        <View className="w-full gap-3">
            {sections.map((section) => (
                <View key={section.key} className="w-full gap-0.5">
                    {section.title ? (
                        <Text className="px-2 pt-1 pb-0.5 text-sm font-semibold text-muted-foreground" numberOfLines={1}>
                            {section.title}
                        </Text>
                    ) : null}
                    {section.entries.map((item) => (
                        <NavigatorMenuLink
                            key={`lmenu-${item.index}`}
                            item={item}
                            index={index}
                            setIndex={setIndex}
                            danger={section.danger}
                        />
                    ))}
                </View>
            ))}
        </View>
    )
}

/**
 * The left column draws its blocks alone, without the section's panel (title, Add, the section nav): a section on tabs,
 * whose title and actions are in the bar above. A profile, and a section whose menu asks for a sidebar, keep the panel.
 */
export const isPlainLeftColumn = (layoutName, menu) =>
    layoutName != 'profile' && !(layoutName == 'navigator' && getMenuSectionNav(menu) === 'sidebar')

/**
 * Sticky left column. From top: section title + "Add" buttons (navigator
 * only), the section nav (navigator only, tree or flat), then whatever the
 * caller passes as `children` — normally the page's own left-column blocks.
 *
 * The title, the Add buttons and the panel around them belong to the section nav and to
 * left-column menus. A column with neither (a Search tab's form) holds only its blocks, each a
 * standard block, as on the site; the page's title row above already carries the section title
 * and its Add button.
 *
 * Profile layout uses it purely as a padded container for the blocks.
 *
 * @param {object}   props
 * @param {object}   props.menu       UNA menu JSON (title, icon, add buttons).
 * @param {array}    props.routes
 * @param {number}   props.index
 * @param {Function} props.setIndex
 * @param {node}     props.children   Left-column blocks.
 * @param {string}   props.layoutName
 * @param {object}   props.stickyColumnStyle  From `stickySidebarStyle`.
 * @param {boolean}  [props.showTitle=true] The page's title is on (Studio → Pages → page → Title): the section's name.
 */
export const LeftColumnContainer = ({
    menu,
    routes,
    index,
    setIndex,
    children,
    layoutName,
    stickyColumnStyle,
    showTitle = true,
}) => {
    const { t } = useTranslation()
    const { currentUser } = useCurrentUser()
    const menuSettings = getMenuSettings(menu.object, menu.config, menu)
    // The operator's edit mode marks the section's menu for its overlay, as UNA's site.
    const menuMarks = useInplacePage() ? inplaceMenuMarks(menu) : {}
    const addMenuItems = getAddMenuItems(menu, 'hideInSideBar', currentUser)
    const addButtons = <AddMenu menu={menu} filter="hideInSideBar" style="bordered" />
    // A section whose menu asks for a sidebar keeps its panel (title and Add) even with one page: its tab row is
    // hidden from lg, so the panel is where those are.
    const isSectionSidebar = layoutName == 'navigator' && getMenuSectionNav(menu) === 'sidebar'
    const hasSectionNav = isSectionSidebar && routes.length > 1
    // On tabs the section's title, Add and Search are in the bar above (TopSidebar), so the column is its blocks only,
    // menu blocks too: each in its own card, as the right column's.
    const isPlain = isPlainLeftColumn(layoutName, menu)
    // Profile has its name in the cover already — no title row here. A page whose title is off (Studio → Pages → page →
    // Title) keeps the Add buttons here, without the name.
    const title = layoutName == 'profile' || !showTitle ? '' : t(menuSettings?.name)
    const sectionIcon = useSectionIcon(menu, undefined, routes)
    const icon = layoutName == 'profile' || !showTitle ? '' : sectionIcon
    // The column takes back the center column's 16px inset (-me-4), so the blocks on both sides are 16px apart, as on
    // UNA's site (.bx-layout-row gap-4); its own padding keeps room inside the scroller for the blocks' outline shadows
    // (the bottom too: the profile's left-column blocks have no margin of their own).
    const padClass =
        layoutName == 'profile'
            ? 'mt-0.5 sm:mt-0 sm:-me-4 sm:p-4'
            : `sm:-me-4 ${appSetting('conductor', 'sidebar_container')}`

    /** Tree nav select: switch tab + push URL (same policy as TabMenu). */
    const onSelectSidebar = useCallback((item) => {
        setIndex(item.index)
        const href = conductorHref(item.link || item.key)
        if (href) window.history.pushState({}, '', href)
    }, [setIndex])

    if (isPlain) {
        // Blocks only, placed as the right column's (RightColumnContainer), mirrored.
        return (
            <View className="h-full">
                <View
                    className={`web:sticky web:overflow-y-auto mt-0.5 sm:mt-0 sm:-me-4 sm:p-4 ${appSetting('conductor', 'sidebar_container')}`}
                    style={stickyColumnStyle}
                >
                    {children}
                </View>
            </View>
        )
    }

    return (
        <View className="h-full">
            <View
                className={`web:sticky web:overflow-y-auto ${padClass}`}
                style={stickyColumnStyle}
            >
                <View className={layoutName == 'profile' ? '' : appSetting('conductor', 'sidebar_inner_container')}>
                    {((!!title || addMenuItems.length > 0) && layoutName != 'profile') && (
                        <SidebarTitle title={title} icon={icon} actions={addButtons} />
                    )}
                    {/* A section whose title is off keeps its heading here, for screen readers only. */}
                    {isSectionSidebar && !showTitle && !!menuSettings?.name && (
                        <Text {...headingProps(1)} className="sr-only">{t(menuSettings.name)}</Text>
                    )}
                    <View className="flex-1 gap-4">
                        {hasSectionNav && (
                            <View className={appSetting('conductor', 'sidebar_nav')} {...menuMarks}>
                                {hasConductorSubitems(routes) ? (
                                    <SidebarNav
                                        routes={routes}
                                        index={index}
                                        onSelect={onSelectSidebar}
                                    />
                                ) : (
                                    <SidebarNavLinks routes={routes} index={index} setIndex={setIndex} />
                                )}
                            </View>
                        )}

                        {children}

                    </View>
                </View>
            </View>
        </View>
    )
}

/**
 * Sticky right column: the tab's sidebar blocks (`route.sidebar.content`,
 * rendered as sidebar items) plus an optional `browse_sidebar` block —
 * a secondary browse list, e.g. "People you may know".
 */
export const RightColumnContainer = ({ route, stickyColumnStyle }) => {
    const items = route?.sidebar?.content ?? []
    const unitType = route?.blocks?.browse_sidebar?.unitType || 'default'

    return (
        <View className="h-full">
            <View
                // Over the center column's 16px inset (-ms-4), as the left column: blocks 16px apart across the columns.
                className={`web:sticky web:overflow-y-auto mt-0.5 sm:mt-0 sm:-ms-4 sm:px-4 sm:pt-4 ${appSetting('conductor', 'sidebar_container')}`}
                style={stickyColumnStyle}
            >
                {items.map((item) => (
                    <ItemRenderer
                        key={`${route?.index}-${item.id}`}
                        unitType={unitType}
                        route={route}
                        sidebar={true}
                        item={item}
                        unit={route?.sidebar?.endpoint?.unit}
                        module={route?.sidebar?.endpoint?.module || ''}
                    />
                ))}
                <View>
                    {!!route?.pageData && (
                        <BlockByName
                            data={route.pageData}
                            name={route.blocks?.browse_sidebar}
                            sidebar={true}
                            perLine={1}
                            maxItems={1}
                        />
                    )}
                </View>
            </View>
        </View>
    )
}

/*
 * ============================================================================
 * Top chrome: cover + tab bar.
 * ============================================================================
 */

/**
 * The sticky top of a conductor page.
 *
 * With profile cover data it is a `CoverMorph` — full cover that collapses
 * into a compact bar on scroll, with the tab bar inside. Without, it is a
 * plain sticky bar with the same tab bar.
 *
 * @param {object}   props
 * @param {object}   props.pageData         UNA page JSON (`cover_block`, `context`, `uri`).
 * @param {object}   props.headerSettings   Per-tab header config (`cover` mode).
 * @param {boolean}  props.isCover          Page has a cover and mode is not 'none'.
 * @param {boolean}  props.isHideCover      Own profile on desktop → collapse cover.
 * @param {boolean}  props.isCoverDisabled  Page asked for no cover image.
 * @param {boolean}  [props.showTitle=true] The page's title is on on desktop (Studio → Pages → page → Title).
 * @param {string}   props.contentWidth     Tailwind max-width class.
 * @param {object}   props.menu
 * @param {array}    props.routes
 * @param {string}   props.layoutName
 * @param {number}   props.index
 * @param {Function} props.setIndex
 * @param {Function} [props.onChangeRoute]
 * @param {array}    [props.leftColumnMenus] Left-column blocks shown as dropdowns.
 * @param {boolean}  [props.showLeftColumnMenus] Show them: the left panel is off screen.
 * @param {boolean}  [props.showFilters]     Render the "Filters" button (in the tab row).
 * @param {Function} [props.onShowFilters]
 */
export const HeaderContainer = ({
    pageData,
    headerSettings,
    isCover,
    isHideCover,
    isCoverDisabled,
    showTitle = true,
    contentWidth,
    menu,
    routes,
    layoutName,
    index,
    setIndex,
    onChangeRoute,
    leftColumnMenus = [],
    showLeftColumnMenus,
    showFilters = false,
    onShowFilters,
}) => {
    const isDesktop = useIsDesktop()
    const pageHeaderHeight = useHeaderHeight()
    const uri = pageData?.uri
    // Mobile profile hides the page header (`header: false`); pin morph chrome
    // at the viewport top, not at the leftover DEFAULT_HEADER_HEIGHT seed.
    const stickyTop =
        !isDesktop && layoutName === 'profile' ? 0 : (pageHeaderHeight || 0)
    // Remounts the morph when the cover image or avatar changes; a plain data
    // refresh with the same images keeps the collapse state.
    const coverKey = `${pageData?.ts ?? ''}:${pageData?.cover_block?.cover?.src ?? ''}:${pageData?.cover_block?.profile?.url_avatar ?? ''}`

    const hasCoverData = !!pageData?.cover_block?.profile
    const useMorph = hasCoverData && (!isHideCover || !isDesktop)

    // Report collapse state for the tab-switch scroll (see coverTabScroll).
    const onMorphProgress = useCallback((progress) => {
        coverTabScroll.collapsed = progress >= 0.999
    }, [])

    // Leaving the page must not leak a "collapsed" flag into the next one.
    useEffect(() => {
        return () => {
            coverTabScroll.hold = false
            coverTabScroll.collapsed = false
        }
    }, [])

    const tabBarContent = (
        <TabBar
            menu={menu}
            routes={routes}
            layoutName={layoutName}
            index={index}
            setIndex={setIndex}
            onChangeRoute={onChangeRoute}
            pageData={pageData}
            leftColumnMenus={leftColumnMenus}
            showLeftColumnMenus={showLeftColumnMenus}
            showFilters={showFilters}
            onShowFilters={onShowFilters}
            contentWidth={contentWidth}
            showTitle={showTitle}
        />
    )

    if (useMorph) {
        return (
            <CoverMorph
                key={`cover-morph-${coverKey}`}
                pageKey={coverKey}
                data={pageData.cover_block}
                mode={headerSettings.cover}
                uri={uri}
                context={pageData.context}
                stickyTop={stickyTop}
                showImage={!isCoverDisabled && isCover && !isHideCover}
                onProgress={onMorphProgress}
            >
                {tabBarContent}
            </CoverMorph>
        )
    }

    // A section that keeps its tabs on large screens pins its tab bar under the page header while the content
    // scrolls, as a profile cover pins its tab row (cover-morph-body). Below lg the page header carries the tabs.
    // The offset goes through a variable read only from lg: views are `position: relative`, so a plain `top` would
    // push the bar down by the header height below lg, where it rides in the page header.
    const isStickyTabBar = layoutName === 'navigator' && getMenuSectionNav(menu) === 'tabs'
    return (
        <View
            className={`z-40${isStickyTabBar ? ' header-fixed lg:sticky lg:top-[var(--conductor-tab-top)]' : ''}`}
            style={isStickyTabBar ? { '--conductor-tab-top': `${stickyTop}px` } : undefined}
        >
            <View className="w-full">
                {tabBarContent}
            </View>
        </View>
    )
}

/**
 * The bar frame around the tabs: optional section title on the left, `children`
 * (the tabs) in the middle, "Add" buttons on the right.
 *
 * On non-profile pages it hides itself from `hide_top_menu_from` (lg) up —
 * at that width the left column takes over both the nav and the title.
 * Wired from HeaderContainer in this file; page header lives in index.web.js.
 */
export function TopSidebar({
    styles,
    addButtons,
    tabletAddButtons = addButtons,
    actionButtons,
    toolButtons,
    children,
    title,
    srTitle = '',
    icon,
    layoutName,
    omitDefaultBackground = false,
    contentWidth,
    sectionSidebar = true,
}) {
    // From `hide_top_menu_from` (lg) the left column carries the section nav, so the row hides: not on a profile (no
    // nav column) nor on a section whose menu keeps its tabs on large screens (`sectionSidebar` false).
    const isProfile = layoutName === 'profile'
    const isHideOnDesktop = !isProfile && sectionSidebar
    // A section that keeps its tabs on large screens is laid out as a compact profile cover (cover-morph-body): on the
    // page header's chrome (translucent card over a blur, its shadow edge; `conductor.cover_bar`), a first line with the section's icon and name (the avatar and
    // name) and its actions (Add...), and a second line with the tabs and the section's tools (filters, Search).
    const isSectionTabBar = !isProfile && !sectionSidebar
    const widthClass = contentWidth || appSetting('layout', 'page_content_width_default')
    const showAddButtons = !isProfile
    const showTitle = !!title && conductorTheme.show_title !== false && !isProfile
    const desktopFlex = `hidden ${conductorTheme.hide_top_menu_from}:flex`
    // Tablets (sm to lg): the section's actions and tools at the end of the tab row (the page header shows its icon and
    // name, as on phones), drawn as the tabs (`tabletAddButtons`: Add round and icon-only).
    const tabletButtons = showAddButtons && (
        <>
            {/* Phones: the header's end has the section's Search and Add (header-element.js, section-actions.tsx). */}
            <Row className="hidden sm:flex lg:hidden shrink-0 items-center gap-2 pr-4 cond-buttons-add">
                {tabletAddButtons}
            </Row>
        </>
    )

    if (isSectionTabBar) {
        return (
            <View
                style={styles}
                className={`${!omitDefaultBackground ? conductorTheme.menu : ''} lg:bg-card/60 lg:backdrop-blur-lg lg:shadow-border-b dark:lg:shadow-border-b-deep`}
            >
                <View className={`${widthClass} mx-auto w-full`}>
                    {/* First line, from lg: below it the page header shows the title and the actions. A page whose title
                        is off (Studio → Pages → page → Title) has none: its Add goes to the end of the tab row. */}
                    {/* The compact header's label is plain text. Supply the heading only while its desktop row is absent. */}
                    {!!srTitle && (
                        <Text {...headingProps(1)} className={showTitle ? `sr-only ${conductorTheme.hide_top_menu_from}:hidden` : 'sr-only'}>
                            {srTitle}
                        </Text>
                    )}
                    {showTitle && (
                        // 44px icon with 10px above and below: the 64px strip of a compact profile cover, the group centred in it.
                        <Row className={`${desktopFlex} w-full items-center gap-3 min-w-0 px-4 py-2.5`}>
                            <Row className="group flex-1 items-center gap-2 min-w-0">
                                {/* The section's icon where a profile has its avatar. */}
                                {showTitle && <SectionIcon icon={icon} />}
                                {showTitle && (
                                    <Text
                                        // The section's name is the page's heading.
                                        {...headingProps(1)}
                                        numberOfLines={1}
                                        className="min-w-0 shrink text-xl leading-7 font-bold tracking-tight text-card-foreground font-main"
                                    >
                                        {title}
                                    </Text>
                                )}
                            </Row>
                            {showAddButtons && (
                                <Row className="shrink-0 items-center gap-2 cond-buttons-add">
                                    {actionButtons}
                                </Row>
                            )}
                        </Row>
                    )}
                    {/* Second line: the tabs, then the section's tools (filters, Search) at its end. */}
                    <Row className="w-full items-center min-w-0">
                        <View className="flex-1 min-w-0">{children}</View>
                        {tabletButtons}
                        {showAddButtons && (
                            <Row className={`${desktopFlex} shrink-0 items-center gap-2 pr-4`}>
                                {/* Without the title row its actions (Search, Add) end the tab row. */}
                                {!showTitle && actionButtons}
                            </Row>
                        )}
                    </Row>
                </View>
            </View>
        )
    }

    return (
        <View
            style={styles}
            className={`${!omitDefaultBackground ? conductorTheme.menu : ''} ${isHideOnDesktop ? conductorTheme.hide_top_menu_from + ':hidden' : ''}`}
        >
            {/* A section's desktop heading lives in the sidebar, which this bar replaces on narrow screens. */}
            {layoutName === 'navigator' && !!srTitle && (
                <Text {...headingProps(1)} className="sr-only">{srTitle}</Text>
            )}
            <View
                className={`${isHideOnDesktop ? '' : 'mx-auto'} ${widthClass} mx-auto`}
            >
                    {/*
                      * Section title on the tab row, on desktop only: phones and tablets show it
                      * in the page header's main row. From `hide_top_menu_from` (lg) a section with
                      * a sidebar hides this bar and the left column carries the title; it shows here
                      * where the bar stays: a fork that keeps the bar past `lg` (a wider `hide_top_menu_from`).
                      */}
                    <Row className="w-full items-center lg:gap-4 min-w-0">
                        {showTitle && (
                            // At most a third of the row, so a long section name truncates and the tabs keep their room.
                            <Row className="hidden lg:flex items-center gap-2 shrink min-w-0 max-w-1/3 pl-4">
                                {/* The desktop sidebar title's icon (SidebarTitle), from the same settings. */}
                                {!!icon && (
                                    <View className={`${appSetting('conductor', 'sidebar_title_icon')} shrink-0`}>
                                        <Icon
                                            icon={icon}
                                            size={appSetting('conductor', 'sidebar_title_icon_size')}
                                            className={appSetting('conductor', 'sidebar_title_icon_class')}
                                        />
                                    </View>
                                )}
                                {/* The phone header title's size and weight (TextHeader), 16px in like the logo. */}
                                <Text className="text-xl leading-7 font-bold tracking-tight text-card-foreground font-main truncate">
                                    {title}
                                </Text>
                            </Row>
                        )}
                        <View className="flex-1 min-w-0">{children}</View>
                        {tabletButtons}
                        {showAddButtons && (
                            <Row className={`${desktopFlex} shrink-0 items-center cond-buttons-add pr-4`}>
                                {addButtons}
                            </Row>
                        )}
                    </Row>
            </View>
        </View>
    )
}

/**
 * Everything in the tab row: the pills (`TabMenu`), left-column dropdowns
 * (mobile only — desktop shows them in the column itself) and, when the cover
 * does not own them, the profile action buttons.
 *
 * Renders an empty frame when there is only one tab and nothing else to show.
 */
export const TabBar = ({
    menu,
    routes,
    pageData,
    layoutName,
    index,
    setIndex,
    onChangeRoute,
    omitDefaultBackground = false,
    leftColumnMenus = [],
    showLeftColumnMenus,
    showFilters = false,
    onShowFilters,
    contentWidth,
    showTitle = true,
}) => {
    const { t } = useTranslation()
    const menuSettings = getMenuSettings(menu.object, menu.config, menu)
    const isDesktop = useIsDesktop()
    const { currentUser } = useCurrentUser()
    // Left-column menus and the Filters trigger sit at the end of the tab row while the left
    // panel is off screen (below its breakpoint, which can be wider than `isDesktop`).
    const hasLeftColumnMenus = (showLeftColumnMenus ?? !isDesktop) && leftColumnMenus.length > 0
    const hasRowEnd = hasLeftColumnMenus || showFilters
    const sectionIcon = useSectionIcon(menu, pageData?.uri, routes)

    if (!routes.length) return null

    // Buttons on the tab row (Search, filters, and Add where it sits there) are as big as the tabs beside them: small,
    // round (MenuItemSubmenu, components/menu-items/submenu.js), glass; Add is glass prominent (the accent), as on the
    // title row and UNA's site (cover.html, `.bx-cover-add`). Change them together.
    // Add: a pill with its label from lg (`addButtons`, `actionButtons`), round and icon-only at the end of the tab row
    // on tablets (`tabletAddButtons`, with Search); on phones the header has them (section-actions.tsx), as the site's `.bx-btn-icon-mobile`.
    const addButtons = <AddMenu menu={menu} filter="hideInTopBar" actionStyle="glassProminent" labelled />
    const tabletAddButtons = <AddMenu menu={menu} filter="hideInTopBar" actionStyle="glassProminent" />
    // Profile actions ("Follow", "…") normally sit on the cover. With no cover
    // (`none`) — or when config asks for it — they move into the tab row.
    const profileModule =
        pageData?.cover_block?.profile?.module || pageData?.module
    const coverMode = appSetting('cover', 'view_by_module', profileModule)
    const showActionsInTabBar =
        isDesktop &&
        (coverMode === 'none' ||
            !!appSetting('cover', 'more_menu_in_navbar', profileModule))
    // On desktop, when every tab is hidden by its menu class (`flex lg:hidden`: About, Profile, which the
    // sidebar shows) and the row has nothing else (the actions menu stays on the cover, no filters, no
    // Search), the row would be an empty band: it is left out.
    const topRoutes = routes.filter((route) => route.hideInTop != true)
    const isRowEmptyOnDesktop = isDesktop
        && topRoutes.length > 0
        && topRoutes.every((route) => /(^|\s)lg:hidden(\s|$)/.test(route?.menu_settings?.class || ''))
        && !hasRowEnd
        && !(menu?.search?.context || menu?.search?.author)
        && !(pageData.cover_block?.actions_menu && showActionsInTabBar)
    const isShowSecondLine = (
        routes.length > 1 ||
        !!pageData.cover_block?.actions_menu ||
        hasRowEnd
    ) && !isRowEmptyOnDesktop
    return (
        <TopSidebar
            layoutName={layoutName}
            sectionSidebar={layoutName !== 'navigator' || getMenuSectionNav(menu) === 'sidebar'}
            omitDefaultBackground={omitDefaultBackground}
            addButtons={addButtons}
            tabletAddButtons={tabletAddButtons}
            // Small glass prominent, as the tabs and Search below it are small glass, and as UNA's site draws it.
            // A pill with its label: this line shows from lg only.
            // Search, then Add: the section's Search ("Search posts", glass) beside its Add, as the site's title row has them.
            actionButtons={<AddMenu menu={menu} filter="hideInTopBar" actionStyle="glassProminent" labelled />}
            // No section name where the page's title is off on desktop: the Add button moves to the tab row's end.
            title={showTitle ? t(menuSettings?.name) : ''}
            // Guest sections retain a level-one heading at narrow widths even when the visible title is off.
            srTitle={!currentUser || (!showTitle && isDesktop) ? t(menuSettings?.name) : ''}
            icon={sectionIcon}
            contentWidth={contentWidth}
        >
             {isShowSecondLine && <Row className="conductor-tabs px-0 w-full items-center">
                {/* The tab row is 56px on every screen: the 36px pills with 10px above and below (`menu_cnt` py-2.5, inside
                  the scroller so their shadows aren't clipped), as the header's 44px buttons and a section's 44px icon
                  have 10px around them. The minimum keeps the row when there are no tabs (filters only). */}
                <View className="flex-1 min-h-[var(--neo-section-tabs-height)] justify-center min-w-0">
                    {routes.length > 1 && <TabMenu
                        menu={menu}
                        routes={routes}
                        index={index}
                        setIndex={setIndex}
                        onChangeRoute={onChangeRoute}
                    />}
                </View>
                    {hasRowEnd && (
                        <Row className={`items-center gap-2 shrink-0 pl-1${showActionsInTabBar ? '' : ' pr-3 lg:pr-4'}`}>
                            {hasLeftColumnMenus && leftColumnMenus.map((blockItem) => (
                                <LeftColumnMenuDropdown
                                    key={blockItem.id ?? blockItem.block?.name}
                                    blockItem={blockItem}
                                    t={t}
                                />
                            ))}
                            <FiltersButton
                                visible={showFilters}
                                onPress={onShowFilters}
                                className=""
                                style="glass"
                                image="SlidersHorizontal"
                            />
                        </Row>
                    )}
                    {/* A context's or a person's Search ("Search in Garden club"), before the profile's actions; phones
                        have it at the header's end. */}
                    {!!(menu?.search?.context || menu?.search?.author) && (
                        <Row className="hidden sm:flex items-center shrink-0 pl-1 pr-2">
                            <AddMenu menu={menu} filter="hideInTopBar" only="search" labelled={isDesktop} />
                        </Row>
                    )}
                    {!!pageData.cover_block?.actions_menu && showActionsInTabBar ? (
                        <Row className={`${conductorTheme.more_menu_container || 'items-center shrink-0 pl-1'} pr-3 lg:pr-4`}>
                            <Row className="items-center">
                                <CoverMenu
                                    {...pageData.cover_block.actions_menu}
                                    uri={pageData.uri}
                                    isSplitMenu={true}
                                    containerClasses="gap-2 "
                                />
                                <CoverMenuMore
                                    {...pageData.cover_block.actions_menu}
                                    uri={pageData.uri}
                                    isSplitMenu={true}
                                />
                            </Row>
                        </Row>
                    ) : null}
                </Row>}
            </TopSidebar>
        )
}

/**
 * Title strip above the list, between the tab bar and the scene.
 *
 * Two independent, config-driven pieces:
 * - `show_nav_counters` OFF → the tab's counter is not on the pill, so show it
 *   here next to the title ("Friends (12)"). ON → the pill owns it, show nothing.
 * - `show_nav_titles` ON → a large standalone page title.
 *
 * Renders nothing when both are off, which is the default.
 */
export const TabSceneHeader = ({ route, contentWidth }) => {
    const addon = route?.addon
    const counter = appSetting('conductor', 'show_nav_counters')
        ? 0
        : (addon?.text ?? addon ?? 0)
    const isTitle = appSetting('conductor', 'show_nav_titles')
    return (
        <>
            {counter > 0 && (
                <View className="mx-4 mb-0 mt-2">
                    <Text className="text-xl font-bold text-secondary-foreground   ">
                        {route?.title} ({counter})
                    </Text>
                </View>
            )}
            {isTitle && (
                <View
                    className={`${contentWidth} mx-auto pt-3 px-4`}
                >
                    <Text className="text-3xl tracking-tight leading-10 font-bold text-secondary-foreground">
                        {route?.title}
                    </Text>
                </View>
            )}
        </>
    )
}
