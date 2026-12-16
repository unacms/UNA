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
