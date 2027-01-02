import { useCallback, useState, useEffect, useEffectEvent, useMemo } from 'react'
import { resizedTabEndpoint } from 'app/lib/conductor-filters'
import { getCoverMorphSizing } from 'app/components/elements/covers/constants'
import { PageCoverBand } from 'app/components/elements/covers/page-cover-band';
import { navigatorBlockClass } from './layout-spacing'
import HomeCover from 'app/components/elements/covers/home-cover';
import { guestSectionCover, isPageTitleOn } from 'app/lib/page-cover';
import { View } from 'app/design/view'
import {
    appSetting,
    getHeaderSettings,
    getURI,
    getPageContentWidth,
    getMenuHub,
    getMenuSectionNav,
    isMenuSectionList,
} from 'app/lib/util'
import {
    fillTabs,
    ensureRouteInited,
    findConductorRouteIndex,
    firstShownConductorRoute,
    isConductorRouteLeft,
    hideRoutesOnTier,
    conductorHref,
    getConductorLayoutCols,
    getConductorColumnsConfig,
    hasConductorRightColumn,
    isConductorColumnShown,
} from './helpers'
import {
    LeftColumnContent,
    openFiltersSheet,
} from './shared-ui'
import {
    TabScene,
    TabSceneColumns,
    LeftColumnContainer,
    isPlainLeftColumn,
    RightColumnContainer,
    HeaderContainer,
    TabSceneHeader,
} from './web-ui'
import { useLeftColumn, useConductorFilters } from './use-conductor'
import { useConductorRoutes } from './use-conductor-routes'
import { useConductorCounters } from './use-conductor-counters'
import { useConductorResetRoutes } from './use-conductor-reset-routes'
import { useTranslation } from 'react-i18next'
import { useCurrentUser } from 'app/context/user'
import { useBottomSheetStore } from 'app/context/bottomsheet'
import { useIsDesktop, useWindowHeight, useBreakpointName, useScreenTier, useHydrated } from 'app/context/measure'
import { useAppBottomGap, useHeaderHeight, useFooterHeight } from 'app/context/jotai/layout'
import { PageFooter } from 'app/components/nav/menu-footer'
import { isTasksHomeUri } from 'app/components/elements/tasks/helpers'
import { PageHeaderOptions } from 'app/ui/molecules/header/options'
import { useRouter } from 'app/lib/hooks/router'
import { useStickyHeaderOffset, stickySidebarStyle } from 'app/lib/hooks/use-sticky-header-offset'

/** `html` class that makes the page block, not the document, the scroller (global.web.css). */
const VIEWPORT_LOCK_CLASS = 'ns-viewport-lock'

/** Stable fallback so `useLeftColumn` memos survive tabs without a left column. */
const EMPTY_CONTENT = []
/** No tabs to show (a hub section below desktop): one array, so the header memo holds. */
const NO_ROUTES = []
// Side columns of a viewport-locked page (/tasks-home): the panel group is their scroll
// container there, so they stick at its top and fill it instead of clearing the header.
const LOCKED_COLUMN_STYLE = { top: 0, maxHeight: '100%' }

