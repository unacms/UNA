import { useEffect, useState } from 'react';
import emitter, { EVENTS } from 'app/context/emitter';
import { useHydrated, useScreenTier } from 'app/context/measure';
import { getLayoutName, getPageData, isWeb, type PageData } from 'app/lib/util';
import { needsScreenReload } from 'app/lib/hidden-on';

/** Keep common fields mounted when a newly
 * visible block needs fetching. A closed form stays closed until an explicit reload. */
export function useEmbeddedPage(url: string, mode: 'layout' | 'inline') {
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
            (loaded.screen === screen || !needsScreenReload(loaded.page?.reload_on, screen))) return;

        const controller = new AbortController();
        const { signal } = controller;
        getPageData(url, false, { signal }, '', screen).then(response => {
            if (signal.aborted || !response?.data) return;
            const page = response.data;
            const layout = mode === 'layout' ? getLayoutName(page, page.uri?.toString()) : undefined;
            setLoaded({ url, revision, page, screen, layout });
        }).catch(() => {
            // Keep a mounted form usable if the follow-up request failed.
        });
        return () => controller.abort();
    }, [url, hydrated, screen, revision, loaded, mode]);

    return {
        page: loaded?.page,
        layout: loaded?.layout,
        dismiss: () => setLoaded(current => current?.url === url ? { url, revision, page: null } : current),
        tier,
    };
}
