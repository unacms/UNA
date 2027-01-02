"use client"
import Layout from 'app/components/layout';
import { useCurrentUser, isWebAuthReady } from 'app/context/user'
import { components } from 'app/components/registry';
import { appSetting, getLayoutName, getPageContentPaddingTiers, getPageContentWidth, getPageData, getPageSettings, isSplashPage, strToObj } from 'app/lib/util'
import PageWidthStyle from 'app/ui/molecules/page/page-width-style'
import PageAccentStyle from 'app/ui/molecules/page/page-accent-style'
import PageGlassStyle from 'app/ui/molecules/page/page-glass-style'
import { PageFooterWidth } from 'app/ui/molecules/page/page-footer-width'
import { SiteAuthsProvider } from 'app/context/site-auths'
import { InplacePageContext, useInplaceEditBlock } from 'app/context/inplace-edit'
import InplaceOverlay from 'app/components/elements/inplace-edit/inplace-overlay'
import emitter, { EVENTS } from 'app/context/emitter';
import { responsiveClasses } from 'app/lib/responsive-classes'
import { sidePaddingTiers } from 'app/lib/page-inset'
import { PageChromeProvider } from 'app/ui/molecules/page/page-chrome'
import Cell from 'app/components/cell';
import { appStatic } from 'app/lib/app-static'
import Redirect from 'app/ui/atoms/redirect'
import Page from 'app/ui/molecules/page/page'
import { PageFooter } from 'app/components/nav/menu-footer'
import { View } from 'app/design/view'
import { Suspense, useRef, useEffect, useMemo, useState } from 'react';
import { useEmbeddedPage, usePageResize } from 'app/lib/hooks/use-embedded-page'
import PageByUrl from 'app/ui/molecules/page/page-by-url'
import { registerAll } from 'app/components/registry-init';
import { useWindowDimensions, Platform } from 'react-native';
import { currentWebScreen, useSetWindowSize } from 'app/context/measure';
import { coerceVersion, isBelowRange, isAboveRange } from 'app/lib/server-version';
import { FormModalHost, getItemDirectModal, parseItemDirectUrl } from 'app/ui/molecules/dialogs/form-modal';
import { useOpenModalByUrl } from 'app/context/jotai/modal';
import SearchWindowHost from 'app/ui/molecules/search-window/search-window-host';
import { ExploreSearchProvider } from 'app/context/explore-search';
import { pageHasSearchWindow, withExploreSearchFallback } from 'app/lib/search-window';
import { UnsavedFormConfirmHost } from 'app/ui/molecules/dialogs/unsaved-form-confirm-host';
import { VersionIncompatible, VersionWarning } from 'app/ui/molecules/system/version-notice';
import { applySoundConfig } from 'app/lib/sound';
import ProfilePrompt from 'app/components/elements/profile-prompt';
import ContextInvitation from 'app/components/elements/context-invitation';
import { useRecordPageView } from 'app/lib/hooks/use-record-page-view';
import { isEmailConfirmationLocked } from 'app/lib/confirm-email';

function WindowSizeSync() {
    const { width, height } = useWindowDimensions();
    const setWindowSize = useSetWindowSize();
    useEffect(() => {
        setWindowSize(Math.round(width), Math.round(height));
    }, [width, height, setWindowSize]);
}

