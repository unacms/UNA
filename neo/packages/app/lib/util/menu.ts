import { Platform } from 'react-native';
import { fetcher } from 'app/lib/fetcher';
import { UNA_URL } from 'app/config';
import { appSetting } from './settings';
import { strToObj } from './object';
import { getURI } from './url';
import { isHiddenOn } from 'app/lib/hidden-on';
import { resolveSectionNavSmall } from 'app/lib/section-list';
import { flattenMenuSections } from 'app/lib/menu-sections';

/** UNA / settings menu item: `name`, `title`, `link`, `icon`, `type`, nested `items` / `subitems`, visibility flags… */
export type MenuItem = { [key: string]: any };

/** Menu items as an array or a name-keyed object. */
type MenuItemList = MenuItem[] | Record<string, MenuItem> | null | undefined;

export type DropdownSection = { header: MenuItem | null; items: MenuItem[] };

const getNameFromSetting = (setting: unknown): string | null => {
    if (typeof setting === 'string') {
        return setting;
    } else if (setting && typeof setting === 'object' && (setting as MenuItem).name) {
        return (setting as MenuItem).name;
    }
    return null;
};

export async function getDataForMenu(menu: { object?: unknown; params?: unknown } | null | undefined, callback?: (data: any) => any): Promise<any> {
    const data = await fetcher(
        '/api.php?r=system/get_menu/TemplServices&params[]={"object":"' + menu?.object + '","params":' + JSON.stringify(menu?.params) + '}'
    )
    callback?.(data.data)
    return data.data
}

export async function runMenuItemCallback(oItem: MenuItem | null | undefined): Promise<boolean> {
    const requestUrl = oItem?.data?.request_url
    if (!requestUrl) return false

    await fetcher('/api.php?r=' + requestUrl)
    return true
}

/** App settings use `description`; UNA Studio stores the same copy as `info`. */
export function resolveMenuItemDescription(item: MenuItem | null | undefined): string {
    const candidates = [item?.description, item?.info];
    for (const value of candidates) {
        if (typeof value === 'string') {
            const trimmed = value.trim();
            if (trimmed) return trimmed;
        }
    }
    return '';
}

/**
 * UNA nests children on the parent as `subitems` once Studio sets parent_id
 * (`getMenuItemsHierarchy` / `_getMenuItemAPI`). Custom settings menus nest
 * the same way as `items` (navbar More, launcher, etc.). The API field may be
 * an array or a name-keyed object — accept both.
 */
function asMenuItemList(items: MenuItemList): MenuItem[] {
    if (!items) return [];
    if (Array.isArray(items)) return items;
    if (typeof items === 'object') return Object.values(items);
    return [];
}

export function getMenuItemChildren(item: MenuItem | null | undefined): MenuItem[] {
    const fromSub = asMenuItemList(item?.subitems).filter(Boolean);
    if (fromSub.length) return fromSub;
    return asMenuItemList(item?.items).filter(Boolean);
}

function getMenuItemChildrenKey(item: MenuItem | null | undefined): 'subitems' | 'items' | null {
    if (asMenuItemList(item?.subitems).length) return 'subitems';
    if (asMenuItemList(item?.items).length) return 'items';
    return null;
}

export function isMenuItemNavigable(item: MenuItem | null | undefined): boolean {
    const link = typeof item?.link === 'string' ? item.link.trim() : '';
    if (!link) return false;
    if (link.startsWith('javascript:')) return false;
    return true;
}

/**
 * Drop the items UNA hides on this screen tier (an item's "Hidden on" in
 * Studio, sent as `hidden_on`: `phone`, `tablet`, `desktop`, `mobile-app`), submenus too.
 * The iOS and Android apps (`isApp`) also drop the items hidden on the mobile app.
 */
export function filterHiddenOn(items: MenuItemList, tier: string, isApp: boolean = Platform.OS !== 'web'): MenuItem[] {
    return asMenuItemList(items)
        .filter((item) => item && !isHiddenOn(item.hidden_on, tier, isApp))
        .map((item) => {
            const key = getMenuItemChildrenKey(item);
            return key ? { ...item, [key]: filterHiddenOn(item[key], tier, isApp) } : item;
        });
}

