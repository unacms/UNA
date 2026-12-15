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
