import { useEffect, useEffectEvent, useState } from 'react';
import emitter, { EVENTS } from 'app/context/emitter';
import { useHydrated, useScreenTier } from 'app/context/measure';
import { getLayoutName, getPageData, isWeb, type PageData, type ScreenTier } from 'app/lib/util';
import { needsScreenReload } from 'app/lib/hidden-on';

/** Keep common fields mounted when a newly
 * visible block needs fetching. A closed form stays closed until an explicit reload. */
export function useEmbeddedPage(url: string, mode: 'layout' | 'inline' | 'detail') {
    const tier = useScreenTier();
    const hydrated = useHydrated();
    const screen = isWeb ? tier : undefined;
    const [revision, setRevision] = useState(0);
    const [result, setLoaded] = useState<{
        url: string;
        revision: number;
        page: PageData | null;
        screen?: string;
        layout?: ReturnType<typeof getLayoutName>;
    }>();
    // A parent can change the URL without remounting the page.
    const loaded = result?.url === url ? result : undefined;

    useEffect(() => {
        if (mode !== 'inline') return;
        const subscription = emitter.addListener(EVENTS.page, (payload: { action?: string }) => {
            if (payload?.action === 'reload') setRevision(n => n + 1);
        });
        return () => subscription.remove();
    }, [mode]);

    useEffect(() => {
        if (!url || !hydrated) return;
        // A navigator owns the active tab's measured requests, including on resize.
        // Reloading its parent would also fetch inactive tabs and reset their state.
        if (loaded?.layout?.layoutName === 'navigator') return;
        if (loaded?.revision === revision &&
            !needsScreenReload(loaded.page?.reload_on, screen, loaded.screen)) return;

        const controller = new AbortController();
        const { signal } = controller;
        getPageData(url, false, { signal }, '', screen).then(response => {
            if (signal.aborted) return;
            if (!response?.data) {
                if (mode === 'detail' && !loaded) setLoaded({ url, revision, page: null, screen });
                return;
            }
            const page = response.data;
            const layout = mode === 'layout' ? getLayoutName(page, page.uri?.toString()) : undefined;
            setLoaded({ url, revision, page, screen, layout });
        }).catch(() => {
            // A task can show its existing empty state. Keep mounted content on a failed resize.
            if (mode === 'detail' && !loaded && !signal.aborted) setLoaded({ url, revision, page: null, screen });
        });
        return () => controller.abort();
    }, [url, hydrated, screen, revision, loaded, mode]);

    return {
        loading: !!url && !loaded,
        page: loaded?.page,
        layout: loaded?.layout,
        dismiss: () => setLoaded(current => current?.url === url ? { url, revision, page: null } : current),
        tier,
    };
}

/** Pages owned by an existing navigation flow keep their first load and history.
 * Ask again only if the page omitted blocks that are visible at the new width. */
export function usePageResize(url: string | undefined, page: PageData | undefined, screen: ScreenTier | undefined,
    onReload: (page: PageData, screen: ScreenTier) => void) {
    const tier = useScreenTier();
    const hydrated = useHydrated();
    const apply = useEffectEvent((original: PageData, requested: ScreenTier, result: PageData) => {
        // A route change can commit before the previous effect's cleanup runs.
        if (original === page && requested === tier) onReload(result, requested);
    });
    useEffect(() => {
        if (!isWeb || !hydrated || !url || !page || !needsScreenReload(page.reload_on, tier, screen)) return;

        const controller = new AbortController();
        const { signal } = controller;
        getPageData(url, false, { signal }, '', tier).then(response => {
            if (!signal.aborted && response?.data) apply(page, tier, response.data);
        }).catch(() => {
            // Leave the current page mounted on a failed resize.
        });
        return () => controller.abort();
    }, [url, page, screen, tier, hydrated]);
}