/** Prefix relative UNA menu links so dropdown rows navigate in-app. */
export function normalizeMenuItemHref(link: unknown): string {
    if (typeof link !== 'string') return '';
    const trimmed = link.trim();
    if (!trimmed || trimmed.startsWith('javascript:')) return '';
    if (trimmed[0] === '/' || trimmed.includes('://')) return trimmed;
    return '/' + trimmed;
}

/**
 * Flatten a menu tree for DropdownMenu: parent items with children become
 * `group_header` rows (section columns), and nested `subitems` / `items`
 * follow as regular rows. Empty parents are omitted. Already-flat lists
 * with `group_header` rows pass through unchanged.
 */
export function flattenMenuItemsForDropdown(items: MenuItemList): MenuItem[] {
    const out: MenuItem[] = [];

    const visit = (list: MenuItemList) => {
        asMenuItemList(list).forEach((item) => {
            if (!item || item.name === 'more-auto') return;

            if (item.type === 'group_header' || item.type === 'separator') {
                out.push(item);
                return;
            }

            const children = getMenuItemChildren(item);
            if (children.length) {
                const start = out.length;
                visit(children);
                if (out.length === start) return;

                const title = item.title || item.name;
                if (title) {
                    out.splice(start, 0, {
                        type: 'group_header',
                        id: `header-${item.id ?? item.name ?? start}`,
                        name: item.name,
                        title,
                        first: start === 0,
                    });
                }
                return;
            }

            if (!isMenuItemNavigable(item)) return;
            out.push(item);
        });
    };

    visit(items);
    return out;
}

/** Whether DropdownMenu would have a row to act on: a group whose children are all hidden leaves none. */
export function hasDropdownActions(items: MenuItemList): boolean {
    return flattenMenuItemsForDropdown(items).some((item) => item.type !== 'group_header' && item.type !== 'separator');
}

/** Turn a flat dropdown list (`group_header` + items) into column sections. */
export function groupDropdownItems(items: MenuItemList): DropdownSection[] {
    const sections: DropdownSection[] = [];
    let current: DropdownSection | null = null;

    const startSection = (header: MenuItem | null = null): DropdownSection => {
        const section: DropdownSection = { header, items: [] };
        current = section;
        sections.push(section);
        return section;
    };

    asMenuItemList(items).forEach((item) => {
        if (item?.type === 'group_header') {
            startSection(item);
            return;
        }
        const target = current ?? startSection(null);
        target.items.push(item);
    });

    return sections.filter((section) => section.header || section.items.length);
}

/**
 * Split a flat dropdown list into `count` columns of about the same height.
 * Section headers stay rows; a column never ends on a header.
 */
export function splitDropdownColumns(items: MenuItemList, count: number): DropdownSection[] {
    const list = asMenuItemList(items).filter(Boolean);
    const perColumn = Math.max(1, Math.ceil(list.length / Math.max(1, count)));
    const columns: DropdownSection[] = [];
    let current: MenuItem[] = [];
    list.forEach((item, index) => {
        current.push(item.type === 'group_header' ? { ...item, first: current.length === 0 } : item);
        const next = list[index + 1];
        if (current.length >= perColumn && next && item.type !== 'group_header' && columns.length < count - 1) {
            columns.push({ header: null, items: current });
            current = [];
        }
    });
    if (current.length) columns.push({ header: null, items: current });
    return columns;
}

function menuLeafKeys(item: MenuItem | null | undefined): string[] {
    if (!item || item.type === 'group_header' || item.type === 'separator') return [];
    const keys: string[] = [];
    if (item.name) keys.push(`name:${item.name}`);
    const uri = getURI(normalizeMenuItemHref(item.link || '')) || '';
    if (uri) keys.push(`uri:${uri}`);
    return keys;
}

function menuSectionKey(header: MenuItem | null | undefined): string {
    const raw = String(header?.name || header?.title || '').toLowerCase().trim();
    return raw.replace(/-\d+$/, '');
}

function withNormalizedLink(item: MenuItem): MenuItem {
    if (!item?.link || item.type === 'group_header' || item.type === 'separator') return item;
    const link = normalizeMenuItemHref(item.link);
    return link && link !== item.link ? { ...item, link } : item;
}

function overlayMenuLeaf(base: MenuItem, overlay: MenuItem | undefined): MenuItem {
    if (!overlay) return withNormalizedLink(base);
    const description = resolveMenuItemDescription(overlay) || resolveMenuItemDescription(base);
    return withNormalizedLink({
        ...base,
        icon: overlay.icon || base.icon,
        animated: overlay.animated ?? base.animated,
        ...(description ? { description } : {}),
    });
}

