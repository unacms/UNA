import { useHeaderLogo } from 'app/lib/hooks/use-header-logo';
import { memo, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useAnimatedValue } from 'app/lib/hooks/use-animated-value';
import { Animated, Platform, useWindowDimensions } from 'react-native';
import { ScopedTheme } from 'uniwind';
import { nativeDriver } from 'app/lib/platform/animation';
import { View, Row } from 'app/design/view';
import { Text } from 'app/design/typography';
import { FeedbackHaptics, appSetting, cn, getMenuItemTitleForUri, screenTierOf, getMenuSettings, isMenuSectionList, isOwnHeadingPage } from 'app/lib/util';
import { playCue } from 'app/lib/sound';
import { useCurrentUser } from 'app/context/user';
import { appStatic } from 'app/lib/app-static';
import { usePathname, useRouter } from 'app/lib/hooks/router';
import { components } from 'app/components/registry';
import { useHydrated, useIsDesktop, useScreenTier } from 'app/context/measure';
import { NeoButton, NeoButtonLink } from 'app/design/controls';
import { useNeoButtonColorScheme } from 'app/design/controls/neo-button/color-scheme-context';
import Link from 'app/ui/atoms/link';
import { getTabKeyFromPathname } from 'app/lib/navigation/tab-history';
import { useIsPushedScreen } from 'app/context/tab-chrome';
import { useTranslation } from 'react-i18next';
import {
    useHeaderHeight,
    useScrollDirection,
    useSetHeaderHeight,
    useSetScrollDirection,
} from 'app/context/jotai/layout';
import { useHeaderOptions } from 'app/ui/molecules/header/options';
import { SectionIcon, useSectionIcon } from 'app/ui/molecules/section-icon';
import { useIsTabSlideCopy } from 'app/context/tab-route-override';
import MenuTop from 'app/components/nav/menu-top';
import { HeaderMenuContext, headerMenuObjects, headerToolbarObjects, keepHeaderMenu, keepHeaderToolbar, keepMenuOutline, keepToolbarLook, previousHeaderMenu, previousHeaderToolbar, previousMenuOutline, previousToolbarLook } from 'app/context/header-menu';
import { navbarSkeletonFromOutline } from 'app/lib/navbar-size';
import { resolveHeaderToolbar } from 'app/lib/header-toolbar';
import { menuViewerKey } from 'app/lib/menu-remember';
import { resolveHeaderLayout, resolveHeaderMenu, shouldMountNavbar } from 'app/lib/header-layout';
import { AppSidebarOpenButton } from 'app/ui/molecules/sidebar/app-sidebar';
import { guestHeaderTitleClass, isPageTitleOn, resolveHeaderTitleOverride } from 'app/lib/page-cover';
import { isEmailConfirmationLocked } from 'app/lib/confirm-email';

const DEFAULT_CONTENT_PINNED_FIXED =
    ' bg-card backdrop-blur-xl shadow-sm ';

const SUBTAB_SLOT_MIN = 56;
const SUBTAB_REVEAL_DELAY_MS = 160;
const SUBTAB_REVEAL_FADE_MS = 220;

/**
 * First visit: reserve the subtab row and fade Hosts in after they layout so
 * the ~0.5s glass width-grow is not visible. A subtab switch swaps the owning
 * `PageHeaderOptions` in one commit, so `subHeader` never blinks to null.
 */
function RevealingSubHeader({ subHeader, onLayout }) {
    const [revealed, setRevealed] = useState(false);
    const opacity = useAnimatedValue(0);

    const hasSubHeader = !!subHeader;
    useEffect(() => {
        if (!hasSubHeader || revealed) return;
        const timer = setTimeout(() => {
            setRevealed(true);
            Animated.timing(opacity, {
                toValue: 1,
                duration: SUBTAB_REVEAL_FADE_MS,
                useNativeDriver: nativeDriver,
            }).start();
        }, SUBTAB_REVEAL_DELAY_MS);
        return () => clearTimeout(timer);
    }, [hasSubHeader, opacity, revealed]);

    if (!hasSubHeader) return null;

    return (
        <View
            onLayout={onLayout}
            collapsable={false}
            style={revealed ? undefined : { minHeight: SUBTAB_SLOT_MIN }}
        >
            <Animated.View style={{ opacity }} collapsable={false}>
                {subHeader}
            </Animated.View>
        </View>
    );
}

