/**
 * How many results each of Search's tabs has, from one request: GET /search with the modules of
 * every tab (`section`) and without comments, so a module's count is its entries' as its tab lists
 * them. Each tab then asks its own search only once it is shown. A site's search counts up to 10
 * hits a module (`count_more`: "10+"); the shown tab's own list says how many it found once it is
 * in. The Feed's posts are the feed's own search (GET /search/content) and have no count here.
 */
import { useQuery } from '@tanstack/react-query';

import type { Schema } from 'una-api';

import { unwrap } from '../../lib/api';
import { useApp } from '../../lib/context';
import type { SearchTab } from '../../lib/router';

type SearchGroup = Schema<'SearchGroup'>;

/** A tab's count; `count` undefined while it is not known. */
export type TabCount = { count: number | undefined; more: boolean };

/** The modules each tab lists, by the names GET /search gives them; the site leaves out those it has not. */
export const TAB_MODULES: Record<Exclude<SearchTab, 'posts'>, readonly string[]> = {
    people: ['bx_persons', 'bx_organizations'],
    groups: ['bx_groups'],
    spaces: ['bx_spaces'],
    events: ['bx_events'],
    discussions: ['bx_forum'],
    articles: ['bx_posts'],
    photos: ['bx_photos'],
    albums: ['bx_albums'],
    videos: ['bx_videos'],
    files: ['bx_files'],
    polls: ['bx_polls'],
    tasks: ['bx_tasks'],
};

const SECTION = Object.values(TAB_MODULES).flat().join(',');

export const searchCountsKey = (q: string) => ['search', 'counts', q] as const;

/** What the site answered: the modules it searched (its query's `section`) and what it found in them. */
export type SiteSearch = { searched: readonly string[]; groups: readonly SearchGroup[] };

/**
 * Each tab's count in the site's answer (null: none came, every count is unknown). A module the
 * site searched with no hits is not in its groups: its tab found nothing. A tab none of whose
 * modules the site searched (one Studio leaves out of its search, which the tab's own search
 * still finds in) has no count until its own search answers.
 */
export function tabCounts(answer: SiteSearch | null | undefined): Partial<Record<SearchTab, TabCount>> {
    if (!answer) return {};
    const byName = new Map(answer.groups.map((g) => [g.name, g]));
    const out: Partial<Record<SearchTab, TabCount>> = {};
    for (const [tab, modules] of Object.entries(TAB_MODULES) as [Exclude<SearchTab, 'posts'>, readonly string[]][]) {
        if (!modules.some((name) => answer.searched.includes(name))) continue;
        let count = 0;
        let more = false;
        for (const name of modules) {
            const group = byName.get(name);
            if (!group) continue;
            count += group.count;
            more ||= group.count_more;
        }
        out[tab] = { count, more };
    }
    return out;
}

/** The modules a search's answer says it searched: its query's `section`, comma separated. */
export function searchedModules(query: Record<string, unknown>): string[] {
    return typeof query.section === 'string' ? query.section.split(',').filter(Boolean) : [];
}

/** The tabs' counts for the words, from the site's search. */
export function useSearchCounts(q: string): Partial<Record<SearchTab, TabCount>> {
    const { api } = useApp();
    const query = useQuery({
        queryKey: searchCountsKey(q),
        // the counts are the tabs' labels only: a site that can't answer (an older one, an error)
        // leaves them unknown until a tab's own list is in, and Refresh does not fail on them
        queryFn: async (): Promise<SiteSearch | null> => {
            try {
                const answer = unwrap(await api.GET('/search', { params: { query: { q, section: SECTION, comments: false } } }));
                return { searched: searchedModules(answer.query), groups: answer.groups };
            } catch {
                return null;
            }
        },
        enabled: !!q,
        staleTime: 30_000,
    });
    return tabCounts(query.data);
}
