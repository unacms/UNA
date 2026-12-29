import {
    appSetting,
    menuItemsByName,
    menuItemsFilter,
    getURI,
    parseUrl,
    parseQueryString,
    strToObj,
    decodeText,
    getBlocksFromData,
    getPageSettings,
    getUnitModeBySource,
    deepEqual,
    LAYOUT_BREAKPOINTS,
    findElementBySource,
    hasNonEmptyContent,
    getMenuHub,
    getMenuSectionListItems,
} from 'app/lib/util'
import { isSectionRootPage, withSectionListBlock } from 'app/lib/section-list'
import { buildConductorRouteAddon, resolveConductorAddon } from 'app/lib/conductor-addon'
import {
    normalizeConductorLink,
    conductorHref,
    findConductorRouteIndex,
    findConductorRouteIndexOrZero,
} from 'app/lib/conductor-route-match'
import {
    filterMobileLeftColumnItems,
    partitionVisibleLeftColumn,
    stacksAboveList,
} from 'app/lib/conductor-left-column'
import { fetcher } from 'app/lib/fetcher'
import { getSkeletonByEndPoint } from 'app/customization/functions'
import { components } from 'app/components/registry'

const conductorTheme = appSetting('theme', 'conductor')

/*
 * ============================================================================
 * Pure helpers for the Conductor. No React here (except through the
 * component registry) — everything is a function of its arguments, which is
 * what makes this file the right place for unit tests.
 *
 * Sections, in order:
 *   - route matching        URL ⇄ tab index
 *   - nested tabs           compact nav, sidebar tree, ancestors
 *   - route objects         fillTabs / merge / hydrate one tab
 *   - list rows & query     what goes into UniList and its query key
 *   - page JSON parsing     UNA page → content / endpoint / sidebar / leftbar
 *   - list presentation     unit type, skeleton key
 *   - left column           menus vs filters, exclusions
 *   - filters               form values → endpoint params
 *
 * Vocabulary:
 *   route     one tab, built from a menu item (see createConductorRoute)
 *   inited    the route has its page JSON (endpoint, blocks, sidebar…)
 *   endpoint  the browse block's request — what the list actually fetches
 *   leftbar / sidebar   UNA's left / right column blocks for that tab
 * ============================================================================
 */

const registeredComponents = Object.create(null)
/** Cache registry lookups; skip undefined so a late registry fill still works. */
export function registeredComponent(type, name) {
    const key = `${type}:${name}`
    const cached = registeredComponents[key]
    if (cached) return cached
    const component = components[type][name]
    if (component) registeredComponents[key] = component
    return component
}

// ---------------------------------------------------------------------------
// Route matching: URL ⇄ tab index
// ---------------------------------------------------------------------------

export {
    normalizeConductorLink,
    conductorHref,
    findConductorRouteIndex,
    findConductorRouteIndexOrZero,
}

/**
 * Tabs as shown at UNA's screen tier (`phone`, `tablet`, `desktop`): an item hidden on it (Studio's
 * "Hidden on") gets no tab or menu link, and is marked `hiddenOnTier` so its page can open the first
 * tab shown. Worked out per render, so a window that crosses a breakpoint follows; the routes'
 * loaded content is shared, not copied.
 */
export function hideRoutesOnTier(routes, tier) {
    if (!tier) return routes
    let changed = false
    const next = (routes || []).map((route) => {
        const hidden = Array.isArray(route?.item?.hidden_on) && route.item.hidden_on.includes(tier)
        if (!hidden) return route
        changed = true
        return { ...route, hideInTop: true, hiddenOnTier: true }
    })
    return changed ? next : routes
}

/** The first tab the menu shows (not hidden here, with a page of its own), or `undefined`. */
export function firstShownConductorRoute(routes) {
    return (routes || []).find((route) => route.depth === 0 && route.canNavigate && !route.hideInTop)
}

/**
 * Whether the open route is one the conductor leaves for the first tab shown: a tab hidden at this screen size, or
 * the section's own page (`sectionRoot`) where it is not the section's list (large screens, or a menu on tabs).
 */
export function isConductorRouteLeft(route, showsSectionList) {
    return !!route?.hiddenOnTier || (!!route?.sectionRoot && !showsSectionList)
}

// ---------------------------------------------------------------------------
// Nested tabs: compact nav, sidebar tree, ancestors
// ---------------------------------------------------------------------------

/** Whether any route has nested children (compact/sidebar tree). */
export function hasConductorSubitems(routes = []) {
    return routes.some((route) => route?.hasChildren)
}

/** Root-level pill/dropdown entries for the compact top nav. */
export function buildCompactNavEntries(routes = []) {
    const entries = []
    routes.forEach((route) => {
        if (route.depth !== 0) return
        if (route.hideInTop && !route.hasChildren) return

        if (route.hasChildren) {
            entries.push({ type: 'dropdown', route })
            return
        }

        if (route.hideInTop) return
        entries.push({ type: 'pill', route })
    })
    return entries
}

/** Indent className for sidebar tree depth. */
export function getConductorDepthClassName(depth) {
    const depthClassNameMap = {
        0: '',
        1: conductorTheme.menu_categ_indent,
        2: 'pl-12',
        3: 'pl-16',
    }
    return depthClassNameMap[depth] || ''
}

/** Resolve child route objects from a parent's childIndices. */
export function getConductorRouteChildren(route, routes = []) {
    return (route?.childIndices || [])
        .map((childIndex) => routes[childIndex])
        .filter(Boolean)
}

