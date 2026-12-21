/** Next's notFound() carries no page props. Only look up plain page paths,
 * never replay form/query inputs or turn an asset miss into a page request. */
export function missingPageRequest(pathname: string, search: string) {
    if (search || !pathname.startsWith('/') || pathname === '/' || pathname.startsWith('//')) return null;
    let path: string;
    try {
        path = decodeURIComponent(pathname.slice(1));
    } catch {
        return null;
    }
    if (!/^[\p{L}\p{M}\p{N}_/-]+$/u.test(path) || /^(?:_next|static|api)\//.test(path)) return null;
    return '/api.php?r=system/get_page_by_request/TemplServicePages&params[]=' + encodeURIComponent(path);
}

type ErrorPage = {
    page_status?: number | string;
    guest_not_found?: { title?: unknown; text?: unknown };
    user?: unknown;
    redirect?: unknown;
};

/** Never use the page's title, description, or an arbitrary API error. */
export function guestNotFound(page?: ErrorPage | null) {
    if (!page || (page.page_status !== 404 && page.page_status !== '404') || page.user || page.redirect) return;
    const { title, text } = page.guest_not_found ?? {};
    if (typeof title !== 'string' || typeof text !== 'string' || !title.trim() || !text.trim()) return;
    return { title, text };
}