export default function Layouts({ path, data }) {
    const url = data?.url
    const urlRef = useRef(url);
    useEffect(() => {
        urlRef.current = url;
    }, [url]);

    // UNA's interface sounds settings come with every page; sounds read the last ones, never wait for them.
    const sounds = data?.sounds;
    useEffect(() => {
        applySoundConfig(sounds);
    }, [sounds]);
    const isWeb = Platform.OS === 'web';
    if (isWeb)
        registerAll();

    const pageData = useMemo(() => {
        if (!data) return data;
        const raw = data.config;
        const normalized = typeof raw === 'string'
            ? (() => {
                const parsed = strToObj(raw);
                return parsed ? { ...data, config: parsed } : data;
            })()
            : data;
        return withExploreSearchFallback(normalized, path);
    }, [data, path]);
    const hasSearchWindow = pageHasSearchWindow(pageData);
    const explorePageKey = pageData?.url || pageData?.uri || '';

    // When connections change, refetch the current page and pass JSON to listeners.
    useEffect(() => {
        const subscription = emitter.addListener(EVENTS.connections, async (payload) => {
            if (payload?.action !== 'changed' || payload?.reload === false) return;
            const pageUrl = urlRef.current;
            if (!pageUrl) return;
            const sResponse = await getPageData(pageUrl, false, {}, '', currentWebScreen());
            if (sResponse?.data) {
                emitter.emit(EVENTS.page, { action: 'updated', data: sResponse.data });
            }
        });
        return () => subscription.remove();
    }, []);


    const { currentUser } = useCurrentUser();

    // feed.item_direct_modal: a post page is shown only as the feed popup, which counts its view.
    const itemDirectModal = getItemDirectModal();
    const isItemDirectModal = !!itemDirectModal && pageData?.uri?.toString() === itemDirectModal.uri;

    // The page's own content counts a view once it shows.
    useRecordPageView(isItemDirectModal ? null : data?.views);

    const layout = useMemo(() => {
        return getLayoutName(pageData, pageData?.uri?.toString());
    }, [pageData]);

    // What the operator's edit mode may do on this page (UNA's `inplace`): its parts read it, and the Edit mode
    // switch shows while the page has it.
    const inplace = pageData?.inplace;
    const inplaceUri = pageData?.uri?.toString() || '';
    const inplacePage = useMemo(
        () => (inplace && inplaceUri && currentUser?.operator ? { page: inplaceUri, caps: inplace, elements: pageData?.elements } : null),
        [inplace, inplaceUri, currentUser?.operator, pageData?.elements]
    );
    useInplaceEditBlock(!!inplacePage);


    const v = coerceVersion(data.version);
    const minVersion = appSetting('config', 'min_server_version');
    const maxVersion = appSetting('config', 'stable_server_version');

    if (data.version && isBelowRange(data.version, minVersion)) {
        return <VersionIncompatible serverVersion={data.version} />;
    }

    const isVersionInfo = !!v && isAboveRange(data.version, maxVersion) && currentUser?.operator;

    // A post page: only the popup, over the ?bg= page (or an empty one for guests).
    if (isItemDirectModal) {
        return (
            <ItemDirectModal data={pageData} options={itemDirectModal} path={path}>
                <Layout layout={layout} data={pageData}>
                    <WindowSizeSync />
                    <UnsavedFormConfirmHost />
                    <FormModalHost />
                    {isVersionInfo ? <VersionWarning serverVersion={data.version} /> : null}
                </Layout>
            </ItemDirectModal>
        );
    }

    return (
        <Layout layout={layout} data={pageData}>
            <PageWidthStyle data={pageData} />
            <PageAccentStyle data={pageData} />
            <PageGlassStyle data={pageData} />
            <PageFooterWidth data={pageData}>
                <SiteAuthsProvider pageData={pageData}>
                    <InplacePageContext.Provider value={inplacePage}>
                        <ExploreSearchProvider hasSearchWindow={hasSearchWindow} pageKey={explorePageKey}>
                            <PageLayoutContent layout={layout} path={path} data={pageData} />
                        </ExploreSearchProvider>
                        {/* The edit mode over the page, as on UNA's site (the web's: it follows the pointer). */}
                        <InplaceOverlay />
                    </InplacePageContext.Provider>
                </SiteAuthsProvider>
            </PageFooterWidth>
            <WindowSizeSync />
            <UnsavedFormConfirmHost />
            <FormModalHost />
            <SearchWindowHost />
            <ProfilePrompt path={path} />
            {/* An invitation to the context this page is about (UNA's popup on the site). */}
            <ContextInvitation key={pageData?.url || ''} invitation={pageData?.invitation} />
            {isVersionInfo ? <VersionWarning serverVersion={data.version} /> : null}
        </Layout>
    )
}