/**
 * Navbar More is a static tree; Apps (`sys_homepage`) is API-driven.
 * Prefer the launcher order/inventory, overlay local copy/icons, and append
 * local-only rows (Documentation, Groups, …) into the matching section.
 */
export function mergeNavbarMoreWithLauncher(localItems: MenuItemList, launcherItems: MenuItemList): MenuItem[] {
    const localFlat = flattenMenuItemsForDropdown(localItems);
    const remoteFlat = flattenMenuItemsForDropdown(launcherItems);
    if (!remoteFlat.length) return localFlat;
    if (!localFlat.length) return remoteFlat;

    const overlayByKey = new Map<string, MenuItem>();
    localFlat.forEach((item) => {
        menuLeafKeys(item).forEach((key) => overlayByKey.set(key, item));
    });

    const used = new Set<string>();
    const markUsed = (item: MenuItem) => {
        menuLeafKeys(item).forEach((key) => used.add(key));
    };
    const isUsed = (item: MenuItem) => menuLeafKeys(item).some((key) => used.has(key));

    const overlaySections = groupDropdownItems(localFlat);
    const primarySections = groupDropdownItems(remoteFlat);
    const out: MenuItem[] = [];

    primarySections.forEach((section) => {
        if (section.header) {
            out.push({ ...section.header, first: out.length === 0 });
        }
        section.items.forEach((item) => {
            const overlay = menuLeafKeys(item).map((key) => overlayByKey.get(key)).find(Boolean);
            markUsed(overlay || item);
            out.push(overlayMenuLeaf(item, overlay));
        });
        const sectionKey = menuSectionKey(section.header);
        if (!sectionKey) return;
        overlaySections.forEach((overlaySection) => {
            if (menuSectionKey(overlaySection.header) !== sectionKey) return;
            overlaySection.items.forEach((item) => {
                if (isUsed(item)) return;
                markUsed(item);
                out.push(withNormalizedLink(item));
            });
        });
    });

    overlaySections.forEach((section) => {
        const remaining = section.items.filter((item) => !isUsed(item));
        if (!remaining.length) return;
        if (section.header) {
            out.push({ ...section.header, first: out.length === 0 });
        }
        remaining.forEach((item) => {
            markUsed(item);
            out.push(withNormalizedLink(item));
        });
    });

    return out;
}

/**
 * The site menu's Home item, which UNA sends with an empty link (its home page is the site root),
 * as a link to `/`. Other items come back unchanged.
 */
export function withSiteMenuHomeLink(item: MenuItem): MenuItem {
    if (item?.name !== 'home' || normalizeMenuItemHref(item.link)) return item;
    return { ...item, link: '/' };
}

/**
 * A site menu item's icon for the navbar: none when UNA sends it without one (Studio's icon removed: the tab shows its
 * label alone, as on the site), else the icon it names, a placeholder when NEO doesn't know that name. An item that
 * comes without an `icon` field at all (an older UNA) keeps the placeholder, Home its house.
 */
export function siteMenuItemIcon(item: MenuItem): string {
    const raw = typeof item?.icon === 'string' ? item.icon.trim() : item?.icon;
    if (raw === '') return '';
    return findIconFromRemote(raw) || (item?.name === 'home' ? 'House' : 'Circle');
}

/**
 * Navbar from the UNA site menu (`sys_site`), used when the
 * `menu_items.menu_navbar` setting is empty: its items as tabs (the first
 * `maxTabs` when it is above 0), the rest under More. MenuTop then moves the tabs
 * that don't fit the bar under More too. Home is the site menu's own item, so
 * Studio's "Active (for App)" switch shows or hides it like any other.
 */