/** DropdownMenu items for a parent route's children. */
export function buildSubitemsDropdownItems(route, routes, selectedIndex) {
    return getConductorRouteChildren(route, routes).map((child) => ({
        id: child.key || child.index,
        title: child.title,
        icon: child.icon,
        image: child.image,
        selected: child.index === selectedIndex,
        routeIndex: child.index,
        route: child,
    }))
}

/** True if the selected tab is this route or one of its children. */
export function isSubitemsDropdownActive(route, routes, selectedIndex) {
    if (selectedIndex === route?.index) return true
    return getConductorRouteChildren(route, routes).some(
        (child) => child.index === selectedIndex
    )
}

/** Parent indices from selected tab up to the root. */
export function getConductorAncestorIndices(routes = [], selectedIndex = 0) {
    const indices = []
    let current = routes[selectedIndex]
    while (current && current.parentIndex != null) {
        indices.push(current.parentIndex)
        current = routes[current.parentIndex]
    }
    return indices
}

/** Expanded-map for sidebar: ancestors of the selected tab open. */
export function buildConductorSidebarExpandedMap(routes = [], selectedIndex = 0) {
    const map = {}
    for (const parentIndex of getConductorAncestorIndices(routes, selectedIndex)) {
        map[parentIndex] = true
    }
    return map
}

/** Merge ancestor expansion into an existing sidebar expanded map. */
export function mergeConductorSidebarExpandedMap(prev, routes, selectedIndex) {
    const next = { ...prev }
    let changed = false
    for (const parentIndex of getConductorAncestorIndices(routes, selectedIndex)) {
        if (!next[parentIndex]) {
            next[parentIndex] = true
            changed = true
        }
    }
    return changed ? next : prev
}

/** Depth-0 routes shown as sidebar roots. */
export function getConductorSidebarRootRoutes(routes = []) {
    return routes.filter(
        (route) => route.depth === 0 && !(route.hideInTop && !route.hasChildren)
    )
}

// ---------------------------------------------------------------------------
// Route objects: build from menu, hydrate, merge
// ---------------------------------------------------------------------------

/** Build get_page_by_request link (path + optional query as params). */
function resolvePageRequestLink(link) {
    const normalized = normalizeConductorLink(link)
    if (!normalized) return ''
    if (!normalized.includes('?')) return normalized
    const urlObj = parseUrl(normalized)
    const obj = parseQueryString(urlObj.queryString)
    return `${String(urlObj.path || '').replace(/^\/+/, '')}&params[]=&params[]=${JSON.stringify(obj)}`
}

/** Whether a menu item matches the current page URL/section. */
function isCurrentMenuItem(item, data, useSectionAsMenu, link) {
    if (!link) return false
    if (useSectionAsMenu) {
        const itemUrl = parseUrl(link)
        const itemQuery = parseQueryString(itemUrl?.queryString)
        const pageUrl = parseUrl(data.url)
        const pageQuery = parseQueryString(pageUrl?.queryString)
        return pageQuery?.section == itemQuery?.section
    }
    return normalizeConductorLink(data.url) === link
}

/** Create one conductor route object from a menu item. */
function createConductorRoute(item, index, depth, parentIndex, link, canNavigate, hasChildren) {
    const routeLink = canNavigate ? link : ''
    const addon = buildConductorRouteAddon(item.addon, routeLink)
    return {
        key: canNavigate ? link : (item.name || `menu-${index}`),
        title: decodeText(item.title || item.name || ''),
        index,
        depth,
        parentIndex,
        hasChildren,
        canNavigate,
        childIndices: [],
        link: routeLink,
        hideInTop: Boolean(item.hideInTop) || (hasChildren && !canNavigate) || depth > 0,
        item,
        ident: item.ident || (depth > 0 ? 1 : 0),
        addon,
        image: item.image || '',
        icon: item.icon || '',
        // The item's `config` from UNA, else its own `settings`.
        menu_settings: (item.config && strToObj(item.config)) || item.settings,
        storageKeyValue: routeLink,
        sidebar: {},
        leftbar: {},
        inited: false,
        data: [],
        config: null,
    }
}

/** Hydrate a route with the current page's content/endpoint/sidebar. */
function applyCurrentPageToRoute(route, data, blocks) {
    const contentAndEndpoint = processUrl(data, blocks)
    route.data = contentAndEndpoint.content
    route.inited = true
    route.endpoint = contentAndEndpoint.endpoint
    route.sidebar = contentAndEndpoint.sidebar
    route.leftbar = contentAndEndpoint.leftbar
    route.config = data?.config
    route.blocks = blocks
    route.pageData = data
    const itemConfig = route.item?.config ? strToObj(route.item.config) : null
    if (itemConfig) {
        route.menu_settings = itemConfig.settings
    }
}

/** Block-type items only from route.data (list items live in TanStack). */
export function conductorBlockItems(route) {
    return (route?.data || []).filter((item) => item?.type === 'block')
}

/** True if endpoints share the same request_url (or either missing). */
function sameConductorEndpoint(a, b) {
    const left = a?.request_url || ''
    const right = b?.request_url || ''
    if (!left || !right) return true
    return left === right
}

/**
 * Merge fresh fillTabs routes with prev inited list data so soft-reload
 * does not flash empty skeletons.
 */