function settingString(value) {
    return typeof value === 'string' ? value.trim() : '';
}

/**
 * Background of the strip the page header covers at the top of the content
 * (mobile layout, below lg): the list / page spacer on native, a block at the
 * top of the page on web. Same surface as list cards (`u-card-list`, bg-card/60). It belongs
 * to the content, so it scrolls away with it — the fixed header keeps its gradient
 * chrome (`layout.header.fade`).
 */
export const PAGE_HEADER_BAND_CLASS = 'bg-card/60 lg:bg-transparent';

/** The band's classes: `layout.header.band`, else PAGE_HEADER_BAND_CLASS (a fork's brand colour). */
export function getPageHeaderBandClass() {
    return appSetting('layout', 'header', 'band') || PAGE_HEADER_BAND_CLASS;
}

/** Whether the page shows the band: its `band` header option, else `layout.header.band_by_default`. */
export function isHeaderBandOn(band) {
    return band ?? Boolean(appSetting('layout', 'header', 'band_by_default'));
}

/** How far the band reaches above the content top: covers an iOS pull-down bounce. */
const PAGE_HEADER_BAND_OVERSCROLL = 2000;

/**
 * Native header band, absolute at the top of the scroll content. It reaches
 * far above the content, so pulling the list down (iOS bounce) keeps showing
 * the band colour instead of its top edge and the screen behind it.
 */
export function PageHeaderBand({ height }) {
    const { band } = useHeaderOptions();
    if (!isHeaderBandOn(band)) return null;
    return (
        <View
            pointerEvents="none"
            className={`absolute left-0 right-0 ${getPageHeaderBandClass()}`}
            style={{ top: -PAGE_HEADER_BAND_OVERSCROLL, height: height + PAGE_HEADER_BAND_OVERSCROLL }}
        />
    );
}

/** `bg-*` including variant prefixes (`lg:bg-card`, `dark:lg:bg-card/60`). */
const BG_UTILITY = /(?:^|\s)(?:[\w-]+?:)*bg-[^\s]+/g;
const HAS_BG_UTILITY = /(?:^|\s)(?:[\w-]+?:)*bg-/;

/** Drop `bg-*` tokens so a later scrolled `bg-*` can win (Uniwind does not merge). */
export function stripBackgroundClasses(className) {
    return String(className || '').replace(BG_UTILITY, ' ');
}

/** Drop unprefixed fill + gradient stops so they can live on a native overlay. */
export function stripHeaderSurfaceClasses(className) {
    return String(className || '').replace(/(?:^|\s)(?:bg-|from-|via-|to-)[^\s]+/g, ' ');
}

/** Resting unprefixed `bg-*` tokens from `layout.header.container` (native fade overlay). */
export function getHeaderRestingBackgroundClass() {
    return (String(appSetting('layout', 'header', 'container') || '').match(/(?:^|\s)(bg-[^\s]+)/g) || [])
        .map((token) => token.trim())
        .join(' ');
}

const HEADER_FADE_TOKEN = /^(bg-(?:linear|gradient)-[^\s]+|from-[^\s]+|via-[^\s]+|to-[^\s]+)$/;
const DEFAULT_HEADER_FADE_EXTEND = 0;

/** Color wash. Prefer `layout.header.fade`; else gradient tokens on `container_scrolled`. */
export function getHeaderFadeClass() {
    const explicit = settingString(appSetting('layout', 'header', 'fade'));
    if (explicit) {
        return explicit;
    }
    return settingString(appSetting('layout', 'header', 'container_scrolled'))
        .split(/\s+/)
        .filter((token) => HEADER_FADE_TOKEN.test(token))
        .join(' ');
}

/** Extra px the fade overlay extends below the measured header. */
export function getHeaderFadeExtend() {
    const value = Number(appSetting('layout', 'header', 'fade_extend'));
    return Number.isFinite(value) && value > 0 ? value : DEFAULT_HEADER_FADE_EXTEND;
}

/**
 * Resolves flow + fixed-overlay content classNames.
 * When `layout.header.content_scrolled` is unset/blank, output matches the legacy paths exactly.
 */
