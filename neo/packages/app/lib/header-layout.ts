import type { NavbarSkeleton } from './navbar-size.ts';
/**
 * The desktop header's width and where its main menu sits, as UNA's Designer sets them per page layout and audience
 * (Designer > Settings > Header) and sends them, resolved for the viewer, with each page (`header` of the page JSON, `BxDolTemplate::getHeaderLayout`).
 * No app imports, so `node --test packages/app/lib/header-layout.test.ts` runs it from the NEO root.
 */
export type HeaderWidth = 'page' | 'full';
export type HeaderAlign = 'start' | 'center' | 'end';
export type HeaderLayout = { width: HeaderWidth; align: HeaderAlign };

// The standard center bar is hidden below lg. A fork can change its display
// classes, in which case CSS alone decides whether it is visible.
export const HEADER_CENTER_DEFAULT = ' hidden flex-initial min-w-0 h-11 lg:flex gap-2 items-center ';

export function shouldMountNavbar(guest: boolean, tier: string, centerClass: unknown): boolean {
    return !guest || tier === 'desktop' || centerClass !== HEADER_CENTER_DEFAULT;
}

const WIDTHS: readonly HeaderWidth[] = ['page', 'full'];
const ALIGNS: readonly HeaderAlign[] = ['start', 'center', 'end'];

/** The page's layout: UNA's Application layout has a sidebar, the page's left column (`app/ui/molecules/sidebar/app-sidebar`). */
export type PageLayout = 'standard' | 'application';

const LAYOUTS: readonly PageLayout[] = ['standard', 'application'];

/**
 * The page's layout as UNA resolves it for the viewer (`header.layout` of the page JSON): the app's own setting wins
 * (`layout.page_layout`, null follows UNA), then the page's, then the one the previous page had, so a page whose data
 * has none yet keeps the shell as it is. Standard when nothing says otherwise.
 */
export function resolvePageLayout(fromUna: unknown, override?: unknown, previous?: PageLayout | null): PageLayout {
    const una = fromUna && typeof fromUna === 'object' ? (fromUna as { layout?: unknown }) : {};
    return pick(LAYOUTS, override, una.layout, previous) ?? 'standard';
}

/** The header before UNA sent one: full width, the tabs in the middle. */
export const HEADER_LAYOUT_DEFAULT: HeaderLayout = { width: 'full', align: 'center' };

function pick<T extends string>(allowed: readonly T[], ...values: unknown[]): T | undefined {
    return values.find((value): value is T => typeof value === 'string' && (allowed as readonly string[]).includes(value));
}

/**
 * The header to draw: the app's own setting wins (`layout.header.width` / `align`, null follows UNA), then the page's
 * from UNA, then the one the previous page had (a page whose data has none yet keeps the header as it is), then the
 * default. Unknown values are skipped.
 */
export function resolveHeaderLayout(fromUna: unknown, override?: { width?: unknown; align?: unknown } | null, previous?: HeaderLayout | null): HeaderLayout {
    const una = fromUna && typeof fromUna === 'object' ? (fromUna as { width?: unknown; align?: unknown }) : {};
    return {
        width: pick(WIDTHS, override?.width, una.width, previous?.width) ?? HEADER_LAYOUT_DEFAULT.width,
        align: pick(ALIGNS, override?.align, una.align, previous?.align) ?? HEADER_LAYOUT_DEFAULT.align,
    };
}

/**
 * The header's main menu: `navbar` is the menu the desktop header's tabs show (null: none), `compact` the one small
 * screens open from the header's menu button, which is never none, so a phone always has the site's navigation.
 */
export type HeaderMenu = {
    navbar: string | null;
    compact: string;
    /** A visitor's toolbar (`lib/header-toolbar.ts`, `resolveHeaderToolbar`); set by the page header. */
    toolbar?: string;
    /** That toolbar's button size and shape (`header.toolbar_look`), for its placeholders while it loads; set by the page header. */
    toolbarLook?: { button_size?: unknown; button_shape?: unknown } | null;
    /** Placeholders shaped like `navbar` while it loads (`header.menu_outline`, `navbarSkeletonFromOutline`); set by the page header. */
    outline?: NavbarSkeleton | null;
};

