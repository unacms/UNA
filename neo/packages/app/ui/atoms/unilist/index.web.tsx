import { VirtuosoGrid, Virtuoso } from 'react-virtuoso'
import type { ViewStyle } from 'react-native'
import { View } from 'app/design/view'
import { createContext, useContext, useRef, useEffect, useState, useCallback, forwardRef, useMemo, type ComponentType, type HTMLAttributes, type ReactNode } from 'react'
import { paddingForList } from 'app/customization/functions'
import { usePageListEndpoint } from 'app/ui/molecules/page/page-chrome'
import {
    dedupeById,
    renderSlot,
    omitProps,
    NATIVE_ONLY_PROPS,
    IGNORED_PROPS,
    REVEAL_DELAY_MS,
    type UniListProps,
    type UniListSlot,
} from './shared'
import { lazyComponent } from 'app/lib/lazy-component'
import { shouldTriggerGridRemeasure } from './grid-measure'

// Drag-and-drop (@hello-pangea/dnd) only when a list is actually sortable.
const SortableList = lazyComponent(() => import('./sortable-list'), { name: 'SortableList' })

/*
 * ============================================================================
 * UniList — web. See `shared.ts` for the prop contract.
 *
 * react-virtuoso in one of two shapes — `Virtuoso` (mode 'simple', one
 * column) or `VirtuosoGrid` (flex-wrap grid) — with the same wrapper, header,
 * footer and preload/fade around either. Two escape hatches render no
 * virtualization at all: `sortable` → SortableList, `no_scroll` → plain column.
 * ============================================================================
 */

/**
 * `height` prop → CSS height string, or undefined when it does not describe a
 * real box ('', 'auto', '100%', 0, negative). Undefined means "use the window
 * as the scroller".
 */
function parseHeight(height: unknown): string | undefined {
    if (typeof height === 'number') {
        return height > 0 ? `${height}px` : undefined
    }
    if (typeof height !== 'string') return undefined
    const value = height.trim()
    if (!value || value === '100%' || value === 'auto') return undefined
    const asNumber = Number(value)
    if (!Number.isNaN(asNumber)) {
        return asNumber > 0 ? `${asNumber}px` : undefined
    }
    const asFloat = parseFloat(value)
    if (!Number.isNaN(asFloat) && asFloat <= 0) return undefined
    return value
}

/**
 * Pixels rendered past each edge of the viewport, so window scroll never shows
 * a blank band on a fast wheel. A module constant: Virtuoso republishes every
 * prop on each render, and a new object makes it recompute the visible range.
 */
const INCREASE_VIEWPORT_BY = { top: 3000, bottom: 3000 }

/**
 * Row key by item id, not index: a row prepended (a new post over the socket)
 * or removed then keeps the other rows mounted, with their state and measured
 * size. A module constant for the same reason as INCREASE_VIEWPORT_BY.
 */
const computeItemKey = (index: number, item: any) => item?.id ?? item?.key ?? index

/**
 * A window-scrolled list asks for its next page only once its end is this many screens
 * below the viewport. Virtuoso reports the end as soon as the last row is rendered, and
 * with INCREASE_VIEWPORT_BY (and while the list sits at zero height under its skeleton)
 * that happens on load, so a first visit fetched two extra pages before any scroll.
 */
const END_AHEAD_SCREENS = 1

/**
 * The end must stay near the viewport this long before the next page loads, and the list must
 * not resize meanwhile: right after a page arrives its rows fill in as their unit chunks load.
 */
const END_SETTLE_MS = 400

/**
 * A rendered row lower than this is still empty (its unit chunk is loading): a row is its
 * `min-h-px` wrapper, a grid cell its padding. Real rows are far taller.
 */
const EMPTY_ROW_PX = 24

/**
 * Whether the rows Virtuoso rendered inside `list` have content: at most half of them empty,
 * so a list with a few rows that render nothing on purpose still loads on.
 */