export function resolveHeaderContentClassNames({ usesFixedOverlayHeader, isScrolled }) {
    const content = ` ${appSetting('layout', 'header', 'content')}`;
    const contentScrolled = settingString(appSetting('layout', 'header', 'content_scrolled'));
    const usesScrollContentStyles = contentScrolled.length > 0;

    if (!usesScrollContentStyles) {
        const flowHeaderContentClassName = usesFixedOverlayHeader
            ? `${content} `
            : content;
        const fixedHeaderContentClassName =
            appSetting('layout', 'header', 'content_pinned_fixed') ||
            DEFAULT_CONTENT_PINNED_FIXED;
        const fixedOverlayContentClassName = `${content} ${fixedHeaderContentClassName}`;
        return { flowHeaderContentClassName, fixedOverlayContentClassName };
    }

    const scrolledSuffix = isScrolled ? ` ${contentScrolled}` : '';
    const flowHeaderContentClassName = usesFixedOverlayHeader
        ? `${content}${scrolledSuffix} `
        : `${content}${scrolledSuffix}`;

    const pinnedExtra = settingString(appSetting('layout', 'header', 'content_pinned_fixed'));
    const pinnedSuffix = isScrolled && pinnedExtra.length > 0 ? ` ${pinnedExtra}` : '';
    const fixedOverlayContentClassName = `${content}${scrolledSuffix}${pinnedSuffix}`;

    return { flowHeaderContentClassName, fixedOverlayContentClassName };
}

/** Optional `layout.header.container_scrolled` suffix; blank/undefined leaves container classes unchanged. */
export function getContainerScrolledSuffix(isScrolled) {
    if (!isScrolled) {
        return '';
    }
    const containerScrolled = settingString(appSetting('layout', 'header', 'container_scrolled'));
    return containerScrolled.length > 0 ? ` ${containerScrolled}` : '';
}

/** `layout.header.container` plus optional scrolled suffix. Fade wash lives on the overlay, not the bar. */
export function resolveHeaderContainerClassName(isScrolled) {
    const container = appSetting('layout', 'header', 'container') || '';
    const suffix = getContainerScrolledSuffix(isScrolled);
    if (!suffix) {
        return container;
    }
    const base = HAS_BG_UTILITY.test(suffix) ? stripBackgroundClasses(container) : container;
    return `${base}${suffix}`;
}

export const TextHeader = memo(({ text }) => {
    // On a coloured band the title takes the band's scheme, as the header's buttons do
    // (`layout.header.band_scheme`): white on a dark band, back to the app's own once the
    // header floats over content.
    const colorScheme = useNeoButtonColorScheme();
    // Native: one line with an ellipsis (web gets it from `truncate`); without it the title
    // wraps inside the clipped h-16 row and sits above the centre of the buttons.
    const title = (
        <Text
            numberOfLines={Platform.OS === 'web' ? undefined : 1}
            className="font-bold truncate text-card-foreground text-xl leading-7 tracking-tight"
        >
            {text}
        </Text>
    );
    return colorScheme ? <ScopedTheme theme={colorScheme}>{title}</ScopedTheme> : title;
});

export const PageHeaderSmall = ({ pageData }) => {
    const logo = useHeaderLogo();
    const { t } = useTranslation();
    const HeaderElement = components['molecule']['header_element'];
    return (
        <Row className="w-full justify-between gap-2">
            <Link href="/home" alt={t('Home')} className="items-center">
                {appStatic('logo', { sources: pageData?.logo || __lastSiteLogo, height: logo.height, alt: '' })}
            </Link>
            <HeaderElement url={pageData?.url} uri={pageData?.uri} />
        </Row>
    );
};

