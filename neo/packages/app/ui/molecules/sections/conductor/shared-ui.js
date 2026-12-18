import { guestCardPriority, splitGuestGridRows } from 'app/lib/browse-query/guest-page'
import { useCallback, useContext, useMemo, memo } from 'react'
import { useCurrentUserStore } from 'app/context/user'
import { conductorTabHref } from 'app/lib/conductor-route-match'
import { opensInThisTab } from 'app/lib/navigation/same-tab-click'
import { View, Row, Pressable } from 'app/design/view'
import { Text } from 'app/design/typography'
import { Icon } from 'app/ui/atoms/icon'
import DropdownMenu, { DropdownMenuOpenContext } from 'app/ui/atoms/dropdown-menu'
import UniList from 'app/ui/atoms/unilist'
import { BlockByName, BlockByData } from 'app/components/block'
import { BlockWrapper } from 'app/components/block-wrapper'
import { decodeTextNode, findElementById, hasNonEmptyContent, isWeb } from 'app/lib/util'
import { ItemRenderer } from 'app/components/item-renderer'
import { NeoButton } from 'app/design/controls'
import { cueAttributes, PressCueContext } from 'app/lib/sound'
import { useTranslation } from 'react-i18next'
import { getSkeletonForList, getSkeletonPreview, skeletonSlotsForLayout } from 'app/lib/skeleton-helpers'
import { useDelayedFlag, useShownWhileLoading } from 'app/lib/hooks/use-delayed-flag'
import { resolveBrowseEmptyState, shouldShowEmptyState } from 'app/lib/browse-query'
import { emptyProfileFeedFirst } from 'app/lib/browse-query/guest-page'
import { layoutForList, paddingForList } from 'app/customization/functions'
import {
    isUnifiedCardListEndpoint,
    UNIFIED_CARD_LIST_PAGE_SURFACE_CLASS,
    UNIFIED_CARD_LIST_SURFACE_CLASS,
} from 'app/lib/list-layout'
import { usePageListEndpoint } from 'app/ui/molecules/page/page-chrome'
import { useScreenTier } from 'app/context/measure'
import { useInplacePage } from 'app/context/inplace-edit'
import { inplaceItemMarks } from 'app/components/elements/inplace-edit/inplace-marks'
import {
    getAddon,
    getDropdownItemsFromLeftColumnBlock,
    hasConductorSubitems,
    buildCompactNavEntries,
    buildSubitemsDropdownItems,
    isSubitemsDropdownActive,
    conductorHref,
    pageDataWithRestoredFormValues,
    resolveConductorUnitType,
    resolveConductorSkeletonKey,
    getMobileLeftColumnItems,
    buildConductorListRows,
    filterConductorPageBlocks,
    conductorListHasEntries,
    registeredComponent,
} from './helpers'
import {
    resolveChromeInsetClasses,
    resolveResultsShellInsetClasses,
    resolveRowBlockInsetClasses,
} from './layout-spacing'

/*
 * ============================================================================
 * Cross-platform presentation for the Conductor: everything that looks the
 * same on web and native. Platform files (`web-ui.js`, `native-ui.js`) wrap
 * these; nothing here touches routes, the query or the URL.
 *
 *   LeftColumnContent / ListForm / FiltersButton   left-column & filter blocks
 *   MenuTrigger / LeftColumnMenuDropdown           dropdown pills
 *   TabItem / TabList / CompactNav                 the tabs themselves
 *   useListScene / ListScene                       rows + skeletons + UniList
 * ============================================================================
 */

/** Block name for BlockByName: string entry or object from UNA leftbar JSON. */
function resolveLeftColumnBlockName(block) {
    if (typeof block === 'string') return block
    return block?.block ?? block?.data?.source ?? null
}

/** Stable React key for a left-column block; falls back to position. */
function leftColumnBlockKey(block, index) {
    if (typeof block === 'string') return block
    return block?.id ?? block?.data?.id ?? block?.block ?? index
}

/**
 * The page element a left-column item stands for, found by its block id: a
 * page can hold several blocks from one service (same `source`, other params),
 * and a lookup by source would render the first one each time. Searched in
 * `pageData`, not taken from the item, so restored filter values apply.
 * `undefined` when the item has no id or `pageData` lacks it.
 */
function leftColumnElement(block, pageData) {
    if (!block || typeof block !== 'object') return undefined
    return findElementById(pageData, block.data?.id) ?? undefined
}

/**
 * Shared left-column / filters block list (native sheet + web sidebar/mobile).
 * Pass `route` to read UNA `route.leftbar.content`; `items` overrides that list.
 */
