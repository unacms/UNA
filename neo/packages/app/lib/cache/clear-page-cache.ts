import { clearTabPageCache, clearCachedPagesByUrls } from 'app/lib/cache/native-tab-page-cache'
import { clearConductorCache, clearCachedConductorStatesByUrls } from 'app/lib/cache/native-conductor-cache'
import { clearListScrollCache } from 'app/lib/cache/list-scroll-cache'
import { clearWikiPageCache } from 'app/lib/cache/wiki-page-cache'
import { clearObjectState } from 'app/lib/object-state'
import { viewRecorder } from 'app/lib/view-recorder'

const normalizePageUrl = (url: unknown) =>
    String(url ?? '').replace(/^\/+/, '').replace(/^page\//, '').replace(/\/+$/, '')

/**
 * A form was saved and redirected to `pageData`: forget the saved copies of this page and of its
 * submenu pages (their tabs), which hold blocks from before the save. Other pages keep theirs.
 */
export function clearCachedPageGroup(pageData: any) {
    const items: any[] = Object.values(pageData?.menu?.items ?? {})
    const urls = new Set(
        [pageData?.url, ...items.map((item) => item?.link)]
            .map(normalizePageUrl)
            .filter(Boolean)
    )
    clearCachedPagesByUrls(urls, normalizePageUrl)
    clearCachedConductorStatesByUrls(urls, normalizePageUrl)
}

/** Drop all in-memory page / conductor / scroll / wiki / object caches (logout, session switch). */
export function clearAllPageCache() {
    clearTabPageCache()
    clearConductorCache()
    clearListScrollCache()
    clearWikiPageCache()
    clearObjectState()
    // A new viewer: what the previous one saw counts again for them.
    viewRecorder.reset()
}