export function usePageHeaderBase(pageData) {
    const { currentUser } = useCurrentUser();
    const router = useRouter();
    const options = useHeaderOptions();
    // Same shape the body always consumed: `header` is the full-bar override
    // (`false` = no bar at all), `subHeader` the row under it.
    const header = useMemo(() => ({
        header: options.hidden ? false : options.main,
        subHeader: options.sub,
        headerActions: options.actions,
        backButton: options.backButton,
        ownBackButton: options.ownBackButton,
        title: options.title,
        band: isHeaderBandOn(options.band),
    }), [options]);
    const scrollDirection = useScrollDirection();
    const setScrollDirection = useSetScrollDirection();
    const setHeaderHeightAtom = useSetHeaderHeight();
    const headerHeight = useHeaderHeight();
    // The slide-layer copy shares this tab's atoms but mounts fresh (messenger
    // shows the default bar until its convos load). Only the real page publishes
    // its height, or the copy's value can outlive it.
    const isSlideCopy = useIsTabSlideCopy();

    const isWeb = Platform.OS === 'web';
    const isDesktop = useIsDesktop();
    const screenTier = useScreenTier();
    // UNA can serve another page at `home` (members get the dashboard: uri `dashboard`, url `home`).
    const isHome = pageData?.uri === 'home' || pageData?.url === 'home';
    const isCollapsibleHeader =
        appSetting('native', 'collapsible_header') && !isDesktop;
    const isContextSelector = !!pageData?.context && (appSetting('context_selector', 'show_always') || pageData?.context?.current?.id);
    const isFullContextSelector = appSetting('context_selector', 'show_always');
    const lockUnconfirmed = isEmailConfirmationLocked(currentUser, appSetting('layout', 'lock_unconfirmed'));
    // Guests (and unconfirmed members on a locked site) have no bottom tab bar on phones and
    // tablets, so the logo is their way home there; members see it on Home and on desktop, or on every page with
    // `layout.header.logo_for_members`.
    const hasTabBar = !!currentUser && !lockUnconfirmed;
    const isShowLogo = isDesktop || !hasTabBar || isHome || !!appSetting('layout', 'header')?.logo_for_members;
    // The page title follows the page's title settings for this viewer (Studio → Pages → page → Title); a
    // page that passes `title` always shows it, one that draws its own heading sets
    // `showTitle={false}` (the splash, login and create-account pages are known from the page data,
    // before they mount). Desktop names the page in its top menu instead, and an error page
    // (403, 404) has no page to name.
    const isOwnHeading = useMemo(() => isOwnHeadingPage(pageData, !currentUser), [pageData, currentUser]);
    // Off for this viewer, or hidden on this screen size (in the apps, also "mobile app": Studio's "Title hidden on"),
    // with or without the cover.
    // A section's current tab (`options.page`, from the conductor) has its own title settings: a tab switch keeps
    // the page it was opened on.
    const titlePage = options.page ?? pageData;
    const hydrated = useHydrated();
    const titleOverride = resolveHeaderTitleOverride(options.showTitle, isOwnHeading, options.title);
    // Match the responsive guest logo on the first paint. Forks with a custom
    // desktop breakpoint keep their measured header.
    const initialGuestHeader = isWeb && !currentUser && !hydrated && appSetting('layout', 'tablet_mode_from') === 'lg';
    const initialTitleClass = initialGuestHeader
        ? guestHeaderTitleClass(titlePage, titleOverride, isHome && pageData?.cover_home)
        : null;
    const isShowTitle = !lockUnconfirmed && !pageData?.page_status && (initialGuestHeader
        ? Boolean(initialTitleClass)
        : (!isDesktop && (titleOverride ?? isPageTitleOn(titlePage, Boolean(currentUser), screenTier, !isWeb))));
    const isBackButton = header.backButton;
    // A section's page (it has a section menu) shows the section's icon before its name, as the desktop section header.
    const sectionIcon = useSectionIcon(pageData?.menu?.object ? pageData.menu : null, pageData?.uri);

    const menuSettings = getMenuSettings(
        pageData?.menu?.object,
        pageData?.menu?.config,
        pageData?.menu
    );

    useEffect(() => {
        setScrollDirection(0);
    }, [isDesktop, pageData?.uri, pageData?.url, setScrollDirection]);

    // Native: no reset when the full bar is swapped (messenger list ↔ chat
    // header). A bar of a different height re-fires the container onLayout; one
    // of the same height (a re-created injected header, e.g. on the messenger
    // inbox/direct switch) never does, so a reset to 0 would stick and slide
    // the list under the header.

    const pageTitle = useMemo(() => {
        // A section's pages share its name (the menu's App config `name`, else UNA's section title: "People" on
        // every People tab, as UNA's cover); other pages take the title UNA's cover shows (`cover_title`), else
        // their name (older UNA).
        let nextTitle = menuSettings.name || titlePage?.cover_title || titlePage?.name;
        // A section that opens on its own menu (Settings): below desktop that list replaces the tab row,
        // so each page is named by its item ("Email"); the section's own page, the list, keeps the section name.
        if ((!isDesktop || initialTitleClass) && isMenuSectionList(pageData?.menu) && pageData?.uri !== menuSettings.hub) {
            nextTitle = getMenuItemTitleForUri(pageData?.menu, pageData?.uri) || nextTitle;
        }
        if (header.title) {
            nextTitle = header.title;
        }

        return (nextTitle || '').replace('__notification__', '');
    }, [header.title, isDesktop, initialTitleClass, menuSettings.hub, menuSettings.name, titlePage?.cover_title, titlePage?.name, pageData?.menu, pageData?.uri]);

    const onHeaderLayout = useCallback((event) => {
        const { height } = event.nativeEvent.layout;
        // Native Host remounts (glass selected tint) can report 0 for a frame,
        // or main-only height before tabs finish layout — and may never emit
        // another event. Keep the last full offset while subtabs are showing.
        if (height <= 0 || isSlideCopy) return;
        setHeaderHeightAtom((prev) => {
            if (prev === height) return prev;
            // Host remount can report main-only (~64). Keep the last full
            // offset then. Still allow coming down from an inflated measure.
            if (!isWeb && header.subHeader && prev > height && height < 80) return prev;
            return height;
        });
    }, [header.subHeader, isSlideCopy, isWeb, setHeaderHeightAtom]);

    const mainHeaderHeightRef = useRef(0);
    const subHeaderHeightRef = useRef(0);

    const syncHeaderHeight = useCallback(() => {
        if (header.header === false) {
            setHeaderHeightAtom(0);
            return;
        }
        const total = mainHeaderHeightRef.current + (header.subHeader ? subHeaderHeightRef.current : 0);
        // Do not publish 0 from unmeasured refs — that removes the list spacer
        // and PageHeader often will not re-measure after a subtab remount.
        if (total <= 0) return;
        setHeaderHeightAtom((prev) => (prev === total ? prev : total));
    }, [header.header, header.subHeader, setHeaderHeightAtom]);

    const onMainHeaderLayout = useCallback((event) => {
        mainHeaderHeightRef.current = event.nativeEvent.layout.height;
        // Native: total height comes from PageHeader container onLayout so we
        // never publish "main + 0" before subHeader measures (Settings tabs clip).
        if (isWeb) {
            syncHeaderHeight();
        }
    }, [isWeb, syncHeaderHeight]);

    const onSubHeaderLayout = useCallback((event) => {
        subHeaderHeightRef.current = event.nativeEvent.layout.height;
        if (isWeb) {
            syncHeaderHeight();
        }
    }, [isWeb, syncHeaderHeight]);

    useEffect(() => {
        if (header.header === false) {
            if (!isSlideCopy) setHeaderHeightAtom(0);
            return;
        }
        if (!header.subHeader) {
            subHeaderHeightRef.current = 0;
        }
        // Web: keep summing main + sub. Native: PageHeader onLayout owns the
        // total. Do not publish main-only (often 0 — the main ref is unused on
        // native) when subHeader flickers during a subtab remount.
        if (isWeb) {
            syncHeaderHeight();
        }
    }, [header.header, header.subHeader, isSlideCopy, isWeb, setHeaderHeightAtom, syncHeaderHeight]);

    return {
        currentUser,
        header,
        headerHeight,
        isBackButton,
        isCollapsibleHeader,
        isContextSelector,
        isFullContextSelector,
        hasTabBar,
        isShowLogo,
        isShowTitle,
        initialTitleClass,
        isWeb,
        // Both layers of a collapsible header share the same screen tier.
        // Keep the server's desktop markup until hydration resolves it.
        mountNavbar: isWeb && shouldMountNavbar(!currentUser && !pageData?.user, screenTier, appSetting('layout', 'header', 'content_center')),
        onHeaderLayout,
        sectionIcon,
        onMainHeaderLayout,
        onSubHeaderLayout,
        pageTitle,
        router,
        scrollDirection,
    };
}