export function mergeConductorRoutes(freshTabs, prevRoutes) {
    if (!Array.isArray(freshTabs) || freshTabs.length === 0) return freshTabs || []
    if (!Array.isArray(prevRoutes) || prevRoutes.length === 0) return freshTabs

    const prevByLink = new Map()
    for (const route of prevRoutes) {
        const key = normalizeConductorLink(route?.link || route?.key)
        if (key) prevByLink.set(key, route)
    }

    return freshTabs.map((route, i) => {
        const routeKey = normalizeConductorLink(route?.link || route?.key)
        const prev = (routeKey && prevByLink.get(routeKey))
            || (normalizeConductorLink(prevRoutes[i]?.link || prevRoutes[i]?.key) === routeKey
                ? prevRoutes[i]
                : null)
        if (!prev?.inited) {
            return {
                ...route,
                data: conductorBlockItems(route),
            }
        }

        // fillTabs hydrates only the URL-matching tab; keep other inited tabs as-is.
        if (!route.inited) {
            return {
                ...route,
                inited: true,
                data: conductorBlockItems(prev),
                endpoint: prev.endpoint,
                sidebar: prev.sidebar,
                leftbar: prev.leftbar,
                pageData: prev.pageData,
                blocks: prev.blocks,
                config: prev.config,
            }
        }

        const keepPrevEndpoint =
            Boolean(prev.endpoint)
            && sameConductorEndpoint(route.endpoint, prev.endpoint)

        return {
            ...route,
            inited: true,
            data: conductorBlockItems(route).length
                ? conductorBlockItems(route)
                : conductorBlockItems(prev),
            endpoint: keepPrevEndpoint ? (prev.endpoint ?? route.endpoint) : route.endpoint,
            sidebar: route.sidebar?.content?.length ? route.sidebar : prev.sidebar,
            leftbar: route.leftbar?.content?.length ? route.leftbar : prev.leftbar,
            pageData: route.pageData ?? prev.pageData,
            blocks: route.blocks ?? prev.blocks,
            config: route.config ?? prev.config,
        }
    })
}

/** An item that is none of UNA's for the menu (UNA's have a positive id): the stand-in for a page the menu lacks. */
function isStandInMenuItem(item) {
    const id = Number(item?.id)
    return Number.isNaN(id) || id <= 0
}

/** Build conductor tab routes from menu; hydrate the current URL tab. */
export function fillTabs(
    menu,
    data,
    blocks,
    currentUser,
    useSectionAsMenu
) {
    // A section that opens on its own list (Settings) has its section parents lifted out: one tab per page.
    const menuItems = getMenuSectionListItems(menu, menuItemsByName(
        menu.object,
        menu.items,
        currentUser,
        data.url,
        menu?.config
    ))
    const routes = []

    const visit = (items, depth, parentIndex) => {
        const indices = []
        ;(items || []).forEach((item) => {
            const children = menuItemsFilter(item?.subitems || [], currentUser)
            const link = normalizeConductorLink(item?.link || item?.url)
            const canNavigate = Boolean(link)
            const hasChildren = children.length > 0
            const index = routes.length
            const route = createConductorRoute(
                item,
                index,
                depth,
                parentIndex,
                link,
                canNavigate,
                hasChildren
            )
            routes.push(route)
            indices.push(index)
            if (hasChildren) {
                route.childIndices = visit(children, depth + 1, index)
            }
        })
        return indices
    }

    visit(menuItems, 0, null)

    let currentIndex = routes.findIndex((route) =>
        isCurrentMenuItem(route.item, data, useSectionAsMenu, route.link)
    )
    // A query the menu link does not have (`?q=` for the AI search, `?filters=`) is still that tab:
    // UNA returns the page url with it, so match the path when no link matches the whole url.
    if (currentIndex === -1 && !useSectionAsMenu) {
        const pagePath = normalizeConductorLink(data.url).split('?')[0]
        currentIndex = routes.findIndex((route) => !!route.link && !route.link.includes('?') && route.link === pagePath)
    }
    // The section's own page (the menu's `hub`: Settings) is none of UNA's items for the menu: its route is the
    // stand-in the navigator layout adds for a page its menu lacks, or one made here. It has no tab, is marked
    // `sectionRoot`, and its one block is the menu itself: the section's list on phones and tablets
    // (`isMenuSectionList`). Anywhere else the conductor opens the first tab instead (`isConductorRouteLeft`).
    const hub = getMenuHub(menu)
    const isRootPage = isSectionRootPage(data, hub)
    if (isRootPage && currentIndex === -1) {
        const item = { id: -1, name: hub, title: data?.name || menu?.title || '', link: hub, hideInTop: true }
        currentIndex = routes.push(createConductorRoute(item, routes.length, 0, null, hub, true, false)) - 1
    }
    const currentRoute = routes[currentIndex]
    if (currentRoute && isRootPage && isStandInMenuItem(currentRoute.item)) {
        currentRoute.sectionRoot = true
        currentRoute.hideInTop = true
        const listMenu = { ...menu, items: (menu.items || []).filter((item) => item !== currentRoute.item && item?.id !== -1) }
        applyCurrentPageToRoute(currentRoute, withSectionListBlock(data, listMenu), blocks)
    } else if (currentRoute) {
        applyCurrentPageToRoute(currentRoute, data, blocks)
    }

    return routes
}

// ---------------------------------------------------------------------------
// List rows & query key
// ---------------------------------------------------------------------------

