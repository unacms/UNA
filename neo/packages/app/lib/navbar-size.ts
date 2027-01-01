/**
 * The header's tabs at the size and in the shape their UNA menu asks for (Studio > Navigation > a menu > Button size and
 * Button shape, sent with the menu as `button_size` and `button_shape`), on NeoButton's control scale: mini 28, small 36,
 * regular 44, large 52 px, with the corners of that size, or fully round ends for a capsule. Automatic is regular with its
 * corners, the tabs as they were. UNA's site draws the same (Artificer tailwind.css, `#bx-toolbar .bx-menu-main`).
 * Class strings are written out in full: Tailwind sees only static classes.
 * No app imports, so `node --test packages/app/lib/navbar-size.test.ts` runs it from the NEO root.
 */

export type NavbarSize = 'mini' | 'small' | 'regular' | 'large';
export type NavbarShape = 'rounded' | 'capsule';
export type NavbarLook = { size: NavbarSize; shape: NavbarShape; compactHeights?: Partial<Record<NavbarSize, number>> };

export const NAVBAR_LOOK_DEFAULT: NavbarLook = { size: 'regular', shape: 'rounded' };

type SizeSpec = {
    /** The row's height and its least width (an icon alone is a square). */
    row: string;
    /** The tab's height in pixels, for the indicator and the fit. */
    height: number;
    /** Corners when the shape is rounded: the class, and the CSS value for the indicator. */
    radius: string;
    radiusValue: string;
    /** The icon's box. */
    icon: string;
    iconPx: number;
    label: string;
    /** Padding by what the tab shows: an icon and a label (4px less before the icon), a label alone, an icon alone. */
    padding: { iconLabel: string; label: string; icon: string };
    /** More's width: a square tab with its icon. */
    more: number;
    /**
     * Before the fit is measured each tab keeps More's room after it (the 8px gap plus More) and the next takes it back,
     * so the first line breaks where the fit puts More (`navbarUnfittedTabSide`, lib/navbar-fit.ts).
     */
    unfitted: { reserve: string; takeBack: string; both: string };
};

export const NAVBAR_SIZES: Record<NavbarSize, SizeSpec> = {
    mini: {
        row: 'h-7 min-w-7', height: 28, radius: 'rounded-md', radiusValue: 'var(--radius-md)',
        icon: 'size-4', iconPx: 16, label: 'text-xs leading-4',
        padding: { iconLabel: 'ps-2 pe-2.5', label: 'px-2.5', icon: 'px-1.5' },
        more: 28, unfitted: { reserve: 'me-9', takeBack: '-ms-9', both: '-ms-9 me-9' },
    },
    small: {
        row: 'h-9 min-w-9', height: 36, radius: 'rounded-control-sm', radiusValue: 'var(--radius-control-sm)',
        icon: 'size-5', iconPx: 20, label: 'text-sm leading-5',
        padding: { iconLabel: 'ps-2.5 pe-3', label: 'px-3', icon: 'px-2' },
        more: 36, unfitted: { reserve: 'me-11', takeBack: '-ms-11', both: '-ms-11 me-11' },
    },
    regular: {
        row: 'h-11 min-w-11', height: 44, radius: 'rounded-xl', radiusValue: 'var(--radius-xl)',
        icon: 'size-6', iconPx: 24, label: 'text-sm leading-5',
        // the same as navbar-fit.ts NAVBAR_TAB_PADDING (navbar-size.test.ts checks)
        padding: { iconLabel: 'ps-3 pe-4', label: 'px-4', icon: 'px-2.5' },
        more: 44, unfitted: { reserve: 'me-13', takeBack: '-ms-13', both: '-ms-13 me-13' },
    },
    large: {
        row: 'h-13 min-w-13', height: 52, radius: 'rounded-xl', radiusValue: 'var(--radius-xl)',
        icon: 'size-6', iconPx: 24, label: 'text-sm leading-5',
        padding: { iconLabel: 'ps-4 pe-5', label: 'px-5', icon: 'px-3.5' },
        more: 52, unfitted: { reserve: 'me-15', takeBack: '-ms-15', both: '-ms-15 me-15' },
    },
};

/** The bar's class for its sliding highlight's corners (design/styles/global.web.css); none for regular rounded tabs. */
const BAR_CLASS: Record<NavbarSize, string> = { mini: 'neo-navbar-mini', small: 'neo-navbar-small', regular: '', large: '' };

/** The look a UNA menu asks for: unknown or automatic values are regular and rounded. */
export function resolveNavbarLook(menu: unknown): NavbarLook {
    const m = menu && typeof menu === 'object' ? (menu as { button_size?: unknown; button_shape?: unknown }) : {};
    const size = typeof m.button_size === 'string' && Object.hasOwn(NAVBAR_SIZES, m.button_size) ? (m.button_size as NavbarSize) : NAVBAR_LOOK_DEFAULT.size;
    const shape: NavbarShape = m.button_shape === 'capsule' ? 'capsule' : 'rounded';
    return { size, shape };
}

/** The tab's corners as a class. */
export function navbarRadius(look: NavbarLook): string {
    return look.shape === 'capsule' ? 'rounded-full' : NAVBAR_SIZES[look.size].radius;
}