// Direct load of a post URL (web): the post opens in the popup over the ?bg= page (the feed by default) and the
// address stays the post's; closing goes to that page. A guest gets an empty page; closing goes to guest_close_url.
function ItemDirectModal({ data, options, path, children }) {
    const { currentUser } = useCurrentUser();
    const openModalByUrl = useOpenModalByUrl();
    const isAuthReady = isWebAuthReady(data, currentUser);
    const isLogged = !!currentUser;
    const [background, setBackground] = useState(null);
    usePageResize(isLogged ? background?.url : undefined, background?.data, background?.screen, (page, screen) => {
        if (page.uri?.toString() !== options.uri)
            setBackground(current => current === background ? { ...current, data: page, screen } : current);
    });

    useEffect(() => {
        if (!isAuthReady)
            return;
        const { itemUrl, bgUrl } = parseItemDirectUrl(options);
        const historyUrl = window.location.pathname + window.location.search + window.location.hash;
        if (!isLogged) {
            openModalByUrl(itemUrl, historyUrl, { closeUrl: options.guest_close_url || '/' });
            return;
        }
        // Open after the page under it is drawn: swapping the tree remounts the popup and breaks its size.
        let cancelled = false;
        const feedUrl = options.feed_url || '/';
        const isPostPage = (pageData) => pageData?.uri?.toString() === options.uri;
        const screen = currentWebScreen();
        const loadBackground = url => getPageData(url.replace(/^\/+/, ''), false, {}, '', screen);
        loadBackground(bgUrl)
            // A post page under the popup would open its own popup again: the feed instead.
            .then((sResponse) => (isPostPage(sResponse?.data) && bgUrl !== feedUrl
                ? loadBackground(feedUrl).then((feedResponse) => ({ response: feedResponse, closeUrl: feedUrl }))
                : { response: sResponse, closeUrl: bgUrl }))
            .then(({ response, closeUrl }) => {
                if (cancelled)
                    return;
                if (response?.data && !isPostPage(response.data))
                    setBackground({ url: closeUrl, data: response.data, screen });
                openModalByUrl(itemUrl, historyUrl, { closeUrl });
            }).catch((error) => {
                // No page under it (network, a malformed ?bg=): the post still opens, closing to the feed.
                console.error(error);
                if (!cancelled)
                    openModalByUrl(itemUrl, historyUrl, { closeUrl: feedUrl });
            });
        return () => { cancelled = true; };
    }, [isAuthReady, isLogged]);

    if (!isLogged || !background)
        return children;
    return <Layouts path={path} data={background.data} />;
}

function ErrorPage({ type, data }) {
    const redirectKey = type === 404 ? 'redirect_on_not_found' : 'redirect_on_forbidden';
    const staticPageKey = type === 404 ? 'page_not_found' : 'page_not_allowed';

    const redirectUrl = useMemo(() => appSetting('layout', redirectKey), [redirectKey]);
    const redirectRef = useRef();

    useEffect(() => {
        if (redirectUrl) {
            redirectRef.current.redirect(redirectUrl);
        }
    }, [redirectUrl]);

    // In a page with the site footer, as UNA shows its error pages.
    return (
        <Page data={data}>
            <Redirect ref={redirectRef} />
            {!redirectUrl && appStatic(staticPageKey, { guestAccess: data?.guest_access, guestNotFound: data?.guest_not_found })}
            <View className="flex-1" />
            {!redirectUrl && <PageFooter />}
        </Page>
    );
}

/**
 * The page an account without a profile sees: UNA's account-profile-switcher, rendered
 * like any page (layout padding, block header with icon, title and description) rather
 * than PageByUrl, which embeds bare blocks for inline forms.
 */