/**
 * TanStack query key for a conductor list.
 * `tabId` is tab index on native and `pageRoute.link` on web.
 * Pass `timestamp` only on web (mount bust); omit on native so gcTime cache survives.
 */
export function conductorListQueryKey({ requestUrl, tabId, keyword, params, ts, timestamp }) {
    const key = [
        requestUrl ?? null,
        tabId ?? null,
        keyword,
        JSON.stringify(params ?? null),
        ts,
    ]
    if (timestamp !== undefined) {
        key.push(timestamp)
    }
    return key
}

/** Page JSON blocks that have a resolvable block name (no React tree). */
export function filterConductorPageBlocks(pageBlocks) {
    return (pageBlocks ?? []).filter((item) => {
        if (!item) return false
        const name = item.block
        const blockName = typeof name === 'string' ? name : name?.name
        return Boolean(blockName)
    })
}

/**
 * Center-column list rows (small web + native).
 * Desktop omits sidebar (`includeSidebar: false`); phone always appends it.
 * Order: page blocks, list items, sidebar, then `afterList` blocks (the
 * page's bottom area), as in the universal layout.
 */
export function buildConductorListRows({
    pageBlocks,
    listItems = [],
    sidebarContent,
    includeSidebar = false,
    feedType,
}) {
    const blocks = filterConductorPageBlocks(pageBlocks)
    const sidebar = includeSidebar
        ? (sidebarContent ?? []).filter(
            (item) => !item.data?.hidden_on?.includes?.('phone')
        )
        : []
    const base = [
        ...blocks.filter((item) => !item.afterList),
        ...(listItems ?? []),
        ...sidebar,
        ...blocks.filter((item) => item.afterList),
    ]
    if (!feedType) return base
    return base.map((item) =>
        item.feed_type === feedType ? item : { ...item, feed_type: feedType }
    )
}

/** True when the list has feed/profile items (not only page blocks). */
export function conductorListHasEntries(items) {
    return (items ?? []).some((item) => item.type != 'block')
}

// ---------------------------------------------------------------------------
// Lazy tab init: fetch page JSON for a tab the first time it is opened
// ---------------------------------------------------------------------------

/** In-flight page requests, keyed by link → the pending fetch promise. */
const routeInitInFlight = new Map()

/** Fetch page JSON once per link and response format; concurrent callers share the same promise. */
function fetchRoutePage(link, firstPageRequest) {
    const key = JSON.stringify([link, !!firstPageRequest, firstPageRequest?.viewer])
    const pending = routeInitInFlight.get(key)
    if (pending) return pending
    const path = '/api.php?r=system/get_page_by_request/TemplServicePages&params[]=' + link
    const header = firstPageRequest?.viewer ? 'x-neo-member-list' : 'x-neo-guest-list'
    const request = fetcher(firstPageRequest ? [path, null, null, null, { [header]: '1' }] : path)
        .finally(() => routeInitInFlight.delete(key))
    routeInitInFlight.set(key, request)
    return request
}

/**
 * Load page JSON for an uninited navigable tab and merge into routes.
 *
 * Guarded against fast tab switching: concurrent calls for the same link
 * share one request (two mounted conductors with the same tab both still get
 * their route hydrated), and a response is dropped if the tab got hydrated
 * meanwhile — addMoreData writes by index, so a late response would clobber
 * fresh state.
 */
export async function ensureRouteInited(routes, index, setRoutes, prepareData, firstPageRequest) {
    const currentRoute = routes.find((item) => item.index === index)
    if (!currentRoute || currentRoute.inited || currentRoute.canNavigate === false) {
        return
    }
    const link = resolvePageRequestLink(currentRoute.link)
    if (!link) {
        return
    }

    let sResponse
    try {
        sResponse = await fetchRoutePage(link, firstPageRequest)
    } catch {
        return
    }

    // A sign-out may return the normal guest or denial page. Don't install a
    // different member's response into the route which started this request.
    const viewer = sResponse?.data?.user?.id
    if (firstPageRequest?.viewer && viewer && String(viewer) !== String(firstPageRequest.viewer)) return
    if (!sResponse?.data) {
        return
    }

    const data = prepareData ? prepareData(sResponse.data) : sResponse.data

    const settings = getPageSettings(data?.config, getURI(currentRoute.link));

    const blocks = settings?.blocks || getBlocksFromData(data)

    const contentAndEndpoint = processUrl(data, settings?.blocks)

    addMoreData(
        contentAndEndpoint.content,
        contentAndEndpoint.endpoint,
        setRoutes,
        index,
        blocks,
        contentAndEndpoint.sidebar,
        contentAndEndpoint.leftbar,
        data,
        link,
        firstPageRequest ? { ...firstPageRequest, updatedAt: Date.now() } : undefined
    )
}

