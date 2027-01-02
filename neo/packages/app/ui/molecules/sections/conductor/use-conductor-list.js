import { useCallback } from 'react'
import { matchesFeedOwnerFilter, socketChannelForList, useUniListQuery } from 'app/lib/browse-query'
import { useCurrentUser } from 'app/context/user'

/**
 * How long a native list stays in the TanStack cache after its tab unmounts.
 * Long on purpose: tab screens are revisited constantly and should paint from
 * cache. Web keeps TanStack's default instead — it refetches on window focus.
 */
const NATIVE_LIST_GC_MS = 30 * 60 * 1000

/**
 * Conductor list: UniList query keyed by the active tab endpoint.
 * A page can already contain the first rows.
 *
 * Thin wrapper over `useUniListQuery` that pins the conductor-specific bits:
 * the endpoint comes from the route, the feed socket is always listened to,
 * and `matchesNewContent` filters socket items by the feed's owner filter so a
 * post on someone else's wall does not light up "Show New" on this one.
 *
 * @param {object}  opts
 * @param {object}  opts.route       Route whose `endpoint` is fetched.
 * @param {array}   opts.queryKey    From `conductorListQueryKey`.
 * @param {boolean} [opts.enabled=true]
 * @param {boolean} [opts.deferNewItems=true]  Hold socket items behind "Show New".
 * @param {boolean} [opts.refetchOnWindowFocus=false]
 * @param {number}  [opts.gcTime]    Override; else native 30min / web default.
 * @param {boolean} [opts.listenPageReload=false]  Refetch on `page/reload` (web).
 */
export function useConductorList({
    route,
    queryKey,
    initialPage,
    initialPageUpdatedAt,
    enabled = true,
    deferNewItems = true,
    refetchOnWindowFocus = false,
    gcTime,
    listenPageReload = false,
}) {
    const { currentUser } = useCurrentUser()
    const matchesNewContent = useCallback(
        (item) => matchesFeedOwnerFilter(route, item),
        [route]
    )

    const list = useUniListQuery({
        queryKey,
        requestUrl: route?.endpoint?.request_url,
        defaultParams: route?.endpoint?.params,
        initialPage,
        initialPageUpdatedAt,
        enabled,
        deferNewItems,
        refetchOnWindowFocus,
        refetchOnReconnect: true,
        gcTime: gcTime ?? (refetchOnWindowFocus ? undefined : NATIVE_LIST_GC_MS),
        listenPageReload,
        listenFeed: true,
        // Edited posts are patched into lists of posts only (a notification may share a post's id).
        isFeedList: route?.endpoint?.unit === 'feed',
        // the module's own entries changed (e.g. a project added by the agent)
        listenSocket: socketChannelForList(route?.endpoint?.module, currentUser?.id),
        matchesNewContent,
    })

    // The first page says the list is empty only because nothing was asked for yet
    // (a search page before its form is used), so the list shows no "Nothing found".
    const hideEmptyMsg = !!list.pagesData?.pages?.[0]?.hideEmptyMsg
    // The latest answer's own empty state (a search that found nothing), over the page's.
    const emptyState = list.pagesData?.pages?.[0]?.emptyState ?? null

    return { ...list, hideEmptyMsg, emptyState }
}