function NoProfilePage({ uri }) {
    const { page, layout } = useEmbeddedPage(uri, 'layout');
    if (!page || !layout) return null;
    // Loaded asynchronously after mount (outside a router transition), so catch its
    // layout chunk here instead of suspending past the outer Layout chrome.
    return (
        <Suspense fallback={null}>
            <PageLayoutContent layout={layout} data={page} skipProfileLock />
        </Suspense>
    );
}

function PageLayoutContent({ layout, data, skipProfileLock = false }) {
    const { currentUser } = useCurrentUser();
    const { layoutName, layoutBlocks, isCustomLayout, columnLayout = '' } = layout;

    // Derived values; React Compiler memoizes them on their real inputs.
    // UNA's page config, else the fork's `layouts[<uri>]` (as for the layout name).
    const pageConfig = getPageSettings(data?.config, data?.uri?.toString());
    const padding = responsiveClasses('padding', pageConfig?.padding ?? getPageContentPaddingTiers(layoutName));
    const pageClasses = {
        padding,
        // Where `padding` keeps blocks off the screen edge, for the layouts that apply it
        // (PageChromeProvider `inset`): read from the classes, so a default fills in as it does there.
        paddingTiers: sidePaddingTiers(padding),
        gap: responsiveClasses('gap', pageConfig?.gap),
        width: appSetting('layout', 'max_width'),
        contentWidth: getPageContentWidth(layoutName, data?.uri),
    };

    const Component = components['layout'][layoutName];

    // Keep the wiki shell mounted across doc routes (registry key is layout_1_column_wiki).
    const isWikiLayout = layoutName === 'layout_1_column_wiki' || layoutName === 'wiki';
    const pageUri = data?.uri;
    const pageUrl = data?.url;
    const pageTimestamp = data?.timestamp;
    const componentKey = isWikiLayout || skipProfileLock
        ? `layout-${layoutName}`
        : `layout-${layoutName}-${pageUri || pageUrl || ''}-${pageTimestamp || ''}`;

    if (data?.page_status === 404 || data?.page_status === 403) {
        return <ErrorPage type={data?.page_status} data={data} />;
    }

    const ConfirmEmail = components['molecule']['confirm_email']
    // confirm_pending: email just confirmed, page data not refetched yet (sockets may already report a confirmed user)
    if (isEmailConfirmationLocked(currentUser, appSetting('layout', 'lock_unconfirmed'))) {
        return <ConfirmEmail url={data.url} data={data} />;
    }

    // UNA decides (BxDolAccount::isProfileRequired): its site sends the account to profile creation too.
    if (!skipProfileLock && currentUser?.profile_required) {

        if (currentUser?.menu?.items?.length > 1) {
            // UNA's account-profile-switcher page: its "create profile" block brings the
            // title, description and icon (editable in Studio) and the sys_add_profile menu.
            return <NoProfilePage uri="account-profile-switcher" />;
        }
        else {
            const url = currentUser?.menu?.items[0]?.link;
            return url ? <PageByUrl key={url} url={url} /> : null;
        }
    }

    if (!Component || !isWebAuthReady(data, currentUser)) {
        return null;
    }

    const Splash = components['molecule']['splash']
    if (isSplashPage(data, layoutName, !currentUser))
        return <Splash data={data} />

    if (isCustomLayout && layoutBlocks) {
        return (
            <PageChromeProvider designbox={pageConfig?.designbox ?? null}>
                <Component key={componentKey} layoutName={layoutName} columnLayout={columnLayout} data={data} blocks={layoutBlocks} pageClasses={pageClasses} />
            </PageChromeProvider>
        );
    }

    if (!data || !data.elements) {
        return null;
    }

    const cells = Object.keys(data.elements).map((key) => (
        <Cell key={key} uri={data?.uri} url={data.url} blocks={data.elements[key]} />
    ));

    return (
        <PageChromeProvider designbox={pageConfig?.designbox ?? null}>
            <Component key={componentKey} layoutName={layoutName} columnLayout={columnLayout} data={data} pageClasses={pageClasses}>
                {cells}
            </Component>
        </PageChromeProvider>
    );
}
