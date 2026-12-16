import { useEffect, useState } from 'react';
import SearchWindow from './search-window';
import { useSetExploreSearchActive } from 'app/context/explore-search';
import { hasSearchQuery, normalizeSearchQuery, shouldActivateExploreSearch, type SearchQuery } from 'app/lib/search-window';
import type { SearchWindowStatus } from './search-window.types';

type ExploreSearchProps = {
    /** UNA's `static` item (system:get_block_search_window): the page's query, and `focus` from the header's Search. */
    data?: { query?: Record<string, unknown>; focus?: number | boolean; placeholder?: string };
};

/**
 * Explore's search, the apps' search page, X's way: its field and chips on top, the page's featured blocks until a
 * search is typed, its results in their place then, and the blocks again once the field is cleared.
 */
export default function ExploreSearch({ data }: ExploreSearchProps) {
    const setActive = useSetExploreSearchActive();
    const [initialQuery] = useState<SearchQuery>(() => normalizeSearchQuery(data?.query ?? {}));
    const [hasQuery, setHasQuery] = useState(() => hasSearchQuery(initialQuery));
    const [status, setStatus] = useState<SearchWindowStatus>({ hasScope: false, error: false, loading: true });

    const active = shouldActivateExploreSearch({
        hasSearchWindow: true,
        hasQuery,
        hasScope: status.hasScope,
        hasError: status.error,
    });

    useEffect(() => {
        setActive(active);
    }, [active, setActive]);
    useEffect(() => () => setActive(false), [setActive]);

    return (
        <SearchWindow
            initialQuery={initialQuery}
            initialPlaceholder={data?.placeholder}
            mode="explore"
            autoFocus={!!data?.focus}
            onQueryChange={(query) => setHasQuery(hasSearchQuery(query))}
            onStatusChange={setStatus}
        />
    );
}
