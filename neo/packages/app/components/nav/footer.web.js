import Link from 'app/ui/atoms/link';
import { View, Row } from 'app/design/view';
import { Text } from 'app/design/typography'
import { appSetting } from 'app/lib/util'
import { useCurrentUser, getMessengerUnread } from 'app/context/user';
import Profile from 'app/ui/molecules/profile/profile';
import { usePathname } from 'app/lib/hooks/router';
import { getFriendsCounter } from 'app/customization/functions';
import { Icon } from 'app/ui/atoms/icon'
import { useTranslation } from 'react-i18next';
import { useFooter, useSetFooterHeight } from 'app/context/jotai/layout';
import { useCallback, useContext, useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { cueAttributes } from 'app/lib/sound';
import { isTabBarLabelsEnabled } from 'app/lib/util';
import DropdownMenu, { DropdownMenuOpenContext } from 'app/ui/atoms/dropdown-menu';
import { LiquidGlassLayer, LiquidGlassLens } from 'app/ui/atoms/liquid-glass-bridge';
import { useWebGlassConfig } from 'app/context/web-glass-settings';
import { cn } from 'app/lib/util';
import { isEmailConfirmationLocked } from 'app/lib/confirm-email';
import {
    TAB_BAR_VISIBLE_LIMIT,
    avatarTabPredicate,
    isAvatarOnProfile,
    splitTabBarItems,
    buildTabBarMoreMenuItems,
    inferTabIndexFromUrl,
    isTabBarUrlActive,
    resolveTabUrl,
    splitProfileMoreMenu,
} from 'app/components/nav/tabs/tab-menu';
import { useTabList } from 'app/lib/navigation/tab-bar-menu';
import {
    consumeSkipTabInfer,
    getSelectedTab,
    peekTabLastUrl,
    rememberSelectedTab,
    rememberTabLastUrl,
    resetAllTabHistory,
    shouldSkipTabInfer,
} from 'app/lib/navigation/tab-history';

function isInStandaloneMode() {
    if (window.navigator.standalone) {
        return true;
    } else if (window.matchMedia('(display-mode: standalone)').matches) {
        return true;
    }
    return false;
}

function tabIndexFromKey(tabKey) {
    return tabKey ? Number(String(tabKey).replace('/tab', '')) : -1;
}

/** Pure: selected tab for this pathname. Does not write tab history. */
function deriveSelectedTabKey(pathname, currentUser, tabList, sessionChanged) {
    const skipInfer = !sessionChanged && shouldSkipTabInfer(pathname);
    const inferredIndex = inferTabIndexFromUrl(pathname, tabList, currentUser);
    const stored = sessionChanged ? null : getSelectedTab();
    if (!skipInfer && inferredIndex >= 0) {
        return `/tab${inferredIndex}`;
    }
    return stored;
}

function tabBarHref(tabKey, rootUrl, selectedKey, sessionChanged) {
    const root = rootUrl || '/home';
    if (selectedKey === tabKey) return root;
    if (sessionChanged) return root;
    return peekTabLastUrl(tabKey) || root;
}

function persistWebTabLocation(pathname, currentUser, tabList) {
    const skipInfer = consumeSkipTabInfer(pathname);
    const inferredIndex = inferTabIndexFromUrl(pathname, tabList, currentUser);
    if (!skipInfer && inferredIndex >= 0) {
        rememberSelectedTab(`/tab${inferredIndex}`);
    }
    const selected = getSelectedTab();
    const stillOnOtherTabRoot = skipInfer && inferredIndex >= 0 && inferredIndex !== tabIndexFromKey(selected);
    if (selected && pathname && !stillOnOtherTabRoot) {
        rememberTabLastUrl(selected, pathname);
    }
}

export default function () {
    const { currentUser } = useCurrentUser();
    const { tabList: TabList, ready: tabListReady } = useTabList(currentUser);
    const { visible: visibleTabs, overflow: overflowTabs } = useMemo(
        () => splitTabBarItems(TabList || []),
        [TabList]
    );
    const isAvatarTab = avatarTabPredicate(TabList, currentUser);
    const { t } = useTranslation();
    const webGlass = useWebGlassConfig();
    const useLiquidGlass = webGlass.effect === 'liquid';
    const notifCount = currentUser ? currentUser.notifications : 0;
    const iFrCounter = getFriendsCounter(currentUser);
    const pathname = usePathname();
    const footer = useFooter();
    const setFooterHeight = useSetFooterHeight();

    const hideForGuest = !currentUser && !appSetting('layout', 'show_tabbar_on_mobile_non_logged');
    const isFooterEnabled = Boolean(footer);
    const lockUnconfirmed = isEmailConfirmationLocked(currentUser, appSetting('layout', 'lock_unconfirmed'));
    const shouldHide = lockUnconfirmed || hideForGuest || !isFooterEnabled;
    const sessionKey = currentUser?.id ? `${currentUser.id}-${currentUser.confirmed}` : 'guest';
    const sessionRef = useRef(sessionKey);
    const sessionChanged = sessionRef.current !== sessionKey;
    const locationPath = pathname === '/' ? '/home' : pathname;
    const selectedTabKey = deriveSelectedTabKey(locationPath, currentUser, TabList, sessionChanged);

    const viewerUrl = currentUser?.url;
    useLayoutEffect(() => {
        if (sessionRef.current !== sessionKey) {
            resetAllTabHistory();
            sessionRef.current = sessionKey;
        }
        if (shouldHide) return;
        persistWebTabLocation(locationPath, { url: viewerUrl }, TabList);
    }, [shouldHide, sessionKey, locationPath, viewerUrl, TabList]);

    useEffect(() => {
        // When the tab bar is not rendering (early return), immediately clear the
        // stored height so Page.minHeight is not incorrectly reduced.
        if (shouldHide) setFooterHeight(0);
        // Also clear on unmount so stale values never survive navigation.
        return () => setFooterHeight(0);
    }, [shouldHide]);

    if (shouldHide)
        return null

    const shownVisibleTabs = visibleTabs.filter(item => !item.hide);
    let activeBottomTabValue = null;
    if (tabListReady) {
        for (let i = 0; i < shownVisibleTabs.length; i++) {
            const tabKey = `/tab${i}`;
            const root = resolveTabUrl(shownVisibleTabs[i], currentUser);
            if (selectedTabKey === tabKey || isTabBarUrlActive(locationPath, root)) {
                activeBottomTabValue = tabKey;
                break;
            }
        }
        if (!activeBottomTabValue && overflowTabs.length > 0 && overflowTabs.some((tab) => isTabBarUrlActive(locationPath, resolveTabUrl(tab, currentUser)))) {
            activeBottomTabValue = 'more';
        }
    }

    return (
        <View
            className={
                `min-h-16 fixed bottom-0 left-0 z-30 px-4 py-1 w-full lg:hidden  ${isInStandaloneMode() ? "pb-4" : ""}`
            }
            onLayout={(e) => setFooterHeight(e.nativeEvent.layout.height)}
        >
            <View
                {...(useLiquidGlass ? { 'data-glass-host': '' } : null)}
                className={`z-50 bg-popover/80 dark:bg-card/80 shadow-btn-glass dark:shadow-btn-glass-deep rounded-full w-full pb-0 ${isInStandaloneMode() ? "h-12" : ""}`}
            >
                {useLiquidGlass ? (
                    <LiquidGlassLayer
                        material="clear"
                        blur={webGlass.barBlur}
                        tint={webGlass.barTint}
                        optics={webGlass.optics}
                        verticalHighlight={webGlass.verticalHighlight}
                        swell={false}
                        pull={false}
                    />
                ) : null}
                <Row className="relative isolate flex-auto items-center flex-row w-full p-1.5 gap-1">
                    {tabListReady && useLiquidGlass ? <LiquidGlassLens value={activeBottomTabValue} /> : null}
                    {/* Placeholders until UNA's tab bar menu (or its cached copy) is known, like the navbar. */}
                    {!tabListReady ? Array.from({ length: TAB_BAR_VISIBLE_LIMIT }, (_, index) => (
                        <View key={`bmi-skeleton-${index}`} className="flex-1 h-12 items-center justify-center">
                            <View className="h-6 w-6 rounded-full bg-muted animate-pulse" />
                        </View>
                    )) : null}
                    {tabListReady && shownVisibleTabs.map((tab, index) => {
                        const tabKey = `/tab${index}`;
                        const root = resolveTabUrl(tab, currentUser);
                        const isActive = selectedTabKey === tabKey || isTabBarUrlActive(locationPath, root);
                        const href = tabBarHref(tabKey, root, selectedTabKey, sessionChanged);
                        return (
                            <MenuBottomItem
                                key={`bmi-${index}`}
                                notifCount={notifCount}
                                iFrCounter={iFrCounter}
                                link={href}
                                tabKey={tabKey}
                                badge={tab.badge}
                                icon={tab.icon}
                                title={t(tab.title)}
                                isActive={isActive}
                                animated={tab.animated}
                                addClassName={tab.addClassName}
                                rootUrl={root}
                                isAvatar={isAvatarTab(tab)}
                            />
                        );
                    })}
                    {tabListReady && overflowTabs.length > 0 ? (
                        <MoreBottomItem
                            visibleTabs={visibleTabs}
                            overflowTabs={overflowTabs}
                            pathname={locationPath}
                            currentUser={currentUser}
                        />
                    ) : null}
                </Row>
            </View>
        </View>
    );
}

/** The count a tab's badge shows: notifications, messages, friend requests, or the first two together. */
function tabBadgeText({ rootUrl, badge, notifCount, messengerCount, iFrCounter }) {
    const isNotifications = rootUrl === appSetting('notifications', 'url') || badge == 'notifications'; //to remove in 11.25 link === appSetting('notifications', 'url')
    const isMessenger = rootUrl === appSetting('messenger', 'url') || badge == 'messenger';
    const isFriends = rootUrl === '/network' || rootUrl === '/friends' || badge == 'friends';
    if (isNotifications && notifCount > 0) return notifCount;
    if (isMessenger && messengerCount > 0) return messengerCount;
    if (isFriends && iFrCounter > 0) return iFrCounter;
    if (badge == 'notifications, messenger' && messengerCount + notifCount > 0) return messengerCount + notifCount;
    return null;
}

/** The tab's icon, or the viewer's avatar on the avatar tab (`native.tab_avatar`). */
function TabItemIcon({ isAvatar, currentUser, rootUrl, icon, animated, isActive, className }) {
    if (isAvatar) {
        // No link of its own: the tab is the link, and an <a> inside the tab's <a> breaks the server HTML apart (the
        // browser closes the outer one early), which squashed the tab to the avatar's width.
        return <TabAvatar currentUser={currentUser} url={rootUrl} />;
    }
    return <Icon icon={icon} size={24} animated={animated} active={animated ? isActive : undefined} className={className} />;
}

function MenuBottomItem({ link, tabKey, rootUrl, title, badge, icon, isActive, iFrCounter, notifCount, animated, addClassName, isAvatar }) {
    const { currentUser } = useCurrentUser();
    // The icon's hover motion is CSS, keyed on the link's `group` class.
    const useAnimatedIcon = animated === true;
    const badgeText = tabBadgeText({ rootUrl, badge, notifCount, messengerCount: getMessengerUnread(currentUser), iFrCounter });

    const handlePress = useCallback(() => {
        rememberSelectedTab(tabKey, { fromPress: true });
    }, [tabKey]);
    const baseIconClassName = isActive
        ? 'text-accent-foreground'
        : 'text-secondary-foreground web:group-hover:text-foreground';
    const iconClassName = addClassName ? `${baseIconClassName} ${addClassName}` : baseIconClassName;

    return (
            <Link
                href={link}
                noprefetch={rootUrl === appSetting('notifications', 'url') ? "false" : "true"}
                className="group flex-1"
                alt={title}
                 onClick={handlePress}
            >
                <View
                    role="tab"
                    aria-selected={isActive}
                    {...cueAttributes({ cue: 'select', emphasis: 'subtle', group: 'navigation' })}
                    className="relative my-auto items-center rounded-full min-h-12 justify-center p-1.5 text-center gap-1.5 web:hover:bg-muted/50"
                >
                    {isActive ? (
                        <span
                            aria-hidden
                            data-glass-highlight=""
                            className="pointer-events-none absolute inset-0 rounded-full bg-accent/60 [[data-glass-moving]_&]:opacity-0"
                        />
                    ) : null}
                    <View className="relative z-20 items-center justify-center">
                        <TabItemIcon isAvatar={isAvatar} currentUser={currentUser} rootUrl={rootUrl} icon={icon} animated={useAnimatedIcon} isActive={isActive} className={iconClassName} />
                    </View>
                    {isTabBarLabelsEnabled() && title ? (
                        <Text className={`relative z-20 web:group-hover:text-accent-foreground text-[11px] tracking-tight leading-none font-medium whitespace-nowrap ${isActive ? 'text-accent-foreground' : 'text-secondary-foreground web:group-hover:text-foreground'}`}>{title}</Text>
                    ) : null}
                    {badgeText !== null && <View className={`absolute z-30 bg-destructive border-2 border-card rounded-full px-1.5 min-w-6 items-center justify-center  -top-1 left-1/2 -translate-x-1/2 ml-4`}><Text className="text-white text-xs font-medium tracking-tight leading-5 ">{badgeText}</Text></View>}
                </View>
                
            </Link>
    );
}

/** The viewer's avatar, sized like a tab icon. */
function TabAvatar({ currentUser, url }) {
    return (
        <View className="w-6 h-6">
            <Profile
                {...currentUser}
                url_avatar={currentUser?.avatar}
                color={currentUser?.color}
                url={url}
                showLinks={false}
                displayType="unit_wo_info"
                displaySize="xs"
            />
        </View>
    );
}

/**
 * Last tab when the menu collapses into More. Like the native tab bars: a
 * `{profile}` item first in More makes the tab the viewer's avatar and heads
 * the menu (avatar, name, "View profile"); if the profile is its only link,
 * the avatar is a plain profile tab.
 */
function MoreBottomItem({ visibleTabs, overflowTabs, pathname, currentUser }) {
    const { t } = useTranslation();
    const [menuOpen, setMenuOpen] = useState(false);
    const allItems = useMemo(
        () => buildTabBarMoreMenuItems({
            visible: visibleTabs,
            overflow: overflowTabs,
            currentUser,
            t,
            pathname,
            mode: 'web',
        }),
        [visibleTabs, overflowTabs, currentUser, t, pathname]
    );
    const { header: profileItem, items: profileMenuItems, profileOnly } = splitProfileMoreMenu({
        items: allItems,
        overflow: overflowTabs,
    });
    const items = profileItem ? profileMenuItems : allItems;
    const isOverflowActive = overflowTabs.some((tab) =>
        isTabBarUrlActive(pathname, resolveTabUrl(tab, currentUser))
    );
    // The profile heading More is drawn as the avatar only when the profile tab carries it (`native.tab_avatar`).
    const avatarUser = profileItem && isAvatarOnProfile() ? currentUser : null;

    if (profileItem && profileOnly) {
        return (
            <Link href={profileItem.link} className="group flex-1 min-w-0" alt={profileItem.title}>
                <MoreBottomTrigger isOverflowActive={isOverflowActive} avatarUser={avatarUser} icon={profileItem.icon} title={profileItem.title} />
            </Link>
        );
    }

    return (
        <View className="flex-1 min-w-0">
            <DropdownMenu
                mode="popup"
                showOnTop
                openOnFocus={false}
                open={menuOpen}
                onOpenChange={setMenuOpen}
                items={items}
                triggerClassName="group flex-1 w-full h-full min-w-0"
                header={profileItem ? (
                    <MoreMenuHeader
                        profileItem={profileItem}
                        currentUser={currentUser}
                        onProfilePress={() => setMenuOpen(false)}
                    />
                ) : null}
            >
                <MoreBottomTrigger
                    isOverflowActive={isOverflowActive}
                    avatarUser={avatarUser}
                    icon={profileItem?.icon}
                    title={profileItem ? profileItem.title : t('More')}
                />
            </DropdownMenu>
        </View>
    );
}

/** Top of the More menu: the profile row (opens the profile). */
function MoreMenuHeader({ profileItem, currentUser, onProfilePress }) {
    const { t } = useTranslation();
    return (
        <Row className="items-center gap-2 pb-1.5 mb-1.5 border-b border-border">
            <Link
                href={profileItem.link}
                onClick={onProfilePress}
                className="flex-1 min-w-0"
                alt={profileItem.title}
            >
                <Row
                    className={cn(
                        'items-center gap-3 rounded-lg p-2 web:hover:bg-muted/50 web:cursor-pointer',
                        profileItem.selected && 'bg-accent'
                    )}
                >
                    <View className="w-11 h-11">
                        <Profile
                            {...currentUser}
                            url_avatar={currentUser?.avatar}
                            color={currentUser?.color}
                            url={profileItem.link}
                            showLinks={false}
                            displayType="unit_wo_info"
                            displaySize="base"
                        />
                    </View>
                    <View className="flex-1 min-w-0">
                        <Text
                            numberOfLines={1}
                            className={cn(
                                'text-sm font-semibold',
                                profileItem.selected ? 'text-accent-foreground' : 'text-foreground'
                            )}
                        >
                            {currentUser?.display_name || profileItem.title}
                        </Text>
                        <Text numberOfLines={1} className="text-xs text-muted-foreground">
                            {t('View profile')}
                        </Text>
                    </View>
                </Row>
            </Link>
        </Row>
    );
}

function MoreBottomTrigger({ isOverflowActive, avatarUser, icon, title }) {
    const { t } = useTranslation();
    const isOpen = useContext(DropdownMenuOpenContext) ?? false;
    const isActive = isOverflowActive || isOpen;

    return (
        <View
            role="tab"
            aria-selected={isActive}
            className="relative w-full my-auto items-center rounded-full min-h-12 justify-center p-1.5 text-center gap-1.5 web:hover:bg-muted/50"
        >
            {isActive ? (
                <span
                    aria-hidden
                    data-glass-highlight=""
                    className="pointer-events-none absolute inset-0 rounded-full bg-accent/60 [[data-glass-moving]_&]:opacity-0"
                />
            ) : null}
            <View className="relative z-20 items-center justify-center">
                {avatarUser ? (
                    <TabAvatar currentUser={avatarUser} url={avatarUser.url} />
                ) : (
                    <Icon
                        icon={icon || 'ChevronsUpDown'}
                        size={24}
                        className={isActive
                            ? 'text-accent-foreground'
                            : 'text-secondary-foreground web:group-hover:text-foreground'}
                    />
                )}
            </View>
            {isTabBarLabelsEnabled() ? (
                <Text
                    className={`relative z-20 web:group-hover:text-accent-foreground text-[11px] tracking-tight leading-none font-medium whitespace-nowrap ${isActive ? 'text-accent-foreground' : 'text-secondary-foreground web:group-hover:text-foreground'}`}
                >
                    {title || t('More')}
                </Text>
            ) : null}
        </View>
    );
}