function rowsHaveContent(list: Element | null | undefined): boolean {
    if (!list) return true
    const rows = list.querySelectorAll('[data-index]')
    let empty = 0
    for (const row of rows) {
        if (row.getBoundingClientRect().height < EMPTY_ROW_PX) empty += 1
    }
    return empty * 2 <= rows.length
}

/**
 * `onEndReached` for a window-scrolled list: passed on once the list's end (`endRef`) is
 * within END_AHEAD_SCREENS of the viewport, its rows have content, and neither has changed for
 * END_SETTLE_MS. Otherwise held until a scroll, a resize of the window or of the list brings it
 * there. One report is passed on once (Virtuoso can report the same end twice). Lists with
 * their own scroller pass it on as before.
 */
function useNearEndReached(
    onEndReached: ((...args: any[]) => void) | undefined,
    endRef: { current: HTMLElement | null },
    enabled: boolean,
    shown: boolean,
) {
    const held = useRef<any[] | null>(null)
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null)
    const latest = useRef({ onEndReached, shown })
    useEffect(() => {
        latest.current = { onEndReached, shown }
    }, [onEndReached, shown])

    const isReady = useCallback(() => {
        const el = endRef.current
        if (!el || typeof window === 'undefined') return true
        const viewport = window.innerHeight || 0
        return !!latest.current.shown
            && el.getBoundingClientRect().top - viewport <= viewport * END_AHEAD_SCREENS
            && rowsHaveContent(el.parentElement)
    }, [endRef])

    /** (Re)starts the settle timer while a report is held; a list resize restarts it. */
    const flush = useCallback((restart = false) => {
        if (!held.current) return
        if (timer.current) {
            if (!restart) return
            clearTimeout(timer.current)
            timer.current = null
        }
        if (!isReady()) return
        timer.current = setTimeout(() => {
            timer.current = null
            const args = held.current
            if (!args || !isReady()) return
            held.current = null
            latest.current.onEndReached?.(...args)
        }, END_SETTLE_MS)
    }, [isReady])

    useEffect(() => () => {
        if (timer.current) clearTimeout(timer.current)
        timer.current = null
    }, [])

    useEffect(() => {
        if (!enabled || !onEndReached || typeof window === 'undefined') return undefined
        const onScroll = () => flush()
        const onListResize = () => flush(true)
        // The list may have just been revealed (`shown`) with a held request.
        flush()
        window.addEventListener('scroll', onScroll, { passive: true })
        window.addEventListener('resize', onScroll)
        const list = endRef.current?.parentElement
        const observer = list && typeof ResizeObserver === 'function' ? new ResizeObserver(onListResize) : null
        if (list && observer) observer.observe(list)
        return () => {
            window.removeEventListener('scroll', onScroll)
            window.removeEventListener('resize', onScroll)
            observer?.disconnect()
        }
    }, [enabled, onEndReached, shown, flush, endRef])

    const endReached = useCallback((...args: any[]) => {
        held.current = args
        flush()
    }, [flush])

    return enabled && onEndReached ? endReached : onEndReached
}

type Overscan = { main: number; reverse: number }

/**
 * Virtuoso `overscan` with the same value on both sides. A bare number only
 * extends the list in the direction it last grew, so the visible range depends
 * on that direction. When a grid item is re-measured (a card's button chunk
 * loads and the card grows), VirtuosoGrid lays out its rows with the new height
 * while its list boundary still has the old one; with a one-sided overscan each
 * pass then flips the direction, the range alternates between two values, and
 * the recursion ends in "Maximum call stack size exceeded". With equal sides the
 * range depends on the scroll position only, so the next pass repeats it and
 * Virtuoso stops there.
 */
function overscanBothSides(overscan: unknown, fallback: number): Overscan {
    if (overscan && typeof overscan === 'object') return overscan as Overscan
    const px = typeof overscan === 'number' ? overscan : fallback
    return { main: px, reverse: px }
}

/** Grid container: rows wrap horizontally. */
const GridListComponent = forwardRef<HTMLDivElement, HTMLAttributes<HTMLDivElement>>(function GridListComponent({ className, ...props }, ref) {
    return (
        <div
            ref={ref}
            className={`u-max-width-block w-full mx-auto flex flex-wrap flex-row ${className || ''}`}
            {...props}
        />
    )
})