// The header the last page with one had: a page whose data has none yet keeps it, so the header doesn't jump.
let __lastHeaderLayout = null;
let __lastSiteLogo = null;

export const PageHeaderBody = memo(({
    contentClassName,
    currentUser,
    header,
    isBackButton,
    isContextSelector,
    isFullContextSelector,
    hasTabBar,
    isShowLogo,
    isShowTitle,
    initialTitleClass,
    isWeb,
    mountNavbar,
    onMainHeaderLayout,
    onSubHeaderLayout,
    pageData,
    pageTitle,
    router,
    sectionIcon,
}) => {
    const { t } = useTranslation();
    // UNA's Designer sets the header per page layout: its width and where the main menu sits (lib/header-layout.ts).
    const is404 = pageData?.page_status == 404;
    const headerLayout = resolveHeaderLayout(pageData?.header, {
        width: appSetting('layout', 'header', 'width'),
        align: appSetting('layout', 'header', 'align'),
    }, __lastHeaderLayout);
    useEffect(() => {
        if (pageData?.header) __lastHeaderLayout = { width: headerLayout.width, align: headerLayout.align };
    }, [pageData?.header, headerLayout.width, headerLayout.align]);
    // UNA's Designer also chooses the header's main menu per audience (Main menu, the visitors' Site menu or none); the tabs
    // and the header's menu button take it from here (context/header-menu.ts).
    // A page whose data has none yet keeps this viewer's last choice (never another viewer's: signing in or out).
    const menuViewer = menuViewerKey(currentUser);
    // A visitor's toolbar too (the members' Toolbar or Visitor toolbar, lib/header-toolbar.ts); the toolbar draws it.
    const unaHeader = pageData?.header;
    const headerMenu = useMemo(() => {
        const menu = resolveHeaderMenu(unaHeader, headerMenuObjects(), previousHeaderMenu(menuViewer));
        // Placeholders shaped like the menu while it loads: the outline UNA sent with this page for that menu, else the
        // one an earlier page had (BxBaseMenu::getOutlineAPI); none: MenuTop falls back on the install defaults.
        const outline = unaHeader?.menu === menu.navbar && unaHeader?.menu_outline
            ? unaHeader.menu_outline
            : previousMenuOutline(menuViewer, menu.navbar);
        const toolbar = resolveHeaderToolbar(unaHeader, headerToolbarObjects(), previousHeaderToolbar(menuViewer));
        return {
            ...menu,
            toolbar,
            // Its button size and shape, for its placeholders while it loads: this page's, else an earlier page's.
            toolbarLook: unaHeader?.toolbar === toolbar && unaHeader?.toolbar_look ? unaHeader.toolbar_look : previousToolbarLook(menuViewer, toolbar),
            outline: navbarSkeletonFromOutline(outline),
        };
    }, [unaHeader, menuViewer]);
    useEffect(() => {
        if (typeof pageData?.header?.menu === 'string') keepHeaderMenu(menuViewer, headerMenu.navbar ?? '');
        if (typeof pageData?.header?.toolbar === 'string') keepHeaderToolbar(menuViewer, headerMenu.toolbar);
        if (pageData?.header?.toolbar && pageData.header.toolbar === headerMenu.toolbar) keepToolbarLook(menuViewer, headerMenu.toolbar, pageData.header.toolbar_look);
        if (pageData?.header?.menu && pageData.header.menu === headerMenu.navbar) keepMenuOutline(menuViewer, headerMenu.navbar, pageData.header.menu_outline);
    }, [pageData?.header, headerMenu.navbar, headerMenu.toolbar, menuViewer]);
    // The site's own logo (Studio > Designer), kept from the last page that sent one.
    const siteLogo = pageData?.logo || __lastSiteLogo;
    useEffect(() => {
        if (pageData?.logo) __lastSiteLogo = pageData.logo;
    }, [pageData?.logo]);
    // The link around it names it (Home), so the image itself is decorative.
    const logo = useHeaderLogo();
    const logoProps = { sources: siteLogo, height: logo.height, alt: '' };
    // Logo variant per breakpoint. Web picks it with classes (SSR-safe);
    // native renders only the matching one, since `display: none` subtrees of
    // native (Expo UI) buttons trip Fabric's layout ownership assert in debug
    // builds (facebook/react-native#52349).
    const { width: windowWidth } = useWindowDimensions();
    const isLogoMarkBelowLg = appSetting('layout', 'header')?.logo_mark_below_lg !== false;
    let logoSize = null;
    if (!isWeb) logoSize = !isLogoMarkBelowLg || screenTierOf(windowWidth) === 'desktop' ? 'desktop' : 'compact';
    const ContextSelector = components['molecule']['context_selector'];
    const HeaderElement = components['molecule']['header_element'];
    const pathname = usePathname();
    const currentTab = getTabKeyFromPathname(pathname);
    // Native: a page pushed onto the tab's stack can go back (the swipe and
    // Android's back do the same).
    const isPushedScreen = useIsPushedScreen();
    const canShowBackButton = isWeb
        ? (isBackButton &&
            (typeof isBackButton === 'function' || (typeof history !== 'undefined' && history.length > 2)))
        : ((typeof isBackButton === 'function' || isPushedScreen)) && (appSetting('native', 'backbutton_in_header') ||  appSetting('native', 'backbutton_in_header_path')?.includes(pageData.uri));
    const onBackPress = () => {
        FeedbackHaptics('Medium');
        // Web: going back sounds like a route change in reverse (native answers with haptics).
        if (isWeb) playCue('navigate', { direction: 'back' });
        if (typeof isBackButton === 'function') {
            isBackButton();
        } else {
            if (!isWeb && router) {
                router.back();
            } else {
                router ? router.back() : history.back();
            }
        }
    };
    const BackButtonElement = ({ className = 'items-center' }) => (
        <View className={className}>
            <NeoButton
                borderShape="circle"
                image="ArrowLeft"
                style="glass"
                controlSize="regular"
                accessibilityLabel={t('Back')}
                sound={false}
                onPress={onBackPress}
            />
        </View>
    );

    const Logo = (
        <>
            {/* Below lg, keep the mark centred in a regular button at either density. */}
            {isLogoMarkBelowLg && (isWeb || logoSize === 'compact') && <View className="lg:hidden">
                <NeoButtonLink
                    href="/home"
                    alt={t('Home')}
                    style="glass"
                    controlSize="regular"
                    borderShape="capsule"
                    contentInsets={{ x: logo.inset }}
                    accessibilityLabel={t('Home')}
                >
                    {appStatic('logo', { ...logoProps, mode: 'mark' })}
                </NeoButtonLink>
            </View>}
            {/* Preserve the full logo's link target when the artwork shrinks. */}
            {(isWeb || logoSize === 'desktop') && <View className={isLogoMarkBelowLg ? 'hidden lg:flex neo-header-logo' : 'flex neo-header-logo'}>
                <Link href="/home" alt={t('Home')} className="flex min-h-[44px] min-w-[44px] items-center justify-center p-1">
                    {appStatic('logo', { ...logoProps, mode: 'full' })}
                </Link>
            </View>}
        </>
    );

    // The section's icon leads its name, unless the logo stands before it on every page (`logo_for_members`): the
    // logo and an icon side by side crowd the row.
    const isSectionIcon = !(isShowLogo && appSetting('layout', 'header')?.logo_for_members);
    const titleElement = isShowTitle && pageTitle ? (
        <Row className="min-w-0 shrink items-center gap-2">
            {isSectionIcon && <SectionIcon icon={sectionIcon} />}
            <View className="min-w-0 shrink"><TextHeader text={pageTitle} /></View>
        </Row>
    ) : null;
    let leftElement = titleElement;
    if (hasTabBar && isFullContextSelector) {
        leftElement = <ContextSelector url={pageData?.url} uri={pageData?.uri} data={pageData?.context} />;
    } else if (isShowLogo && titleElement) {
        // The title truncates in the room the header's actions leave.
        leftElement = (
            <Row className="min-w-0 shrink items-center gap-3">
                {Logo}
                <View className={cn('min-w-0 shrink', initialTitleClass)}>{titleElement}</View>
            </Row>
        );
    } else if (isShowLogo) {
        leftElement = Logo;
    }

    const lockUnconfirmed = isEmailConfirmationLocked(currentUser, appSetting('layout', 'lock_unconfirmed'));
    const contextSelectorElement =
        !lockUnconfirmed && isContextSelector && !isFullContextSelector ? (
            <ContextSelector
                url={pageData?.url}
                uri={pageData?.uri}
                data={pageData?.context}
                mode="min"
            />
        ) : null;

    if (header.header) {
        // A bar that draws its own back control (the messenger chat, `ownBackButton`) gets no second one.
        if (!isWeb && canShowBackButton && !header.ownBackButton) {
            // The bar keeps its own height (the messenger list adds a menu row under its title), so Back
            // sits in a slot as tall as the header row, at its px-4 inset; -me-1 against the bar's own
            // px-4 leaves the row's gap-3 to the bar's first item.
            return (
                <View onLayout={onMainHeaderLayout}>
                    <Row className={`${appSetting('layout', 'page_content_width_default')} items-start`}>
                        <BackButtonElement className="h-16 justify-center ps-4 -me-1" />
                        <View className="flex-1 min-w-0">{header.header}</View>
                    </Row>
                </View>
            );
        }
        return (
            <View onLayout={onMainHeaderLayout}>
                {header.header}
            </View>
        );
    }

    const headerActions = header.headerActions ?? <HeaderElement url={pageData?.url} uri={pageData?.uri} pageData={pageData} />;
    const headerRow = (
        <>
                <View className={`${appSetting('layout', 'header', 'content_left')} ${appSetting('layout', 'header', 'content_left_align')?.[headerLayout.align] ?? ''}`}>
                    <Row className='min-w-0 shrink items-center gap-3'>
                        {/* The start of the header. Native: a member's Menu, which opens the drawer, on a tab's first
                            page; a page pushed over it has Back there. Web: the Application layout's sidebar as a
                            drawer, below `xl`. Hidden while the email confirmation gate locks the site. */}
                        {!lockUnconfirmed && (isWeb || !isPushedScreen) && <AppSidebarOpenButton side="start" />}
                        {canShowBackButton && (
                            <BackButtonElement />
                        )}
                        
                        <View className="min-w-0 shrink">{leftElement}</View>
                        {contextSelectorElement}
                    </Row>
                </View>
                {/* A 404 borrows the home page's data for its chrome: no tab is the current page there. */}
                {mountNavbar && !lockUnconfirmed && <MenuTop url={is404 ? null : pageData?.url} uri={is404 ? null : pageData?.uri} align={headerLayout.align} />}
                <View className={`${appSetting('layout', 'header', 'content_right')} ${appSetting('layout', 'header', 'content_right_align')?.[headerLayout.align] ?? ''}`}>
                    {/* Native: a guest's Menu ends the header, after Log In, on every page, as the mobile web's menu does. */}
                    {isWeb ? headerActions : (
                        <Row className="items-center gap-2">
                            {headerActions}
                            {!lockUnconfirmed && <AppSidebarOpenButton side="end" />}
                        </Row>
                    )}
                </View>
        </>
    );

    return (
        <HeaderMenuContext.Provider value={headerMenu}>
            <Row className={' ' + contentClassName} onLayout={onMainHeaderLayout}>
                {/* Web: the row is as wide as the page's content or the window (`layout.header.content_width`); the
                    header's background stays full width. From `lg` its sides share the room the main menu leaves
                    (`content_left_align`, `content_right_align`), which centres the menu on the header. */}
                {isWeb ? (
                    <Row className={`@container/header flex-1 min-w-0 self-stretch items-center justify-between gap-4 lg:gap-2 mx-auto w-full ${appSetting('layout', 'header', 'content_width')?.[headerLayout.width] ?? ''}`}>
                        {headerRow}
                    </Row>
                ) : headerRow}
            </Row>
            {isWeb ? (
                header.subHeader ? (
                    <View onLayout={onSubHeaderLayout}>
                        {header.subHeader}
                    </View>
                ) : null
            ) : (
                <RevealingSubHeader
                    subHeader={header.subHeader}
                    onLayout={onSubHeaderLayout}
                />
            )}
        </HeaderMenuContext.Provider>
    );
});