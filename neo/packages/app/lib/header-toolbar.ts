/**
 * A visitor's header toolbar, as UNA's Designer chooses it (Designer > Settings > Page, header and footer > Toolbar): the
 * members' Toolbar (`sys_toolbar_member`, its items for visitors) or Visitor toolbar (`sys_toolbar_visitor`), a menu of its
 * own. UNA sends the choice with every page as `header.toolbar` (`BxDolTemplate::getHeaderToolbar`); members always have
 * Toolbar.
 *
 * The toolbar's items are drawn in the menu's order (Studio > Navigation > the toolbar's menu): Search as the header's
 * search, any other item as a link, an item without an icon as a labelled button and a primary item as the main one, at the
 * menu's button size and shape, as UNA's site draws them (Artificer `BxTemplMenuToolbar`, `template/css/tailwind.css`).
 * No app imports, so `node --test packages/app/lib/header-toolbar.test.ts` runs it from the NEO root.
 */

/** An item of the header's toolbar (`header_toolbar.hor`, settings/header-toolbar.js). */
export type ToolbarConfigItem = {
    component: string;
    /** The item of UNA's toolbar a visitor's link follows (`login`, `create-account`). */
    una?: string;
    className?: string;
    href?: string;
    title?: string;
    props?: Record<string, any>;
    [key: string]: any;
};

/** UNA's toolbar menu as its API sends it: the items, and the button size and shape. */
export type ToolbarMenu = {
    items?: unknown;
    button_style?: unknown;
    button_size?: unknown;
    button_shape?: unknown;
};

type ToolbarMenuItem = { name?: unknown; title?: unknown; link?: unknown; icon?: unknown; image?: unknown; primary?: unknown };

/**
 * The toolbar a visitor's header shows: the one UNA sends for the page (`header.toolbar`) when the app knows it, else the
 * previous page's, else the members' Toolbar (an older UNA sends none).
 * @param previous the toolbar the previous page had
 */
export function resolveHeaderToolbar(fromUna: unknown, toolbars: { member: string; visitor?: string | null }, previous?: string | null): string {
    const una = fromUna && typeof fromUna === 'object' ? (fromUna as { toolbar?: unknown }).toolbar : undefined;
    const known = (value: unknown): value is string =>
        typeof value === 'string' && value !== '' && (value === toolbars.member || (!!toolbars.visitor && value === toolbars.visitor));
    return [una, previous].find(known) ?? toolbars.member;
}

/** Whether a configured toolbar item is one of UNA's for a visitor: Search, or a link that follows an item (`una`). */
export function isUnaToolbarItem(item: ToolbarConfigItem | null | undefined): boolean {
    return !!item && (item.component === 'search' || !!item.una);
}

const SIZES = new Set(['mini', 'small', 'regular', 'large']);

/** The NeoButton look of the menu's buttons: its control size, and the border shape of a labelled and of an icon button. */
export function toolbarMenuLook(menu: ToolbarMenu | null | undefined): { controlSize?: string; labelled?: string; icon?: string } {
    const size = typeof menu?.button_size === 'string' && SIZES.has(menu.button_size) ? menu.button_size : undefined;
    const shape = menu?.button_shape;
    const look: { controlSize?: string; labelled?: string; icon?: string } = {};
    if (size) look.controlSize = size;
    if (shape === 'capsule') {
        look.labelled = 'capsule';
        look.icon = 'circle';
    } else if (shape === 'rounded') {
        look.labelled = 'roundedRectangle';
        look.icon = 'roundedRectangle';
    }
    return look;
}

/** A link of UNA's: a page of the site (`login`) as the app's path, a full address as it is. */
function itemHref(link: unknown): string | undefined {
    if (typeof link !== 'string' || link === '' || link.startsWith('javascript:')) return undefined;
    return /^[a-z][a-z0-9+.-]*:/i.test(link) || link.startsWith('/') ? link : '/' + link;
}

/** The members' Toolbar draws a guest's Log in and Sign up as labelled buttons, Sign up the main one, whatever their icons. */
const MEMBER_TOOLBAR_BUTTONS: Record<string, { primary: boolean }> = { login: { primary: false }, 'create-account': { primary: true } };

