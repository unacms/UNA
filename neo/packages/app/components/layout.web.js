import { useSearchParams } from 'next/navigation'
import { guestDenialTitle } from 'app/lib/page-recovery'
import { compactFieldHeights } from 'app/design/controls/neo-button/control-scale'
import { useLayoutSettings } from 'app/context/layout-settings'
import React, { useEffect, useCallback, useState } from 'react';
import Footer from 'app/customization/nav/footer';
import { Modal } from 'app/design/controls'
import Informer from 'app/components/elements/informer';
import Suggestions from 'app/ui/molecules/misc/suggestions';
import AsyncWorker from 'app/ui/molecules/system/async-worker';
import PushPrompt from 'app/ui/molecules/system/push-prompt-host';
import CallHost from 'app/ui/molecules/call/call-host';
import { View } from 'app/design/view';
import { useCurrentUser } from 'app/context/user'
import BottomSheet from 'app/ui/molecules/dialogs/bottomsheet-content';
import { appSetting, storageClear, decodeText, isChatLayout } from 'app/lib/util'
import { appStatic } from 'app/lib/app-static'
import { useThemeName, useThemeValue } from 'app/design/theme';
import { useIsDesktop } from 'app/context/measure';
import { useTranslation } from 'react-i18next'
import PopupModal from 'app/ui/molecules/dialogs/popup-modal'
import { PageHeader } from 'app/ui/molecules/header/page-header';
import { HeaderOptionsProvider } from 'app/ui/molecules/header/options';
import { useFooter, useFooterHeight } from 'app/context/jotai/layout';
import AppSidebar from 'app/ui/molecules/sidebar/app-sidebar';
import { resolvePageLayout } from 'app/lib/header-layout';
import { isEmailConfirmationLocked } from 'app/lib/confirm-email';
import { measureHeaderFixedOffset } from 'app/lib/hooks/use-sticky-header-offset';
import Script from 'next/script';

// The layout the previous page had: a page whose data has none yet keeps the shell as it is.
let __lastPageLayout = null;

function FullPageLink() {
    const { t } = useTranslation()
    const query = new URLSearchParams(useSearchParams().toString())
    query.set('neo_full', '1')
    return <noscript><a className="relative z-10 block bg-background p-4 text-center text-primary underline" href={'?' + query}>{t('View all')}</a></noscript>
}

const MemoizedContent = React.memo(({ currentUser, layoutName, data, children, blocks }) => {
    const [isModal, setIsModal] = useState(false);
    // The informer strip: on desktop under the header, first in <main>; below it, where the header carries the page's
    // title, above the header, the first thing on the page.
    const isDesktop = useIsDesktop();
    const { t } = useTranslation()
    useEffect(() => {
        if (currentUser === false && appSetting('layout', 'show_login_modal') > 0 && !['create-account', 'login','home',  'forgot-password', 'confirm-email'].includes(data.uri)) {
            const timeoutId = setTimeout(() => {
                setIsModal(true)
            }, appSetting('layout', 'show_login_modal'));
            return () => clearTimeout(timeoutId);
        }
    }, [currentUser]);

    const handleCloseModal = () => {
        setIsModal(false)
    }


    // The page's layout from UNA (lib/header-layout.ts); a page without one keeps the previous page's.
    const pageLayout = resolvePageLayout(data?.header, appSetting('layout', 'page_layout'), __lastPageLayout);
    useEffect(() => {
        if (data?.header) __lastPageLayout = pageLayout;
    }, [data?.header, pageLayout]);

    if (data.page_status == 503 || currentUser?.page_status == 503) {
        return <>
            {appStatic('maintenance_mode')}
        </>
    }

    // UNA's Application layout: the sidebar is the page's left column, and the header and the content start beside it
    // (`neo-app-shell`, design/styles/global.web.css). Members only: the sidebar's menus are theirs (and hidden while
    // the email confirmation gate locks the site).
    const lockUnconfirmed = isEmailConfirmationLocked(currentUser, appSetting('layout', 'lock_unconfirmed'));
    const hasSidebar = pageLayout === 'application' && !!currentUser && !lockUnconfirmed;

    return (
        <View className={`w-full flex-1 bg-background ${hasSidebar ? 'neo-app-shell' : ''}`}>
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[10000] focus:h-auto focus:w-auto focus:overflow-visible focus:whitespace-normal focus:rounded-lg focus:border focus:border-border focus:bg-card focus:px-4 focus:py-2.5 focus:text-sm focus:font-medium focus:text-card-foreground focus:shadow-md focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-ring"
            >
                {t('skip_to_main_content')}
            </a>
            <Suggestions />
            <AsyncWorker />
            <PushPrompt />
            <CallHost />
            {hasSidebar && <AppSidebar pageData={data} />}
            {!isDesktop && <Informer />}
            <HeaderOptionsProvider>
                <PageHeader layoutName={layoutName} pageData={data} guestProfile={!currentUser && layoutName === 'profile'} />
                <Content layoutName={layoutName} currentUser={currentUser} url={data?.url} stripInMain={isDesktop}>
                    {children}
                    {data.deferred_blocks && <FullPageLink />}
                </Content>
            </HeaderOptionsProvider>
            <Footer />
            <BottomSheet />
            {isModal && (
                <Modal title={t('login_modal_title')} onVisible={isModal} onClose={() => handleCloseModal()}>
                    <PopupModal />
                </Modal>
            )}
        </View>
    );

});