export function navbarItemsFromSiteMenu(items: MenuItemList, maxTabs: number): MenuItem[] {
    const tabs: MenuItem[] = [];
    const more: MenuItem[] = [];
    let home: MenuItem | null = null;
    asMenuItemList(items).forEach((rawItem) => {
        if (!rawItem) return;
        const item = withSiteMenuHomeLink(rawItem);
        if (!isMenuItemNavigable(item)) {
            if (getMenuItemChildren(item).length) more.push(item);
            return;
        }
        const icon = siteMenuItemIcon(item);
        const next: MenuItem = {
            ...item,
            link: normalizeMenuItemHref(item.link),
            icon,
            // The title shows next to the icon unless Studio marks the item "Icon only", as on the site; an item
            // without an icon shows it anyway.
            showTitle: !icon || !Number(item.icon_only),
            animated: true,
        };
        // Home leads the bar wherever the site menu puts it, and doesn't count as a tab.
        if (item.name === 'home') home = next;
        else if (maxTabs <= 0 || tabs.length < maxTabs) tabs.push(next);
        else more.push(next);
    });

    const out: MenuItem[] = home ? [home, ...tabs] : tabs;
    if (more.length) out.push(navbarMoreItem(more));
    return out;
}

/** A menu item's whole destination (host, path and query), for telling two links apart. */
function menuItemDestination(item: MenuItem | null | undefined): string {
    if (!item || item.type === 'group_header' || item.type === 'separator') return '';
    const href = normalizeMenuItemHref(item.link || '');
    return href.length > 1 && href.endsWith('/') ? href.slice(0, -1) : href;
}

/**
 * The launcher's items without the ones the navbar already shows as tabs (an app that is also in
 * the site menu), so More doesn't repeat them. Only the same destination counts: a launcher link
 * that merely shares a name or a first path segment with a tab stays. Section headers left
 * without items go too.
 */
export function launcherItemsWithoutTabs(launcherItems: MenuItemList, tabs: MenuItemList): MenuItem[] {
    const tabDestinations = new Set(asMenuItemList(tabs).map(menuItemDestination).filter(Boolean));
    const rest = flattenMenuItemsForDropdown(launcherItems)
        .filter((item) => {
            const destination = menuItemDestination(item);
            return !destination || !tabDestinations.has(destination);
        });
    return rest.filter((item, index) => {
        if (item.type !== 'group_header') return true;
        const next = rest[index + 1];
        return !!next && next.type !== 'group_header';
    });
}

/**
 * The navbar's More dropdown holding `items`. Its icon is the vertical dots of UNA's main menu (the site menu's
 * `more-auto` item, `ellipsis-v`), through the iconset like the other UNA icons.
 */
export function navbarMoreItem(items: MenuItem[]): MenuItem {
    return { name: 'more', title: 'More', link: '', icon: findIconFromRemote('ellipsis-v') || 'EllipsisVertical', showTitle: false, chevron: '', animated: true, items };
}

const DROPDOWN_SECTION_MIN = 240; // w-60
const DROPDOWN_SECTION_MAX = 320; // w-80
const DROPDOWN_SECTION_GAP = 4; // gap-1
const DROPDOWN_SECTION_STACK_BELOW = 640; // sm
const DROPDOWN_POPUP_GUTTER = 32;
// Theme shell uses `p-2` (8px × 2). Must match `theme.dropdown.cnt` — too
// small and the last column wraps while the popup still reserves its width.
const DROPDOWN_POPUP_PAD = 16;

/**
 * How many section columns fit, and how wide they should be.
 * Columns stay between w-60 and w-80; the shell hugs that row (does not
 * reserve width for wrapped sections).
 */
export type DropdownSectionsLayout = {
    stacked: boolean;
    cols: number;
    colWidth: number | null;
    contentWidth: number | null;
    popupWidth: number | null;
    minWidth: number;
    maxWidth: number;
    gap: number;
};

type LayoutOptions = { minWidth?: number; maxWidth?: number; gap?: number; stackBelow?: number; pad?: number };

export function getDropdownSectionsLayout(sectionCount: number, windowWidth: number, options: LayoutOptions = {}): DropdownSectionsLayout {
    const minWidth = options.minWidth ?? DROPDOWN_SECTION_MIN;
    const maxWidth = options.maxWidth ?? DROPDOWN_SECTION_MAX;
    const gap = options.gap ?? DROPDOWN_SECTION_GAP;
    const stackBelow = options.stackBelow ?? DROPDOWN_SECTION_STACK_BELOW;
    const pad = options.pad ?? DROPDOWN_POPUP_PAD;
    const count = Math.max(1, sectionCount || 1);

    if (!windowWidth || windowWidth < stackBelow) {
        return {
            stacked: true,
            cols: 1,
            colWidth: null,
            contentWidth: null,
            popupWidth: null,
            minWidth,
            maxWidth,
            gap,
        };
    }

    const available = Math.max(
        minWidth,
        windowWidth - DROPDOWN_POPUP_GUTTER - pad
    );
    const maxCols = Math.max(1, Math.floor((available + gap) / (minWidth + gap)));
    const cols = Math.min(count, maxCols);
    const colWidth = Math.min(
        maxWidth,
        Math.max(minWidth, Math.floor((available - gap * (cols - 1)) / cols))
    );
    const contentWidth = cols * colWidth + gap * (cols - 1);

    return {
        stacked: false,
        cols,
        colWidth,
        contentWidth,
        popupWidth: contentWidth + pad,
        minWidth,
        maxWidth,
        gap,
    };
}

