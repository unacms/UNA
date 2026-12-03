import { createContext, useContext } from 'react';
import { appSetting } from 'app/lib/util';
import { persistedGetSync, persistedSet } from 'app/lib/util/storage';
import { keptHeaderMenu, resolveHeaderMenu, type HeaderMenu, type KeptHeaderMenu } from 'app/lib/header-layout';
import { MENU_VIEWER_GUEST } from 'app/lib/menu-remember';

/**
 * The header's main menu for the page being shown, as UNA's Designer sets it (`header.menu` of the page JSON,
 * `resolveHeaderMenu`). The page header provides it to what it holds: the desktop tabs and the header's menu button.
 * Outside a page header (the Application sidebar) there is none, and Main menu stands in.
 */
export const HeaderMenuContext = createContext<HeaderMenu | null>(null);

/** The menus the header can show: Main menu and the visitors' Site menu (`menu_items.objects`). */
export function headerMenuObjects(): { site: string; visitor: string | null } {
    return {
        site: appSetting('menu_items', 'objects', 'site'),
        visitor: appSetting('menu_items', 'objects', 'site_visitor') || null,
    };
}

/** The toolbars a visitor's header can show: the members' Toolbar and Visitor toolbar (`menu_items.objects`). */
export function headerToolbarObjects(): { member: string; visitor: string | null } {
    return {
        member: appSetting('menu_items', 'objects', 'toolbar'),
        visitor: appSetting('menu_items', 'objects', 'toolbar_visitor') || null,
    };
}

// The toolbar the last page with one had, with its viewer: a page whose data has none yet keeps it. Kept in memory only:
// a visitor's first page comes with its toolbar from the server, and members always have Toolbar.
let lastHeaderToolbar: { viewer: string; toolbar: string } | null = null;

/** The toolbar to fall back on while a page has no data: this viewer's last one. */
export function previousHeaderToolbar(viewer: string | null): string | null {
    return viewer && lastHeaderToolbar?.viewer === viewer ? lastHeaderToolbar.toolbar : null;
}

/** Keeps the toolbar a page came with for this viewer. */
export function keepHeaderToolbar(viewer: string | null, toolbar: string): void {
    if (viewer) lastHeaderToolbar = { viewer, toolbar };
}

// The look (button size and shape) of the toolbar the last page had, with its viewer and toolbar. In memory only, as the toolbar.
let lastToolbarLook: { viewer: string; toolbar: string; look: Record<string, unknown> } | null = null;

/** The look this viewer's last page sent for this toolbar (`header.toolbar_look`), or null. */
export function previousToolbarLook(viewer: string | null, toolbar: string): Record<string, unknown> | null {
    return viewer && lastToolbarLook?.viewer === viewer && lastToolbarLook.toolbar === toolbar ? lastToolbarLook.look : null;
}

/** Keeps the look a page sent for its toolbar. */
export function keepToolbarLook(viewer: string | null, toolbar: string, look: unknown): void {
    if (viewer && look && typeof look === 'object') lastToolbarLook = { viewer, toolbar, look: look as Record<string, unknown> };
}

// The outline of each menu a page came with, per viewer: placeholders shaped like that menu while it loads. In memory; a
// member's is also kept on the device, since a member's header is drawn before the page's data arrives.
const OUTLINE_STORAGE_KEY = 'header-menu-outline';
let keptOutlines: { viewer: string; outlines: Record<string, unknown> } | null = null;

function outlinesFor(viewer: string): Record<string, unknown> {
    if (keptOutlines?.viewer === viewer) return keptOutlines.outlines;
    const stored = viewer !== MENU_VIEWER_GUEST ? persistedGetSync(OUTLINE_STORAGE_KEY) : null;
    const outlines = stored && typeof stored === 'object' && stored.viewer === viewer && stored.outlines && typeof stored.outlines === 'object'
        ? (stored.outlines as Record<string, unknown>) : {};
    keptOutlines = { viewer, outlines };
    return outlines;
}

/** The outline this viewer's last page came with for this menu (`header.menu_outline`), or null. */
export function previousMenuOutline(viewer: string | null, menu: string | null): unknown {
    return viewer && menu ? outlinesFor(viewer)[menu] ?? null : null;
}

/** Keeps the outline a page came with for its menu and viewer. */
export function keepMenuOutline(viewer: string | null, menu: string | null, outline: unknown): void {
    if (!viewer || !menu || !outline || typeof outline !== 'object') return;
    const outlines = outlinesFor(viewer);
    if (JSON.stringify(outlines[menu]) === JSON.stringify(outline)) return;
    keptOutlines = { viewer, outlines: { ...outlines, [menu]: outline } };
    if (viewer !== MENU_VIEWER_GUEST) void persistedSet(OUTLINE_STORAGE_KEY, keptOutlines);
}

/** The header's main menu here: the page header's, else Main menu. */
export function useHeaderMenu(): HeaderMenu {
    const provided = useContext(HeaderMenuContext);
    return provided ?? resolveHeaderMenu(undefined, headerMenuObjects());
}

// The choice the last page with one had, with its viewer (`menuViewerKey`): a page whose data has none yet keeps it.
let lastHeaderMenu: KeptHeaderMenu | null = null;
// A member's choice is also kept on the device, as their menu is (lib/menu-remember.ts): a member's header is drawn by
// the client before the page's data arrives, and would show Main menu's kept tabs first where Designer chose another.
const STORAGE_KEY = 'header-menu';

/** The choice to fall back on while a page has no data: this viewer's last one, a member's also from an earlier visit. */
export function previousHeaderMenu(viewer: string | null): string | null {
    const last = keptHeaderMenu(lastHeaderMenu, viewer);
    if (last !== null || !viewer || viewer === MENU_VIEWER_GUEST) return last;
    return keptHeaderMenu(persistedGetSync(STORAGE_KEY), viewer);
}

/** Keeps the choice a page came with (`menu`: a menu, or '' for none) for this viewer. */
export function keepHeaderMenu(viewer: string | null, menu: string): void {
    if (!viewer || keptHeaderMenu(lastHeaderMenu, viewer) === menu) return;
    lastHeaderMenu = { viewer, menu };
    if (viewer !== MENU_VIEWER_GUEST) void persistedSet(STORAGE_KEY, lastHeaderMenu);
}
