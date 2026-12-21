/** A gateway or a module can return valid JSON without UNA's page payload.
 * Classify it before caching or rendering. An absent viewer on a failed
 * request is not a sign-out. */
export function pageResponse<T extends object>(value: unknown, status: number): {
    code: number;
    data?: T & { page_status?: string | number };
} {
    const envelope = value as { code?: unknown; data?: unknown } | null;
    const code = Number(envelope?.code) || status;
    const page = envelope?.data;
    if (page && typeof page === 'object' && !Array.isArray(page) && Object.keys(page).length) {
        return { code, data: page as T };
    }
    return { code: code === 404 || code === 403 ? code : 503 };
}

/** Match the page's notFound() boundary, which already supplies noindex.
 * A missing home response without a page payload stays on the fallback. */
export function usesNotFound(response: { code?: number; data?: { page_status?: string | number } }, path: string) {
    if (response.code === 404 && path !== '' && path !== 'home' && path !== 'index') return true;
    return (response.code ?? 0) < 500 && Number(response.data?.page_status) === 404;
}
