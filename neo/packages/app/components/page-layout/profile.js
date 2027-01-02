import { Conductor } from 'app/ui/molecules/sections/conductor';
import { useState, useEffect, useMemo, memo, useCallback, useRef } from 'react';
import { appSetting, getBlocksFromData, getPageData, isWeb } from 'app/lib/util';
import { profileDocument, sameProfileConductor } from 'app/lib/deferred-blocks';
import { currentWebScreen, useScreenTier } from 'app/context/measure';
import { isPageCoverHiddenOn } from 'app/lib/page-cover';
import { useFocusEffect, useIsFocused, useRouter } from 'app/lib/hooks/router'
import { useCurrentUser } from 'app/context/user';
import { subscribe } from 'app/ui/atoms/socket';
import { patchCachedPageDataByUrl } from 'app/lib/cache/native-tab-page-cache';
import emitter, { EVENTS } from 'app/context/emitter';
import { CONNECTION_PATCHED } from 'app/lib/connection-cache';

const ConductorMemo = memo(Conductor, sameProfileConductor);

/** The same page, apart from the client's own `timestamp`. */
function isSamePageContent(a, b) {
    try {
        // `timestamp: undefined` drops the key from the JSON.
        const strip = (page) => JSON.stringify({ ...page, timestamp: undefined });
        return strip(a) === strip(b);
    } catch {
        return false;
    }
}