function setPreviewTitle(value) {
    let element = document.querySelector('meta[property="og:title"]');
    if (!element) {
        element = document.createElement('meta');
        element.setAttribute('property', 'og:title');
        document.head.appendChild(element);
    }
    element.setAttribute('content', value);
}

export default function Layout(props) {

    const { currentUser } = useCurrentUser();
    const { layout, data, blocks, children } = props;
    const uri = data.uri;
    const { layoutName } = layout;
    const theme = useThemeName();

    const { hydrated, contrastPref, motionPref, densityPref } = useLayoutSettings();

    // Keep the head script's theme until the saved preferences have loaded.
    useEffect(() => {
        if (!hydrated) return;
        const root = document.documentElement;
        root.setAttribute('theme', theme);
        root.setAttribute('data-theme', theme);
    }, [hydrated, theme]);

    // Accessibility settings (per device): `data-contrast` (`more`, or `less` for Off, which wins over the system's
    // prefers-contrast) and `data-motion` (`reduce`, or `full` for Off, which wins over the system's); none until the
    // viewer turns one, where CSS follows the system (global.web.css).
    useEffect(() => {
        const root = document.documentElement;
        if (contrastPref === 'more') root.dataset.contrast = 'more';
        else if (contrastPref === 'standard') root.dataset.contrast = 'less';
        else delete root.dataset.contrast;
        if (motionPref === 'reduce' || motionPref === 'full') root.dataset.motion = motionPref;
        else delete root.dataset.motion;
        if (densityPref === 'compact') root.dataset.density = 'compact';
        else delete root.dataset.density;
    }, [contrastPref, motionPref, densityPref]);

    useEffect(() => {
        if (densityPref !== 'compact') return;
        const heights = compactFieldHeights(appSetting('theme', 'neo_button', 'compactHeights'));
        const style = document.documentElement.style;
        const previous = Object.keys(heights).map(key => [key, style.getPropertyValue(key)]);
        for (const [key, value] of Object.entries(heights)) style.setProperty(key, value + 'px');
        return () => {
            for (const [key, value] of previous) style.setProperty(key, value);
        };
    }, [densityPref]);

    const handlePageShow = useCallback((event) => {
        storageClear();
    }, []);

    useEffect(() => {
        window.addEventListener('beforeunload', handlePageShow);
        return () => {
            window.removeEventListener('beforeunload', handlePageShow);
        };

    }, [handlePageShow]);

    function getFullOffsetTop(element) {
        let offsetTop = 0;
        while (element) {
            offsetTop += element.offsetTop;
            element = element.offsetParent;
        }
        return offsetTop;
    }


    function getTopOffset() {
        return measureHeaderFixedOffset();
    }

    function clearFixedProcess(el) {
        el.classList.remove('is-fixed');
        el.style.position = '';
        el.style.top = '';
        el.style.bottom = '';
        el.style.width = '';
        el.style.left = '';
    }


    const denialTitle = !currentUser && data?.page_status
        ? guestDenialTitle(data, appSetting('config', 'title')) : undefined;
    const pageTitle = denialTitle ?? data?.title;
    const documentTitle = !currentUser && !data?.page_status && !data?.redirect && data?.meta?.document_title;
    useEffect(() => {
        if (!pageTitle) return;
        const count = currentUser?.notifications;
        const prefix = count > 0 && appSetting('notifications', 'count_in_title') ? '(' + count + ') ' : '';
        document.title = prefix + decodeText(documentTitle || pageTitle);
        setPreviewTitle(decodeText(pageTitle));
    }, [currentUser?.notifications, pageTitle, documentTitle]);

    const themeSuffix = useThemeValue('', '_dark');
    const stylesBgImage = {
        backgroundAttachment: 'fixed',
        backgroundImage: appSetting('layout', `background_image${themeSuffix}`)
    };
    const stylesBg = {
        backgroundColor: appSetting('layout', `background_color${themeSuffix}`)
    };

    useEffect(() => {
        const applyStyles = styles => {
            for (const style in styles) {
                document.body.style[style] = styles[style];
            }
        };

        applyStyles(stylesBgImage);
        applyStyles(stylesBg);
    }, [stylesBgImage, stylesBg]);

    if (data?.empty)
        return <>{children}</>

    return <MemoizedContent blocks={blocks} currentUser={currentUser} layoutName={layoutName} data={data} uri={uri}>{children}</MemoizedContent>
}