export const LeftColumnContent = memo(function LeftColumnContent({
    items: itemsProp,
    route,
    data,
    onChange,
    onFormSubmit,
    saveOnChanges = false,
    restoreFormValues = false,
    className = 'gap-y-4',
    menuItemsClassName,
}) {
    const items = itemsProp ?? route?.leftbar?.content ?? []
    if (!items.length) return null

    const pageData = restoreFormValues
        ? pageDataWithRestoredFormValues(
              route?.pageData,
              route?.endpoint?.filterFormValues
          )
        : (data ?? route?.pageData)

    const blockProps = {
        onChange,
        onFormSubmit,
        saveOnChanges,
        sidebar: true,
        ...(menuItemsClassName ? { itemsClassName: menuItemsClassName } : null),
    }

    return (
        <View className={className}>
            {items.map((block, index) => {
                const configuredName = resolveLeftColumnBlockName(block)
                const name = route?.initialGuestProfile && configuredName && typeof configuredName === 'object'
                    ? { ...configuredName, initialGuestProfile: true }
                    : configuredName
                if (!name) return null
                const element = leftColumnElement(block, pageData)
                // Same rule as BlockByName: a block with no content renders nothing.
                if (element && !hasNonEmptyContent(element)) return null
                return (
                    <View key={`lb-${leftColumnBlockKey(block, index)}`}>
                        {element ? (
                            <BlockByData
                                data={element}
                                name={name}
                                uri={pageData?.uri}
                                url={pageData?.url}
                                {...blockProps}
                            />
                        ) : (
                            <BlockByName name={name} data={pageData} {...blockProps} />
                        )}
                    </View>
                )
            })}
        </View>
    )
})

/** Filter form above the list (native header + web sibling). */
export function ListForm({ route, onChange, className = 'w-full' }) {
    const Form = registeredComponent('element', 'form')
    const formProps = route?.endpoint?.filters
    if (!Form || !formProps) return null
    const formUrl = route?.link || route?.pageData?.url
    return (
        <View className={className || 'w-full'}>
            <Form
                {...formProps}
                key={formUrl ? `form-${formUrl}` : 'form'}
                name={formProps.name}
                url={formUrl}
                onChange={onChange}
            />
        </View>
    )
}

/** Open the shared Filters bottom sheet (platform snapPoints / modal differ). */
export function openFiltersSheet(
    setBottomSheetData,
    { t, content, snapPoints, modal = false }
) {
    setBottomSheetData({
        title: t('Filters'),
        content,
        showClose: true,
        snapPoints,
        ...(modal ? { modal: true } : {}),
    })
}

/**
 * Filters trigger: under the tab bar on native; in the tab row on the web, where it takes the
 * tab pills' look (`style` / `image`, see TabBar in web-ui.js).
 */
export function FiltersButton({
    onPress,
    visible = true,
    className = 'items-start px-3 py-2',
    style,
    image,
}) {
    const { t } = useTranslation()
    if (!visible) return null
    return (
        <View className={className}>
            <NeoButton
                label={t('Filters')}
                controlSize="small"
                borderShape="capsule"
                {...(style ? { style } : null)}
                {...(image ? { image } : null)}
                onPress={onPress}
            />
        </View>
    )
}

/*
 * ============================================================================
 * Dropdown triggers — the pill with a chevron that opens a DropdownMenu.
 * Used both for left-column menus and for tabs that have sub-items.
 * ============================================================================
 */

/**
 * Pill-shaped dropdown trigger. Highlights while the menu is open (via
 * DropdownMenuOpenContext) or when `isActive` says the selection is inside.
 * `compact` truncates the title.
 */
function MenuTrigger({ title, icon, isActive = false, compact = false }) {
    const isOpen = useContext(DropdownMenuOpenContext) ?? false
    const showIcon = Boolean(icon)
    const highlighted = isOpen || isActive
    return (
        <Row
            className={`items-center h-9 px-2 gap-1 rounded-full shrink-0 web:cursor-pointer ${
                highlighted ? 'bg-muted' : 'web:hover:bg-muted/50'
            }`}
        >
            {showIcon ? (
                <Icon icon={icon} size={16} className="text-secondary-foreground shrink-0" />
            ) : null}
            <Text
                numberOfLines={compact ? 1 : undefined}
                className={`text-sm font-semibold text-card-foreground ${
                    compact ? 'max-w-40' : 'whitespace-nowrap'
                }`}
            >
                {title}
            </Text>
            <Icon
                icon={isOpen ? 'ChevronUp' : 'ChevronDown'}
                size={16}
                className="text-muted-foreground shrink-0"
            />
        </Row>
    )
}

/**
 * A left-column block flagged `use_as_menu` (categories, sub-navigation),
 * rendered as a dropdown next to the tabs instead of as a block in the column.
 * Items are plain links — selecting one navigates.
 */