/**
 * Conductor — web shell (native lives in `index.js`).
 *
 * Same job as native: one UNA menu → tabs, one list for the active tab. The
 * differences are all structural, and they are why the two shells stay apart:
 *
 * - **Columns.** Desktop lays the page out as left / center / right resizable
 *   panels (`TabSceneColumns`); native has a single column.
 * - **URL is real.** Tab switches call `history.pushState` and the browser Back
 *   button must land on the right tab (`popstate` → `subscribeExternalHref`).
 * - **The list lives in `TabScene`**, not here — web has no pull-to-refresh or
 *   socket revalidation to share it with.
 * - **No cache.** Native bootstraps from `native-conductor-cache`; here the
 *   page JSON arrives with the document.
 *
 * Sections below mirror `index.js`, minus the ones that do not apply.
 *
 * @param {object}   props
 * @param {boolean}  props.isCoverDisabled   Page asked for no cover image.
 * @param {*}        [props.ts]              Soft-refresh token from the page.
 * @param {object}   props.menu              UNA menu JSON the tabs are built from.
 * @param {object}   props.data              UNA page JSON for the current URL.
 * @param {object}   props.blocks            Page block map (already resolved).
 * @param {boolean}  [props.useSectionAsMenu] Match tabs by `?section=`, not by path.
 * @param {string}   [props.skeleton='']     Skeleton override for the list.
 * @param {Function} [props.onChangeRoute]   Called with the route after a tab switch.
 * @param {string}   [props.keyword]         Search term; part of the list query key.
 * @param {Function} [props.prepareData]     Applied to the page JSON of a tab loaded on switch.
 * @param {string}   props.layoutName        'profile' | 'navigator' | …; drives chrome.
 * @param {boolean}  [props.showCoverBand=true] Draw the page's cover band above the tab bar (a section's page; a
 *                                            layout that draws its own above its title passes false).
 */