const Content = React.memo(({ children, currentUser, layoutName, url, stripInMain }) => {
    const externalScripts = appSetting('layout', 'external_scripts') || [];
    const footer = useFooter();
    const footerHeight = useFooterHeight();
    const isDesktop = useIsDesktop();

    const isHideHeader = (appSetting('layout', 'hide_header_for_non_logged') && !currentUser) || appSetting('layout', 'hide_header_for_all');
    // Only reserve bottom space when the tab bar is actually rendered.
    // The tab bar renders for logged-in users (or when show_tabbar_on_mobile_non_logged is set)
    // and only when the footer atom is truthy and not hidden by the unconfirmed-email gate. Avoids phantom scroll on auth/guest pages.
    const lockUnconfirmed = isEmailConfirmationLocked(currentUser, appSetting('layout', 'lock_unconfirmed'));
    const showBottomTabBar = footer && !lockUnconfirmed && (currentUser || appSetting('layout', 'show_tabbar_on_mobile_non_logged'));
    // The measured bar includes its padding and standalone inset. Reserve it once,
    // outside the page, and subtract the same amount from viewport-sized layouts.
    const reserveBar = !isDesktop && showBottomTabBar && !isHideHeader &&
        !isChatLayout(layoutName) && layoutName !== 'post' && layoutName !== 'task';
    const bottomInset = reserveBar ? footerHeight : 0;
    const contentKey = (layoutName === 'layout_1_column_wiki' || layoutName === 'wiki')
        ? 'wiki'
        : url;

    return (
        <View className="w-full mx-auto items-stretch cnt-root" key={contentKey}>
            <main id="main-content" tabIndex={-1} className="w-full mx-auto outline-none scroll-mt-24"
                style={{ '--neo-page-bottom': `calc(${bottomInset}px + var(--neo-app-bottom, 0px))`, paddingBottom: bottomInset }}>
                {/* The informer strip on desktop: right under the header, before the page's cover, tabs and blocks. */}
                {stripInMain && <Informer />}
                {children}
            </main>
            {externalScripts.map((script) => {
                if (!script?.src) return null;
                const { src, strategy, ...attrs } = script;
                return (
                    <Script
                        key={src}
                        src={src}
                        strategy={strategy || "afterInteractive"}
                        {...attrs}
                    />
                );
            })}
        </View>
    );
});