export function LeftColumnMenuDropdown({ blockItem, t }) {
    const items = useMemo(
        () => getDropdownItemsFromLeftColumnBlock(blockItem),
        [blockItem]
    )
    if (!items.length) return null

    const title = t(blockItem?.data?.title || 'Menu')
    const icon = blockItem?.data?.config_api?.icon || 'LayoutGrid'

    // Web: a NeoButton like the tab pills beside it (glass, small capsule), so it follows the
    // header band's colour scheme too; the chevron says it opens a menu.
    if (isWeb)
        return (
            <DropdownMenu
                items={items}
                mode="popup"
                triggerAccessibilityLabel={title}
                buttonProps={{
                    label: title,
                    image: 'ChevronDown',
                    imagePlacement: 'trailing',
                    style: 'glass',
                    controlSize: 'small',
                    borderShape: 'capsule',
                }}
            />
        )

    return (
        <DropdownMenu
            items={items}
            mode="popup"
            triggerAccessibilityLabel={title}
        >
            <MenuTrigger title={title} icon={icon} />
        </DropdownMenu>
    )
}

/*
 * ============================================================================
 * Tabs: single pills, the flat list, and the compact (nested) variant.
 * ============================================================================
 */

/** Counter badge on a tab ("3 new"). Red when the addon is flagged primary. */
export function Addon({ item }) {
    const addon = getAddon(item?.addon)
    if (!addon) return null
    const isObj = typeof addon === 'object'
    const isPrimary = isObj && addon.variant === 'primary'
    const addonText = isObj ? addon.text : addon
    if (!addonText) return null
    return (
        <Text className={`${isPrimary ? 'bg-destructive text-white' : 'bg-secondary text-secondary-foreground'} rounded-full px-2 py-0.5 text-center items-center text-xs font-semibold tabular-nums`}>
            {addonText}
        </Text>
    )
}

/**
 * A parent tab with children, shown as a dropdown of its child tabs.
 * Selecting a child switches the tab (via `onSelect`), same as a pill press.
 */
function SubitemsDropdown({ route, routes, selectedIndex, onSelect, t }) {
    const items = buildSubitemsDropdownItems(route, routes, selectedIndex)
    const isActive = isSubitemsDropdownActive(route, routes, selectedIndex)

    if (!items.length) return null

    return (
        <DropdownMenu
            items={items}
            title={t(route.title)}
            triggerAccessibilityLabel={t(route.title)}
            onSelect={(item) => {
                const next = item?.route || routes[item?.routeIndex]
                if (next) onSelect(next)
            }}
        >
            <MenuTrigger
                title={t(route.title)}
                icon={route.icon}
                isActive={isActive}
                compact
            />
        </DropdownMenu>
    )
}

export function useGuestTabHref(item) {
    const isGuest = useCurrentUserStore((state) => !state.currentUser)
    return isWeb && isGuest ? conductorTabHref(item) : undefined
}

// `lg:hidden` tabs (About, Profile) give way to the web sidebar on wide screens. The apps have no
// sidebar, so on an iPad (lg width) they stay.
const tabClass = (item) => {
    const cls = item?.menu_settings?.class || ''
    return isWeb ? cls : cls.replace(/(^|\s)lg:hidden(?=\s|$)/g, ' ')
}

/**
 * One top-tab pill. Click policy stays outside (`onPress(item, event)`).
 */
export function TabItem({ item, selectedIndex, onPress }) {
    const MenuItemSubmenu = registeredComponent('menu-item', 'submenu')
    // The operator's edit mode marks the tab for its overlay, as UNA's site (the menu is marked around the tabs).
    const marks = useInplacePage() ? inplaceItemMarks(item?.item) : {}

    const tabHref = useGuestTabHref(item)
    if (item?.item?.id === 'hidden') return null

    const rawHref = item.canNavigate === false ? '' : item.link || item.key
    const href = conductorHref(rawHref)

    const handlePress = (event) => {
        if (tabHref && !opensInThisTab(event)) return
        event?.preventDefault?.()
        onPress?.(item, event)
    }

    if (item.icon === '*') {
        return (
            <View className={tabClass(item)}>
                <Pressable
                    href={tabHref}
                    accessibilityRole="link"
                    accessibilityLabel={decodeTextNode(item.title)}
                    onPress={handlePress}
                    {...cueAttributes('select')}
                >
                    <Text className="text-base font-medium text-card-foreground">
                        {item.title}
                    </Text>
                </Pressable>
            </View>
        )
    }

    if (!MenuItemSubmenu) return null

    // A top tab selects (Cuelume: tabs and segmented controls), not a plain tap.
    return (
        <View className={tabClass(item)} {...marks}>
            <PressCueContext.Provider value="select">
                <MenuItemSubmenu
                    title={item.title}
                    pressed={item.index == selectedIndex}
                    disabled={item?.item?.disabled}
                    addon={getAddon(item.addon)}
                    href={tabHref || href}
                    linkTab={!!tabHref}
                    onPress={handlePress}
                    item={item}
                />
            </PressCueContext.Provider>
        </View>
    )
}