const COMPACT_ROWS: Record<NavbarSize, string> = {
    mini: 'h-control-mini min-w-control-mini',
    small: 'h-control-small min-w-control-small',
    regular: 'h-control-regular min-w-control-regular',
    large: 'h-control-large min-w-control-large',
};

/** Measure More, the indicator and the hidden fitting row at the same density as the visible tabs. */
export function navbarSize(look: NavbarLook): SizeSpec {
    const spec = NAVBAR_SIZES[look.size];
    const height = look.compactHeights?.[look.size];
    if (!height) return spec;
    return { ...spec, row: COMPACT_ROWS[look.size], height, more: height };
}

/** A link's least interactive size in the header, in pixels (WCAG 2.5.5; 2.5.8 asks for 24), as NeoButton's. */
export const NAVBAR_TARGET = 44;

const HIT_AREA: Record<number, string> = { 4: 'hit-area-4', 6: 'hit-area-6', 8: 'hit-area-8', 10: 'hit-area-10' };

/**
 * The class that brings a tab's interactive area to 44px without changing its look (`hit-area-*` in
 * design/styles/global.css), by the tab's own height; none for a tab that is 44px or taller.
 */
export function navbarHitArea(look: NavbarLook): string {
    return HIT_AREA[(NAVBAR_TARGET - navbarSize(look).height) / 2] ?? '';
}

/** The tab's corners as a CSS value, for the indicator behind the current tab. */
export function navbarRadiusValue(look: NavbarLook): string {
    return look.shape === 'capsule' ? '9999px' : NAVBAR_SIZES[look.size].radiusValue;
}

/** The tab's padding by what it shows. */
export function navbarLookPadding(look: NavbarLook, hasIcon: boolean, hasLabel: boolean): string {
    const p = NAVBAR_SIZES[look.size].padding;
    if (hasIcon && hasLabel) return p.iconLabel;
    return hasLabel ? p.label : p.icon;
}

/** A tab of a menu's outline: whether it has an icon, and its label's length in characters (0: an icon alone). */
export type NavbarOutlineItem = { icon: boolean; label: number };

/**
 * What the header's placeholders draw while a menu loads: its tabs' look, how many, and whether they have icons and keep
 * room for More. With `items` (from the menu's outline) each placeholder has its own tab's icon and label length.
 */
export type NavbarSkeleton = { look: NavbarLook; count: number; icons: boolean; more: boolean; items?: NavbarOutlineItem[] };

/** The most tabs an outline describes (UNA's BxBaseMenu::OUTLINE_MAX): more than a bar holds. */
const OUTLINE_MAX = 16;

/**
 * The placeholders of a menu from its outline, as UNA sends it with each page (`header.menu_outline`,
 * BxBaseMenu::getOutlineAPI): the buttons' size and shape, and each tab's icon and label length, so the row has the
 * menu's tabs, as many and about as wide, whatever Studio has. Null for anything that is not one (an older UNA sends none).
 */
export function navbarSkeletonFromOutline(outline: unknown): NavbarSkeleton | null {
    if (!outline || typeof outline !== 'object') return null;
    const o = outline as { size?: unknown; shape?: unknown; items?: unknown; more?: unknown };
    if (!Array.isArray(o.items)) return null;
    const items: NavbarOutlineItem[] = o.items.slice(0, OUTLINE_MAX).flatMap((raw) => {
        if (!raw || typeof raw !== 'object') return [];
        const { icon, label } = raw as { icon?: unknown; label?: unknown };
        const length = Math.max(0, Math.min(40, Math.round(Number(label) || 0)));
        const hasIcon = !!Number(icon);
        return hasIcon || length ? [{ icon: hasIcon, label: length }] : [];
    });
    return {
        look: resolveNavbarLook({ button_size: o.size, button_shape: o.shape }),
        count: items.length,
        icons: items.some((item) => item.icon),
        more: !!Number(o.more) || items.length >= OUTLINE_MAX,
        items,
    };
}

/** A placeholder label's width in pixels for a label of `length` characters, about that of the text at the tab's size. */
export function navbarSkeletonLabelWidth(look: NavbarLook, length: number): number {
    const perChar = look.size === 'mini' ? 6.5 : 7.5;
    return Math.max(16, Math.round(length * perChar));
}

/**
 * Placeholders as close to the menu that is loading as its install defaults allow (install/sql/system.sql): the
 * visitors' Site menu is a few text links in small capsules (About, Contact); other menus (Main menu) are tabs with an
 * icon and a label at the regular size, `many` of them, more than a bar holds.
 */
export function navbarSkeleton(isVisitorSiteMenu: boolean, many: number): NavbarSkeleton {
    return isVisitorSiteMenu
        ? { look: { size: 'small', shape: 'capsule' }, count: 2, icons: false, more: false }
        : { look: NAVBAR_LOOK_DEFAULT, count: many, icons: true, more: true };
}

/** The bar's class, for its sliding highlight's corners. */
export function navbarBarClass(look: NavbarLook): string {
    return look.shape === 'capsule' ? 'neo-navbar-capsule' : BAR_CLASS[look.size];
}