/** Merge page chrome / blocks into setRoutes. List items live in TanStack, not route.data. */
export function addMoreData(
    newItems,
    endpoint,
    setRoutes,
    index,
    blocks,
    sidebar = false,
    leftbar = false,
    pageData = null,
    expectedLink = null,
    firstPageRequest = undefined
) {
    // The fetched tab page carries the same submenu with fresh addons (e.g. a counter the server
    // reset because this tab was just opened); the tab bar was built from the first page.
    const freshAddons = {}
    const menuItems = Array.isArray(pageData?.menu?.items) ? pageData.menu.items : []
    for (const menuItem of menuItems) {
        if (menuItem?.name) freshAddons[menuItem.name] = menuItem.addon
    }
    const withFreshAddon = (route) => {
        const name = route.item?.name
        if (!name || !(name in freshAddons) || route.item.addon === freshAddons[name]) return route
        return {
            ...route,
            item: { ...route.item, addon: freshAddons[name] },
            addon: buildConductorRouteAddon(freshAddons[name], route.link),
        }
    }

    setRoutes((prevRoutes) => {
        let hasChanged = false

        const updatedRoutes = prevRoutes.map((route) => {
            if (route.index !== index) {
                const next = withFreshAddon(route)
                if (next !== route) hasChanged = true
                return next
            }

            // Late response for a tab that has since been hydrated, or whose
            // slot now holds a different page (routes rebuilt) — drop it.
            if (expectedLink !== null) {
                if (route.inited) return route
                if (resolvePageRequestLink(route.link) !== expectedLink) return route
            }

            hasChanged = true

            const updatedRoute = {
                ...withFreshAddon(route),
                guestTab: firstPageRequest?.viewer ? undefined : firstPageRequest,
                memberTab: firstPageRequest?.viewer ? firstPageRequest : undefined,
                endpoint,
                inited: true,
                data: conductorBlockItems({
                    data: (route.data || []).concat(newItems || []),
                }),
            }

            if (blocks && !route.blocks) {
                updatedRoute.blocks = blocks
            }

            if (pageData && !route.pageData) {
                updatedRoute.pageData = pageData
            }

            if (pageData?.config && !route.config) {
                updatedRoute.config = pageData?.config
            }

            if (sidebar) {
                updatedRoute.sidebar = sidebar
            }
            if (leftbar) {
                updatedRoute.leftbar = leftbar
            }

            return updatedRoute
        })

        return hasChanged ? updatedRoutes : prevRoutes
    })
}

// ---------------------------------------------------------------------------
// Page JSON parsing: UNA page → content / endpoint / sidebar / leftbar
// ---------------------------------------------------------------------------

/** Resolve block content from page elements (browse vs generic block). */
export function getContent(data, block) {
    const blockName = block.name
    if (!data || !data.elements || typeof data.elements !== 'object') {
        return { data: null, type: 'block', block }
    }
    const b = findElementBySource(data, blockName, (element) => !!element.content)

    return b?.content[0]?.type === 'browse' && !block.sidebar && !block.leftbar
        ? {
            data: b.content[0].data,
            type: 'browse',
            designbox: b.config_api?.designbox,
            bg_hidden_on: b.bg_hidden_on,
            list_block: isSearchResultsBlock(b) ? listBlockShell(b) : undefined,
            titleBlock: browseTitleBlock(b),
        }
        : { data: b, type: 'block', block: block }
}

/** A replacement list owns its heading, wrapper and first page, even when a field is absent. */
function processEndpoint(b) {
    return {
        params: b.data.params,
        ...(b.data.guest_first_page ? { guestPage: b.data } : null),
        ...(b.data.member_first_page_for ? { memberPage: b.data } : null),
        request_url: b.data.request_url,
        filters: b.data.filters,
        finished: false,
        unit: b.data.unit,
        module: b.data.module,
        ...(b.designbox ? { designbox: b.designbox } : null),
        ...(b.bg_hidden_on ? { bg_hidden_on: b.bg_hidden_on } : null),
        // A search's results block, drawn around the list (listBlockShell).
        ...(b.list_block ? { block: b.list_block } : null),
        ...(b.titleBlock ? { titleBlock: b.titleBlock } : null),
        // UNA's words and buttons for the list when it comes back empty (BxDolEmptyState).
        ...(b.data.empty_state ? { empty_state: b.data.empty_state } : null),
    }
}

/** Keep the first page tied to the endpoint UNA supplied. */
function endpointFromBrowsePayload(payload) {
    if (!payload?.request_url) return payload ?? null
    return {
        params: payload.params,
        ...(payload.guest_first_page ? { guestPage: payload } : null),
        ...(payload.member_first_page_for ? { memberPage: payload } : null),
        request_url: payload.request_url,
        filters: payload.filters,
        finished: false,
        unit: payload.unit,
        module: payload.module,
        ...(payload.designbox ? { designbox: payload.designbox } : null),
        ...(payload.bg_hidden_on ? { bg_hidden_on: payload.bg_hidden_on } : null),
        ...(payload.block ? { block: payload.block } : null),
        ...(payload.titleBlock ? { titleBlock: payload.titleBlock } : null),
        // As processEndpoint: UNA's words and buttons for the list when it comes back empty.
        ...(payload.empty_state ? { empty_state: payload.empty_state } : null),
    }
}

/** Merge a browse block into the endpoint. */
function processBrowse(acc, b) {
    acc.endpoint = processEndpoint(b)
    return acc
}

/** Append a non-browse block into an accumulator content array. */
function processContent(acc, b) {
    if (b?.data?.id || b.block?.id) {
        return [
            ...acc.content,
            { ...b, id: `block-${b.data?.id || b.block?.id}`, type: 'block' },
        ]
    }
    return acc.content
}

/**
 * Split parsed layout cells into content blocks vs browse endpoint. With `browseAsBlocks` (the
 * right column) a browse block is drawn as a block like any other, e.g. "Featured" next to the
 * list, instead of becoming an endpoint that nothing there renders.
 */