/** `TabItem` in a wrapper View; the wrapper class differs per platform. */
function TabPill({ item, selectedIndex, onPress, className }) {
    return (
        <View className={className || undefined}>
            <TabItem
                item={item}
                selectedIndex={selectedIndex}
                onPress={onPress}
            />
        </View>
    )
}

/**
 * Flat or compact top-tab list. Does not own URL / history — caller passes onSelect.
 *
 * @param {string} [itemWrapperClassName] — native uses flex-none wrapper; web often ''
 */
export function TabList({
    routes,
    index,
    onSelect,
    itemWrapperClassName = 'flex-none items-center justify-center',
}) {
    const useCompactNav = hasConductorSubitems(routes)
    const visibleRoutes = routes.filter((item) => item.hideInTop != true)

    if (useCompactNav) {
        return (
            <CompactNav
                routes={routes}
                index={index}
                onSelect={onSelect}
            />
        )
    }

    if (!visibleRoutes.length) return null

    return visibleRoutes.map((item) => (
        <TabPill
            key={`tab-${item.index}`}
            item={item}
            selectedIndex={index}
            onPress={onSelect}
            className={itemWrapperClassName}
        />
    ))
}

/**
 * Tab row for nested menus: root tabs without children are pills, root tabs
 * with children become `SubitemsDropdown`s. Children never appear at the top
 * level — they are reachable only through their parent's dropdown.
 */
export function CompactNav({ routes, index, onSelect }) {
    const { t } = useTranslation()
    if (!hasConductorSubitems(routes)) return null

    const entries = buildCompactNavEntries(routes)
    if (!entries.length) return null

    return (
        <Row className="items-center gap-2 shrink-0">
            {entries.map((entry) => {
                if (entry.type === 'dropdown') {
                    return (
                        <SubitemsDropdown
                            key={`dd-${entry.route.index}`}
                            route={entry.route}
                            routes={routes}
                            selectedIndex={index}
                            onSelect={onSelect}
                            t={t}
                        />
                    )
                }
                return (
                    <TabPill
                        key={`pill-${entry.route.index}`}
                        item={entry.route}
                        selectedIndex={index}
                        onPress={onSelect}
                        className="flex-none items-center justify-center"
                    />
                )
            })}
        </Row>
    )
}

/*
 * ============================================================================
 * The list scene: rows, skeletons, empty state and the chrome around UniList.
 * Both platforms feed their own list state in and get a configured UniList out.
 * ============================================================================
 */

/** Stable default so a missing `listItems` does not re-run every memo. */
const EMPTY_LIST_ITEMS = []
/** Skeletons show only when the list takes longer than this (Browse uses the same). */
const SKELETON_DELAY_MS = 250
/** Holds the list hidden, drawing nothing, until the skeletons are due. */
const BLANK_PRELOAD = <View />

/**
 * Shared conductor center-list chrome (native + small web).
 * Query / snackbar / page header stay in the platform shells.
 *
 * Turns a route + list state into everything `ListBody` needs to render:
 * - `rows`      page blocks + list items (+ sidebar blocks on phone), in order
 * - `renderItem` ItemRenderer bound to this route's unit / module
 * - `Preload`   skeleton matching the resolved unit type
 * - `chrome`    the filter form and mobile left-column blocks above the rows
 * - `showPreload` / `showNoContent`  the two non-list states
 *
 * @param {object}  opts
 * @param {object}  opts.route          Route whose list this is.
 * @param {string}  [opts.skeleton]     Skeleton override.
 * @param {string}  [opts.unitMode]     Forwarded to ItemRenderer.
 * @param {number}  [opts.skeletonCount=1]
 * @param {array}   [opts.listItems]    Rows from the query.
 * @param {boolean} [opts.includeSidebar=false]  Append sidebar blocks (phone).
 * @param {boolean} [opts.showMobileLeftColumn]  Render left-column blocks above.
 * @param {Set}     [opts.leftColumnExcludedFromMainIds]  Blocks shown elsewhere.
 * @param {Function} [opts.onFormChangedValues]
 * @param {string}  [opts.leftColumnClassName]
 * @param {string}  [opts.blockClassName]  Extra side-inset classes for page blocks outside a list
 *        margin (web: the navigator's 16px side inset, see TabScene).
 * @param {string}  [opts.blockTopClassName]  Top-inset class applied once to the topmost block or
 *        chrome item above a navigator list on web (TabSceneColumns skips `sm:pt-4` there).
 * @param {boolean} [opts.isInited=true]   Route has its page JSON.
 * @param {boolean} [opts.listReady=true]  Query settled at least once.
 * @param {boolean} [opts.refreshing=false]
 * @param {boolean} [opts.hasNextPage]
 * @param {boolean} [opts.isPending=false]
 * @param {boolean} [opts.preloadWhenEmpty=false]  Native: keep skeletons until
 *        the first rows land, even when `listReady` is already true.
 * @param {boolean} [opts.hideEmptyMsg=false]  UNA says the list is empty only because
 *        nothing was asked for yet (a search page before its form is used): no "No content".
 */
