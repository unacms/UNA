import { TRACKING_PARAM } from './tracking-param.ts';

/** A guest denial may carry analytics parameters. Never forward their values or
 * look up a different page by dropping query parameters that affect its identity. */
export function deniedPageRequest(pathname: string, search: string) {
    for (const key of new URLSearchParams(search).keys()) {
        if (!TRACKING_PARAM.test(key)) return null;
    }
    return missingPageRequest(pathname, '');
}

/** Next's error boundaries carry no page props. Only look up plain page paths,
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
