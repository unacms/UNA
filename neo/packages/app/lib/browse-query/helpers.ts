import { fetcher } from 'app/lib/fetcher'
import type { QueryClient } from '@tanstack/react-query'

/**
 * Shared UniList + useInfiniteQuery helpers.
 * Used by browse, browse-list, comments, grid, and conductor — not conductor-specific.
 */

export async function fetchUniListData({ pageParam, requestUrl, defaultParams }: { pageParam: any; requestUrl: string; defaultParams: any }) {
    const currentParam = pageParam || defaultParams

    if (!requestUrl) {
        return { data: [], params: currentParam || {} }
    }

    const sUrl =
        requestUrl +
        JSON.stringify({ params: currentParam })

    const res = await fetcher(sUrl)
    const payload = Array.isArray(res?.data) ? res.data[0]?.data : undefined

    return listPageFromPayload(payload, currentParam)
}

/** Embedded and fetched rows use the same cursor, end marker and empty state. */
export function listPageFromPayload(payload: any, currentParam: any) {
    const params = payload?.params ?? currentParam ?? {}
    if (payload?.data) {
        return {
            data: payload.data,
            params: params,
            cursor:
                payload.unit != 'notifications'
                    ? params.start + params.per_page
                    : params.start,
            // UNA says the list ends here (`has_more: false`, timeline feeds): no next request, or a
            // short page would ask for one and show its skeletons under the rows. The cursor stays,
            // so a live update that brings more rows can turn paging back on.
            ...(payload.has_more === false ? { hasMore: false } : null),
            // UNA's "nothing to list yet" (a search nobody has run): no "Nothing found" for it.
            ...(payload.hide_empty_msg ? { hideEmptyMsg: true } : null),
            // UNA's words for this answer when it is empty (a search that found nothing), which the
            // page's own copy can't know.
            ...(payload.empty_state ? { emptyState: payload.empty_state } : null),
        }
    }

    return { data: [], params: currentParam || {} }
}

/** Visible list items plus a "new data available" flag (deferred refetch results). */
export type UniListRefetchState = { visibleItems: any[]; hasNewData: boolean; [key: string]: any };

export const refetchUniListReducer = (state: UniListRefetchState, action: any): UniListRefetchState => {
    switch (action.type) {
        case 'SET_ITEMS':
            return {
                visibleItems: action.items,
                hasNewData: false
            }
        case 'PREPEND_ITEM':
            return {
                ...state,
                visibleItems: [action.item, ...state.visibleItems]
            }
        case 'APPEND_ITEM':
            return {
                ...state,
                visibleItems: [...state.visibleItems, action.item]
            }
        case 'REMOVE_ITEM':
            return {
                ...state,
                visibleItems: state.visibleItems.filter((item: any) => item.id != action.id)
            }
        case 'SHOW_NEW_DATA':
            return {
                ...state,
                hasNewData: true
            }
        default:
            return state
    }
}

export const flattenPagesForUniList = (pagesData: any) => (pagesData?.pages ?? []).flatMap((p: any) => p.data ?? [])

/**
 * Skeletons under the rows for the next page only once the rows fill a page. A shorter list
 * has its end in view, so it asks for the next page at once (a feed may hold more events than
 * the viewer sees); that check shows nothing, and whatever it finds simply appears.
 */
export function showsNextPageSkeleton(rowCount: number, perPage: unknown, loadingNext: boolean): boolean {
    const size = Number(perPage)
    return loadingNext && rowCount >= (size > 0 ? size : 1)
}

/** Cursor paging (browse, conductor). */
export function cursorNextPageParam(lastPage: any) {
    return lastPage?.data?.length > 0 && lastPage?.cursor && lastPage?.hasMore !== false
        ? { ...lastPage.params, start: lastPage.cursor }
        : undefined
}

/** start/per_page paging (browse-list). */
export function startPerPageNextPageParam(lastPage: any) {
    return lastPage?.data?.length > 0
        ? {
            ...lastPage.params,
            start: lastPage.params.start + lastPage.params.per_page,
        }
        : undefined
}

export const prependItemToUniListQueryCache = (queryClient: QueryClient, queryKey: unknown[], item: any) => {
    if (!item?.id || !queryClient) return

    queryClient.setQueryData(queryKey, (old: any) => {
        if (!old?.pages?.length) return old

        const exists = old.pages.some((page: any) =>
            (page.data ?? []).some((i: any) => i.id == item.id)
        )
        if (exists) return old

        const [firstPage, ...restPages] = old.pages
        return {
            ...old,
            pages: [
                {
                    ...firstPage,
                    data: [item, ...(firstPage.data ?? [])],
                },
                ...restPages,
            ],
        }
    })
}

/** Pinned and sticked rows stay on the first page, so they are not the scroll boundary. */
function sticksToFirstPage(item: any): boolean {
    return Number(item?.pinned) > 0 || Number(item?.sticked) > 0
}

/**
 * A full first page whose ordinary rows are all new sits entirely above the
 * cached rows: merging it would leave a hole, and the next scroll continues
 * from the old cursor, so those rows never load. A short page already holds
 * every new row. A shared ordinary id means the boundary is inside this page.
 * Pinned and sticked rows are ignored: they repeat on every first page.
 */
export function firstPageLeavesAGap(cached: any, freshPage: any): boolean {
    const freshItems: any[] = freshPage?.data ?? []
    const perPage = Number(freshPage?.params?.per_page)
    if (!cached?.pages?.length || !freshItems.length || !perPage || freshItems.length < perPage) return false

    const cachedIds = new Set<string>()
    for (const page of cached.pages) {
        for (const item of page.data ?? []) {
            if (!sticksToFirstPage(item)) cachedIds.add(String(item.id))
        }
    }
    const ordinary = freshItems.filter((item) => !sticksToFirstPage(item))
    return ordinary.length > 0 && ordinary.every((item) => !cachedIds.has(String(item.id)))
}

