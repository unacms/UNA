/** A first page embedded by UNA in the guest document, including a genuine empty result. */
export interface GuestPage {
    guest_first_page: true
    data: readonly unknown[]
    request_url: string
    params: Record<string, unknown>
    unit: string
    module: string
}

type Endpoint = Partial<Omit<GuestPage, 'data' | 'guest_first_page'>> & { guestPage?: GuestPage }

/** An endpoint replacement or a filter change must use its own query, never the server's original rows. */
export function matchingGuestPage(endpoint?: Endpoint): GuestPage | undefined {
    const page = endpoint?.guestPage
    if (!page?.guest_first_page || !Array.isArray(page.data) || !page.request_url || !page.params) return
    if (page.request_url !== endpoint?.request_url || page.module !== endpoint.module || page.unit !== endpoint.unit) return
    if (page.params !== endpoint.params || Number(page.params.start) !== 0) return
    return page
}

type ProfileRow = { type?: string; data?: { content?: { type?: string; data?: unknown }[] } }

/** A missing biography has no rendered content. As the first virtual row it would
 * make the list measure a blank block before it can show the first real post. */
export function isEmptyGuestTextBlock(row?: ProfileRow): boolean {
    const content = row?.data?.content
    return row?.type === 'block' && Array.isArray(content) && content.length === 1
        && content[0]?.type === 'entity_text' && content[0].data === false
}

/** The initial web profile should keep its biography until the rest of the page
 * can hydrate. Other tabs still load their blocks independently. */
export function guestProfileScene<T extends { link?: string; data?: ProfileRow[] }>(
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

/** On a narrow profile the sidebar joins the list after hydration. An empty
 * feed with no leading blocks belongs before those new rows, as on UNA. */
export function emptyProfileFeedFirst(route?: {
    initialGuestProfile?: boolean
    endpoint?: { unit?: string }
    data?: readonly unknown[]
}): boolean {
    return route?.initialGuestProfile === true && route.endpoint?.unit === 'feed' && route.data?.length === 0
}
