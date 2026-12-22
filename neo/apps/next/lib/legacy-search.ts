type SearchRequest = Pick<Request, 'method' | 'headers'> & {
    nextUrl: Pick<URL, 'pathname' | 'href'>;
};

/** UNA's old search page is a link alias. Its PHP data and form endpoints still belong to UNA. */
export function legacySearchTarget({ method, headers, nextUrl }: SearchRequest): URL | null {
    if (nextUrl.pathname !== '/searchKeyword.php' || (method !== 'GET' && method !== 'HEAD')) return null;

    const mode = headers.get('sec-fetch-mode');
    if ((mode && mode !== 'navigate') || headers.has('x-requested-with') || headers.has('content-type')) return null;

    // Older browsers and link checkers can omit Fetch Metadata.
    const accept = headers.get('accept')?.toLowerCase();
    if (accept && accept !== '*/*' && !accept.includes('text/html') && !accept.includes('application/xhtml+xml')) return null;

    const target = new URL(nextUrl.href);
    // Mirror BxBaseServicesSearch::_isSearchWindowPage. Even type=keyword means a hashtag search.
    for (const key of ['type', 'cat', 'live_search']) {
        if (target.searchParams.getAll(key).some(value => value !== '' && value !== '0')) return null;
    }

    target.pathname = '/search-keyword';
    return target;
}