export function useListScene({
    route,
    guestLeadPage,
    skeleton,
    unitMode,
    skeletonCount = 1,
    listItems = EMPTY_LIST_ITEMS,
    includeSidebar = false,
    showMobileLeftColumn = includeSidebar,
    leftColumnExcludedFromMainIds = null,
    onFormChangedValues,
    leftColumnClassName = 'gap-y-4',
    blockClassName = '',
    blockTopClassName = '',
    isInited = true,
    listReady = true,
    refreshing = false,
    hasNextPage,
    isPending = false,
    preloadWhenEmpty = false,
    hideEmptyMsg = false,
    emptyState = null,
}) {
    const unitType = useMemo(
        () => resolveConductorUnitType(route),
        [route?.endpoint, route?.blocks]
    )

    // Unit rows get primitives only: when the `route` object is rebuilt (tab
    // hydration, soft refresh, filters) the memoized ItemRenderer skips every
    // visible post. Page blocks do read the route, so they still update.
    const routeIndex = route?.index
    const endpointUnit = route?.endpoint?.unit
    const endpointModule = route?.endpoint?.module
    const paddings = paddingForList(usePageListEndpoint(route?.endpoint))
    const layout = layoutForList(route?.endpoint)
    const tier = useScreenTier()

    const mobileLeftColumnItems = useMemo(() => {
        if (!showMobileLeftColumn) return []
        return getMobileLeftColumnItems(route?.leftbar?.content, leftColumnExcludedFromMainIds, {
            tier,
            isApp: !isWeb,
        })
    }, [showMobileLeftColumn, route?.leftbar?.content, leftColumnExcludedFromMainIds, tier])

    // A list of cards lays its rows out as a grid (w-1/2, w-1/3...): the page's own blocks above
    // it (a search form, Featured Products) would each take one card's width there, so they go
    // above the grid, full width. Unified card lists (e.g. Discussions) also keep pre-list page
    // blocks (such as mobile horizontal categories) outside the rounded card surface.
    const isGridList = skeletonSlotsForLayout(layout) > 1
    const isUnifiedCardList = isUnifiedCardListEndpoint(route?.endpoint, unitMode)
    // Keep Members above the empty feed when the right column stacks beneath it.
    const emptyGuestFeed = listReady && emptyProfileFeedFirst(route, listItems)
    const hoistPreListBlocks = isGridList || isUnifiedCardList || emptyGuestFeed
    const blocksAboveGrid = useMemo(
        () => (hoistPreListBlocks ? filterConductorPageBlocks(route?.data).filter((item) => !item.afterList) : []),
        [hoistPreListBlocks, route?.data]
    )

    const feedType = route?.endpoint?.params?.type

    const rows = useMemo(
        () =>
            buildConductorListRows({
                pageBlocks: hoistPreListBlocks ? filterConductorPageBlocks(route?.data).filter((item) => item.afterList) : route?.data,
                listItems,
                sidebarContent: route?.sidebar?.content,
                includeSidebar,
                feedType,
            }),
        [hoistPreListBlocks, route?.data, route?.sidebar?.content, listItems, includeSidebar, feedType]
    )

    const hasBlockRows = useMemo(
        () => rows.some((item) => item?.type === 'block'),
        [rows]
    )
    const useUnifiedCardSurface = isWeb && isUnifiedCardList && !hasBlockRows
    const unifiedRowCount = isUnifiedCardList ? rows.length : undefined

    const hasLeftColumnItems = mobileLeftColumnItems.length > 0
    const hasForm = !!route?.endpoint?.filters
    const hasChrome = hasForm || hasLeftColumnItems || blocksAboveGrid.length > 0

    // Page blocks among the rows take `blockClassName` only where the list has no side margin of its own
    // (notifications, timeline); a grid's margin (`padding_content`, m-2) already puts them 16px in.
    // The first block in an unpadded list without chrome above it also takes the column's 16px top inset.
    const {
        first: firstRowBlockClassName,
        rest: rowBlockClassName,
    } = resolveRowBlockInsetClasses({
        blockClassName,
        blockTopClassName,
        paddings,
        hasChrome,
    })
    const renderItem = useCallback(
        ({ item, index }) => (
            item?.type === 'block' ? (
                <ItemRenderer
                    route={route}
                    item={item}
                    blockClassName={index === 0 ? firstRowBlockClassName : rowBlockClassName}
                />
            ) : (
                <ItemRenderer
                    unitType={unitType}
                    unitMode={unitMode}
                    routeIndex={routeIndex}
                    initialGuestProfile={route?.initialGuestProfile}
                    leadCard={isGridList ? guestCardPriority(guestLeadPage, item, index) : undefined}
                    item={item}
                    unit={item?.unit || endpointUnit}
                    module={item?.module || endpointModule}
                    listIndex={isUnifiedCardList ? index : undefined}
                    listCount={unifiedRowCount}
                    inCompactList={useUnifiedCardSurface && !item?.skeleton ? true : undefined}
                />
            )
        ),
        [
            route,
            routeIndex,
            endpointUnit,
            endpointModule,
            unitType,
            unitMode,
            isUnifiedCardList,
            isGridList,
            guestLeadPage,
            unifiedRowCount,
            useUnifiedCardSurface,
            firstRowBlockClassName,
            rowBlockClassName,
        ]
    )

    const skeletonKey = useMemo(
        () => resolveConductorSkeletonKey(route, skeleton, unitType),
        [skeleton, route, unitType]
    )

    // Unit skeletons need an endpoint unit (`Unit` returns null without one); while a tab's
    // page JSON is still loading (`!isInited`), fall back to the skeleton registry instead of
    // rendering empty wrappers.
    const skeletonRenderItem = endpointUnit ? renderItem : undefined

    const Preload = useMemo(
        () => getSkeletonForList(skeletonKey, skeletonCount, true, layout, skeletonRenderItem, paddings),
        [skeletonKey, skeletonCount, layout, skeletonRenderItem, paddings]
    )
    const skeletonPreview = useMemo(
        () => getSkeletonPreview(skeletonKey, skeletonCount, layout, skeletonRenderItem, paddings),
        [skeletonKey, skeletonCount, layout, skeletonRenderItem, paddings]
    )

    const {
        firstBlockAboveGrid,
        blockAboveGrid,
        form: formClassName,
        leftColumn: chromeLeftColumnClassName,
    } = resolveChromeInsetClasses({
        blockClassName,
        blockTopClassName,
        hasBlocksAboveGrid: !emptyGuestFeed && blocksAboveGrid.length > 0,
        hasForm,
        leftColumnClassName,
    })
    const chrome = useMemo(() => {
        if (!hasChrome) return null
        // Leading feed blocks keep their position below the form and stacked left column.
        const afterControls = emptyGuestFeed && (hasForm || hasLeftColumnItems)
        const pageBlocks = blocksAboveGrid.map((item, idx) => (
            // Outside the list's margin: the blocks take the section's inset themselves,
            // and the first keeps the column's 16px top inset on web.
            <View key={item.id} className="w-full">
                <ItemRenderer
                    route={route}
                    item={item}
                    blockClassName={idx === 0 && !afterControls ? firstBlockAboveGrid : blockAboveGrid}
                />
            </View>
        ))
        return (
            <>
                {afterControls ? null : pageBlocks}
                {hasForm ? (
                    <ListForm
                        route={route}
                        onChange={onFormChangedValues}
                        className={formClassName}
                    />
                ) : null}
                {hasLeftColumnItems ? (
                    <LeftColumnContent
                        route={route}
                        items={mobileLeftColumnItems}
                        onChange={onFormChangedValues}
                        className={chromeLeftColumnClassName}
                    />
                ) : null}
                {afterControls ? pageBlocks : null}
            </>
        )
    }, [
        hasChrome,
        emptyGuestFeed,
        hasForm,
        hasLeftColumnItems,
        blocksAboveGrid,
        firstBlockAboveGrid,
        blockAboveGrid,
        formClassName,
        chromeLeftColumnClassName,
        route,
        mobileLeftColumnItems,
        onFormChangedValues,
    ])

    // "Empty" means no feed/profile rows — page blocks alone do not count.
    const isEmpty = !conductorListHasEntries(rows)
    const requestUrl = route?.endpoint?.request_url
    // Skeletons: always while the route has no page JSON; otherwise until the
    // query settles (and, with preloadWhenEmpty, until it actually has rows —
    // but never during a pull-to-refresh, that has its own spinner).
    const showPreload = preloadWhenEmpty
        ? (!isInited || !!(requestUrl && !listReady && !refreshing && isEmpty))
        : !!(requestUrl && !listReady) || !isInited
    // "No content": the query is fully done, there is no next page, and it
    // still produced nothing. Every condition guards a false positive. A background
    // check of a list the cache holds as empty keeps it: rows it finds show at once.
    // A tab with no list and nothing else either (no blocks, no form, no left-column
    // blocks): Explore for guests on a site without Timeline. Say so instead of a blank page.
    const isBlankTab = !requestUrl && isInited && !rows?.length && !hasForm && !hasLeftColumnItems
    const showNoContent = shouldShowEmptyState({
        hideEmptyMsg,
        hasRequestUrl: Boolean(requestUrl),
        listReady,
        hasNextPage,
        isPending,
        isEmpty,
        isBlankTab,
    })

    return {
        unitType,
        layout,
        paddings,
        renderItem,
        skeletonKey,
        Preload,
        skeletonPreview,
        rows,
        chrome,
        emptyGuestFeed,
        showPreload,
        showNoContent,
        isEmpty,
        feedType,
        emptyState,
        blockClassName,
        blockTopClassName,
        isUnifiedCardList,
        useUnifiedCardSurface,
    }
}

