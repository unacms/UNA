import { Root } from 'app/root'
import { memo, useState, useEffect, useId, useRef } from 'react'
import { useCurrentUser } from 'app/context/user';
import { appSetting, parseUrl, parseQueryString, isNativeTabsEnabled } from 'app/lib/util'
import { useBottomSheetData } from 'app/context/bottomsheet';
import { fetcher } from 'app/lib/fetcher';
import { useLocalSearchParams, useIsFocused, useRouter } from 'app/lib/hooks/router'
import {
    ensureTabHistory,
    applyTabHistory,
    registerPushedScreen,
    takeTabResetOnFocus,
    isAtTabRoot,
    navigateToTabRoot,
} from 'app/lib/navigation/tab-history';
import { resolveTabPageUrl } from 'app/components/nav/tab-page-url';
import { getCachedPageData, setCachedPageData } from 'app/lib/cache/native-tab-page-cache';
import { clearAllPageCache, clearCachedPageGroup } from 'app/lib/cache/clear-page-cache';
import { readGuestSplash, updateGuestSplashCache, forgetGuestSplash } from 'app/lib/cache/guest-splash-cache';
import emitter, { EVENTS } from 'app/context/emitter'
import * as SplashScreen from 'expo-splash-screen';
import { TabChromeProvider } from 'app/context/tab-chrome';
import { usePageBottomBlur } from 'app/context/jotai/layout';
import { TabSlide } from 'app/components/nav/tab-slide';
import { View } from 'react-native';
import { useSafeAreaInsets } from 'app/lib/hooks/router';
import { EdgeBlur, edgeBlurConfig } from 'app/ui/atoms/edge-blur';

/**
 * iOS NativeTabs: native blur behind the floating tab bar (`layout.tabbar_fade_blur`).
 * Inside a tab screen the bottom safe-area inset already includes the tab bar
 * (UIKit adds it), so the blur spans that inset plus `extend`.
 */
function TabBarEdgeBlur({ chromeKey }) {
    const insets = useSafeAreaInsets();
    const config = edgeBlurConfig('tabbar');
    // The page already blurs from the screen bottom up (messenger composer).
    const pageOwnsBlur = usePageBottomBlur(chromeKey);
    if (!config || pageOwnsBlur) return null;
    const height = insets.bottom + (config.extend ?? 0);
    return (
        <View pointerEvents="none" style={{ position: 'absolute', left: 0, right: 0, bottom: 0, height }}>
            <EdgeBlur edge="bottom" config={config} />
        </View>
    );
}

function isFetchablePagePath(path) {
    return Boolean(path && path.startsWith('/') && !path.includes('/?url='));
}

export async function getData(pagePath, params) {
    let path = (!pagePath || pagePath === '/' || pagePath.startsWith('expo-development-client')) ? 'home' : pagePath;
    path = path.startsWith('/') ? path.slice(1) : path;

    let apiPath = `/api.php?r=system/get_page_by_request/TemplServicePages&params[]=${path}`;
    if (params) {
        apiPath += `&params[]=&params[]=${params}`;
    }

    const data = await fetcher(apiPath);
    return { props: data };
}

async function fetchPageProps(pagePath) {
    const { path: pathWithoutQuery, queryString } = parseUrl(pagePath);
    const params = queryString ? JSON.stringify(parseQueryString(queryString)) : null;
    const data = await getData(pathWithoutQuery, params);
    return data;
}

/** The viewer, as the tabs key their content: signing in or out remounts every tab. */
function viewerKey(currentUser) {
    return currentUser?.id ? `${currentUser.id}-${currentUser.confirmed}` : 'guest';
}

// The viewer whose first page is on screen (or whose first request failed): their
// tabs not opened yet start rendering in the background from here, so they never
// compete with it. Signing in or out waits for the new viewer's first page again.
let firstPageViewer = null;
const firstPageListeners = new Set();

function markFirstPageShown(viewer) {
    if (firstPageViewer === viewer) return;
    firstPageViewer = viewer;
    firstPageListeners.forEach((entry) => {
        if (entry.viewer !== viewer) return;
        firstPageListeners.delete(entry);
        entry.listener();
    });
}

function onFirstPageShown(viewer, listener) {
    if (firstPageViewer === viewer) {
        listener();
        return () => {};
    }
    const entry = { viewer, listener };
    firstPageListeners.add(entry);
    return () => firstPageListeners.delete(entry);
}