function mapLayoutBlocks(items = [], { browseAsBlocks = false } = {}) {
    const list = Array.isArray(items) ? items : []
    const getFirstContentType = (item) => item?.content?.[0]?.type

    const content = list
        .filter(item => {
            const type = getFirstContentType(item)
            return type && (browseAsBlocks || (type !== 'browse' && type !== 'browse_list'))
        })
        .map(block => ({
            data: block,
            id: `block-${block?.id}`,
            type: 'block',
            block: { name: block?.source },
        }))
    if (browseAsBlocks) return { content, endpoint: undefined }
    const browseBlock = list.find(item => {
        const type = getFirstContentType(item)
        return type === 'browse' || type === 'browse_list'
    })
    const payload = browseBlock?.content?.[0]?.data
    // The browse block's App config styles the list: its card per breakpoint (`paddingForList`),
    // without the screen sizes Studio's "Background hidden on" lists.
    const designbox = browseBlock?.config_api?.designbox
    const bgHiddenOn = browseBlock?.bg_hidden_on
    // A search's results keep their block, as on the site: title, background and padding (listBlockShell).
    const block = payload && isSearchResultsBlock(browseBlock) ? listBlockShell(browseBlock) : null
    const titleBlock = browseTitleBlock(browseBlock)
    if (!payload || (!designbox && !bgHiddenOn && !block && !titleBlock)) return { content, endpoint: payload }
    return {
        content,
        endpoint: {
            ...payload,
            ...(designbox ? { designbox } : null),
            ...(bgHiddenOn ? { bg_hidden_on: bgHiddenOn } : null),
            ...(block ? { block } : null),
            ...(titleBlock ? { titleBlock } : null),
        },
    }
}

/**
 * A search page's results block (UNA's `get_results` service, the Search tab of a section). The site
 * shows it as a titled block ("Search results"); other lists stay bare in the apps.
 */
export const isSearchResultsBlock = (block) => block?.source === 'system:get_results'

// Keep the original block settings separate from the search results wrapper.
// The list still owns its rows, paging and surface.
function browseTitleBlock(block) {
    return block?.title && !isSearchResultsBlock(block) ? listBlockShell(block) : undefined
}

/**
 * What BlockWrapper needs to draw a list's block around it: the block without its content (the list
 * renders that), with its App config. On the endpoint as `block`; ListBody wraps the list in it.
 */
export function listBlockShell(block) {
    const shell = { ...block, config: block?.config_api || null }
    delete shell.content
    delete shell.content_empty
    return shell
}

/**
 * Build content/endpoint/sidebar/leftbar from layout_parsed page data.
 *
 * The top and bottom areas join the center column, like the rows of the
 * universal layout: top blocks above the center blocks, bottom blocks after
 * the list (marked `afterList`, see buildConductorListRows). The list is the
 * center's browse block; the top's or the bottom's only when the center has
 * none (the person profile keeps its timeline in the top area).
 *
 * An `entity_cover` block stays in its cell. The page header cover is a
 * separate payload, `cover_block`, and does not replace this block.
 */
function processParsedUrl(data) {
    const elements = data?.elements || {}
    const cell = (name, options) => {
        const items = Array.isArray(elements[name]) ? elements[name] : []
        return mapLayoutBlocks(items, options)
    }
    const cellTop = cell('cell_top')
    const cellCenter = cell('cell_center')
    const cellBottom = cell('cell_bottom')
    const cellRight = cell('cell_right', { browseAsBlocks: true })
    const cellLeft = cell('cell_left')
    const browsePayload = cellCenter.endpoint ?? cellTop.endpoint ?? cellBottom.endpoint
    // A filter form (block App config `use_as_filter`, e.g. a Search tab's form) belongs with the
    // left column whichever cell UNA puts it in: beside the list from lg, above it below.
    const isFilter = isLeftColumnFilterForm
    const centerContent = [...cellTop.content, ...cellCenter.content]
    return {
        content: [
            ...centerContent.filter((item) => !isFilter(item)),
            ...cellBottom.content.map((item) => ({ ...item, afterList: true })),
        ],
        endpoint: endpointFromBrowsePayload(browsePayload),
        sidebar: { endpoint: cellRight.endpoint, content: cellRight.content },
        leftbar: { endpoint: cellLeft.endpoint, content: [...cellLeft.content, ...centerContent.filter(isFilter)] },
    }
}

/**
 * Derive list content, browse endpoint, sidebar and leftbar from page JSON.
 *
 * Two page formats come from UNA:
 * - `layout_parsed` — cells already split into top / left / center / right /
 *   bottom; each cell is a list of blocks. Handled by `processParsedUrl`.
 * - classic — a flat `elements` map plus a `blocks` config that says which
 *   block is sidebar / leftbar / hidden. Walked here.
 *
 * Parsed pages use the first central browse block, then try the top and bottom.
 * Classic pages keep the last central browse endpoint. Each non-browse
 * block becomes a `{ type: 'block' }` row for its column.
 */
export function processUrl(data, blocks) {
    if (data.layout_parsed) {
        return processParsedUrl(data)
    }
    if (!blocks) blocks = getBlocksFromData(data)

    const contentAndEndpoint = Object.values(blocks).reduce(
        (acc, block) => {
            const b = getContent(data, block)

            if (block.leftbar) {
                acc.leftbar.content = processContent(acc.leftbar, b)
            }
            else {
                if (b.type === 'browse' && !block.sidebar) {
                    acc = processBrowse(acc, b)
                } else {
                    if (block.sidebar) {
                        acc.sidebar.content = processContent(acc.sidebar, b)
                    }
                    if (!block.sidebar || block.list) {
                        if (!block.hidden && !block.leftbar)
                            acc.content = processContent(acc, b)
                    }
                }
            }
            return acc
        },
        {
            content: [],
            endpoint: null,
            sidebar: { endpoint: null, content: [] },
            leftbar: { endpoint: null, content: [] },
        }
    )
    return contentAndEndpoint
}