/**
 * UniList plus the chrome and the empty state, placed according to
 * `headerInList`: native puts chrome in ListHeaderComponent and NoContent in
 * the footer (so they scroll with the rows); web renders them as siblings
 * because the list uses window scroll.
 */
function ListBody({
    route,
    scene,
    headerInList,
    separateGridBlocks,
    showListPreload,
    listRef,
    handleEndReached,
    onRefresh,
    refreshing,
    uniListProps = {},
}) {
    const NoContent = registeredComponent('molecule', 'no_content')
    // Skeletons only when the list takes longer than SKELETON_DELAY_MS (a blank preload keeps
    // it hidden until then); when they showed, the empty state gathers them into its stack.
    const wantsPreload = !!(showListPreload && scene.showPreload)
    const showSkeletons = useDelayedFlag(wantsPreload, SKELETON_DELAY_MS)
    const sawSkeletons = useShownWhileLoading(wantsPreload, showSkeletons)
    let preloadComponent
    if (wantsPreload) preloadComponent = showSkeletons ? scene.Preload : BLANK_PRELOAD
    // The latest response's empty state (an empty search's "No results") over the page's, unless
    // the page's comes from the block's Studio override: later requests have no block to ask.
    const pageEmptyState = route?.endpoint?.empty_state
    const emptyState = resolveBrowseEmptyState(pageEmptyState, scene.emptyState)
    const { shell, inShell, listEndpoint, listRows, rowsBefore, rowsAfter } = useResultsShell({ route, scene, headerInList, separateGridBlocks, wantsPreload })
    const noContent = NoContent
        ? <NoContent endpoint={route?.endpoint} preview={scene.skeletonPreview} state={emptyState} fromSkeletons={sawSkeletons} fill={!inShell} />
        : null
    const emptyFirst = !headerInList && scene.showNoContent && scene.emptyGuestFeed
    const emptyFooter =
        headerInList && scene.showNoContent && noContent
            ? noContent
            : (uniListProps.ListFooterComponent ?? null)

    const unifiedListClassName =
        isWeb && scene.isUnifiedCardList && !listRows.some((item) => item?.type === 'block')
            ? (inShell ? UNIFIED_CARD_LIST_SURFACE_CLASS : UNIFIED_CARD_LIST_PAGE_SURFACE_CLASS)
            : undefined

    const list = (
        <UniList
            {...uniListProps}
            {...(uniListProps.initialItemCount ? { initialItemCount: Math.min(uniListProps.initialItemCount, listRows.length) } : null)}
            listClassName={uniListProps.listClassName ?? unifiedListClassName}
            ListHeaderComponent={headerInList ? scene.chrome : undefined}
            data={listRows}
            route={route}
            unit={route?.endpoint?.unit}
            endpoint={listEndpoint}
            layout={scene.layout}
            renderItem={scene.renderItem}
            preloadComponent={preloadComponent}
            ListFooterComponent={emptyFooter}
            refer={listRef}
            onEndReached={handleEndReached}
            onRefresh={onRefresh}
            refreshing={refreshing}
        />
    )
    return (
        <>
            {!headerInList ? scene.chrome : null}
            {inShell ? (
                <ResultsShell route={route} scene={scene} shell={shell} rowsBefore={rowsBefore} rowsAfter={rowsAfter} noContent={noContent}>
                    {list}
                </ResultsShell>
            ) : (
                <>
                    {emptyFirst ? noContent : null}
                    {list}
                    {renderPageBlocks(route, rowsAfter, scene.blockClassName)}
                    {!headerInList && !emptyFirst && scene.showNoContent ? noContent : null}
                </>
            )}
        </>
    )
}

