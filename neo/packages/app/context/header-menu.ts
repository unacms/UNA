import { createContext, useContext } from 'react';
import { appSetting } from 'app/lib/util';
import { resolveHeaderMenu, type HeaderMenu } from 'app/lib/header-layout';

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

/** The header's main menu here: the page header's, else Main menu. */
export function useHeaderMenu(): HeaderMenu {
    const provided = useContext(HeaderMenuContext);
    return provided ?? resolveHeaderMenu(undefined, headerMenuObjects());
}
