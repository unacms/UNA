/** The initial page embedded by UNA in the guest document, including a genuine empty result. */
export interface GuestPage {
    guest_first_page: true
    data: readonly unknown[]
    request_url: string
    params: Record<string, unknown>
    unit: string
    module: string
}

export type MemberPage = Omit<GuestPage, 'guest_first_page' | 'module'> & { member_first_page_for: number; module?: string }
type Endpoint = Partial<Omit<GuestPage, 'data' | 'guest_first_page'>> & { guestPage?: GuestPage; memberPage?: MemberPage }

/** Signed-in pages mount after auth hydration. Only seed the original, unfiltered
 * document for the profile UNA used to render it. Refreshes have a new revision. */
export function matchingMemberPage(endpoint: Endpoint | undefined, viewer: unknown, owner: unknown): MemberPage | undefined {
    const page = endpoint?.memberPage
    if (!endpoint || !page || !viewer || !owner || !Number.isSafeInteger(page.member_first_page_for) || page.member_first_page_for <= 0) return
    if (String(page.member_first_page_for) !== String(viewer) || String(viewer) !== String(owner)) return
    if (!Array.isArray(page.data) || !page.request_url || !page.params || !page.unit || (!page.module && page.unit !== 'feed')) return
    if (page.request_url !== endpoint.request_url || page.module !== endpoint.module || page.unit !== endpoint.unit) return
    if (page.params !== endpoint.params || (page.params.start !== 0 && page.params.start !== '0')) return
    return page
}

export function memberTabUpdatedAt(route: {
    memberTab?: { viewer: unknown; ts?: unknown; updatedAt: number }
    inited?: boolean
    pageData?: { user?: { id?: unknown }; page_status?: unknown }
}, viewer: unknown, ts: unknown): number | undefined {
    const tab = route?.memberTab
    if (!tab || !viewer || tab.ts !== ts || !route.inited || route.pageData?.page_status) return
    if (String(tab.viewer) === String(viewer) && String(route.pageData?.user?.id) === String(viewer)) return tab.updatedAt
}

/** An endpoint replacement or a filter change must use its own query, never the server's original rows. */
export function matchingGuestPage(endpoint?: Endpoint, pageUrl?: string): GuestPage | undefined {
    const page = endpoint?.guestPage
    if (!page?.guest_first_page || !Array.isArray(page.data) || !page.request_url || !page.params) return
    if (page.request_url !== endpoint?.request_url || page.module !== endpoint.module || page.unit !== endpoint.unit) return
    if (page.params !== endpoint.params) return
    if (page.params.start === 0 || page.params.start === '0') return page
    return matchesPagerLink(page.params, pageUrl) ? page : undefined
}

/** A lazy profile tab may have several lists. Each still needs its own
 * matchingGuestPage check. A reset or a new page revision drops the seed. */
export function guestTabUpdatedAt(route: {
    guestTab?: { ts?: unknown; updatedAt: number }
    inited?: boolean
    pageData?: { user?: unknown; page_status?: unknown }
}, layout: string, keyword: unknown, ts: unknown): number | undefined {
    const tab = route?.guestTab
    if (!tab || tab.ts !== ts || keyword || layout !== 'profile' || !route.inited) return
    const page = route.pageData
    if (page && !page.user && !page.page_status) return tab.updatedAt
}

// Only the original, unfiltered Featured block can reuse its embedded rows.
// Keep the endpoint's own paging parameters for all subsequent requests.
export function guestFeaturedPage(page?: GuestPage & { filter_form?: unknown }, source?: string, overrides?: unknown): GuestPage | undefined {
    if (!page?.guest_first_page || !page.module || !page.unit || page.filter_form || overrides) return
    if (source !== page.module + ':browse_featured' || page.params?.type !== 'featured') return
    return matchingGuestPage({ ...page, guestPage: page })
}

/** A guest can open a pager link directly. Check the offset and any explicit
 * page size before using that slice as the initial rows of the infinite list. */
function matchesPagerLink(params: GuestPage['params'], pageUrl?: string): boolean {
    const { start, per_page: size } = params
    if (typeof start !== 'number' || !Number.isSafeInteger(start) || start <= 0) return false
    if (typeof size !== 'number' || !Number.isSafeInteger(size) || size <= 0) return false
    if (typeof pageUrl !== 'string') return false
    const [path = ''] = pageUrl.split('#')
    const query = new URLSearchParams(path.split('?')[1] ?? '')
    const offsets = query.getAll('start')
    const sizes = query.getAll('per_page')
    if (offsets.length !== 1 || offsets[0] !== String(start)) return false
    return sizes.length === 0 || (sizes.length === 1 && sizes[0] === String(size))
}

type SectionRow = { type?: string; data?: { source?: string; content?: { type?: string; data?: unknown }[] } }

/** A missing biography has no rendered content. As the first virtual row it would
 * make the list measure a blank block before it can show the first real post. */
export function isEmptyGuestTextBlock(row?: SectionRow): boolean {
    const content = row?.data?.content
    return row?.type === 'block' && Array.isArray(content) && content.length === 1
        && content[0]?.type === 'entity_text' && content[0].data === false
}

/** Explore shows its Studio previews only before a search is active. */
function isExploreWindow(item: { type?: string; data?: unknown }): boolean {
    if (item.type !== 'static') return false
    const search = item.data as { element?: string; mode?: string; query?: unknown } | undefined
    return search?.element === 'search_window' && search.mode === 'explore'
        && !!search.query && typeof search.query === 'object' && !Object.keys(search.query).length
}

/** Keep the field or showcase with its populated previews. Live lists
 * and other widgets retain their own loading state. */
