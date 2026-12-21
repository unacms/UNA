import type { GuestPage } from './guest-page'
import { useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react'
import { AppState } from 'react-native'
import { useInfiniteQuery, useQueryClient } from '@tanstack/react-query'
import { appSetting } from 'app/lib/util'
import emitter, { EVENTS } from 'app/context/emitter'
import { subscribe } from 'app/ui/atoms/socket'
import { refreshHeldRows } from 'app/lib/browse-query/held-rows'
import {
    hasNewItemsForUniList,
    flattenPagesForUniList,
    dedupeUniListItems,
    fetchUniListData,
    listPageFromPayload,
    prependItemToUniListQueryCache,
    removeItemFromUniListQueryCache,
    replaceItemInUniListQueryCache,
    mergeFirstPageIntoUniListQueryCache,
    firstPageLeavesAGap,
    replaceUniListQueryWithFirstPage,
    cursorNextPageParam,
} from './helpers'

/*
 * ============================================================================
 * Data layer behind UniList: a TanStack infinite query over a UNA browse
 * endpoint. `helpers.ts` holds the pure parts (fetch, pagination cursors,
 * cache edits); this file is the hook. Import everything from
 * `app/lib/browse-query`.
 * ============================================================================
 */

export {
    showsNextPageSkeleton,
    fetchUniListData,
    refetchUniListReducer,
    flattenPagesForUniList,
    cursorNextPageParam,
    startPerPageNextPageParam,
    prependItemToUniListQueryCache,
    removeItemFromUniListQueryCache,
    replaceItemInUniListQueryCache,
    mergeFirstPageIntoUniListQueryCache,
    firstPageLeavesAGap,
    replaceUniListQueryWithFirstPage,
    dedupeUniListItems,
    matchesFeedOwnerFilter,
    isSameItemsForUniList,
    hasNewItemsForUniList,
} from './helpers'
export { shouldShowEmptyState, resolveBrowseEmptyState } from './empty-state'

/** An empty list fetched this recently (the first load just now) is not asked again on mount. */
const EMPTY_RECHECK_MIN_MS = 2000

/** Batch window for timeline `added` events, plus a random spread so clients don't all hit UNA at once. */
const TIMELINE_BATCH_MS = 1000
const TIMELINE_JITTER_MS = 2000
/** Cap on timeline ids remembered as deleted, so a first page fetched before a deletion cannot bring the row back. */
const TIMELINE_DELETED_MAX = 200

type TimelineSocketEvent = { id?: number | string }

/** Timeline socket payload: a JSON string or an object (`{ id, author_id, peformer_id }`). */
function parseTimelinePayload(payload: unknown): TimelineSocketEvent | null {
    if (typeof payload === 'string') {
        try {
            return JSON.parse(payload)
        } catch {
            return null
        }
    }
    return payload && typeof payload === 'object' ? (payload as TimelineSocketEvent) : null
}

/** Socket channel a list of `module` reloads on (`browse.sockets` setting), '' when none. */
export function socketChannelForList(module?: string, profileId?: number | string): string {
    const name = module ? appSetting('browse', 'sockets', module) : ''
    return name && profileId ? `${name}_${profileId}` : ''
}

/** A page without the rows the socket reported deleted since it was requested. */
function withoutDeleted(page: any, deletedIds: Set<string>) {
    return deletedIds.size
        ? { ...page, data: (page?.data ?? []).filter((it: any) => !deletedIds.has(String(it.id))) }
        : page
}

/**
 * Shared UniList infinite query: TanStack is the store.
 * First page is always fetched (no page-JSON seed). Skeletons until that returns.
 */
export function useUniListQuery({
    queryKey,
    requestUrl,
    guestPage,
    defaultParams,
    enabled = true,
    deferNewItems = true,
    refetchOnWindowFocus = false,
    refetchOnReconnect = true,
    gcTime,
    getNextPageParam = cursorNextPageParam,
    listenPageReload = false,
    listenFeed = false,
    isFeedList = listenFeed,
    listenTimeline = false,
    listenSocket = '',
    matchesNewContent,
    canFetchNext,
}: { queryKey: any; guestPage?: GuestPage; requestUrl: string; defaultParams: any; enabled?: boolean; deferNewItems?: any; refetchOnWindowFocus?: any; refetchOnReconnect?: any; gcTime?: number; getNextPageParam?: any; listenPageReload?: boolean; listenFeed?: boolean; isFeedList?: boolean; listenTimeline?: boolean; listenSocket?: string; matchesNewContent?: any; canFetchNext?: any }) {
    const queryClient = useQueryClient()
    // Exposed as `skipToastRef` (tail skeleton count). Not read in render here:
    // whether a data change is shown or deferred is decided by `requested` below.
    const refetchRef = useRef<{ skipToast: boolean; [key: string]: any }>({
        skipToast: false,
    })
    /**
     * The next data change was asked for (next page, pull-to-refresh, page
     * reload, socket edit), so show it as is. State, not a ref: it is set from
     * child callbacks/effects (which run before ours) and consumed in render,
     * so it must not depend on effect order.
     */
    const [requested, setRequested] = useState(false)
    const [frozen, setFrozen] = useState<{ key: string; items: any[] } | null>(null)
    const requestUrlRef = useRef(requestUrl)
    const paramsRef = useRef(defaultParams)
    const qKeyRef = useRef(queryKey)
    const matchesNewContentRef = useRef(matchesNewContent)
    const canFetchNextRef = useRef(canFetchNext)
    const isFeedListRef = useRef(isFeedList)

    // "Latest value" refs: written in a layout effect, not during render (React Compiler
    // rule). Layout effects run before every passive effect, including TanStack's fetch,
    // so `queryFn` and the socket handlers below always see the current values.
    useLayoutEffect(() => {
        requestUrlRef.current = requestUrl
        paramsRef.current = defaultParams
        qKeyRef.current = queryKey
        matchesNewContentRef.current = matchesNewContent
        canFetchNextRef.current = canFetchNext
        isFeedListRef.current = isFeedList
    })

    const qKeyId = JSON.stringify(queryKey)
    const queryEnabled = Boolean(enabled && requestUrl)

    const queryResult = useInfiniteQuery({
        queryKey,
        initialData: guestPage ? () => ({
            pageParams: [undefined],
            pages: [listPageFromPayload(guestPage, defaultParams)],
        }) : undefined,
        queryFn: ({ pageParam }) =>
            fetchUniListData({
                pageParam,
                requestUrl: requestUrlRef.current,
                defaultParams: paramsRef.current,
            }),
        getNextPageParam,
        staleTime: appSetting('browse', 'stale_time'),
        refetchOnWindowFocus,
        refetchOnReconnect,
        enabled: queryEnabled,
        // TanStack Query v4 name for `gcTime` (v5); undefined keeps the query-client default.
        cacheTime: gcTime,
        // A list of posts (timeline): an edited post is patched into every such list kept in memory.
        meta: isFeedList ? { feedList: true } : undefined,
    })
    const {
        status,
        data: pagesData,
        fetchNextPage,
        hasNextPage,
        isFetching,
        isFetchingNextPage,
        refetch,
        isRefetching,
    } = queryResult
    // TODO(react-query v4): `isPending` is v5-only, so this is always undefined here (v4: isLoading).
    const isPending = (queryResult as { isPending?: boolean }).isPending

    const cacheItems = useMemo(
        () => dedupeUniListItems(flattenPagesForUniList(pagesData)),
        [pagesData]
    )

    useEffect(() => {
        if (listenPageReload !== true) return undefined

        const subscription = emitter.addListener(EVENTS.page, (data: { action?: string }) => {
            if (data.action == 'reload') {
                refetchRef.current.skipToast = true
                setRequested(true)
                refetch()
            }
        })
        return () => subscription.remove()
    }, [listenPageReload, refetch])

    useEffect(() => {
        if (listenFeed !== true) return undefined

        const subscription = emitter.addListener(EVENTS.feed, (data: any) => {
            const cacheKey = qKeyRef.current

            if (data.action == 'remove_content') {
                refetchRef.current.skipToast = true
                setRequested(true)
                removeItemFromUniListQueryCache(queryClient, cacheKey, data.id)
                setFrozen((f) => f && { ...f, items: f.items.filter((it: any) => it.id != data.id) })
            }

            // A post was edited: every list of posts kept in memory (other tabs, the way back) shows the new copy.
            // Only lists of posts: a notification or another row with the same numeric id is something else.
            if (data.action == 'edited_content') {
                const item = data.data
                if (item?.id == null || !isFeedListRef.current) return
                for (const query of queryClient.getQueryCache().findAll({ predicate: (q) => q.meta?.feedList === true })) {
                    replaceItemInUniListQueryCache(queryClient, query.queryKey as unknown[], item)
                }
                setFrozen((f) => f?.items.some((it: any) => it.id == item.id)
                    ? { ...f, items: f.items.map((it: any) => (it.id == item.id ? { ...it, ...item, id: it.id } : it)) }
                    : f)
            }

            if (data.action == 'new_content') {
                const item = data.data
                const allowed = matchesNewContentRef.current
                    ? matchesNewContentRef.current(item)
                    : true
                if (!allowed) return

                refetchRef.current.skipToast = true
                setRequested(true)
                prependItemToUniListQueryCache(queryClient, cacheKey, item)
                setFrozen((f) => f && { ...f, items: [item, ...f.items] })
            }
        })

        return () => subscription.remove()
    }, [listenFeed, queryClient])

    /*
     * Timeline socket (`bx_timeline_0`): every client gets every post of the
     * site, so a full refetch here (all loaded pages, on every client at once)
     * loaded UNA on each post. A deleted row is dropped from the cache without
     * a request. Added posts are batched: one first-page request after a
     * jittered delay, merged on top of the cache; nothing changes when the new
     * post is not in this list. Own posts are not skipped: `EVENTS.feed` only
     * reaches the tab that posted, and the merge ignores rows already cached.
     * A hidden tab or a backgrounded app does not fetch: `added` only marks the
     * list dirty, and coming back runs that same first-page merge once.
     * When the fresh page shares no ordinary cached row, scrolled pages are
     * dropped so the next request continues from the new cursor. Pinned and
     * sticked rows stay on every first page and do not count as that boundary.
     * `inactive` (iOS app switcher) keeps a pending timer; only `background` defers.
     */
    useEffect(() => {
        if (listenTimeline !== true) return undefined

        let timer: ReturnType<typeof setTimeout> | null = null
        let cancelled = false
        let deferred = false
        const deletedIds = new Set<string>()

        const loadNewItems = async (resetOnGap = false) => {
            timer = null
            const cacheKey = qKeyRef.current
            // The effect was torn down, or the list moved on to another query, while fetching.
            const isStale = () => cancelled || cacheKey !== qKeyRef.current
            try {
                const freshPage = await fetchUniListData({
                    pageParam: undefined,
                    requestUrl: requestUrlRef.current,
                    defaultParams: paramsRef.current,
                })
                if (isStale()) return
                const page = withoutDeleted(freshPage, deletedIds)
                const cached = queryClient.getQueryData(cacheKey)
                // Fullness is the server page: a row deleted while hidden must not hide the gap.
                if (resetOnGap && page?.data?.length && firstPageLeavesAGap(cached, freshPage)) {
                    replaceUniListQueryWithFirstPage(queryClient, cacheKey, page)
                    refetchRef.current.skipToast = true
                    setRequested(true)
                    setFrozen(null)
                    return
                }
                if (mergeFirstPageIntoUniListQueryCache(queryClient, cacheKey, page)) {
                    refetchRef.current.skipToast = true
                    setRequested(true)
                }
            } catch {
                // The next event or refetch catches up.
            }
        }

        const scheduleAdded = () => {
            // Hidden tab / backgrounded app: remember the posts, fetch once on return.
            if (AppState.currentState === 'background') {
                if (timer) clearTimeout(timer)
                timer = null
                deferred = true
                return
            }
            if (timer) return
            // Jitter only spreads the load; not security-sensitive.
            timer = setTimeout(loadNewItems, TIMELINE_BATCH_MS + Math.random() * TIMELINE_JITTER_MS) // NOSONAR
        }

        const onAppState = (next: string) => {
            if (next === 'background') {
                if (!timer) return
                clearTimeout(timer)
                timer = null
                deferred = true
                return
            }
            if (next !== 'active' || !deferred || cancelled) return
            deferred = false
            void loadNewItems(true)
        }

        const offAdded = subscribe('bx_timeline_0', 'added', scheduleAdded)
        const appStateSub = AppState.addEventListener('change', onAppState)

        const offDeleted = subscribe('bx_timeline_0', 'deleted', (payload: unknown) => {
            const id = parseTimelinePayload(payload)?.id
            if (id == null) return
            deletedIds.add(String(id))
            if (deletedIds.size > TIMELINE_DELETED_MAX) deletedIds.delete(deletedIds.values().next().value as string)
            const cacheKey = qKeyRef.current
            const isShown = flattenPagesForUniList(queryClient.getQueryData(cacheKey)).some((it: any) => it.id == id)
            if (isShown) {
                refetchRef.current.skipToast = true
                setRequested(true)
                removeItemFromUniListQueryCache(queryClient, cacheKey, id)
            }
            setFrozen((f) => f?.items.some((it: any) => it.id == id)
                ? { ...f, items: f.items.filter((it: any) => it.id != id) }
                : f)
        })

        return () => {
            cancelled = true
            if (timer) clearTimeout(timer)
            offAdded()
            offDeleted()
            appStateSub.remove()
        }
    }, [listenTimeline, queryClient])

    /*
     * Module socket (`listenSocket` channel, e.g. `bx_projects_{profile id}`): the
     * events of the current user's own entries only, so a full refetch is cheap.
     */
    useEffect(() => {
        if (!listenSocket) return undefined

        const reload = () => {
            refetchRef.current.skipToast = true
            setRequested(true)
            // rows held behind "Show New" would hide the change: show the fresh data at once
            setFrozen(null)
            refetch()
        }
        const offs = ['added', 'edited', 'deleted'].map((sEvent) => subscribe(listenSocket, sEvent, reload))

        return () => offs.forEach((off) => off())
    }, [listenSocket, refetch])

    /*
     * Visible rows are derived from the query cache instead of being copied into
     * local state by effects (one extra commit per data change, plus a reset
     * commit per key change). Local state only holds `frozen`: the rows kept on
     * screen while a background refetch waits behind "Show New".
     *
     * `seen` is the cache snapshot last reconciled. Comparing it in render
     * ("adjust state when a prop changes") freezes the old rows before the new
     * ones are ever committed.
     */
    const [seen, setSeen] = useState(() => ({ key: qKeyId, items: cacheItems, hadData: !!pagesData }))
    if (seen.key !== qKeyId) {
        // Another list: show what the cache has for it, nothing to defer.
        setSeen({ key: qKeyId, items: cacheItems, hadData: !!pagesData })
        if (frozen) setFrozen(null)
        if (requested) setRequested(false)
    } else if (seen.items !== cacheItems) {
        // Rows on screen are kept while new ones wait behind "Show New"; an empty list has
        // nothing to keep, so whatever arrives shows at once. Only rows not on screen yet count:
        // a reorder or a removal shows at once.
        const defer =
            deferNewItems &&
            seen.hadData &&
            seen.items.length > 0 &&
            !frozen &&
            !requested &&
            hasNewItemsForUniList(seen.items, cacheItems)
        if (defer) setFrozen({ key: qKeyId, items: seen.items })
        setSeen({ key: qKeyId, items: cacheItems, hadData: !!pagesData })
        if (requested) setRequested(false)
    }

    const isFrozen = !!frozen && frozen.key === qKeyId
    // Held rows keep their place but show their newest copy: a row changed in place is not a new row (held-rows.ts).
    const heldItems = isFrozen ? frozen.items : null
    const listItems = useMemo(
        () => (heldItems ? refreshHeldRows(heldItems, cacheItems) : cacheItems),
        [heldItems, cacheItems]
    )
    const listReady = !queryEnabled || !!pagesData || status === 'error'

    /*
     * A list the cache holds as empty shows its empty state at once on a revisit, without
     * skeletons, and is always asked again, even while it is still fresh (stale_time), so
     * content that came up in between appears in it (shown at once, see `defer` above).
     */
    const shownEmptyFromCache = useRef<string | null>(null)
    useEffect(() => {
        if (!queryEnabled || !pagesData || cacheItems.length > 0 || isFetching) return
        if (shownEmptyFromCache.current === qKeyId) return
        shownEmptyFromCache.current = qKeyId
        if (queryClient.getQueryState(queryKey)?.isInvalidated) return
        if (Date.now() - (queryClient.getQueryState(queryKey)?.dataUpdatedAt ?? 0) < EMPTY_RECHECK_MIN_MS) return
        // Not held behind "Show New": the list is empty (see `defer`).
        refetch()
        // Once per list key per mount: the key and the data say when.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [qKeyId, !!pagesData])

    // skipToastRef only: on for the first page of a key, off once data landed.
    useEffect(() => {
        refetchRef.current.skipToast = true
    }, [qKeyId])
    useEffect(() => {
        if (pagesData) refetchRef.current.skipToast = false
    }, [pagesData])

    const handleEndReached = useCallback(
        async (lastItemIndex: number | false) => {
            if (!requestUrlRef.current) return
            if (canFetchNextRef.current && canFetchNextRef.current() === false) return
            if (isFetchingNextPage) return
            if (hasNextPage === false) return
            if (lastItemIndex === false) return
            refetchRef.current.skipToast = true
            setRequested(true)
            fetchNextPage()
        },
        [isFetchingNextPage, hasNextPage, fetchNextPage]
    )

    const refetchList = useCallback(() => {
        refetchRef.current.skipToast = true
        setRequested(true)
        return refetch()
    }, [refetch])

    const acceptNewData = useCallback(() => setFrozen(null), [])

    return {
        queryClient,
        queryKey,
        status,
        pagesData,
        cacheItems,
        listItems,
        hasNewData: isFrozen,
        acceptNewData,
        fetchNextPage,
        hasNextPage,
        isFetching,
        isFetchingNextPage,
        isPending,
        isRefetching,
        refetch: refetchList,
        handleEndReached,
        listReady,
        skipToastRef: refetchRef,
    }
}