function hideSplashOnce(splashHiddenRef, viewer, delayMs = 0) {
    if (splashHiddenRef.current) return null;
    splashHiddenRef.current = true;
    markFirstPageShown(viewer);
    if (delayMs > 0) {
        return setTimeout(() => {
            SplashScreen.hideAsync().catch(() => {});
        }, delayMs);
    }
    void SplashScreen.hideAsync().catch(() => {});
    return null;
}

function routeParam(value) {
    if (value == null) return value;
    return Array.isArray(value) ? value[0] : value;
}

// Background tabs start this far apart, so their renders don't land in one frame.
const PRELOAD_STAGGER_MS = 300;
// Background tabs start this long after mount even if the first page never shows.
const PRELOAD_FALLBACK_MS = 10000;

function tabIndexFromKey(tabKey) {
    const match = /tab(\d+)/.exec(String(tabKey || ''));
    return match ? Number(match[1]) : 0;
}

/**
 * NativeTabs mounts every screen at once and freeze is off (see tabs/index.js),
 * so without this gate all five tabs fetch and render their full page trees —
 * image feeds included — at launch. Activate a tab's content on first focus, or
 * in the background `lazy_tabs_preload_delay` ms after the first page shows (one
 * tab every PRELOAD_STAGGER_MS), so even a tab's first open is instant: a tab
 * that renders only when opened shows a blank screen, header included, until its
 * page arrives and renders. JS tabs already lazy-mount at the navigator level.
 */
function useLazyTabActivation(tabKey, viewer) {
    const isFocused = useIsFocused();
    const [activated, setActivated] = useState(() => !isNativeTabsEnabled() || isFocused);
    if (isFocused && !activated) {
        setActivated(true);
    }
    useEffect(() => {
        if (activated) return undefined;
        const delay = Number(appSetting('native', 'lazy_tabs_preload_delay'));
        if (!Number.isFinite(delay) || delay <= 0) {
            setActivated(true);
            return undefined;
        }
        const stagger = tabIndexFromKey(tabKey) * PRELOAD_STAGGER_MS;
        const activate = () => setActivated(true);
        // Only for a first page that never shows: once it does, the configured delay applies.
        const fallback = setTimeout(activate, PRELOAD_FALLBACK_MS + stagger);
        let timer = null;
        const off = onFirstPageShown(viewer, () => {
            clearTimeout(fallback);
            timer = setTimeout(activate, delay + stagger);
        });
        return () => {
            off();
            clearTimeout(fallback);
            if (timer) clearTimeout(timer);
        };
    }, [activated, tabKey, viewer]);
    return activated;
}

function ScreenInner(params) {
    const local = useLocalSearchParams();
    const pathname = params.tabname;
    // A page pushed onto the tab's stack (`page.tsx`): its own chrome key, so
    // header and scroll state don't mix with the pages below it.
    const pushed = !!params.pushed;
    const screenId = useId();
    const chromeKey = pushed ? `${pathname}/page#${screenId}` : pathname;
    const { currentUser } = useCurrentUser();
    const userKey = viewerKey(currentUser);
    const activated = useLazyTabActivation(pathname, userKey);
    // The More tab's last page after a params-dropping JUMP_TO, a stale URL from the
    // other user context and the tab-root fallback: see resolveTabPageUrl.
    const _path = resolveTabPageUrl(pathname, routeParam(local.url), currentUser, pushed);
    useEffect(() => (pushed ? registerPushedScreen(pathname, _path) : undefined), [pushed, pathname, _path]);
    usePushedTabReset(pathname, currentUser);

    // Same rule as the tab bar itself (tabs/index.js `isShowTabs`).
    const isShowTabs = !!((currentUser && currentUser.confirmed) || appSetting('native', 'show_tabs_non_logged'));

    // Stable key per tab — no remount on in-tab navigation. Shell refresh uses refreshToken (redirectTo), not key.
    return (
        <>
            {activated ? (
                <TabChromeProvider tabKey={chromeKey} pushed={pushed} pagePath={_path}>
                    <Content
                        key={`${pathname}__${userKey}`}
                        pagePath={_path}
                        currentUser={currentUser}
                        tabKey={pathname}
                        chromeKey={chromeKey}
                        pushed={pushed}
                        refreshToken={local.refresh}
                        historyMode={routeParam(local.tabHist)}
                    />
                </TabChromeProvider>
            ) : null}
            {activated && isShowTabs && isNativeTabsEnabled() ? <TabBarEdgeBlur chromeKey={chromeKey} /> : null}
        </>
    );
}

