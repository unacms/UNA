import * as WebBrowser from 'expo-web-browser';
import { appSetting, FeedbackHaptics } from 'app/lib/util';
import { clearNotifications } from 'app/context/user';
import { playTabFeedback } from 'app/components/nav/tab-feedback';
import { isExternalTabUrl, resolveTabUrl } from './tab-menu';
import {
    canGoBackInTab,
    hasPushedScreens,
    isAtTabRoot,
    isHomeFeedTab,
    isTabResetOnReturnOn,
    markTabResetOnFocus,
    shouldResetTabOnReturn,
    isSelectedTab,
    nativeTabHref,
    navigateToTabRoot,
    rememberSelectedTab,
} from 'app/lib/navigation/tab-history';
import emitter, { EVENTS } from 'app/context/emitter';

function scheduleTabFeedback(defer) {
    if (defer) {
        setTimeout(() => {
            playTabFeedback();
        }, 0);
        return;
    }
    playTabFeedback();
}

/** Marks notifications read: on UNA and in the session's counters. */
export function clearNotifCounter() {
    clearNotifications();
}

/**
 * Shared More-menu pick (JS tabs and NativeTabs): opens an external URL in the
 * browser, or shows the page on its tab — the More tab for an overflow item.
 * Returns the tab URL it navigated to, or null when it didn't navigate.
 */
export async function selectOverflowTab({
    item,
    currentUser,
    setBottomSheetData,
    router,
    moreTabIndex,
}) {
    if (item?.type === 'separator' || !item?.tab) return null;

    const tabUrl = resolveTabUrl(item.tab, currentUser);
    const routeIndex = item.isOverflow ? moreTabIndex : item.tabIndex;
    setBottomSheetData(null);

    if (isExternalTabUrl(tabUrl)) {
        await WebBrowser.openBrowserAsync(tabUrl);
        FeedbackHaptics('Medium');
        return null;
    }

    if (tabUrl === appSetting('notifications', 'url')) {
        clearNotifCounter();
    }

    playTabFeedback();
    rememberSelectedTab(`/tab${routeIndex}`);
    // The tab's root shows the picked page; `navigate` updates the existing
    // root (popping pages above it) where `push` would stack a second one.
    router.navigate(nativeTabHref(tabUrl, `/tab${routeIndex}`));
    return tabUrl;
}

/**
 * Shared tab-press: external URL, notif clear, re-tap root/reset, haptic.
 * First tap of a tab restores its last page (navigator switch). A consecutive
 * tap of the already-selected tab jumps to that tab's root.
 * `variant: 'js'` = RouterTabs Screen listener. `'expo'` = NativeTabs navigation listener.
 */
export async function handleTabPress({
    e,
    tab,
    tabIndex,
    currentUser,
    setBottomSheetData,
    router,
    variant,
}) {
    const tabUrl = resolveTabUrl(tab, currentUser);
    const notificationUrl = appSetting('notifications', 'url');
    const isJs = variant === 'js';

    setBottomSheetData(null);

    if (isExternalTabUrl(tabUrl)) {
        if (isJs) {
            e.preventDefault();
        } else {
            e.preventDefault?.();
        }
        await WebBrowser.openBrowserAsync(tabUrl);
        FeedbackHaptics('Medium');
        return;
    }

    const tabKey = `/tab${tabIndex}`;
    const shouldClearNotif = isJs ? e.type === 'tabPress' : true;
    if (shouldClearNotif && tabUrl === notificationUrl) {
        clearNotifCounter();
    }

    // Use last-selected tab, not pathname. NativeTabs may focus the target
    // tab before this listener runs; pathname would then look like a re-tap.
    if (isSelectedTab(tabKey)) {
        e.preventDefault?.();
        if (isJs) {
            e.stopPropagation?.();
        }

        if (hasPushedScreens(tabKey)) {
            // Pages pushed onto the tab's stack: back to its root. The tab is
            // focused, so its stack is the one `dismissAll` pops (the native
            // pop-to-root is off: `disablePopToTop` on the triggers).
            if (router?.canDismiss?.()) router.dismissAll();
        } else if (!isAtTabRoot(tabKey, currentUser)) {
            navigateToTabRoot(router, tabKey, currentUser);
        } else {
            emitter.emit(EVENTS.conductor, { action: 'reset_to_first' });
        }

        rememberSelectedTab(tabKey);
        scheduleTabFeedback(isJs);
        return;
    }

    // `native.tab_reset_on_return`: a tab entered from another one drops the listed pages and opens its
    // root in one tap; the Home tab always opens the feed. A listed page pushed onto the tab's stack
    // (Settings → Change Password) goes too: the tab switches as usual, and the tab's top page pops its
    // stack once it is focused (expo-screen), so `dismissAll` never reaches the tab being left.
    // Home with any page pushed onto it (a post, a profile) resets too: it always opens the feed.
    if (isTabResetOnReturnOn() && hasPushedScreens(tabKey)
        && (shouldResetTabOnReturn(tabKey) || isHomeFeedTab(tabKey, currentUser))) {
        markTabResetOnFocus(tabKey);
    } else if (
        isTabResetOnReturnOn()
        && !hasPushedScreens(tabKey)
        && (shouldResetTabOnReturn(tabKey) || (isHomeFeedTab(tabKey, currentUser) && canGoBackInTab(tabKey)))
    ) {
        e.preventDefault?.();
        if (isJs) {
            e.stopPropagation?.();
        }
        navigateToTabRoot(router, tabKey, currentUser);
    }

    rememberSelectedTab(tabKey);
    scheduleTabFeedback(isJs);
}