function renderPageBlocks(route, rows, otherRow, firstClassName = otherRow) {
    return rows.map((item, idx) => (
        <View key={item.id} className="w-full">
            <ItemRenderer
                route={route}
                item={item}
                blockClassName={idx === 0 ? firstClassName : otherRow}
            />
        </View>
    ))
}

/**
 * A search's results in their block (useResultsShell), with the page's other blocks before and after it.
 * Those take the column's inset themselves: no list margin around them there (scene.renderItem leaves
 * it to the list's margin where it has one).
 */
function ResultsShell({ route, scene, shell, rowsBefore, rowsAfter, noContent, children }) {
    const { firstRowBefore, otherRow, shellWrapper } = resolveResultsShellInsetClasses({
        blockClassName: scene.blockClassName,
        blockTopClassName: scene.blockTopClassName,
        hasChrome: Boolean(scene.chrome),
        hasRowsBefore: rowsBefore.length > 0,
    })
    return (
        <>
            {renderPageBlocks(route, rowsBefore, otherRow, firstRowBefore)}
            {/* In the column's inset like the page's other blocks, 16px under the tabs as the side columns'. */}
            <BlockWrapper block={shell} config={shell.config} listShell wrapperClassses={shellWrapper}>
                {/* The grid spaces its cards 16px from its edges itself: inside the block's padding they
                    sit at the padding, as the site's cards do. */}
                <View className="-m-4">{children}</View>
                {scene.showNoContent ? noContent : null}
            </BlockWrapper>
            {renderPageBlocks(route, rowsAfter, otherRow)}
        </>
    )
}