/**
 * A visitor's toolbar items: the configured ones, with those that are UNA's (Search, the links that follow an item)
 * replaced by the menu's items in the menu's order, where the first of them was. A configured item keeps its classes,
 * props and other settings (`web`, `native`, `target`); the menu's title, link, icon, primary flag, button size and
 * shape win; the size as `desktopSize`, which the buttons take from `lg` on the web only: below it, and in the apps,
 * the header's buttons keep the touch size (regular, 44px). An item the configuration doesn't have becomes a link. Without the menu (still loading, an older UNA) the
 * configuration is returned as it is.
 * In Visitor toolbar an item without an icon is a labelled button and a primary item the main one. The members'
 * Toolbar (`visitorToolbar: false`) keeps its own look, as Artificer's site draws it: Log in and Sign up labelled, Sign
 * up the main one, every other item an icon.
 */
export function composeVisitorToolbar(config: ToolbarConfigItem[], menu: ToolbarMenu | null | undefined, {
    visitorToolbar = true, webStyles,
}: {
    visitorToolbar?: boolean;
    webStyles?: { style: string; primaryStyle: string };
} = {}): ToolbarConfigItem[] {
    if (!menu || !Array.isArray(menu.items)) return config;
    const first = config.findIndex(isUnaToolbarItem);
    if (first < 0) return config;

    const configured = new Map<string, ToolbarConfigItem>();
    for (const item of config) {
        if (isUnaToolbarItem(item)) configured.set(item.component === 'search' ? 'search' : String(item.una), item);
    }
    const look = toolbarMenuLook(menu);

    const fromMenu: ToolbarConfigItem[] = [];
    for (const raw of menu.items as ToolbarMenuItem[]) {
        const name = typeof raw?.name === 'string' ? raw.name : '';
        if (!name) continue;
        const base = configured.get(name);

        if (name === 'search') {
            const trigger = look.icon || webStyles?.style ? {
                ...(webStyles?.style ? { style: webStyles.style } : null),
                ...base?.trigger,
                ...(look.icon ? { borderShape: look.icon } : null),
            } : null;
            fromMenu.push({ ...(base ?? { component: 'search', className: '' }), ...(trigger ? { trigger } : null), ...desktopSize(look) });
            continue;
        }

        const title = typeof raw.title === 'string' ? raw.title : '';
        const icon = typeof raw.icon === 'string' ? raw.icon : '';
        // An icon uploaded in Studio comes as its picture's URL (`image`), with no icon name: an icon all the same, as the site draws it.
        const imageSrc = typeof raw.image === 'string' && /^(https?:|data:)/i.test(raw.image) ? raw.image : '';
        const memberButton = visitorToolbar ? undefined : MEMBER_TOOLBAR_BUTTONS[name];
        const labelled = visitorToolbar ? !icon && !imageSrc : !!memberButton;
        const primary = visitorToolbar ? Number(raw.primary) === 1 : !!memberButton?.primary;
        const { title: _title, image: _image, imageSrc: _imageSrc, primary: _primary, ...baseProps } = base?.props ?? {};
        const shape = labelled ? look.labelled : look.icon;
        const style = primary ? webStyles?.primaryStyle : webStyles?.style;
        fromMenu.push({
            ...base,
            component: 'link',
            una: name,
            className: base?.className ?? (labelled ? 'items-center hidden sm:block' : ''),
            href: itemHref(raw.link) ?? base?.href,
            title,
            props: {
                ...(style ? { style } : null),
                ...baseProps,
                neoButton: true,
                ...(labelled ? { title } : { ...(imageSrc ? { imageSrc } : { image: icon }), accessibilityLabel: title || name }),
                ...(primary ? { primary: true } : null),
                ...(shape ? { borderShape: shape } : null),
            },
            ...desktopSize(look),
        });
    }

    // The small-screen Menu button belongs to the client. Give it the toolbar
    // surface too, with the same precedence for a project's own button style.
    const items = [...config.slice(0, first), ...fromMenu, ...config.slice(first).filter((item) => !isUnaToolbarItem(item))];
    return webStyles ? items.map((item) => item.component === 'menu_navigation'
        ? { ...item, props: { style: webStyles.style, ...item.props } }
        : item) : items;
}