// The tab navigator re-renders every mounted route on each navigation state
// change, and freeze is off for NativeTabs — so unfocused tabs must bail out here.
export const Screen = memo(ScreenInner);

/** Second barrier: expo-router route contexts can force Screen/Content to render. */
const PageBody = memo(function PageBody({ path, data }) {
    return <Root path={path} data={data} uri={data?.uri} />;
});

/** Cache read, tagged with the path it belongs to. */
/**
 * `native.tab_reset_on_return` with pages pushed onto the tab (tab press or Back to Home marks it): the screen
 * of that tab that gets focus, pushed or not, pops the stack. Focused means the switch is done and this tab's
 * stack is the one `dismissAll` acts on, not the stack of the tab being left; any screen takes the mark, so it
 * never outlives one focus of the tab (a later post opened there stays open).
 */
function usePushedTabReset(tabKey, currentUser) {
    const router = useRouter();
    const isFocused = useIsFocused();
    const currentUserRef = useRef(currentUser);
    useEffect(() => {
        currentUserRef.current = currentUser;
    }, [currentUser]);
    useEffect(() => {
        if (!takeTabResetOnFocus(tabKey, isFocused)) return;
        if (router?.canDismiss?.()) router.dismissAll();
        // dismissAll lands on the tab's first screen; a listed page there goes too.
        if (!isAtTabRoot(tabKey, currentUserRef.current)) navigateToTabRoot(router, tabKey, currentUserRef.current);
    }, [isFocused, tabKey, router]);
}

function readCachedPage(tabKey, pagePath, currentUser, refreshToken) {
    if (!tabKey || !pagePath || refreshToken) return null;
    const cached = getCachedPageData(tabKey, pagePath, currentUser?.id, currentUser?.confirmed);
    if (!cached) return null;
    return { path: pagePath, props: cached };
}

function resolvePageTimestamp(tabKey, pagePath, currentUser, { forceShellRefresh, hadCache }) {
    if (forceShellRefresh || hadCache) return Date.now();
    const existing = getCachedPageData(tabKey, pagePath, currentUser?.id, currentUser?.confirmed);
    return existing?.data?.timestamp ?? Date.now();
}