const SimpleListClassNameContext = createContext<string | undefined>(undefined)

/** Single-column list container with caller-provided surface classes (e.g. unified card list). */
const SimpleListComponent = forwardRef<HTMLDivElement, HTMLAttributes<HTMLDivElement>>(function SimpleListComponent(
    { className, ...props },
    ref
) {
    const listClassName = useContext(SimpleListClassNameContext)
    return (
        <div
            ref={ref}
            className={`${listClassName || ''} ${className || ''}`.trim() || undefined}
            {...props}
        />
    )
})

/**
 * Preload → fade in. The list stays mounted under the skeleton (at zero
 * height) so Virtuoso can measure and the header's filter form keeps its
 * state. Once the preload goes away — and, for a grid, once Virtuoso has laid
 * the rows out (`waitForGrid`) — the list fades in after a few frames, so it
 * shows rows that are already laid out.
 *
 * The skeleton stays up until then: the caller drops it as soon as the data
 * is there, and an empty area during the wait reads as a slower load.
 *
 * @returns whether the list shows, and the skeleton to render until it does.
 */
function useListReveal(preloadComponent: UniListSlot, waitForGrid: boolean) {
    const [showContent, setShowContent] = useState(!preloadComponent)
    // A slot can be a component or a render function, which useState and its
    // setter would call; pass it through a callback so the slot itself is kept.
    const [heldPreload, setHeldPreload] = useState<UniListSlot>(() => preloadComponent)

    // Hold the latest preload: a blank one first (skeletons wait a moment) gives way to the
    // skeletons, and those stay until the list shows.
    if (preloadComponent) {
        if (showContent) setShowContent(false)
        if (heldPreload !== preloadComponent) setHeldPreload(() => preloadComponent)
    }

    useEffect(() => {
        if (preloadComponent || waitForGrid || showContent) return undefined
        const timer = setTimeout(() => {
            setShowContent(true)
            setHeldPreload(undefined)
        }, REVEAL_DELAY_MS)
        return () => clearTimeout(timer)
    }, [preloadComponent, waitForGrid, showContent])

    return { showContent, skeleton: showContent ? null : (preloadComponent || heldPreload) }
}

export type { UniListProps } from './shared'

/** The empty slot when there are no rows and one is given, otherwise the list. */
function listOrEmpty(count: number, empty: UniListProps['ListEmptyComponent'], list: () => ReactNode): ReactNode {
    return count === 0 && empty ? renderSlot(empty) : list()
}