const DROPDOWN_GRID_COLS = 3;
const DROPDOWN_GRID_CELL = 108;
const DROPDOWN_GRID_GAP = 4;

/** Drop section headers/separators so a dropdown can render as a tile grid. */
export function dropdownLeafItems(items: MenuItemList): MenuItem[] {
    return asMenuItemList(items).filter(
        (item) => item && item.type !== 'group_header' && item.type !== 'separator'
    );
}

/** Compact waffle (Apps launcher): 3 equal tiles, shell hugs the grid. */
export function getDropdownGridLayout(options: { cols?: number; cellWidth?: number; gap?: number; pad?: number } = {}): { cols: number; cellWidth: number; gap: number; contentWidth: number; popupWidth: number } {
    const cols = options.cols ?? DROPDOWN_GRID_COLS;
    const cellWidth = options.cellWidth ?? DROPDOWN_GRID_CELL;
    const gap = options.gap ?? DROPDOWN_GRID_GAP;
    const pad = options.pad ?? DROPDOWN_POPUP_PAD;
    const contentWidth = cols * cellWidth + Math.max(0, cols - 1) * gap;
    return {
        cols,
        cellWidth,
        gap,
        contentWidth,
        popupWidth: contentWidth + pad,
    };
}

const KEBAB_ICON_NAME = /^[a-z][a-z0-9]*(-[a-z0-9]+)*$/;
// Font Awesome style prefixes UNA puts before the name (`far file-word`).
const FA_STYLE_TOKENS = new Set(['fa', 'fas', 'far', 'fab', 'fal', 'fad', 'fat']);

/** Map a UNA / Font Awesome icon string to an icon-set name (PascalCase); returns input if unknown. */
/**
 * The icon name for UNA's `s` (a Font Awesome or kebab-case Lucide name). It can be one Lucide has since renamed
 * (`Copyright`, `Trash2`): custom drawings (icons-svg) may be registered under it, so the rename to the current Lucide
 * name is left to the Lucide fallbacks (`Icon`, `lucideAssetName`), via `currentLucideName`.
 */
export function findIconFromRemote<T extends string | null | undefined>(s: T): T | string {
    if (!s || /^[A-Z][^\s]*$/.test(s))
        return s;
    const data = appSetting('menu_items', 'iconset');
    const words = s.replace(/\bcol-\S*\b/g, '').trim().split(/\s+/)
        .filter((word) => !FA_STYLE_TOKENS.has(word));
    for (let word of words) {
        const name = data[word] || data[word.replace(/^fa-/, '')];
        if (name) {
            return name;
        }
    }

    // UNA also sends Lucide names in kebab case (`log-in`); icon sets are keyed by PascalCase.
    const kebab = words.map((word) => word.replace(/^fa-/, '')).find((word) => KEBAB_ICON_NAME.test(word));
    if (kebab) {
        return kebab.replace(/(^|-)([a-z0-9])/g, (_: string, _dash: string, ch: string) => ch.toUpperCase());
    }

    return s;
}

export function menuItemsByNameNew(name: string, menu: { items?: MenuItemList; config?: unknown } | null | undefined, currentUser: any, url = ''): MenuItem[] {
    return menuItemsByName(name, menu?.items, currentUser, url, menu?.config)
}