const Content = memo(({ pagePath, currentUser, tabKey, chromeKey, pushed, refreshToken, historyMode }) => {
    // Page state carries the path it was loaded for. When the path changes, read
    // the cache during render (React "adjusting state while rendering") so body
    // appears in the same pass — no empty frame + layout-effect re-render.
    const [page, setPage] = useState(() => readCachedPage(tabKey, pagePath, currentUser, refreshToken));
    // `page` is null before the first load, and `pagePath` can be undefined (a pushed
    // screen without a url, the profile tab for a guest), so `page?.path === pagePath`
    // alone would be true and read `null.props`.
    let pageData = page && page.path === pagePath ? page.props : null;
    if (!pageData) {
        const cached = readCachedPage(tabKey, pagePath, currentUser, refreshToken);
        if (cached) {
            pageData = cached.props;
            setPage(cached);
        }
    }

    const { setBottomSheetData } = useBottomSheetData();
    const pagePathRef = useRef(pagePath);
    const tabKeyRef = useRef(tabKey);
    const currentUserRef = useRef(currentUser);
    const splashHiddenRef = useRef(false);
    // The path the server's page came for: the saved guest splash never replaces it.
    const loadedPathRef = useRef(null);
    // The refresh token a form redirect brought, once its page group's caches were dropped.
    const clearedRefreshTokenRef = useRef(null);
    pagePathRef.current = pagePath;
    tabKeyRef.current = tabKey;
    currentUserRef.current = currentUser;

    // The tab history describes the tab root's own page changes (tab bar
    // picks, redirects); pages pushed onto the stack are the stack's.
    useEffect(() => {
        if (!tabKey || pushed) return;
        ensureTabHistory(tabKey, currentUser, pagePath);
    }, [tabKey, pushed, currentUser?.id, currentUser?.url, pagePath]);

    useEffect(() => {
        if (!tabKey || !pagePath || pushed) return;
        applyTabHistory(
            tabKey,
            pagePath,
            currentUser,
            historyMode === 'replace' || historyMode === 'reset' ? historyMode : 'push',
        );
    }, [tabKey, pagePath, pushed, currentUser?.id, currentUser?.url, historyMode]);

    // A launch as a guest (the tabs bootstrap knows the viewer before this mounts): the guest splash the
    // app showed last, until the home page comes (lib/cache/guest-splash-cache). A member never gets it:
    // their tabs mount with a known member, and a member's page drops the copy.
    useEffect(() => {
        if (currentUser) {
            forgetGuestSplash();
            return undefined;
        }
        // Only while this tab has nothing to show yet: not over an in-memory page or the server's page.
        if (pushed || refreshToken || currentUser !== false || pageData || !isFetchablePagePath(pagePath)) return undefined;
        let cancelled = false;
        const pathAtStart = pagePath;
        readGuestSplash(pagePath).then((props) => {
            if (!props || cancelled || pagePathRef.current !== pathAtStart || loadedPathRef.current === pathAtStart) return;
            setPage({ path: pathAtStart, props });
        }).catch(() => {
            // No saved splash to show: the page request below draws the tab.
        });
        return () => {
            cancelled = true;
        };
    // Once per tab mount and viewer: the fetch below replaces it.
    // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [currentUser?.id]);

    // Stale-while-revalidate: show cache immediately, always refetch from server.
    useEffect(() => {
        if (!isFetchablePagePath(pagePath)) return;

        const forceShellRefresh = Boolean(refreshToken);
        const cached = !forceShellRefresh
            ? getCachedPageData(tabKey, pagePath, currentUser?.id, currentUser?.confirmed)
            : null;

        let cancelled = false;
        const pathAtStart = pagePath;

        const run = async () => {
            try {
                const data = await fetchPageProps(pagePath);
                if (cancelled || pagePathRef.current !== pathAtStart) return;
                if (data?.props) {
                    // After a form save the sibling tabs' saved copies predate it. Once per redirect:
                    // the token stays in the params while the viewer switches tabs.
                    if (forceShellRefresh && clearedRefreshTokenRef.current !== refreshToken) {
                        clearedRefreshTokenRef.current = refreshToken;
                        clearCachedPageGroup(data.props.data);
                    }
                    // Bump timestamp on force refresh or after serving cache so profile/layout
                    // adopt fresh menu/actions (Trust, connections, etc.).
                    data.props.data.timestamp = resolvePageTimestamp(
                        tabKey,
                        pagePath,
                        currentUser,
                        { forceShellRefresh, hadCache: Boolean(cached) },
                    );
                    setCachedPageData(tabKey, pagePath, data.props, currentUser?.id, currentUser?.confirmed);
                    if (!pushed) updateGuestSplashCache(pagePath, data.props);
                    loadedPathRef.current = pathAtStart;
                    setBottomSheetData(false);
                    setPage({ path: pathAtStart, props: data.props });
                } else {
                    hideSplashOnce(splashHiddenRef, viewerKey(currentUser));
                }
            } catch {
                if (cancelled) return;
                hideSplashOnce(splashHiddenRef, viewerKey(currentUser));
            }
        };

        run();
        return () => {
            cancelled = true;
        };
    }, [pagePath, currentUser?.id, currentUser?.confirmed, tabKey, pushed, refreshToken, setBottomSheetData]);

    // Language switch (and other page reloads): drop stale cached JSON and refetch.
    useEffect(() => {
        const subscription = emitter.addListener(EVENTS.page, (payload) => {
            if (payload?.action !== 'reload') return;

            clearAllPageCache();

            const path = pagePathRef.current;
            const key = tabKeyRef.current;
            const user = currentUserRef.current;
            if (!isFetchablePagePath(path)) return;

            (async () => {
                try {
                    const data = await fetchPageProps(path);
                    if (data?.props) {
                        data.props.data.timestamp = Date.now();
                        setCachedPageData(key, path, data.props, user?.id, user?.confirmed);
                        setBottomSheetData(false);
                        setPage({ path, props: data.props });
                    }
                } catch {
                    // Keep showing last good pageData if any; splash already handled on cold start.
                }
            })();
        });
        return () => subscription.remove();
    }, [setBottomSheetData]);

    useEffect(() => {
        if (!pageData?.data) return;
        const timer = hideSplashOnce(splashHiddenRef, viewerKey(currentUserRef.current), 1000);
        return () => {
            if (timer) clearTimeout(timer);
        };
    }, [pageData?.data]);

    const body = pageData?.data ? (
        <PageBody path={pagePath} data={pageData.data} />
    ) : null;

    if (!isNativeTabsEnabled()) {
        return body;
    }

    return (
        <TabSlide tabKey={tabKey} chromeKey={chromeKey} pushed={pushed} ready={!!pageData?.data}>
            {body}
        </TabSlide>
    );
});
