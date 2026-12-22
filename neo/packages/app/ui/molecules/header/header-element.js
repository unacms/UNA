import { View, Row } from 'app/design/view'
import { useCurrentUser } from 'app/context/user'
import { appSetting } from 'app/lib/util'
import Search from 'app/ui/molecules/sections/search'
import NotificationButton from 'app/ui/molecules/misc/notif'
import MenuAdd, { useMenuAddItems } from 'app/components/nav/menu-add'
import MenuAccount from 'app/components/nav/menu-account'
import MenuLauncher, { useMenuLauncherItems } from 'app/components/nav/menu-launcher'
import MenuHeaderNavigation from 'app/components/nav/menu-header-navigation'
import { OperatorAgentHeaderButton } from 'app/ui/molecules/system/operator-agent'
import { Platform } from 'react-native'
import { guestWebToolbarStyles } from 'app/lib/menu-button-params'
import { useMenuData } from 'app/context/menu-data'
import { hasAppDrawer } from 'app/context/app-sidebar'
import ToolbarLink, { tierButtonProps } from './toolbar-link'
import { useSectionActions, SectionAddButton, ExploreSearchButton } from './section-actions'
import { useScreenTier } from 'app/context/measure'
import { useTabList } from 'app/lib/navigation/tab-bar-menu'
import { headerToolbarObjects, previousHeaderToolbar, useHeaderMenu } from 'app/context/header-menu'
import { composeVisitorToolbar, hasMobileTabBar, resolveGuestToolbarSlot, resolveHeaderToolbar, shouldShowMenuSearch, toolbarItemSize, toolbarSearchTrigger, withToolbarLook } from 'app/lib/header-toolbar'
import { menuViewerKey } from 'app/lib/menu-remember'
import { isEmailConfirmationLocked, isToolbarItemAllowedWhileConfirmLocked } from 'app/lib/confirm-email'

// A toolbar slot: its button, a placeholder while its data loads, or no slot at all.
const SLOT = { shown: 'shown', loading: 'loading', hidden: 'hidden' }

// A placeholder is as tall as its button and round, as the toolbar's buttons: the button's size (NeoButton's control
// sizes, settings/theme/buttons.js), the header's control height (44px) when it has none, and on the web from `lg` the
// toolbar menu's size, picked with classes so it is right before the page hydrates.
const PLACEHOLDER_ROUND = {
    mini: 'h-7 w-7 rounded-full bg-muted animate-pulse',
    small: 'h-9 w-9 rounded-full bg-muted animate-pulse',
    regular: 'h-11 w-11 rounded-full bg-muted animate-pulse',
    large: 'h-13 w-13 rounded-full bg-muted animate-pulse',
}
const PLACEHOLDER_DESKTOP = {
    mini: 'lg:h-7 lg:w-7',
    small: 'lg:h-9 lg:w-9',
    regular: 'lg:h-11 lg:w-11',
    large: 'lg:h-13 lg:w-13',
}
// Around a labelled button (Log In, Sign Up), which gives it its size.
const PLACEHOLDER_LABELLED = 'rounded-full bg-muted animate-pulse'

/**
 * Holds a toolbar slot while its data loads. A labelled button is as wide as its label, in any language: pass the
 * button as `children` and it is drawn hidden inside the placeholder (not shown, not focusable, not read out), so
 * the slot has its final width from the start.
 */
function ToolbarPlaceholder({ size = undefined, desktopSize = undefined, children = null }) {
    if (!children) {
        const round = PLACEHOLDER_ROUND[size] ?? PLACEHOLDER_ROUND.regular
        return <View aria-hidden data-neo-toolbar-placeholder className={desktopSize ? `${round} ${PLACEHOLDER_DESKTOP[desktopSize] ?? ''}` : round} />
    }
    return (
        <View aria-hidden data-neo-toolbar-placeholder className={PLACEHOLDER_LABELLED}>
            <View className="invisible">{children}</View>
        </View>
    )
}

/** On the web, the toolbar menu's button size an item takes from `lg` (`desktopSize`); in the apps none. */
function sizedOnDesktop(item) {
    if (Platform.OS != 'web') return undefined
    const desktop = toolbarItemSize(item, true)
    return desktop !== toolbarItemSize(item, false) ? desktop : undefined
}

/**
 * Search in the toolbar: its shape on every tier, and on the web the menu's size from `lg`. With a size of its own there it
 * is drawn once per side of `lg`, picked with classes as ToolbarNeoLink does, so the server's HTML has both sizes and
 * nothing moves when the page hydrates; the copy that doesn't show is `display: none` (not focusable, not read out).
 */
function ToolbarSearch({ item }) {
    const render = (desktop) => {
        const trigger = toolbarSearchTrigger(item, desktop)
        return trigger ? <Search params={{ trigger }} /> : <Search />
    }
    if (!sizedOnDesktop(item)) return render(false)
    return (
        <>
            <View className="lg:hidden">{render(false)}</View>
            <View className="hidden lg:flex">{render(true)}</View>
        </>
    )
}