export function Conductor({
    isCoverDisabled,
    ts,
    menu,
    data,
    blocks,
    useSectionAsMenu,
    skeleton = '',
    onChangeRoute,
    keyword,
    layoutName,
    prepareData,
    showCoverBand = true,
}) {
    // Frozen at mount: busts the list cache once per page visit, so a browser
    // back/forward to the same URL refetches instead of showing stale rows.
    const [timestamp] = useState(Date.now());
    const { t } = useTranslation()
    const { currentUser } = useCurrentUser()
    // Setter only: subscribing to the sheet data would re-render the whole
    // conductor on every sheet open/close.
    const setBottomSheetData = useBottomSheetStore((state) => state.setBottomSheetData)
    const isDesktop = useIsDesktop()
    const breakpointName = useBreakpointName()
    const tier = useScreenTier()
    // The tier reads `desktop` until hydration: a hidden tab is only acted on after it.
    const hydrated = useHydrated()
    const pageHeaderHeight = useHeaderHeight()
    const footerHeight = useFooterHeight()
    const windowHeight = useWindowHeight()
    const appBottomGap = useAppBottomGap()
    // Clear page header + cover/tab `header-fixed` stack (profile menus). Wiki's top:0
    // padding trick overlaps Conductor's opaque fixed cover bar when scrolled.
    const stickyTop = useStickyHeaderOffset(pageHeaderHeight)
    const stickyColumnStyle = useMemo(() => stickySidebarStyle(stickyTop), [stickyTop])

    const coverMode = appSetting('cover', 'view_by_module', data.cover_block?.profile?.module)
    const isCover = Boolean(data.cover_block) && coverMode != 'none'

    // ==================================================================
    // 1. Routes / tabs
    // ==================================================================

    /** Menu JSON → tab routes, with the current URL's tab already hydrated. */
    const initedTabs = useMemo(
        () => fillTabs(menu, data, blocks, currentUser, useSectionAsMenu),
        [menu, data, blocks, currentUser, useSectionAsMenu]
    )

    /**
     * Web half of the `useConductorRoutes` contract (see the JSDoc there).
     * Web: history. Tab menu items still pushState themselves; adapter covers
     * soft/hard page sync + popstate. Do not play click here — `setIndex` also
     * runs on load / URL sync, and menu items already fire haptics on press.
     *
     * `deps: []` is safe — the adapter closes over no render values.
     */
    const routesAdapter = useMemo(() => {
        /**
         * Take the freshly built tabs and point the index at whichever one the
         * page URL belongs to (0 when nothing matches). Both a hard nav and a
         * soft refresh do exactly this on web — unlike native, where a soft
         * refresh merges instead, because there we have cached tab data to keep.
         *
         * Re-syncing the index is not optional: without it the index can point
         * past the new tabs array and `activeRoute` comes back undefined.
         */
        const syncTabsToUrl = ({
            setRoutes,
            setIndex,
            initedTabs: tabs,
            pageUrl,
            useSectionAsMenu: sectionMenu,
            indexRef,
        }) => {
            setRoutes(tabs)
            const foundIndex = findConductorRouteIndex(tabs, pageUrl, sectionMenu)
            const nextIndex = foundIndex !== -1 ? foundIndex : 0
            if (nextIndex !== indexRef.current) {
                setIndex(nextIndex)
            }
        }

        return {
            skipFirstPageRev: true,
            // No cache on web: the server already sent this page's tabs.
            getInitialRoutes: (tabs) => tabs,
            applyUrlChange: syncTabsToUrl,
            applySoftRefresh: syncTabsToUrl,
            // Browser Back/Forward: tab switches only pushState, they do not
            // re-render the page, so the index has to follow the popped URL.
            subscribeExternalHref: (onHref, { onChangeRoute: notify }) => {
                if (typeof window === 'undefined') return undefined
                const handlePopState = () => {
                    const currentPath = `${window.location.pathname.slice(1)}${window.location.search}`
                    const route = onHref(currentPath)
                    if (route) notify?.(route)
                }
                window.addEventListener('popstate', handlePopState)
                return () => window.removeEventListener('popstate', handlePopState)
            },
        }
    }, [])

    const {
        routes: storedRoutes,
        setRoutes,
        index,
        setIndex,
        activeRoute,
        prevRoute,
    } = useConductorRoutes({
        initedTabs,
        pageUrl: data.url,
        keyword,
        // Web historically soft-refreshed only on `ts`, not data.timestamp.
        pageTimestamp: undefined,
        ts,
        useSectionAsMenu,
        onChangeRoute,
        adapter: routesAdapter,
    })

    // A screen-specific block arriving for the document updates only that tab.
    // The reader may already be on another one, or have applied search filters.
    const syncDocument = useEffectEvent(() => {
        const fresh = initedTabs.find((route) => route.pageData === data)
        const saved = storedRoutes.find((route) => route.link === fresh?.link)
        if (!fresh || !saved || saved.pageData?.elements === data.elements) return
        setRoutes((routes) => routes.map((route) =>
            route.link === fresh.link && route.pageData?.deferred_blocks === data.deferred_blocks
                ? { ...route, ...fresh, endpoint: resizedTabEndpoint(route.endpoint, fresh.endpoint) }
                : route
        ))
    })
    useEffect(() => {
        if (data?.deferred_blocks) syncDocument()
    }, [data?.elements, data?.deferred_blocks])

    // The tabs as shown at this screen size (`hideRoutesOnTier`); `storedRoutes` keep the loaded pages.
    const routes = useMemo(() => hideRoutesOnTier(storedRoutes, tier), [storedRoutes, tier])
    const router = useRouter()

    // A section that opens on its own menu below desktop (Settings, `isMenuSectionList`): the list is the
    // section's own page there, and the tab row is gone.
    const showsSectionList = !isDesktop && isMenuSectionList(menu)

    // A tab hidden at this screen size, and the section's own page where it is not the list (desktop: Settings
    // opens Account), open the first tab shown, as its own page (the URL replaced), so the page header, title
    // and Back follow it.
    useEffect(() => {
        if (!hydrated || !isConductorRouteLeft(routes.find((route) => route.index === index), showsSectionList)) return
        const href = conductorHref(firstShownConductorRoute(routes)?.link)
        if (href) router.replace(href)
    }, [hydrated, routes, index, router, showsSectionList])

    // ==================================================================
    // 2. Layout config (columns, widths, page header)
    // ==================================================================

    const cellsCustomConfig = appSetting('layouts', 'navigator') || appSetting('layouts', `cols-l-c`)
    const contentWidth = getPageContentWidth(layoutName, data?.uri)
    // Per-tab header config from UNA. An adjustable columns layout manages its
    // own top offset, so the header must not add one on top.
    const headerSettings = useMemo(() => {
        const settings = getHeaderSettings(
            getURI(activeRoute?.key),
            isDesktop,
            layoutName,
            activeRoute?.config
        )
        if (!cellsCustomConfig?.adjustable) return settings
        return { ...settings, offset: false }
    }, [activeRoute?.key, activeRoute?.config, isDesktop, layoutName, cellsCustomConfig?.adjustable])

    // ==================================================================
    // 3. Filters, left column, tab-local chrome
    // ==================================================================

    // The sheet belongs to the tab that opened it; a switch closes it.
    useEffect(() => {
        setBottomSheetData(false)
    }, [index])

    // Filter form values → route.endpoint.params.filters → new list query key.
    // Unlike native, web forms do not fire a bogus onChange on mount.
    const { onFormChangedValues } = useConductorFilters({
        index,
        setRoutes,
        skipFirstChange: false,
    })

    // Only the URL tab is hydrated up front; the rest load their page JSON the
    // first time they are selected.
    const loadTab = useEffectEvent((selectedIndex, signal) => {
        // The same-origin proxy can ask UNA for the first rows with the tab.
        // Direct cross-origin API hosts may not allow the extra header.
        const guestTab = layoutName === 'profile' && !currentUser && !data?.user && !keyword
            && appSetting('config', 'use_proxy_web') ? { ts } : undefined
        void ensureRouteInited(routes, selectedIndex, setRoutes, prepareData, guestTab, tier, signal)
    })
    useEffect(() => {
        if (!hydrated) return
        // In-flight requests may be shared. Discard only this consumer's stale result.
        const controller = new AbortController()
        loadTab(index, controller.signal)
        return () => controller.abort()
    }, [index, hydrated, tier, activeRoute?.link])
    // `reset_routes`: the named tabs load again when opened.
    useConductorResetRoutes({ routes: storedRoutes, index, setRoutes })
    useConductorCounters({ menuObject: menu?.object, setRoutes })

    /**
     * Route the *columns* render from. While a newly selected tab is still
     * loading, keep the previous one so the side columns do not collapse and
     * re-expand. The center list always follows `activeRoute`.
     */
    const tabRoute = activeRoute?.inited ? activeRoute : prevRoute
    // Both side panels and the center list hydrate the same initial guest tab.
    const [initialProfile] = useState(() =>
        !hydrated && !currentUser && layoutName === 'profile' ? activeRoute?.link : undefined
    )
    const panelRoute = useMemo(() =>
        !currentUser && layoutName === 'profile' && initialProfile && tabRoute?.link === initialProfile
            ? { ...tabRoute, initialGuestProfile: true }
            : tabRoute,
    [currentUser, layoutName, initialProfile, tabRoute])
    /**
     * The page whose cover band and title settings show: the current tab's own (Studio → Pages → that page → Cover,
     * Title), as the site shows each tab as its own page. A tab switch only pushes the URL, so `data` stays the page
     * the section was opened on; until the new tab's page arrives the previous tab's settings stay, so nothing
     * flashes. A profile's cover (`cover_block`, `context`) stays the opened page's, mounted across its tabs.
     */
    const settingsPage = tabRoute?.pageData ?? data
    const sectionCover = showCoverBand && layoutName !== 'profile' && !data?.cover_block?.profile
    const welcome = sectionCover && layoutName === 'navigator' ? guestSectionCover(settingsPage, currentUser) : undefined
    // The section's title on desktop (its title row, or the left column's title): the page's title settings for this
    // viewer (Studio → Pages → page → Title), with or without the cover. Phones and tablets show it in the page header.
    const isTitleOn = isPageTitleOn(settingsPage, Boolean(currentUser), 'desktop', false)
    // Navigator keeps a left column for the section nav where the section's menu asks for a sidebar on large screens
    // (UNA's `section_nav`, getMenuSectionNav); otherwise the nav stays in the tab row, as on the site.
    const isSectionSidebar = layoutName === 'navigator' && getMenuSectionNav(menu) === 'sidebar'
    const hasLeftColumn = tabRoute?.leftbar?.content?.length > 0 || isSectionSidebar
    const hasRightColumn = hasConductorRightColumn(tabRoute)
    // TabSceneColumns hides each side panel below its configured breakpoint,
    // which need not match the desktop switch (`tablet_mode_from`). The list
    // takes over the blocks of whichever panel is hidden right now.
    const { cells: columnCells = {} } = getConductorColumnsConfig(
        tabRoute?.pageData?.uri,
        getConductorLayoutCols(hasLeftColumn, hasRightColumn)
    ) || {}
    const isLeftColumnShown = isConductorColumnShown(columnCells.left?.breakpoint, breakpointName)
    const isRightColumnShown = isConductorColumnShown(columnCells.right?.breakpoint, breakpointName)

    // UNA's left column carries two different things: dropdown menus and filter blocks. While
    // the left panel is on screen they stay in it; below its breakpoint (phones, tablets and
    // narrow desktops alike) the menus become dropdowns at the end of the tab row, the filters a
    // "Filters" trigger beside them, and neither repeats in the list. A filter form (a Search tab's)
    // goes above the list instead, as on the site (isLeftColumnFilterForm).
    const leftColumnContent = activeRoute?.leftbar?.content ?? EMPTY_CONTENT

    const {
        leftColumnMenuBlocks,
        leftColumnFilterBlocks,
        leftColumnExcludedFromMainIds,
    } = useLeftColumn({
        leftColumnContent,
        layoutName,
        isDesktop: isLeftColumnShown,
        tier,
        isApp: false,
    })
    // /tasks-home only: pin the shell to the leftover viewport and scroll the
    // list inside it so the site header + task toolbar stay put.
    const isTasksHome = isTasksHomeUri(activeRoute?.pageData?.uri) || isTasksHomeUri(activeRoute?.key)
    const tabBarHeight = isDesktop ? 0 : footerHeight
    const pageHeight = windowHeight > 0
        ? Math.max(0, windowHeight - pageHeaderHeight - appBottomGap - tabBarHeight)
        : 0

    // Viewing your own profile on desktop: the cover would just repeat what the
    // page context bar already shows.
    const isHideCover =
        data?.cover_block?.profile &&
        appSetting('cover', 'hide_cover_for_context') &&
        data?.cover_block?.profile?.id === data?.context?.current?.id &&
        isDesktop

    // Filters sheet for the navigator's non-menu left column, while the left panel that otherwise
    // holds those blocks is off screen.
    const showFiltersBtn = !isLeftColumnShown && leftColumnFilterBlocks.length > 0
    /** Profile chrome is rendered inline here instead of in the page header. */
    const isUseCurrentHeader = layoutName === 'profile' && (!isCoverDisabled || !isDesktop)

    /** Open the Filters sheet with the tab's own filter blocks. */
    const showFilters = useCallback(() => {
        openFiltersSheet(setBottomSheetData, {
            t,
            content: (
                <LeftColumnContent
                    route={activeRoute}
                    items={leftColumnFilterBlocks}
                    onChange={onFormChangedValues}
                    restoreFormValues
                />
            ),
            snapPoints: ['50%', '75%'],
            modal: true,
        })
    }, [activeRoute, onFormChangedValues, leftColumnFilterBlocks, t, setBottomSheetData])

    // Resizable panels measure themselves on `resize_panel`; nudge them once the
    // first paint settled, otherwise columns keep their pre-mount widths.
    useEffect(() => {
        const timer = setTimeout(
            () => window.dispatchEvent(new Event('resize_panel')),
            100
        )
        return () => clearTimeout(timer)
    }, [])

    // Class toggle (see global.web.css) rather than inline overflow: dropdowns
    // and dialogs save/restore body's inline style, and an inline lock here
    // could be restored onto the next page by their cleanup.
    useEffect(() => {
        if (!isTasksHome || typeof document === 'undefined') return undefined
        const html = document.documentElement
        html.classList.add(VIEWPORT_LOCK_CLASS)
        return () => html.classList.remove(VIEWPORT_LOCK_CLASS)
    }, [isTasksHome])

    // ==================================================================
    // 4. Chrome: cover + tab bar, and who renders it
    // ==================================================================

    /**
     * Cover + tab bar as one element. It goes to one of two places:
     * inline in this tree (desktop, or mobile profile), or into the shared
     * header atom as a subHeader (mobile non-profile) — see the effects below.
     *
     * Deps list `data.*` fields rather than `data` itself: the page object is a
     * new reference on every poll, and rebuilding this would remount the cover.
     */
    // A section that opens on its own menu (Settings) has no tab row below desktop: its own page lists the
    // tabs, and each one opens from it with Back.
    const menuHub = getMenuHub(menu)
    const hideTabs = showsSectionList
    // The section's own page while it is being left for the first tab (desktop, or a menu on tabs) draws nothing:
    // the list would flash before the tab's page. The server can't know the screen, so until hydration the class
    // decides at the desktop breakpoint.
    const sectionRootHidden = useMemo(() => {
        if (!activeRoute?.sectionRoot) return ''
        if (!isMenuSectionList(menu)) return ' invisible'
        if (!hydrated) return ' lg:invisible'
        return showsSectionList ? '' : ' invisible'
    }, [activeRoute?.sectionRoot, menu, hydrated, showsSectionList])
    // Back to the list: the previous page when there is one, else the list itself (a visit that
    // opened the list in a new tab has no earlier page for the header's own Back).
    const backToHub = useCallback(() => {
        if (typeof window !== 'undefined' && window.history.length > 2) router.back()
        else router.push('/' + menuHub)
    }, [router, menuHub])

    const headerComponent = useMemo(
        () => (
            <HeaderContainer
                contentWidth={contentWidth}
                isCover={isCover}
                isCoverDisabled={isCoverDisabled}
                isHideCover={isHideCover}
                showTitle={isTitleOn}
                headerSettings={headerSettings}
                pageData={data}
                menu={menu}
                routes={hideTabs ? NO_ROUTES : routes}
                layoutName={layoutName}
                index={index}
                setIndex={setIndex}
                onChangeRoute={onChangeRoute}
                leftColumnMenus={leftColumnMenuBlocks}
                showLeftColumnMenus={!isLeftColumnShown}
                showFilters={showFiltersBtn}
                onShowFilters={showFilters}
            />
        ),
        [
            contentWidth,
            isCover,
            isCoverDisabled,
            isHideCover,
            isTitleOn,
            headerSettings,
            data?.uri,
            data?.ts,
            data?.cover_block,
            data?.context,
            data?.module,
            menu,
            routes,
            hideTabs,
            layoutName,
            index,
            setIndex,
            onChangeRoute,
            leftColumnMenuBlocks,
            isLeftColumnShown,
            showFiltersBtn,
            showFilters,
        ]
    )

    // ==================================================================
    // Render
    // ==================================================================

    // Both side columns are built here and handed to TabSceneColumns, which
    // decides whether there is room for them at the current breakpoint.
    const leftColumn = hasLeftColumn ? (
        <LeftColumnContainer
            layoutName={layoutName}
            showTitle={isTitleOn}
            index={index}
            setIndex={setIndex}
            menu={menu}
            routes={routes}
            stickyColumnStyle={isTasksHome ? LOCKED_COLUMN_STYLE : stickyColumnStyle}
        >
            {/* In the section's panel, menu blocks' links line up with the panel's own (pulled out with -mx-1, so
                their icons align with the section title's); in a plain column each block keeps its own padding. */}
            <LeftColumnContent
                route={panelRoute}
                onChange={onFormChangedValues}
                menuItemsClassName={isPlainLeftColumn(layoutName, menu) ? undefined : '-mx-1'}
            />
        </LeftColumnContainer>
    ) : null

    // Until hydration the tab bar lives inside the page. On touch widths it then moves
    // into the header. Mark only the guest sections that actually make that hand-off.
    const guestProfileCover = !currentUser && layoutName === 'profile' && data?.cover_block?.profile && !isHideCover
    const movesGuestTabs = !currentUser && !isUseCurrentHeader && !isTasksHome && !hydrated
    const rightColumn = hasRightColumn ? (
        <RightColumnContainer
            route={panelRoute}
            stickyColumnStyle={isTasksHome ? LOCKED_COLUMN_STYLE : stickyColumnStyle}
        />
    ) : null

    return (
        <View
            className={`w-full h-full${movesGuestTabs ? ' guest-section-shell' : ''}${isTasksHome ? ' min-h-0 overflow-hidden' : ''}`}
            style={{
                minHeight: `calc(100dvh - ${pageHeaderHeight}px - var(--neo-page-bottom, 0px) - var(--neo-tabs-reserve, 0px))`,
                ...(isTasksHome && pageHeight > 0 ? { height: pageHeight } : {}),
            }}
        >
            {/* Desktop keeps the normal page header. Mobile profile hides it
                (the cover owns the top of the screen); everything else on
                mobile rides the tab bar in the page header so it stays
                visible while the content scrolls. */}
            {isUseCurrentHeader
                ? <PageHeaderOptions hidden mobileOnly />
                : <PageHeaderOptions sub={headerComponent} mobileOnly />}
            {/* The page header's title on phones and tablets follows the current tab's title settings too. */}
            <PageHeaderOptions page={settingsPage} mobileOnly />
            {/* Below desktop a hub section's page was opened from its list: Back returns there. */}
            {hideTabs && data?.uri !== menuHub ? <PageHeaderOptions backButton={backToHub} mobileOnly /> : null}
            {/* The page's cover band above the section's title and tabs, as on the site (desktop; not a profile,
                whose cover is its own). */}
            {sectionCover && !welcome ? <PageCoverBand data={settingsPage} /> : null}
            {(isUseCurrentHeader || isDesktop) && headerComponent}
            <View
                // Grows to the wrapper's viewport min-height (flex-auto), so the columns and the
                // column line reach the page bottom on a short or empty tab, as on wiki pages.
                // `conductor-tab-content` is a hook: web-ui.js and use-cover-morph-driver.web.js find this element by it.
                className={`conductor-tab-content${guestProfileCover ? ' guest-profile-content' : ''} ${contentWidth} mx-auto${isTasksHome ? ' min-h-0 flex-1 h-full overflow-hidden' : ' flex-auto'}${sectionRootHidden}`}
                style={guestProfileCover ? {
                    '--neo-profile-header': `${pageHeaderHeight}px`,
                    '--neo-profile-strip': `${getCoverMorphSizing(isDesktop).stripH}px`,
                } : undefined}
            >
                {welcome ? (
                    <HomeCover
                        cover={welcome}
                        hiddenOn={settingsPage.cover_hidden_on}
                        headingLevel={2}
                        className={navigatorBlockClass}
                    />
                ) : null}
                <TabSceneHeader
                    route={activeRoute}
                    contentWidth={contentWidth}
                />
                <TabSceneColumns
                    layoutName={layoutName}
                    tabIndex={index}
                    pageRoute={tabRoute}
                    leftColumn={leftColumn}
                    rightColumn={rightColumn}
                    fillViewport={isTasksHome}
                >
                    <TabScene
                        pageRoute={activeRoute}
                        isInited={!!activeRoute?.inited}
                        onFormChangedValues={onFormChangedValues}
                        keyword={keyword}
                        ts={ts}
                        timestamp={timestamp}
                        skeleton={skeleton}
                        leftColumnExcludedFromMainIds={leftColumnExcludedFromMainIds}
                        fillViewport={isTasksHome}
                        initialProfile={initialProfile}
                        leftBreakpoint={columnCells.left?.breakpoint}
                        isLeftColumnShown={isLeftColumnShown}
                        isRightColumnShown={isRightColumnShown}
                        layoutName={layoutName}
                    />
                </TabSceneColumns>
            </View>
            {/* The site footer, as on every other page: inside the viewport-high wrapper, so a
                short or empty tab keeps it at the bottom of the screen. */}
            {!isTasksHome && <PageFooter />}
        </View>
    )
}