/**
 * The header's main menu, as UNA's Designer sets it per audience (Designer > Settings > Page, header and footer > Menu)
 * and sends it, resolved for the viewer, with each page (`header.menu` of the page JSON, `BxDolTemplate::getHeaderMenu`):
 * Main menu, Site menu (a few links for visitors) or '' for none. Only the menus the app knows are taken
 * (`menu_items.objects.site` and `.site_visitor`); a page whose data has none yet keeps the previous page's choice, and
 * a UNA that sends none (an older one) has Main menu.
 * @param previous the choice the previous page had: a menu, or '' for none
 */
export function resolveHeaderMenu(fromUna: unknown, menus: { site: string; visitor?: string | null }, previous?: string | null): HeaderMenu {
    const una = fromUna && typeof fromUna === 'object' ? (fromUna as { menu?: unknown }) : {};
    const known = (value: unknown): value is string =>
        typeof value === 'string' && (value === '' || value === menus.site || (!!menus.visitor && value === menus.visitor));
    const choice = [una.menu, previous].find(known) ?? menus.site;
    return { navbar: choice === '' ? null : choice, compact: choice === '' ? menus.site : choice };
}

/** A viewer's header menu choice as kept between pages and, for a member, on the device: a menu, or '' for none. */
export type KeptHeaderMenu = { viewer: string; menu: string };

/**
 * The choice kept for this viewer, or null: another viewer's is never used, so signing in or out does not paint the
 * previous audience's menu while the next page loads.
 */
export function keptHeaderMenu(kept: unknown, viewer: string | null): string | null {
    const k = kept && typeof kept === 'object' ? (kept as Partial<KeptHeaderMenu>) : null;
    return viewer && k?.viewer === viewer && typeof k?.menu === 'string' ? k.menu : null;
}

/** The site footer's width: as wide as the page's content, its separator included, or as the window. */
export type FooterWidth = 'page' | 'full';

/** The footer before UNA sent one: across the window. */
export const FOOTER_WIDTH_DEFAULT: FooterWidth = 'full';

/**
 * The footer's width, as UNA's Designer sets it per page layout and audience (Designer > Settings > Page, header and
 * footer) and sends it, resolved for the viewer, with each page (`footer` of the page JSON,
 * `BxDolTemplate::getFooterLayout`): the app's own setting wins (`layout.footer.width`, null follows UNA), then the
 * page's from UNA, then the one the previous page had (a page whose data has none yet keeps the footer as it is), then
 * the default. Unknown values are skipped.
 */
export function resolveFooterWidth(fromUna: unknown, override?: unknown, previous?: FooterWidth | null): FooterWidth {
    const una = fromUna && typeof fromUna === 'object' ? (fromUna as { width?: unknown }) : {};
    return pick(WIDTHS, override, una.width, previous) ?? FOOTER_WIDTH_DEFAULT;
}

/**
 * The page's content width as a CSS `max-width`: the app's own setting wins (`layout.page_width`, null follows UNA:
 * a CSS length, or 'full'), then the page's from UNA (`page_width`: pixels, or 'full'), then the previous page's.
 * 'full' is `none`. null when there is none, so the theme's 1440px stays (`--container-8xl`, design/styles/global.css).
 */
export function resolvePageWidth(fromUna: unknown, override?: unknown, previous?: string | null): string | null {
    for (const value of [override, fromUna]) {
        if (value === 'full') return 'none';
        if (typeof value === 'number' && Number.isFinite(value) && value > 0) return `${Math.round(value)}px`;
        if (typeof value === 'string' && /^\d+$/.test(value) && Number(value) > 0) return `${Number(value)}px`;
        if (value === override && typeof value === 'string' && /^\d+(\.\d+)?(px|rem|em|vw|%)$/.test(value)) return value;
    }
    return previous ?? null;
}