/**
 * A search's results sit in their block, as on the site (endpoint `block`, listBlockShell): title,
 * background, padding, the empty state inside. Only once there is something to show: rows, the empty
 * state, or a search loading (the form has a value). Before a search there is no block, not even while
 * the first, empty, reply loads. Web only (the apps' list scrolls the whole screen, its header is the
 * list's own). In the block the list draws no card of its own, and only the results go in: the page's
 * other blocks (above or under the list) and, below the right column's breakpoint, that column's blocks
 * stay outside it, where they were.
 */
function useResultsShell({ route, scene, headerInList, separateGridBlocks, wantsPreload }) {
    const shell = route?.endpoint?.block
    const isSearched = hasFilterValues(route?.endpoint?.params?.filters)
    const hasSomething = !scene.isEmpty || scene.showNoContent || (wantsPreload && isSearched)
    const inShell = !headerInList && !!shell && hasSomething
    const listEndpoint = useMemo(
        () => (inShell ? { ...route?.endpoint, designbox: { ...route?.endpoint?.designbox, bg: false }, bg_hidden_on: undefined } : route?.endpoint),
        [inShell, route?.endpoint]
    )
    const rows = useMemo(() => {
        if (!inShell && separateGridBlocks) return { rowsBefore: EMPTY_LIST_ITEMS, ...splitGuestGridRows(scene.rows) }
        if (!inShell) return { listRows: scene.rows, rowsBefore: EMPTY_LIST_ITEMS, rowsAfter: EMPTY_LIST_ITEMS }
        const beforeIds = new Set(filterConductorPageBlocks(route?.data).filter((item) => !item.afterList).map((item) => item.id))
        const blocks = scene.rows.filter((item) => item?.type === 'block')
        return {
            listRows: scene.rows.filter((item) => item?.type !== 'block'),
            rowsBefore: blocks.filter((item) => beforeIds.has(item.id)),
            rowsAfter: blocks.filter((item) => !beforeIds.has(item.id)),
        }
    }, [inShell, separateGridBlocks, scene.rows, route?.data])
    return { shell, inShell, listEndpoint, ...rows }
}

/** A filter form's values (route.endpoint.params.filters) hold at least one answer. */
function hasFilterValues(filters) {
    if (!filters || typeof filters !== 'object') return false
    return Object.values(filters).some((value) => {
        if (Array.isArray(value)) return value.some((v) => v !== '' && v != null)
        if (value && typeof value === 'object') return hasFilterValues(value)
        return value !== '' && value != null && value !== false
    })
}

/**
 * UniList + form/left column/empty. Native: header in list; preload keeps
 * that header mounted (skeletons as ListEmptyComponent). Web: chrome as
 * siblings, window-scroll via uniListProps.
 *
 * Skeleton → list fade lives inside UniList on both platforms (it is the one
 * who knows when the virtualizer has laid the rows out); pass
 * `showListPreload` to hand it the skeleton.
 *
 * @param {object}   props
 * @param {object}   props.route
 * @param {boolean}  [props.headerInList=false]     See ListBody.
 * @param {boolean}  [props.showListPreload=false]  Hand skeletons to UniList's
 *        preloadComponent while the list is not ready.
 * @param {object}   [props.listRef]
 * @param {Function} [props.handleEndReached]
 * @param {Function} [props.onRefresh]
 * @param {boolean}  [props.refreshing]
 * @param {object}   [props.uniListProps]  Platform UniList settings, spread in.
 * @param {node|Function} [props.afterList] Rendered after the list; a function
 *        receives the `useListScene` result.
 * @param {...*}     sceneProps            Forwarded to `useListScene`.
 */
export function ListScene({
    route,
    headerInList = false,
    separateGridBlocks = false,
    showListPreload = false,
    listRef,
    handleEndReached,
    onRefresh,
    refreshing,
    uniListProps = {},
    afterList,
    ...sceneProps
}) {
    const scene = useListScene({
        route,
        refreshing,
        ...sceneProps,
    })

    return (
        <>
            <ListBody
                route={route}
                scene={scene}
                headerInList={headerInList}
                separateGridBlocks={separateGridBlocks}
                showListPreload={showListPreload}
                listRef={listRef}
                handleEndReached={handleEndReached}
                onRefresh={onRefresh}
                refreshing={refreshing}
                uniListProps={uniListProps}
            />
            {typeof afterList === 'function' ? afterList(scene) : afterList}
        </>
    )
}