export function menuItemsByName(name: string, items: any, currentUser: any, url = '', config: unknown = null): MenuItem[] {
    if (!items)
        return [];

    const menuSettings = getMenuSettings(name, config);//appSetting('menu_items', name)
    let menuSettingNames: (string | null)[] = []

    if (menuSettings) {
        if (menuSettings.items) {
            if (typeof menuSettings.items[0] === 'string') {
                items = items.filter((item: MenuItem) => (item.hideInTop || (!!item.name && menuSettings.items.includes(item.name)) || (!!item.link && menuSettings.items.includes(getURI(item.link) as string))));
            }
            else {
                menuSettingNames = menuSettings.items.map(getNameFromSetting);
                items = items.filter((item: MenuItem) => (item.hideInTop || (!!item.name && menuSettingNames.includes(item.name)) || (!!item.link && menuSettingNames.includes(getURI(item.link) as string))));

                menuSettingNames = [];
                items = items.map((item1: MenuItem) => {
                    const item2 = menuSettings.items.find((item2: MenuItem) => item2.name === item1.name);
                    return item2 ? { ...item1, ...item2 } : item1;
                });
            }
        }
        else {
            if (menuSettings.items) {
                menuSettingNames = menuSettings.map(getNameFromSetting);
                items = items.filter((item: MenuItem) => (item.hideInTop || (!!item.name && menuSettingNames.includes(item.name)) || (!!item.link && menuSettingNames.includes(getURI(item.link) as string))));
            }
        }
        if (menuSettingNames) {
            items.forEach((item: MenuItem) => {
                if (menuSettingNames.includes(item.name)) {
                    let matchedSettings = menuSettings.filter((item2: MenuItem) => item.name === item2.name);

                    if (matchedSettings.length > 0) {

                        item.settings = matchedSettings[0].settings;
                    }
                }
            });
        }

        return menuItemsFilter(items, currentUser);
    }
    if (!items)
        items = [{ link: url, title: '' }];

    return menuItemsFilter(items, currentUser);
}

/** Apply visibility flags (logged / nonlogged / nonoperator / membership_level) and fill placeholder links. */
export function menuItemsFilter(items: any, currentUser: any): any {
    if (!items)
        return items;
    items = asMenuItemList(items);
    if (!currentUser) {
        items = items.filter((item: MenuItem) => item.nonlogged !== false && item.nonoperator !== false);
    }
    else {
        items = items.filter((item: MenuItem) => item.logged !== false);
        if (!currentUser.operator) {
            items = items.filter((item: MenuItem) => item.nonoperator !== false);
        }

        items = items.filter((item: MenuItem) => {
            return !item.membership_level || (item.membership_level & Math.pow(2, currentUser.membership)) == Math.pow(2, currentUser.membership)
        });
    }

    items = items.map((item: MenuItem) => {
        const description = resolveMenuItemDescription(item);
        let next = description && item.description !== description
            ? { ...item, description }
            : item;
        if (next.link === '{studio}') {
            next = { ...next, link: UNA_URL + '/studio/launcher.php' };
        } else if (next.link === '{profile}') {
            next = { ...next, link: currentUser?.url };
        } else if (next?.link && next?.link?.includes("{profile_url_postfix}")) { // SHOULD BE IMPROVED by url_postfix
            next = { ...next, link: next.link.replace("{profile_url_postfix}", currentUser?.url.replace('/view-persons-profile/', '')) };
        }
        const childrenKey = getMenuItemChildrenKey(next);
        if (childrenKey) {
            next = { ...next, [childrenKey]: menuItemsFilter(getMenuItemChildren(next), currentUser) };
        }
        return next;
    });
    return items;
}

/** Menu settings: the menu's `config` from UNA, else `menu_items[object]` from settings. */
/**
 * The menu's own `menu_items` setting: an array as is, an object as a copy (the name / icon added
 * by getMenuSettings must not land in the settings), else {}: a menu with no settings (appSetting
 * gives '') still gets UNA's title and icon, so its section is named.
 */
function localMenuSettings(object: string): any {
    const local = object ? appSetting('menu_items', object) : null;
    if (Array.isArray(local)) return local;
    return local && typeof local === 'object' ? { ...local } : {};
}

export function getMenuSettings(object: string, config?: unknown, menu?: { title?: string; icon?: string }): any {
    let a: any = config ? strToObj(config as string) : null;
    if (!a)
        a = localMenuSettings(object);
    if (Array.isArray(a))
        return a;

    if (a && !a.name && menu?.title)
        a.name = menu.title;

    if (a && !a.icon && menu?.icon)
        a.icon = menu.icon;

    return a
}

type MenuWithItems = { object?: string; config?: unknown; title?: string; items?: { title?: string; link?: string }[] };