export default function PageLayoutProfile({ layoutName, data, uri, blocks }) {
    const [localPage, setPageData] = useState(data);
    const pageData = useMemo(() => profileDocument(localPage, data), [localPage, data]);
    const { currentUser, setCurrentUser } = useCurrentUser();

    // A refetched page may come back under another url (the conductor then selects that tab, e.g. Posts).
    const adoptedRef = useRef(false);
    const adoptPageData = useCallback((next) => {
        if (!next) return;
        adoptedRef.current = true;
        const stamped = {
            ...next,
            timestamp: Date.now(),
        };
        setPageData(stamped);
        patchCachedPageDataByUrl(
            stamped.url,
            stamped,
            currentUser?.id,
            currentUser?.confirmed,
        );
    }, [currentUser?.id, currentUser?.confirmed]);

    // The informer strip (layout.web.js, conductor/native-ui.js) shows the viewer's informers: a refreshed profile
    // ("This group is pending approval." after a status change) brings its own, which replace them. Only while this
    // page is the one on screen: the apps keep a profile mounted in a tab the viewer left.
    const refreshedInformer = pageData?.user?.informer;
    const isFocused = useIsFocused();

    // Native: keep the screen's url on the page a refetch came back with, or it still names the tab
    // that was clicked. Only for refetched pages (not the shell's own), and only on screen.
    const router = useRouter();
    const shownUrlRef = useRef(pageData?.url);
    useEffect(() => {
        const trim = (url) => String(url || '').replace(/^\/+/, '');
        const previous = shownUrlRef.current;
        shownUrlRef.current = pageData?.url;
        const adopted = adoptedRef.current;
        adoptedRef.current = false;
        if (!adopted || !isFocused || !pageData?.url || !previous || trim(pageData.url) === trim(previous)) return;
        try {
            router?.setParams?.({ url: '/' + trim(pageData.url) });
        } catch {
            // No router outside a screen.
        }
    }, [pageData?.url]); // eslint-disable-line react-hooks/exhaustive-deps
    useEffect(() => {
        if (!isFocused || !currentUser || !Array.isArray(refreshedInformer)) return;
        if (JSON.stringify(refreshedInformer) !== JSON.stringify(currentUser.informer || []))
            setCurrentUser({ informer: refreshedInformer });
    }, [refreshedInformer, isFocused]); // eslint-disable-line react-hooks/exhaustive-deps

    // When the current page was refetched after a connection change, apply it here.
    useEffect(() => {
        const pageUrl = pageData?.url;
        const subscription = emitter.addListener(EVENTS.page, (payload) => {
            if (payload?.action !== 'updated' || !payload.data) return;
            const nextUrl = payload.data.url;
            if (pageUrl && nextUrl) {
                const a = String(pageUrl).replace(/^\/+/, '');
                const b = String(nextUrl).replace(/^\/+/, '');
                if (a !== b) return;
            }
            adoptPageData(payload.data);
        });
        return () => subscription.remove();
    }, [pageData?.url, adoptPageData]);

    // The viewer followed, befriended or left this profile: its cover (the counts, their avatars and the actions)
    // is asked for again on its own, without the page's blocks (`blocks: 'none'`), and replaces the one shown.
    // With sockets on, UNA's connection event reloads the whole page as well (above); this needs none.
    useEffect(() => {
        const profileId = pageData?.cover_block?.profile?.id;
        const pageUrl = pageData?.url;
        if (!profileId || !pageUrl) return;

        let active = true;
        const subscription = emitter.addListener(EVENTS.connections, async (payload) => {
            if (payload?.action !== CONNECTION_PATCHED || String(payload.profileId) !== String(profileId)) return;
            const response = await getPageData(pageUrl, false, {}, 'none');
            const cover = response?.data?.cover_block;
            if (!active || !cover || String(cover.profile?.id) !== String(profileId)) return;
            setPageData((current) => (
                String(current?.cover_block?.profile?.id) === String(profileId)
                    ? { ...current, cover_block: cover, timestamp: Date.now() }
                    : current
            ));
        });
        return () => {
            active = false;
            subscription.remove();
        };
    }, [pageData?.cover_block?.profile?.id, pageData?.url]);

    // Soft-reload profile/group page when UNA pushes profile_{id} / changed
    // (e.g. after entity edit). Do not touch currentUser — payload is the entity.
    useEffect(() => {
        const profileId = pageData?.cover_block?.profile?.id;
        const pageUrl = pageData?.url;
        if (!profileId || !pageUrl) return;

        return subscribe('profile_' + profileId, 'changed', async () => {
            const sResponse = await getPageData(pageUrl, false, {}, '', currentWebScreen());
            if (sResponse?.data) {
                adoptPageData(sResponse.data);
            }
        });
    }, [pageData?.cover_block?.profile?.id, pageData?.url, adoptPageData]);

    // Adopt shell revalidate (expo-screen stale-while-revalidate bumps timestamp).
    useEffect(() => {
        if (pageData?.ts !== data?.ts || pageData?.timestamp !== data?.timestamp) {
            setPageData(data);
        }
    }, [data?.ts, data?.timestamp]);

    // Native: the screen can stay mounted in the stack (or come from the tab page cache), so
    // state-dependent actions (friend, membership) go stale while the viewer is elsewhere. Show what
    // there is and revalidate on every return; adopt the response only when it differs, so the
    // Conductor doesn't re-render for nothing. useFocusEffect does nothing on web.
    const pageDataRef = useRef(pageData);
    useEffect(() => {
        pageDataRef.current = pageData;
    }, [pageData]);
    const focusCountRef = useRef(0);

    // Pull-to-refresh reloads the list; membership and the actions live in the page's blocks, so
    // reload the page JSON too. Stable: the memoized Conductor keeps the first one it got.
    const adoptPageDataRef = useRef(adoptPageData);
    useEffect(() => {
        adoptPageDataRef.current = adoptPageData;
    }, [adoptPageData]);
    const refreshPage = useCallback(async () => {
        const url = pageDataRef.current?.url;
        if (!url) return;
        try {
            const sResponse = await getPageData(url, false, {}, '', currentWebScreen());
            if (sResponse?.data) adoptPageDataRef.current(sResponse.data);
        } catch {
            // Keep showing the last good page.
        }
    }, []);
    const viewerContext = currentUser?.current_context;
    const viewerId = currentUser?.id;

    useFocusEffect(
        useCallback(() => {
            let cancelled = false;
            const isFirstFocus = focusCountRef.current++ === 0;

            (async () => {
                const current = pageDataRef.current;
                if (!current?.url) return;

                const contextChanged = !!viewerContext
                    && viewerContext != current?.user?.current_context;

                // First focus is the mount: expo-screen already revalidates the page, so only a
                // context switch needs handling here.
                if (isFirstFocus && !contextChanged) return;

                // The viewer's own profile url carries the old group (u/name/<group>), and opening it
                // makes that group current again on the server. After a switch ask for /profile,
                // which the server binds to the new group.
                const isOwnProfile = !!viewerId && current?.cover_block?.profile?.id == viewerId;
                const url = contextChanged && isOwnProfile ? '/profile' : current.url;

                try {
                    const sResponse = await getPageData(url, false, {}, '', currentWebScreen());
                    if (cancelled || !sResponse?.data) return;
                    if (contextChanged || !isSamePageContent(sResponse.data, pageDataRef.current)) {
                        adoptPageData(sResponse.data);
                    }
                } catch {
                    // Keep showing the last good page.
                }
            })();

            return () => {
                cancelled = true;
            };
        }, [viewerContext, viewerId, adoptPageData])
    );

    if (!pageData.menu.items) {
        pageData.menu.items = [];
    }

    const menu = useMemo(() => {
        const items = pageData.menu?.items ?? [];
        const hasCurrent = items.some((item) => item.link === pageData.url);
        return {
            ...pageData.menu,
            title: pageData.menu?.title ?? '',
            config: pageData.menu?.config ?? '{add:[]}',
            items: hasCurrent
                ? items
                : [...items, { id: 'hidden', name: uri, title: '', link: pageData.url }],
        };
    }, [pageData.ts, pageData.timestamp, uri, pageData.url]);

    // No cover where the app's settings turn it off, or where Studio hides the page's cover on this
    // screen size or in the mobile app ("Cover hidden on"), as UNA does.
    const screenTier = useScreenTier();
    const isCoverDisabled = appSetting('cover', 'view_by_module', pageData.cover_block.profile?.module) == 'none'
        || isPageCoverHiddenOn(pageData.cover_hidden_on, screenTier, !isWeb);

    return (
        <ConductorMemo
            layoutName={layoutName}
            ts={pageData.ts}
            isHideDefaultHeader={true}
            isCoverDisabled={isCoverDisabled}
            menu={menu}
            data={pageData}
            blocks={blocks || getBlocksFromData(pageData)}
            onRefreshPage={refreshPage}
        />
    )
}