function isShowcasePage(rows: SectionRow[]): boolean {
    let explore = false
    let populated = false
    let showcase = false
    const ready = rows.every(row => {
        const content = row?.data?.content
        if (row?.type !== 'block' || !Array.isArray(content) || !content.length) return false
        return content.every(item => {
            if (item && isExploreWindow(item)) {
                explore = true
                return true
            }
            if (item?.type === 'menu') return true
            if (item?.type !== 'browse_simple') return false
            const preview = item.data as { params?: { view?: string }; data?: unknown[] } | undefined
            if (!Array.isArray(preview?.data)) return false
            if (preview.data.length) {
                populated = true
                if (preview.params?.view === 'showcase') showcase = true
            }
            return true
        })
    })
    return ready && populated && (showcase || explore)
}

/** The initial web profile should keep its biography until the rest of the page
 * can hydrate. Other tabs still load their blocks independently. */
export function guestProfileScene<T extends { link?: string; data?: SectionRow[] }>(
    route: T | undefined,
    initialLink?: string,
) {
    if (!Array.isArray(route?.data)) return route
    const initialGuestProfile = !!initialLink && initialLink === route.link
    const hasEmptyText = route.data.some(isEmptyGuestTextBlock)
    if (!initialGuestProfile && !hasEmptyText) return route
    return {
        ...route,
        initialGuestProfile,
        data: hasEmptyText ? route.data.filter(row => !isEmptyGuestTextBlock(row)) : route.data,
    }
}

/** With no feed entries, keep the empty state after Studio's leading blocks
 * and before the sidebar and after-list blocks that follow the feed. */
export function emptyProfileFeedFirst(route?: {
    initialGuestProfile?: boolean
    endpoint?: { unit?: string }
    data?: readonly unknown[]
}, entries: readonly unknown[] = []): boolean {
    return route?.initialGuestProfile === true && route.endpoint?.unit === 'feed'
        && Array.isArray(route.data) && entries.length === 0
}

/** A media view uses the same text element as posts. Only the media
 * service's own image is eligible for the guest gallery treatment. */
export function mediaViewPhoto(row?: SectionRow) {
    if (row?.type !== 'block' || !row.data?.source?.endsWith(':media_view')) return
    const content = row.data.content
    if (!Array.isArray(content) || content[0]?.type !== 'entity_text') return
    const photo = content[0].data as { image?: { src?: string } } | undefined
    if (photo?.image?.src) return photo
}

type StaticSection = { endpoint?: { request_url?: string }; data?: SectionRow[] }

/** The gallery initially renders slide zero. Use the record itself so
 * unrelated cards with the same id never receive its priority. */
function firstGalleryItems(rows: SectionRow[]) {
    for (const row of rows) {
        const content = row?.data?.content
        if (row?.type !== 'block' || !Array.isArray(content)) continue
        for (const item of content) {
            if (item?.type !== 'browse_simple') continue
            const preview = item.data as { params?: { view?: string }; data?: unknown[] } | undefined
            const view = preview?.params?.view
            if (view !== 'gallery' && view !== 'galery') continue
            if (Array.isArray(preview?.data) && preview.data.length) return preview.data
        }
    }
}

export function guestGalleryLead(route?: StaticSection) {
    if (route?.endpoint?.request_url || !Array.isArray(route?.data) || mediaViewPhoto(route.data[0])) return
    return firstGalleryItems(route.data)?.[0]
}

/** A static gallery or media view has a short sequence of Studio blocks.
 * Virtualizing just its first rows can omit the photo from the document. */
export function isStaticGallery(route?: StaticSection): boolean {
    if (route?.endpoint?.request_url || !Array.isArray(route?.data)) return false
    return route.data.some(mediaViewPhoto) || !!firstGalleryItems(route.data) || isShowcasePage(route.data)
}

type GuestCard = {
    id?: unknown
    skeleton?: unknown
    unit?: string
    image?: { src?: string }
    cover?: { src?: string }
}

export type GuestCardPriority = 'all' | 'tablet' | 'wide-tablet'

function isPlainCard(row: GuestCard | undefined, unit: string): boolean {
    return row?.id != null && !row.skeleton && (!row.unit || row.unit === unit)
        && !row.image?.src && !row.cover?.src
}

function tabletCardPriority(page: GuestPage, row: GuestCard, index: number): GuestCardPriority | undefined {
    const content = page.unit === 'general-content-card'
    if (!content && page.unit !== 'general-profile-card') return
    if (index !== 1 && !(content && index === 2)) return
    if (row.unit && row.unit !== page.unit) return
    if (!row.image?.src && !row.cover?.src) return
    for (let i = 0; i < index; ++i) {
        if (!isPlainCard(page.data[i] as GuestCard | undefined, page.unit)) return
    }
    return index === 1 ? 'tablet' : 'wide-tablet'
}

/** Only the seeded guest grid gets hints. Profiles can lead with initials.
 * A content grid can start with two text-only cards on a three-column tablet. */
export function guestCardPriority(page: GuestPage | undefined, item: GuestCard | undefined, index: number): GuestCardPriority | undefined {
    if (!page || item?.id == null || item.skeleton) return
    const row = page.data[index] as GuestCard | undefined
    if (row?.id !== item.id || row.skeleton) return
    if (index === 0) return 'all'
    return tabletCardPriority(page, row, index)
}

/** VirtuosoGrid measures one card for every cell. Let trailing Studio blocks
 * (including the stacked sidebar) take their natural height below the grid. */
export function splitGuestGridRows<T extends { type?: string }>(rows: readonly T[]) {
    let end = rows.length
    while (end > 0 && rows[end - 1]?.type === 'block') end--
    return {
        listRows: end === rows.length ? rows : rows.slice(0, end),
        rowsAfter: rows.slice(end),
    }
}
