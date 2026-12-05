import { createContext, useCallback, useContext, useMemo, useState, type ReactNode } from 'react';

/**
 * Explore with a search typed: its results stand in place of the page's other blocks until the field is cleared
 * (X's Explore). One per page (components/layouts.js), so another page, a native tab that stays mounted among them,
 * keeps its blocks. Guarded by `hasSearchWindow` and `pageKey` so a page lacking a `search_window` block never hides
 * its own blocks into a blank `<main>`.
 */
type ExploreSearchState = { active: boolean; setActive: (active: boolean) => void };

const ExploreSearchContext = createContext<ExploreSearchState | null>(null);

export function ExploreSearchProvider({
    hasSearchWindow = true,
    pageKey = '',
    children,
}: {
    hasSearchWindow?: boolean;
    pageKey?: string;
    children: ReactNode;
}) {
    const [state, setState] = useState<{ key: string; active: boolean }>({ key: pageKey, active: false });
    const setActive = useCallback(
        (active: boolean) => setState({ key: pageKey, active }),
        [pageKey],
    );
    const active = hasSearchWindow && state.active && state.key === pageKey;
    const value = useMemo(() => ({ active, setActive }), [active, setActive]);
    return <ExploreSearchContext.Provider value={value}>{children}</ExploreSearchContext.Provider>;
}

/** Whether this page's Explore search shows its results in place of the other blocks. */
export function useExploreSearchActive(): boolean {
    return useContext(ExploreSearchContext)?.active ?? false;
}

export function useSetExploreSearchActive(): (active: boolean) => void {
    return useContext(ExploreSearchContext)?.setActive ?? (() => {});
}