// ---------------------------------------------------------------------------
// List presentation: counters, unit type, skeleton key
// ---------------------------------------------------------------------------

/** Nav counter payload from addon count + conductor show_nav_counters setting. */
export function getAddon(addon) {
    return resolveConductorAddon(addon, appSetting('conductor', 'show_nav_counters'));
}

/** First non-sidebar block unitType on the current route. */
export const getUnitType = (currentRoute) =>
    Object.values(currentRoute?.blocks ?? {}).find(
        (b) => !b.sidebar && b.unitType
    )?.unitType

/** Resolve list unitType for ItemRenderer / skeletons (web + native). */
export function resolveConductorUnitType(route) {
    const type = getUnitModeBySource(route?.endpoint)
    return type === 'default' ? getUnitType(route) : type
}

/**
 * Skeleton key for getSkeletonForList — same rules on web and native.
 * Prefer endpoint override, then module/unit. Pair with unitType only when
 * browse.skeletons remaps it (friends → bx_persons); otherwise keep base.
 */
export function resolveConductorSkeletonKey(route, skeletonProp, unitType) {
    const fromEndpoint = getSkeletonByEndPoint(route)
    if (fromEndpoint) return fromEndpoint
    const baseSkeleton =
        skeletonProp ||
        route?.endpoint?.module ||
        route?.endpoint?.unit
    if (!unitType || !baseSkeleton) return baseSkeleton
    const map = appSetting('browse', 'skeletons') || {}
    return map[unitType] ? [baseSkeleton, unitType] : baseSkeleton
}

// ---------------------------------------------------------------------------
// Left column: menus vs filters, exclusions, form restore
// ---------------------------------------------------------------------------

/** Re-apply stored filter form values into pageData form inputs. */
export function pageDataWithRestoredFormValues(pageData, formValues) {
    if (!pageData?.elements || !formValues || Object.keys(formValues).length === 0) {
        return pageData
    }
    const elements = JSON.parse(JSON.stringify(pageData.elements))
    const visit = (node) => {
        if (!node || typeof node !== 'object') return
        if (Array.isArray(node)) {
            node.forEach(visit)
            return
        }
        if (
            (node.type === 'form' || node.content_type === 'form') &&
            node.data?.inputs
        ) {
            Object.keys(formValues).forEach((key) => {
                if (!node.data.inputs[key]) return
                node.data.inputs[key].value = formValues[key]
            })
        }
        Object.values(node).forEach(visit)
    }
    visit(elements)
    return { ...pageData, elements }
}

/** Normalize a left-column link item for DropdownMenu. */
export function normalizeLeftColumnMenuItem(item, index) {
    const rawLink = item?.url || item?.link || ''
    const link =
        rawLink && rawLink !== 'javascript:void(0)'
            ? rawLink.startsWith('/')
                ? rawLink
                : `/${rawLink}`
            : ''
    return {
        id: item?.id ?? item?.name ?? index,
        title: item?.title || item?.name || '',
        icon: item?.icon || 'Circle',
        link,
    }
}

/** Extract dropdown link items from a left-column menu/categories block. */
export function getDropdownItemsFromLeftColumnBlock(blockItem) {
    const elements = blockItem?.data?.content
    if (!Array.isArray(elements)) return []

    return elements
        .flatMap((el) => {
            const type = el?.type || el?.content_type
            if (type === 'menu') {
                const items = el?.data?.content?.items ?? el?.content?.items ?? []
                return items.map(normalizeLeftColumnMenuItem)
            }
            if (type === 'categories_list') {
                const items = Array.isArray(el?.data)
                    ? el.data
                    : Array.isArray(el?.data?.content)
                        ? el.data.content
                        : []
                return items.map(normalizeLeftColumnMenuItem)
            }
            if (
                Array.isArray(el?.data) &&
                el.data[0] &&
                (el.data[0].url || el.data[0].link || el.data[0].name || el.data[0].title)
            ) {
                return el.data.map(normalizeLeftColumnMenuItem)
            }
            return []
        })
        .filter((item) => item.title)
}

/** Left-column blocks visible at the current screen tier (not hidden_on / not excluded). */
export function getMobileLeftColumnItems(leftColumnContent = [], excludedIds = null, visibility = {}) {
    return filterMobileLeftColumnItems(leftColumnContent, excludedIds, {
        tier: visibility?.tier ?? 'phone',
        isApp: Boolean(visibility?.isApp),
    })
}

/**
 * A filter form (block App config `use_as_filter`, a Search tab's form): beside the list while the
 * left panel is on screen, above the list below it, full width, as UNA's site stacks its columns.
 * It is the page's main control, so it is never tucked away in the Filters sheet.
 */
export const isLeftColumnFilterForm = (item) => !!item?.data?.config_api?.use_as_filter

/**
 * Split left column into top-menu dropdowns vs filter-sheet blocks. Filter forms are neither: they
 * stay in the list (see isLeftColumnFilterForm). Blocks hidden on the current screen tier are dropped.
 */