/** Whether a toolbar item is for this platform (`web` / `native` on the item; both unless it says otherwise). */
function isForPlatform(item, isWeb) {
    return (isWeb ? item.web : item.native) ?? true
}

export default function HeaderElement({ url, uri, pageData = null }) {
    const { currentUser } = useCurrentUser();
    // Phones: the header's end is the page's section actions, Search with the section's or context's scope and the
    // section's Add ("Add post"); elsewhere global search, which is Explore's field, and the site's Add menu.
    const isPhone = useScreenTier() === 'phone'
    const sectionActions = useSectionActions(pageData)
    const { tabList } = useTabList(currentUser)
    const hasTabBar = hasMobileTabBar({
        isWeb: Platform.OS == 'web',
        signedIn: !!currentUser,
        webGuestTabBar: !!appSetting('layout', 'show_tabbar_on_mobile_non_logged'),
        nativeGuestTabBar: !!appSetting('native', 'show_tabs_non_logged'),
    })
    const hasExploreTab = hasTabBar
        && tabList.some((tab) => /(^|\/)explore(\?|$)/.test(String(tab?.url ?? '')))
    const bSearch = appSetting('layout', 'search') == true;
    const bNotifs = appSetting('notifications', 'url') ? true : false;
    const isWeb = Platform.OS == 'web'
    const toolbarConfig = appSetting('header_toolbar', 'hor')
    const configuredItems = (currentUser
        ? toolbarConfig?.loggedIn
        : toolbarConfig?.loggedOut) || []
    const has = (component) => configuredItems.some(item => item.component === component)

    // Notifications, Messages and Search show while UNA's member toolbar has them for this viewer (`toolbar`, the
    // names of its items), so a site without the module has no button. Without the list (an older UNA) they show.
    // Guests have no `toolbar`: their tools (Search) come from that menu itself, each shown once UNA says it is
    // "Active (for App)" (Studio > Navigation), so switching it off there hides it in the apps too.
    const unaToolbar = currentUser?.toolbar
    const inUnaToolbar = (name) => !Array.isArray(unaToolbar) || unaToolbar.includes(name)
    // A web guest is `null` on the server and through hydration (seeded only in a layout effect), and
    // `false` afterwards; the guest toolbar is server-seeded, so fetch it for both so Search is in the
    // server HTML and doesn't pop in on hydration. A member is an object here and never reaches this.
    // Log In and Sign Up (`una: <item name>`) follow it the same way: the site's guest header is that menu.
    const followsGuestToolbar = has('search') || configuredItems.some((item) => !!item.una)
    // Which toolbar: the one UNA's Designer chose for visitors (the members' Toolbar or Visitor toolbar), sent with the page.
    const { toolbar: providedToolbar, toolbarLook } = useHeaderMenu()
    const headerToolbar = providedToolbar
        ?? resolveHeaderToolbar(undefined, headerToolbarObjects(), previousHeaderToolbar(menuViewerKey(currentUser)))
    const { menuData: guestToolbar, rawItems: rawGuestToolbarItems, isFetched: guestToolbarFetched } = useMenuData(
        !currentUser && followsGuestToolbar ? headerToolbar : null
    )
    // A visitor's tools are the toolbar's items in its order, at its button size and shape (lib/header-toolbar.ts); a
    // member's are the configured ones.
    // While the toolbar loads its items are the configured ones at the size and shape the page says it has, so their
    // placeholders are as big as its buttons.
    let itemsToRender = configuredItems
    if (!currentUser) {
        itemsToRender = guestToolbar
            ? composeVisitorToolbar(configuredItems, guestToolbar, {
                visitorToolbar: headerToolbar !== headerToolbarObjects().member,
                webStyles: isWeb ? guestWebToolbarStyles(guestToolbar.button_style) : undefined,
            })
            : withToolbarLook(configuredItems, toolbarLook)
    }
    // The page brings a visitor's toolbar along; it loads here only after a change of viewer without a page load.
    const guestToolbarLoading = !currentUser && followsGuestToolbar && !guestToolbar && !guestToolbarFetched
    const guestSlot = (name) => resolveGuestToolbarSlot({
        loading: guestToolbarLoading,
        isWeb,
        menuItems: guestToolbar?.items,
        name,
    })
    const lockUnconfirmed = isEmailConfirmationLocked(currentUser, appSetting('layout', 'lock_unconfirmed'))
    const addMenu = useMenuAddItems(has('add') && !lockUnconfirmed)
    const launcherMenu = useMenuLauncherItems(has('launcher') && !lockUnconfirmed)
    const menuSlot = (menu) => {
        if (menu.loading) return isWeb ? SLOT.loading : SLOT.shown
        return menu.empty ? SLOT.hidden : SLOT.shown
    }
    const shownIf = (condition) => (condition ? SLOT.shown : SLOT.hidden)

    // A tool with nothing to show gets no slot: an empty one would still take the row's gap. On the web one whose
    // data is still loading keeps its slot with a placeholder the size of its button, so the toolbar is as wide from
    // its first paint as it will be (the main menu beside it fits its tabs in the room the toolbar leaves) and gives
    // the slot up only when the data says it is empty. Native is as it was: a menu's button shows while its menu
    // loads, a visitor's tools once their toolbar has.
    const slotOf = (item) => {
        if (lockUnconfirmed && !isToolbarItemAllowedWhileConfirmLocked(item.component)) {
            return SLOT.hidden
        }
        switch (item.component) {
            case "search":
                if (!bSearch) return SLOT.hidden
                // Phones: global search is the Explore tab where the tab bar has it; the header keeps Search for a
                // section's or context's scope, and where no Explore tab shows (a guest without the tab bar)
                if (isPhone && !sectionActions.search && hasExploreTab) return SLOT.hidden
                return currentUser ? shownIf(inUnaToolbar('search')) : guestSlot('search')
            case "launcher":
                return menuSlot(launcherMenu)
            case "add":
                if (isPhone && sectionActions.add) return SLOT.shown
                return menuSlot(addMenu)
            case "notifications":
                return shownIf(bNotifs && inUnaToolbar('notifications-preview'))
            case "link":
                if (item.una && !currentUser) return guestSlot(item.una)
                return shownIf(item.href !== '{messenger}' || inUnaToolbar('notifications-messenger'))
            case "account":
                return SLOT.shown
            case "menu_navigation":
                // Native: the drawer has the menu's place (Log In, Sign Up and the links), opened from the header's Menu button.
                return shownIf(isWeb || !hasAppDrawer(currentUser))
            default:
                return SLOT.hidden
        }
    }
    const shownItems = itemsToRender
        .map((item, index) => ({ item, index, slot: isForPlatform(item, isWeb) ? slotOf(item) : SLOT.hidden }))
        .filter(({ slot }) => slot !== SLOT.hidden)
    const headerShowsSearch = shownItems.some(({ item, slot }) => item.component === 'search' && slot !== SLOT.hidden)
    const showMenuSearch = shouldShowMenuSearch({
        signedIn: !!currentUser,
        searchEnabled: bSearch,
        hasExploreTab,
        headerShowsSearch,
        rawToolbarItems: rawGuestToolbarItems,
        guestToolbarLoading,
    })

    /** A slot's button (or menu). Style and size per side of `lg` come from `tierButtonProps`. */
    const renderTool = (item) => {
        switch (item.component) {
            case "search":
                // A visitor's toolbar gives Search its button shape (`trigger`) on every tier, and its size on the web's desktop.
                if (isPhone && sectionActions.search)
                    return <Search scope={sectionActions.search} params={{ trigger: { ...tierButtonProps(item), ...item.trigger } }} />
                if (isPhone && appSetting('layout', 'search_explore') !== false)
                    return <ExploreSearchButton buttonProps={item.trigger ? { ...tierButtonProps(item), ...item.trigger } : tierButtonProps(item)} />
                return <ToolbarSearch item={item} />
            case "launcher":
                return <MenuLauncher buttonProps={tierButtonProps(item)} />
            case "add":
                if (isPhone && sectionActions.add)
                    return <SectionAddButton add={sectionActions.add} buttonProps={tierButtonProps(item)} />
                return <MenuAdd buttonProps={tierButtonProps(item)} />
            case "notifications":
                return <NotificationButton uri={uri} buttonProps={tierButtonProps(item)} />
            case "account":
                return (
                    <Row className="items-center gap-2">
                        <OperatorAgentHeaderButton />
                        <MenuAccount buttonProps={tierButtonProps(item)} />
                    </Row>
                )
            case "menu_navigation":
                return <MenuHeaderNavigation {...(tierButtonProps(item) || {})} url={url} uri={uri} showSearch={showMenuSearch} />
            case "link":
                // Messages, Log In, Sign Up or a project's own link (./toolbar-link.tsx).
                return <ToolbarLink item={item} uri={uri} />
            default:
                return null
        }
    }
    // While its data loads a slot holds a placeholder: round, or around the hidden labelled button it will show.
    const renderSlot = (item, slot) => {
        if (slot !== SLOT.loading) return renderTool(item)
        return <ToolbarPlaceholder size={toolbarItemSize(item, false)} desktopSize={sizedOnDesktop(item)}>{item.props?.title ? renderTool(item) : null}</ToolbarPlaceholder>
    }

    // The buttons are 8px apart, as in UNA's site toolbar (Artificer menu_toolbar.html, `gap-2`); a slot's placeholder
    // is a child of the same row.
    return (
        <Row className="justify-end gap-2 items-center">
            {shownItems.map(({ item, index, slot }) => (
                <View key={index} className={item.className}>
                    {renderSlot(item, slot)}
                </View>
            ))}
        </Row>
    )
}