/**
 * While the toolbar's menu loads (a visitor's toolbar that did not come with the page): the configured items, those that
 * are UNA's at the button size and shape the page says the menu has (`header.toolbar_look`), so their placeholders are
 * as big as the buttons that replace them. Without a look the configuration is returned as it is.
 */
export function withToolbarLook(config: ToolbarConfigItem[], menuLook: ToolbarMenu | null | undefined): ToolbarConfigItem[] {
    const look = toolbarMenuLook(menuLook);
    if (!look.controlSize && !look.icon) return config;
    return config.map((item) => {
        if (!isUnaToolbarItem(item)) return item;
        if (item.component === 'search') {
            return { ...item, ...(look.icon ? { trigger: { ...item.trigger, borderShape: look.icon } } : null), ...desktopSize(look) };
        }
        const shape = item.props?.title ? look.labelled : look.icon;
        return { ...item, ...(shape ? { props: { ...item.props, borderShape: shape } } : null), ...desktopSize(look) };
    });
}

/**
 * The control size of a toolbar item's button on this side of `lg`: the menu's size on the web's desktop, else the item's
 * own (Search's trigger, a link's or a menu's props), else none (the header's touch size, regular 44px), as UNA's site
 * draws its toolbars (`template/css/tailwind.css`).
 */
export function toolbarItemSize(item: ToolbarConfigItem, desktop: boolean): string | undefined {
    const own = item.component === 'search' ? item.trigger?.controlSize : item.props?.controlSize;
    const size = desktop && item.desktopSize ? item.desktopSize : own;
    return typeof size === 'string' && SIZES.has(size) ? size : undefined;
}

/** Search's trigger on this side of `lg`: its shape, and the menu's size on the web's desktop. */
export function toolbarSearchTrigger(item: ToolbarConfigItem, desktop: boolean): Record<string, unknown> | undefined {
    const size = toolbarItemSize(item, desktop);
    if (!size) return item.trigger;
    return { ...item.trigger, controlSize: size };
}

/** The menu's button size, which the header's buttons take only on the web's desktop (`toolbarItemSize`). */
function desktopSize(look: { controlSize?: string }): { desktopSize?: string } {
    return look.controlSize ? { desktopSize: look.controlSize } : {};
}

/** Whether the bottom tab bar is rendered for this viewer and platform. */
export function hasMobileTabBar(input: {
    isWeb: boolean;
    signedIn: boolean;
    webGuestTabBar: boolean;
    nativeGuestTabBar: boolean;
}): boolean {
    if (input.signedIn) return true;
    return input.isWeb ? input.webGuestTabBar : input.nativeGuestTabBar;
}

/**
 * Slot visibility for a guest toolbar item (`search`, `login`, `create-account`):
 * - While loading: placeholder on web, hidden on native.
 * - Once fetched without a menu items array (older UNA or transient failure): shown (mirrors member `inUnaToolbar` fallback).
 * - With a menu items array: shown iff the menu includes `name`.
 */
export function resolveGuestToolbarSlot(input: {
    loading: boolean;
    isWeb: boolean;
    menuItems: unknown;
    name: string;
}): 'shown' | 'loading' | 'hidden' {
    if (input.loading) return input.isWeb ? 'loading' : 'hidden';
    if (!Array.isArray(input.menuItems)) return 'shown';
    return (input.menuItems as Array<{ name?: unknown }>).some((item) => item?.name === input.name) ? 'shown' : 'hidden';
}

/**
 * Whether the mobile guest menu (`MenuHeaderNavigation`) should include a Search entry:
 * when Search is enabled for guests on the site (present in the unfiltered toolbar menu or toolbar unavailable),
 * there is no Explore tab, and the header itself does not show Search (e.g. `hidden_on: ['phone']` in Studio).
 */
export function shouldShowMenuSearch(input: {
    signedIn: boolean;
    searchEnabled: boolean;
    hasExploreTab: boolean;
    headerShowsSearch: boolean;
    rawToolbarItems: unknown;
    guestToolbarLoading: boolean;
}): boolean {
    if (input.signedIn || !input.searchEnabled || input.hasExploreTab || input.headerShowsSearch || input.guestToolbarLoading) {
        return false;
    }
    if (!Array.isArray(input.rawToolbarItems)) return true;
    return (input.rawToolbarItems as Array<{ name?: unknown }>).some((item) => item?.name === 'search');
}