export function partitionLeftColumn(leftColumnContent = [], layoutName, visibility = {}) {
    const { menuBlocks, filterBlocks } = partitionVisibleLeftColumn(
        leftColumnContent, layoutName, item => getDropdownItemsFromLeftColumnBlock(item).length > 0, visibility
    )
    return { menuBlocks, filterBlocks }
}

/**
 * Ids that should not also render in the main list.
 * Left panel on screen (web, `isDesktop`): nothing excluded, the panel shows its blocks.
 * Navigator: exclude blocks unless they stack above the list. Else: menu + filter blocks only.
 */
export function getLeftColumnExcludedFromMainIds({
    layoutName,
    leftColumnContent = [],
    menuBlocks = [],
    filterBlocks = [],
    isDesktop = false,
}) {
    if (isDesktop) return new Set()
    if (layoutName === 'navigator') {
        return new Set(
            leftColumnContent
                .filter((item) => !stacksAboveList(item))
                .map((item) => item?.id)
                .filter((id) => id != null)
        )
    }
    return new Set(
        [...menuBlocks, ...filterBlocks]
            .map((item) => item?.id)
            .filter((id) => id != null)
    )
}

/**
 * Whether a conductor route actually has a right column to render: either
 * explicit right-sidebar items, or a `browse_sidebar` block that exists with
 * non-empty content in `route.pageData` (matching `BlockByName`). Prevents an
 * empty right panel when UNA's legacy `config_api` names a disabled sidebar block.
 */
export function hasConductorRightColumn(route) {
    if (route?.sidebar?.content?.length > 0) return true
    const browseSidebar = route?.blocks?.browse_sidebar
    if (!browseSidebar) return false
    const source = typeof browseSidebar === 'string' ? browseSidebar : browseSidebar?.name
    if (!source) return false
    if (source.includes('static')) return true
    return Boolean(findElementBySource(route?.pageData, source, hasNonEmptyContent))
}

/** Which side columns exist, as the `layouts` settings key suffix: 'c' | 'c-r' | 'l-c' | 'l-c-r'. */
export function getConductorLayoutCols(hasLeft, hasRight) {
    if (hasLeft && hasRight) return 'l-c-r'
    if (hasLeft) return 'l-c'
    if (hasRight) return 'c-r'
    return 'c'
}

/**
 * Web column config (sizes, `breakpoint`, `responsive`): the page's own
 * `layouts` entry, else the generic one for this column combination.
 * If a page entry only declares 2 columns (`left` + `center`) on a site that
 * enabled a right column (`l-c-r`), fall back to `cols-${layoutCols}` so the
 * right panel is still configured cleanly.
 */
export function getConductorColumnsConfig(uri, layoutCols) {
    const pageConfig = appSetting('layouts', uri)
    if (pageConfig) {
        const needsRight = Boolean(layoutCols?.includes('r'))
        const hasRight = Boolean(pageConfig.cells?.right)
        if (!pageConfig.cells || !needsRight || hasRight) {
            return pageConfig
        }
    }
    return appSetting('layouts', `cols-${layoutCols}`)
}

/**
 * Side column is on screen at `breakpointName` (from `useBreakpointName`).
 * The panel is CSS-hidden below its `breakpoint`, and the list shows the
 * column's blocks inline exactly when this is false — both must agree, or a
 * width range ends up with the blocks in neither place.
 */
export function isConductorColumnShown(breakpoint, breakpointName) {
    const minWidth = LAYOUT_BREAKPOINTS[breakpoint]
    if (!minWidth) return false
    return (LAYOUT_BREAKPOINTS[breakpointName] ?? 0) >= minWidth
}

// ---------------------------------------------------------------------------
// Filters: form values → endpoint params
// ---------------------------------------------------------------------------

/** Form object → [{ name, value }] for conductor filter params. */
export function formValuesToFilterEntries(values = {}) {
    const filterValues = []
    for (const key in values) {
        filterValues.push({
            name: key,
            value: Array.isArray(values[key])
                ? values[key].join(',')
                : values[key],
        })
    }
    return filterValues
}

/**
 * Apply filter entries to one route. Returns next routes array, or `routes`
 * unchanged when filters are identical (and optional raw form matches).
 */
export function patchConductorRouteFilters(
    routes,
    routeIndex,
    filterEntries,
    rawFormValues
) {
    if (!routes?.[routeIndex]?.endpoint?.params) return routes

    const filters = {}
    filterEntries.forEach((v) => {
        filters[v.name] = v.value
    })

    // Structural compare, not JSON.stringify: the form and UNA may emit the
    // same filters with keys in a different order, and that must not refetch.
    const currentFilters = routes[routeIndex]?.endpoint?.params?.filters || {}
    if (
        deepEqual(currentFilters, filters) &&
        (rawFormValues == null ||
            deepEqual(routes[routeIndex]?.endpoint?.filterFormValues, rawFormValues))
    ) {
        return routes
    }

    const next = [...routes]
    next[routeIndex] = {
        ...next[routeIndex],
        data: conductorBlockItems(next[routeIndex]),
        endpoint: {
            ...next[routeIndex].endpoint,
            finished: false,
            params: {
                ...next[routeIndex].endpoint.params,
                filters,
                start: 0,
            },
            ...(rawFormValues != null ? { filterFormValues: rawFormValues } : {}),
        },
    }
    return next
}