export default function UniList(props: UniListProps) {
    const {
        data: rawData,
        renderItem,
        preloadComponent,
        ListHeaderComponent,
        ListFooterComponent,
        ListEmptyComponent,
        onEndReached,
        onStartReached,
        refer,
        unit,
        endpoint,
        layout,
        mode,
        height,
        useWindowScroll: useWindowScrollProp,
        sortable,
        onSort,
        scrollToLastItem,
        paddingTop,
        components: componentsProp,
        listClassName,
        no_scroll,
        flowLayout,
        // consumed only to keep them out of `rest`: url is native's remount
        // key, pull-to-refresh is native only
        url,
        refreshing,
        onRefresh,
        overscan: overscanProp,
        ...restProps
    } = props
    // Anything left over is a Virtuoso prop (computeItemKey, …).
    const rest = omitProps(restProps, [...NATIVE_ONLY_PROPS, ...IGNORED_PROPS])
    // Notifications are short rows; everything else pre-renders generously.
    const overscan = useMemo(
        () => overscanBothSides(overscanProp, unit === 'notifications' ? 100 : 900),
        [overscanProp, unit]
    )

    const uniRef = useRef<any>(undefined)
    const rows = useMemo(() => dedupeById(rawData), [rawData])
    const stacked = mode === 'stacked'
    const isGrid = !stacked && mode !== 'simple'
    const listPadding = paddingForList(usePageListEndpoint(endpoint))

    // ------------------------------------------------------------------
    // Scroller: own box or the window
    // ------------------------------------------------------------------

    const fixedHeight = parseHeight(height)
    // No usable height → the window scrolls, whatever the prop says: a
    // zero-sized scroller makes Virtuoso throw. With a height the prop decides
    // and the default is an own scroller.
    const isWindowScroll = !fixedHeight || (useWindowScrollProp ?? false)
    // Web CSS length ('400px', '50vh'), wider than RN DimensionValue.
    const wrapperStyle = isWindowScroll ? undefined : ({ height: fixedHeight } as ViewStyle)
    const virtuosoStyle = {
        ...(isWindowScroll ? {} : { height: fixedHeight }),
        ...(paddingTop ? { paddingTop } : {}),
    }

    // ------------------------------------------------------------------
    // Preload → fade in (useListReveal)
    // ------------------------------------------------------------------
    //
    // VirtuosoGrid reports ready only after it has *measured a row*, so an
    // empty grid never reports; do not wait for it when there is nothing to
    // lay out, or the header and the empty state would stay hidden.

    const [gridReady, setGridReady] = useState(false)
    const waitForGrid = isGrid && !gridReady && rows.length > 0
    const { showContent, skeleton } = useListReveal(preloadComponent, waitForGrid)

    const endRef = useRef<HTMLDivElement | null>(null)
    const endReached = useNearEndReached(onEndReached, endRef, isWindowScroll, showContent)

    const onGridReadyStateChanged = useCallback((ready: boolean) => {
        setGridReady(ready)
    }, [])

    // VirtuosoGrid measures item 0 while the list wrapper is still hidden at
    // `absolute h-0 overflow-hidden` (and often while item 0's lazy unit chunk
    // is still an unhydrated `1px` placeholder). Once the grid enters normal
    // flow — and when item 0 hydrates to its real card height — trigger a
    // single frame resize so VirtuosoGrid recomputes offsetTop & cell sizes
    // instead of leaving Column 1 blank until the user resizes the window.
    useEffect(() => {
        if (!isGrid || !showContent || rows.length === 0 || typeof window === 'undefined') return undefined

        let rafId: number | null = null
        const scheduleResize = () => {
            if (rafId !== null) return
            rafId = window.requestAnimationFrame(() => {
                rafId = null
                window.dispatchEvent(new Event('resize'))
            })
        }

        scheduleResize()

        const container = endRef.current?.parentElement
        if (!container || typeof ResizeObserver !== 'function') {
            return () => {
                if (rafId !== null) window.cancelAnimationFrame(rafId)
            }
        }

        let observedTarget: Element | null = null
        let lastHeight = 0

        const findFirstCell = () =>
            container.querySelector('.virtuoso-grid-list > :first-child, [data-index="0"]')

        const resizeObserver = new ResizeObserver(() => {
            const firstCell = findFirstCell()
            if (firstCell && firstCell !== observedTarget) {
                if (observedTarget) resizeObserver.unobserve(observedTarget)
                observedTarget = firstCell
                resizeObserver.observe(firstCell)
            }
            const nextHeight = firstCell ? firstCell.getBoundingClientRect().height : 0
            if (shouldTriggerGridRemeasure(lastHeight, nextHeight)) {
                lastHeight = nextHeight
                scheduleResize()
            }
        })

        const initialCell = findFirstCell()
        if (initialCell) {
            observedTarget = initialCell
            lastHeight = initialCell.getBoundingClientRect().height
            resizeObserver.observe(initialCell)
        }
        resizeObserver.observe(container)

        return () => {
            if (rafId !== null) window.cancelAnimationFrame(rafId)
            resizeObserver.disconnect()
        }
    }, [isGrid, showContent, rows.length])

    // ------------------------------------------------------------------
    // Virtuoso pieces
    // ------------------------------------------------------------------

    const rowClass = stacked && layout ? `min-h-px ${layout}` : 'min-h-px'
    const itemContent = useCallback((index: number, item: any) => (
        <View className={isGrid ? 'min-h-px h-full' : rowClass}>
            {renderItem({ item, index })}
        </View>
    ), [renderItem, isGrid, rowClass])

    /** Grid cell: `layout` class sets the column width (w-1/2, w-1/3, …). */
    const GridItemComponent = useMemo(() => {
        const widthClass = layout || 'w-full'
        return function GridItem({ className, ...itemProps }: HTMLAttributes<HTMLDivElement>) {
            return <div className={`${widthClass} ${className || 'mb-3'}`} {...itemProps} />
        }
    }, [layout])

    const FooterComponent = useCallback(() => {
        if (!ListFooterComponent) return null
        return typeof ListFooterComponent === 'function'
            ? <ListFooterComponent />
            : (ListFooterComponent as ReactNode)
    }, [ListFooterComponent])

    const virtuosoComponents = useMemo(
        () => ({
            ...(isGrid ? { List: GridListComponent, Item: GridItemComponent } : listClassName ? { List: SimpleListComponent } : {}),
            Footer: FooterComponent,
            ...componentsProp,
        }),
        [isGrid, listClassName, GridItemComponent, FooterComponent, componentsProp]
    )

    // ------------------------------------------------------------------
    // Render
    // ------------------------------------------------------------------

    if (no_scroll) {
        return (
            <View className={`${flowLayout ? 'w-full' : 'h-full min-h-0'} ${listClassName || ''}`.trim()}>
                {rows.map((item, index) => (
                    <View
                        key={item?.id ?? item?.key ?? `row-${index}`}
                        className={flowLayout || rows.length !== 1 ? 'min-h-px' : 'h-full min-h-0'}
                    >
                        {renderItem({ item, index })}
                    </View>
                ))}
            </View>
        )
    }

    if (sortable) {
        return (
            <SortableList
                data={rows}
                renderItem={renderItem}
                onSort={onSort}
                style={wrapperStyle}
            />
        )
    }

    const List = (isGrid ? VirtuosoGrid : Virtuoso) as ComponentType<any>
    const virtuosoProps = {
        data: rows,
        useWindowScroll: isWindowScroll,
        style: virtuosoStyle,
        ref: refer ?? uniRef,
        startReached: onStartReached,
        endReached,
        overscan,
        increaseViewportBy: INCREASE_VIEWPORT_BY,
        components: virtuosoComponents,
        itemContent,
        computeItemKey,
        // Chat: open with the newest row at the bottom and stay pinned there while new rows arrive
        // or images load (unless the reader scrolled up).
        ...(scrollToLastItem && !isGrid ? {
            initialTopMostItemIndex: { index: 'LAST', align: 'end' },
            followOutput: (isAtBottom: boolean) => (isAtBottom ? 'smooth' : false),
        } : {}),
        ...(isGrid ? { readyStateChanged: onGridReadyStateChanged } : {}),
        ...rest,
    }

    return (
        <View className="@container/list relative" style={wrapperStyle}>
            {skeleton ? <View>{renderSlot(skeleton)}</View> : null}
            <View
                className={`${listPadding} ${
                    showContent
                        ? 'transition-opacity duration-150 ease-out motion-reduce:transition-none opacity-100'
                        : 'absolute inset-x-0 top-0 h-0 overflow-hidden opacity-0 pointer-events-none'
                }`}
                style={wrapperStyle}
            >
                {renderSlot(ListHeaderComponent)}
                {/* Empty: the message replaces the list below the header (a feed's composer stays), as
                    native's ListEmptyComponent; an empty fixed-height list would push it out of view. */}
                {listOrEmpty(rows.length, ListEmptyComponent, () => (
                    listClassName && !isGrid ? (
                        <SimpleListClassNameContext.Provider value={listClassName}>
                            <List {...virtuosoProps} />
                        </SimpleListClassNameContext.Provider>
                    ) : (
                        <List {...virtuosoProps} />
                    )
                ))}
                <div ref={endRef} aria-hidden="true" />
            </View>
        </View>
    )
}