/**
 * How a section's menu shows on large screens on web (the conductor): `sidebar`, a column beside the content, or
 * `tabs`, the row above it that the site shows. UNA says it per menu (`section_nav`, Studio > Navigation > a menu;
 * empty is tabs). A UNA that doesn't send it keeps the column, as before: a fork can set `section_nav` in the menu's
 * `menu_items[object]` setting, or `menu_items.section_nav_default` for every menu, for that case.
 */
export function getMenuSectionNav(menu?: (MenuWithItems & { section_nav?: unknown }) | null): 'sidebar' | 'tabs' {
    if (!menu?.object) return 'tabs';
    if (typeof menu.section_nav === 'string') return menu.section_nav === 'sidebar' ? 'sidebar' : 'tabs';
    const local = localMenuSettings(menu.object);
    const fallback = (!Array.isArray(local) && local.section_nav) || appSetting('menu_items', 'section_nav_default') || 'sidebar';
    return fallback === 'tabs' ? 'tabs' : 'sidebar';
}

/**
 * A section that opens on its own menu below desktop (UNA's `section_nav_small` = `list`, Studio > Navigation > a
 * menu; Settings): the menu, as a list at the section's own page (`getMenuHub`), replaces the tab row, so each page
 * opens from the list with Back and shows its own item's title. See `lib/section-list.ts`.
 */
export function isMenuSectionList(menu?: (MenuWithItems & { section_nav_small?: unknown }) | null): boolean {
    return resolveSectionNavSmall(menu?.section_nav_small, getMenuHub(menu)) === 'list';
}

/** The uri of the section's own page, which its menu names in its `config` (`hub`; UNA's `sys_objects_menu.config_api`), or `''`. */
export function getMenuHub(menu?: MenuWithItems | null): string {
    if (!menu?.object) return '';
    const settings = getMenuSettings(menu.object, menu.config, menu);
    return settings && !Array.isArray(settings) && settings.hub ? String(settings.hub) : '';
}

/**
 * How a menu block draws its items, as the menu's `config` (UNA's `sys_objects_menu.config_api`) says: `"view": "grid"`
 * icon tiles (UNA's home menu), `"view": "cards"` cards with descriptions (the profile types of "Create your
 * profile"), `"view": "horizontal"` a scrollable pill bar (Discussions categories on small screens), otherwise a list.
 */
export function getMenuView(menu?: MenuWithItems | null): 'grid' | 'cards' | 'horizontal' | 'list' {
    if (!menu?.object) return 'list';
    const settings = getMenuSettings(menu.object, menu.config, menu);
    const view = settings && !Array.isArray(settings) ? settings.view : undefined;
    return view === 'grid' || view === 'cards' || view === 'horizontal' ? view : 'list';
}

/** The title of `menu`'s item that opens page `uri` (UNA sends item links as page uris). */
export function getMenuItemTitleForUri(menu: MenuWithItems | null | undefined, uri?: string): string {
    if (!uri) return '';
    const find = (items: MenuItem[] | undefined): MenuItem | undefined => {
        for (const i of items || []) {
            if (String(i?.link || '').replace(/^\/+/, '') === uri) return i;
            const sub = find(i?.subitems);
            if (sub) return sub;
        }
        return undefined;
    };
    return find(menu?.items)?.title || '';
}

/**
 * The items of a section that opens on its own menu (`isMenuSectionList`: Settings) with its section parents lifted
 * out, each subitem marked with its `section` (`lib/menu-sections.ts`), so its tabs and routes are one flat list, as
 * the site's tab row shows it; any other menu's items as they are.
 */
export function getMenuSectionListItems<T extends MenuItem>(menu: (MenuWithItems & { section_nav_small?: unknown }) | null | undefined, items: T[]): T[] {
    return isMenuSectionList(menu) ? flattenMenuSections(items || []) : items;
}

/**
 * A menu item with no `display_type` of its own takes the one its UNA config (`config_api`, a string
 * or an object) names, with that config's `data` when the item has none. Other items come back as is.
 */
export function withConfigDisplayType<T extends MenuItem>(item: T): T {
    if (!item || item.display_type || !item.config) return item;
    const config = typeof item.config === 'string' ? strToObj(item.config) : item.config;
    if (!config || typeof config !== 'object' || !config.display_type) return item;
    return {
        ...item,
        display_type: config.display_type,
        ...(item.data == null && config.data != null ? { data: config.data } : {}),
    };
}

export { withMenuButtonParams } from 'app/lib/menu-button-params';
