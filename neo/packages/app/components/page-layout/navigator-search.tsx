import { useMemo, useRef } from 'react';
import { Platform } from 'react-native';
import { useCurrentUser } from 'app/context/user';
import { appSetting, findElementBySource, hasNonEmptyContent, parseUrl, parseQueryString } from 'app/lib/util';
import type { PageData } from 'app/lib/util/page-data';
import { View } from 'app/design/view';
import { PageTitle } from 'app/ui/molecules/page/page-title';
import { PageCoverBand } from 'app/components/elements/covers/page-cover-band';
import { BlockByName } from 'app/components/block';
import { BlockWrapper } from 'app/components/block-wrapper';
import SearchWindow from 'app/ui/molecules/search-window/search-window';
import type { SearchWindowStatus } from 'app/ui/molecules/search-window/search-window.types';
import { guestSearchQuery, normalizeSearchQuery, searchResultsHref, type SearchQuery } from 'app/lib/search-window';
import type { ComponentProps } from 'react';

type SearchPageLayoutProps = {
    /** UNA's page: its address (`url`, with the query) and its cover and title. */
    data?: (NonNullable<ComponentProps<typeof PageCoverBand>['data']> & NonNullable<ComponentProps<typeof PageTitle>['data']> & { url?: string; user?: unknown; elements?: PageData['elements'] }) | null;
    blocks?: { browse?: string | { name?: string; [key: string]: unknown } };
    [key: string]: unknown;
};

const DEFAULT_BROWSE_BLOCK = {
    name: 'system:search_keyword_result',
    showTitle: false,
    showBg: false,
};

/**
 * The results page (`search-keyword`): the search window in the page, opened on the query in its address, as UNA's
 * site shows it. The window keeps the address in step with its query, so a search can be shared as a link.
 * When UNA's `search_window` service is unavailable (older UNA or transient failure), the search input stays visible
 * and the server-rendered `system:search_keyword_result` block stands in as fallback results.
 */
export default function PageLayout(props: SearchPageLayoutProps) {
    const live = useRef(false);
    const pendingTagEdit = useRef<SearchQuery | null>(null);

    const { currentUser } = useCurrentUser();
    const guestWeb = Platform.OS === 'web' && !props.data?.user && !currentUser;
    const initialQuery = useMemo(() => {
        const { queryString } = parseUrl(String(props.data?.url ?? ''));
        return guestWeb ? guestSearchQuery(queryString) : normalizeSearchQuery(parseQueryString(queryString));
    }, [props.data?.url, guestWeb]);

    const browseBlock = props.blocks?.browse ?? DEFAULT_BROWSE_BLOCK;
    const browseSource = typeof browseBlock === 'string' ? browseBlock : browseBlock?.name;
    const hasFallbackResults = Boolean(
        browseSource && findElementBySource(props.data as PageData | null | undefined, browseSource, hasNonEmptyContent),
    );
    const fallbackContent = hasFallbackResults
        ? <BlockByName data={props.data as PageData} name={browseBlock} contentOnly />
        : undefined;

    const syncAddress = (query: SearchQuery) => {
        if (Platform.OS !== 'web' || typeof window === 'undefined') return;
        const href = searchResultsHref(query, window.location.pathname);
        if (href !== window.location.pathname + window.location.search)
            window.history.replaceState(window.history.state, '', href);
    };

    const onQueryChange = (query: SearchQuery) => {
        // Leave the original link intact until a live search succeeds. Fallback searches navigate on submit.
        pendingTagEdit.current = null;
        if (query === initialQuery) return;
        if (live.current) syncAddress(query);
        else if (initialQuery.type === 'keyword') pendingTagEdit.current = query;
    };

    const onStatusChange = ({ hasScope }: SearchWindowStatus) => {
        live.current = hasScope;
        if (hasScope && pendingTagEdit.current) {
            syncAddress(pendingTagEdit.current);
            pendingTagEdit.current = null;
        }
    };

    return (
        <View className="w-full flex-1">
            {/* The page's cover band above its title, as on the site (desktop). */}
            <PageCoverBand data={props.data} />
            <View className={appSetting('layout', 'max_width_block') + ' mx-auto w-full gap-3 px-3 pt-4 pb-3 sm:px-4'}>
                <PageTitle data={props.data} />
                <BlockWrapper>
                    <SearchWindow
                        key={props.data?.url ?? ''}
                        initialQuery={initialQuery}
                        mode="page"
                        autoFocus={false}
                        onQueryChange={onQueryChange}
                        onStatusChange={onStatusChange}
                        fallbackContent={fallbackContent}
                    />
                </BlockWrapper>
            </View>
        </View>
    );
}