/** Drop scrolled pages and continue from this first page. Its cursor is the next request. */
export function replaceUniListQueryWithFirstPage(queryClient: QueryClient, queryKey: unknown[], freshPage: any) {
    queryClient.setQueryData(queryKey, { pages: [freshPage], pageParams: [undefined] })
}

/**
 * A list that had ended (`hasMore: false` on its last page) pages again when a fresh first
 * page has more after it: new rows on top may have pushed rows between it and the cached
 * ones, and the cached cursor is where the next request finds them (repeats are deduped).
 */
function resumePagingAfterMerge(pages: any[], freshPage: any): any[] {
    const last = pages.at(-1)
    if (freshPage?.hasMore === false || last?.hasMore !== false) return pages
    const resumed = { ...last }
    delete resumed.hasMore
    return [...pages.slice(0, -1), resumed]
}

/**
 * Put a freshly fetched first page on top of the cached pages: the fresh rows
 * (in server order, pinned rows included), then the old first-page rows that
 * fell out of it. Later pages stay; rows they now repeat are dropped by
 * `dedupeUniListItems`. Returns false (cache untouched) when every fresh row
 * is already cached.
 */
export const mergeFirstPageIntoUniListQueryCache = (queryClient: QueryClient, queryKey: unknown[], freshPage: any): boolean => {
    const freshItems: any[] = freshPage?.data ?? []
    if (!freshItems.length || !queryClient) return false

    let merged = false
    queryClient.setQueryData(queryKey, (old: any) => {
        if (!old?.pages?.length) return old

        const cachedIds = new Set<string>()
        for (const page of old.pages) {
            for (const item of page.data ?? []) cachedIds.add(String(item.id))
        }
        if (freshItems.every((item) => cachedIds.has(String(item.id)))) return old

        const freshIds = new Set(freshItems.map((item) => String(item.id)))
        const [firstPage, ...restPages] = old.pages
        merged = true
        const pages = [
            {
                ...firstPage,
                data: [
                    ...freshItems,
                    ...(firstPage.data ?? []).filter((item: any) => !freshIds.has(String(item.id))),
                ],
            },
            ...restPages,
        ]
        return { ...old, pages: resumePagingAfterMerge(pages, freshPage) }
    })
    return merged
}

/**
 * Drop repeated ids, keeping the first. Offset paging repeats rows at a page
 * boundary after rows were added on top since the previous page was loaded.
 */
export const dedupeUniListItems = (items: any[]) => {
    const seen = new Set<string>()
    let hasDuplicates = false
    const result = items.filter((item) => {
        if (item?.id == null) return true
        const id = String(item.id)
        if (seen.has(id)) {
            hasDuplicates = true
            return false
        }
        seen.add(id)
        return true
    })
    return hasDuplicates ? result : items
}

export const removeItemFromUniListQueryCache =(queryClient: QueryClient, queryKey: unknown[], id: number | string) => {
    if (id == null || !queryClient) return

    queryClient.setQueryData(queryKey, (old: any) => {
        if (!old?.pages?.length) return old

        return {
            ...old,
            pages: old.pages.map((page: any) => ({
                ...page,
                data: (page.data ?? []).filter((item: any) => item.id != id),
            })),
        }
    })
}

/**
 * Put a fresh copy of an item into the cached pages, in place. The list and
 * its scroll stay as they are; only rows with the same id change.
 */
export const replaceItemInUniListQueryCache = (queryClient: QueryClient, queryKey: unknown[], item: any) => {
    if (item?.id == null || !queryClient) return

    queryClient.setQueryData(queryKey, (old: any) => {
        if (!old?.pages?.length) return old
        let changed = false
        const pages = old.pages.map((page: any) => {
            if (!(page.data ?? []).some((it: any) => it.id == item.id)) return page
            changed = true
            return {
                ...page,
                data: page.data.map((it: any) => (it.id == item.id ? { ...it, ...item, id: it.id } : it)),
            }
        })
        return changed ? { ...old, pages } : old
    })
}

/**
 * An edited post into every list of posts kept in memory (queries with `meta.feedList`, see useUniListQuery),
 * mounted or not: an edit on a post's own page reaches the feed under it too. Other lists are left alone (a
 * notification may share a post's id).
 */
export const replaceItemInFeedListsCache = (queryClient: QueryClient, item: any) => {
    if (item?.id == null || !queryClient) return
    for (const query of queryClient.getQueryCache().findAll({ predicate: (q) => q.meta?.feedList === true })) {
        replaceItemInUniListQueryCache(queryClient, query.queryKey as unknown[], item)
    }
}

export const matchesFeedOwnerFilter = (pageRoute: any, item: any) => {
    const ownerId = pageRoute?.endpoint?.params?.owner_id
    if (!ownerId) return true

    return (
        Math.abs(ownerId) == Math.abs(item?.owner_id) ||
        Math.abs(ownerId) == Math.abs(item?.object_privacy_view)
    )
}

/** True only when `next` has rows that were not in `prev`: reorders and removals are not new content. */
export const hasNewItemsForUniList = (prev: any[], next: any[]) => {
    const prevIds = new Set((prev ?? []).map((item) => String(item?.id)))
    return (next ?? []).some((item) => !prevIds.has(String(item?.id)))
}

export const isSameItemsForUniList = (a: any, b: any) => {
    if (a.length !== b.length) return false
    for (let i = 0; i < a.length; i++) {
        if (a[i].id !== b[i].id) {
            return false
        }
    }
    return true
}
