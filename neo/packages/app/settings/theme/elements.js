
/**
 * Menu item sizes, the NeoButton heights (`neo_button.controlSizes`): mini 28, small 36, regular 44, large 52,
 * xlarge 64. A row is 8px from the popup's sides (`px-2`, 10px at xlarge); its icon circle fills the row less the
 * vertical padding (44 − 2 × 6 = 32 at regular, 52 − 2 × 8 = 36 at large) and its glyph is the button's icon size
 * one step down. The corners are the button's (`borderShapes.roundedRectangle`). Small and mini rows are meant for
 * text and inline icons more than circles, but the circle still fits.
 */
const MENU_ITEM_SIZES = {
    mini:    { item: 'min-h-7 px-1.5 py-0.5 rounded-md',  icon: 'w-6 h-6',   icon_size: 14, text: 'text-xs' },
    small:   { item: 'min-h-9 px-2 py-1 rounded-lg',      icon: 'w-7 h-7',   icon_size: 16, text: 'text-sm' },
    regular: { item: 'min-h-11 px-2 py-1.5 rounded-xl',   icon: 'w-8 h-8',   icon_size: 20, text: 'text-sm' },
    large:   { item: 'min-h-13 px-2 py-2 rounded-xl',     icon: 'w-9 h-9',   icon_size: 24, text: 'text-base' },
    xlarge:  { item: 'min-h-16 px-2.5 py-2.5 rounded-2xl', icon: 'w-11 h-11', icon_size: 28, text: 'text-base' },
};

// The parts of a row that don't change with its size. `item_ver`, `item_icon`, `item_text` and friends below are
// these plus the regular size, so code that reads them directly (feed, tasks, dashboard stats) keeps 44px rows.
const MENU_ITEM_BASE = 'group flex w-full min-w-0 flex-row items-center font-medium web:hover:bg-neutral-950/[0.06] web:dark:hover:bg-neutral-50/[0.08] web:active:bg-neutral-950/[0.11] web:dark:active:bg-neutral-50/[0.14] active:bg-neutral-950/[0.11] dark:active:bg-neutral-50/[0.14] text-card-foreground web:hover:text-foreground web:hover:cursor-pointer web:focus-visible:outline-none web:focus-visible:ring-2 web:focus-visible:ring-ring';
const MENU_ICON_BASE = 'flex shrink-0 items-center bg-neutral-950/[0.06] dark:bg-neutral-50/[0.08] web:group-hover:bg-neutral-950/[0.12] web:dark:group-hover:bg-neutral-50/[0.15] group-active:bg-neutral-950/[0.18] dark:group-active:bg-neutral-50/[0.22] rounded-full justify-center web:transition-colors web:duration-150 web:ease-out';
const MENU_ICON_ACTIVE_BASE = 'flex shrink-0 items-center bg-primary rounded-full justify-center';
const MENU_ICON_DESTRUCTIVE_BASE = 'flex shrink-0 items-center bg-destructive/10 dark:bg-destructive/15 web:group-hover:bg-destructive/20 web:dark:group-hover:bg-destructive/25 group-active:bg-destructive/25 dark:group-active:bg-destructive/30 rounded-full justify-center web:transition-colors web:duration-150 web:ease-out';
const MENU_TEXT_BASE = 'block w-full font-medium text-secondary-foreground web:group-hover:text-foreground px-2 web:transition-colors web:duration-150 web:ease-out';
const MENU_TEXT_SELECTED_BASE = 'block w-full font-medium text-accent-foreground px-2 web:transition-colors web:duration-150 web:ease-out';
const MENU_TEXT_DESTRUCTIVE_BASE = 'block w-full font-medium text-destructive web:group-hover:text-destructive px-2 web:transition-colors web:duration-150 web:ease-out';

export const settingsElements = {
    conductor: {
        menu: ' w-full items-left justify-center',
        menu_is_dynamic: false,
        // With `menu_is_dynamic`: true keeps the "▾" collapse to desktop widths; below them the tabs
        // stay a horizontally scrolling row. false: collapse at every width.
        menu_dynamic_desktop_only: false,
        // Padding lives on the scroll *content* (w-max), not the overflow parent —
        // otherwise tabs clip at the inset instead of scrolling edge-to-edge.
        // Below lg: a 52px row (8px above and below the pills) plus mb-0.5,
        // 10px from the pills to the end of the header band.
        // The pills' row, inside the tab row's horizontal scroller, which clips both axes: the 10px above and below the
        // 36px pills (a 56px row) are inside it, so the pills' shadows (glass spreads) have room and aren't cut.
        menu_cnt: ' flex-row flex-none w-max gap-2 items-center px-4 py-2.5 ',
        menu_categ_indent: ' pl-8 ',
        topmenu_cnt:
            'w-full px-8 pt-6 items-stretch justify-stretch sticky z-50 t-8 gap-x-8 hidden lg:flex p',
        topmenu_button_variant: 'secondary',
        topmenu_button_variant_active: 'secondary',
        topmenu_button_align: 'start',
        topmenu_button_fullWidth: false,
        topmenu_button_size: 'base',
        topmenu_button_pressed: true,
        left_menu_cnt: '  ',
        cover_base: 'w-full bg-card-surface',
        // The cover's bars (name and actions, tabs) and a section's bar: the page header's chrome on web, translucent
        // card over a blur, as content scrolls under them once they pin. Native keeps the opaque surface.
        cover_bar: 'w-full bg-card-surface web:bg-card/60 web:backdrop-blur-lg',
        // Their lower edge once they pin (compact cover, a section's bar): the page header's shadow, not a border.
        cover_bar_edge: 'border-b border-border/60 web:border-b-0 web:shadow-border-b web:dark:shadow-border-b-deep',
        cover_content:
            'items-center h-full w-full justify-between lg:p-4',
        cover_small: 'mx-auto flex-row items-center ',

        // Where the left column takes over the tab row and the section title (a breakpoint
        // prefix). Keep it equal to the left column's `breakpoint` in `layouts.cols-l-c` and
        // `layouts.cols-l-c-r`, or a width range shows the tabs in neither place.
        hide_top_menu_from: 'lg',
        // Section title + icon next to conductor tabs (TopSidebar).
        show_title: true,
        standalone_context_selector: 'items-center justify-center w-full h-14 px-2',
    },
    dropdown_menu: {
        content_shadow: ' shadow-lg ',
        content_ver: 'flex-col gap-1',
        content_hor: 'flex-row  ',
        item_ver: `${MENU_ITEM_BASE} ${MENU_ITEM_SIZES.regular.item}`,
        item_hor:
            'flex block web:dark:hover:text-white rounded-full web:hover:cursor-pointer text-muted-foreground web:duration-200 outline-none ',
        item_np:
            'flex flex-row web:focus:outline-none items-center justify-between px-1 py-0.5 rounded-lg font-medium text-sm text-muted-foreground  web:hover:cursor-pointer',
        /** Tabs overflow menu — match tab strip item height, padding, hover; text aligned in dropdown-item via item_text_key */
        item_tabs_overflow_sm:
            'group flex w-full min-h-9 h-9 px-3 flex-row items-center rounded-lg font-medium text-secondary-foreground web:hover:bg-muted/80 web:duration-200 web:hover:text-foreground web:cursor-pointer web:focus-visible:outline-2',
        item_tabs_overflow_md:
            'group flex w-full min-h-10 h-10 px-4 flex-row items-center rounded-lg font-medium text-base text-secondary-foreground web:hover:bg-muted/80 web:duration-200 web:hover:text-foreground web:cursor-pointer web:focus-visible:outline-2',
        item_tabs_overflow_lg:
            'group flex w-full min-h-12 h-12 px-6 flex-row items-center rounded-lg font-medium text-lg text-secondary-foreground web:hover:bg-muted/80 web:duration-200 web:hover:text-foreground web:cursor-pointer web:focus-visible:outline-2',
        item_tabs_overflow_text_sm:
            'text-left text-sm font-medium text-secondary-foreground web:group-hover:text-foreground whitespace-nowrap',
        item_tabs_overflow_text_md:
            'text-left text-base font-medium text-secondary-foreground web:group-hover:text-foreground whitespace-nowrap',
        item_tabs_overflow_text_lg:
            'text-left text-lg font-medium text-secondary-foreground web:group-hover:text-foreground whitespace-nowrap',
        item_cnt: 'items-center w-full min-w-0 flex-row',
        item_text_cnt: 'min-w-0 flex-1 flex flex-col self-center justify-center overflow-hidden',
        item_cnt_tabs_overflow: 'items-center w-full flex-row justify-start flex-1',
        /** Label, icon glyph and icon circle change colour together, with the row's hover highlight (150ms ease-out,
            `.neo-menu-highlight` in global.web.css), so nothing in the row swaps ahead of the rest. */
        item_text: `${MENU_TEXT_BASE} ${MENU_ITEM_SIZES.regular.text}`,
        /** The glyph in an item's icon circle (`item_icon`): the label's colour, so both brighten on hover as one. */
        item_icon_glyph: 'text-secondary-foreground web:group-hover:text-foreground web:transition-colors web:duration-150 web:ease-out',
        /** Selected item (current tab / page, picked option): the toggled look — soft accent wash
            (`bg-accent-200/60 dark:bg-accent-900/60`) + `text-accent-foreground`, matching UNA and block menus.
            Its icon circle is the solid primary (`item_icon_active`) with a primary-foreground glyph, so the circle
            still reads on the accent row. */
        item_selected: ' neo-menu-current bg-accent-200/60 dark:bg-accent-900/60 web:hover:bg-accent-200/60 web:dark:hover:bg-accent-900/60 web:active:bg-accent-200/60 web:dark:active:bg-accent-900/60 active:bg-accent-200/60 dark:active:bg-accent-900/60 ',
        item_text_selected: `${MENU_TEXT_SELECTED_BASE} ${MENU_ITEM_SIZES.regular.text}`,
        item_icon_selected: 'text-primary-foreground',
        /** Destructive item (Sign out, Delete): soft red wash, red text, red icon circle stepping up on hover and press. */
        item_destructive: 'neo-menu-destructive web:hover:bg-destructive/10 web:dark:hover:bg-destructive/15 web:active:bg-destructive/15 web:dark:active:bg-destructive/20 active:bg-destructive/15 dark:active:bg-destructive/20 text-destructive web:hover:text-destructive',
        item_text_destructive: `${MENU_TEXT_DESTRUCTIVE_BASE} ${MENU_ITEM_SIZES.regular.text}`,
        item_icon_destructive: `${MENU_ICON_DESTRUCTIVE_BASE} ${MENU_ITEM_SIZES.regular.icon}`,
        item_icon_destructive_glyph: 'text-destructive web:group-hover:text-destructive',
        /** Plain icons (`DropdownMenu plainIcons`, the header's More): a 24px glyph without a circle, 12px from the row's
            side and 8px from the label, as in the header's tabs. The current page's row (`item.current`) is the header's
            current tab: accent-200 at 60% (accent-900 in dark) with an accent-foreground glyph and label, as UNA's. */
        item_plain_icon: 'flex size-6 shrink-0 items-center justify-center ms-1',
        item_plain_icon_size: 24,
        item_plain_current: 'neo-menu-current bg-accent-200/60 dark:bg-accent-900/60',
        item_plain_current_glyph: 'text-accent-foreground',
        /** The tabs' medium label, and their press: the row shrinks to 95% with the sliding highlight (global.web.css). */
        item_plain_text: 'block w-full font-medium text-secondary-foreground web:group-hover:text-foreground px-2 web:transition-colors web:duration-150 web:ease-out text-sm',
        item_plain_text_selected: 'block w-full font-medium text-accent-foreground px-2 web:transition-colors web:duration-150 web:ease-out text-sm',
        item_plain_row: 'neo-menu-plain web:active:scale-95 web:duration-100',
        item_description: 'block w-full text-xs font-normal leading-tight text-pretty text-muted-foreground px-2 break-words',
        item_group_header: 'px-2 pt-3 pb-1',
        item_group_header_first: 'p-2.5',
        item_group_header_text: 'text-xs font-semibold uppercase tracking-wide text-muted-foreground',
        /** A row or group title inside an open group (a popup row with `rows`, see dropdown-menu): its inset. */
        item_nested: 'ps-6',
        /** The chevron at the end of a group row (a disclosure); it turns while the group is open. */
        item_disclosure: 'shrink-0 self-center items-center justify-center w-8 h-8 web:transition-transform web:duration-200 web:ease-out motion-reduce:transition-none',
        item_disclosure_open: 'rotate-180',
        /** Sectioned menus (More): column tracks are set in dropdown-menu. */
        content_sections: 'items-stretch gap-1',
        content_sections_stacked: 'flex-col gap-1 w-full',
        section: 'min-w-0',
        /** Apps launcher waffle — icon above label, no description. */
        content_grid: 'w-full',
        item_grid:
            'group flex w-full min-w-0 min-h-24 flex-col items-center justify-start gap-1.5 rounded-xl px-1 py-2.5 text-secondary-foreground web:hover:bg-muted/80 web:hover:text-foreground web:hover:cursor-pointer web:focus-visible:outline-2 web:transition-colors web:duration-150 web:ease-out',
        item_icon_grid:
            'flex shrink-0 items-center w-12 h-12 bg-muted/50 web:group-hover:bg-border rounded-full justify-center web:transition-colors web:duration-150 web:ease-out',
        item_text_grid:
            'w-full text-center text-xs font-medium leading-tight text-secondary-foreground web:group-hover:text-foreground px-0.5 web:transition-colors web:duration-150 web:ease-out',
        item_icon: `${MENU_ICON_BASE} ${MENU_ITEM_SIZES.regular.icon}`,
        item_icon_active: `${MENU_ICON_ACTIVE_BASE} ${MENU_ITEM_SIZES.regular.icon}`,
        icon_size: MENU_ITEM_SIZES.regular.icon_size, // Default icon size for dropdown menu icons
        /** An item's image (avatar) takes the icon circle's size. */
        item_image: `rounded-full ${MENU_ITEM_SIZES.regular.icon}`,
        /** `DropdownMenu size` (vertical lists): the size-free parts above plus one of `MENU_ITEM_SIZES`. */
        item_ver_base: MENU_ITEM_BASE,
        item_icon_base: MENU_ICON_BASE,
        item_icon_active_base: MENU_ICON_ACTIVE_BASE,
        item_icon_destructive_base: MENU_ICON_DESTRUCTIVE_BASE,
        item_text_base: MENU_TEXT_BASE,
        item_text_selected_base: MENU_TEXT_SELECTED_BASE,
        item_text_destructive_base: MENU_TEXT_DESTRUCTIVE_BASE,
        item_sizes: MENU_ITEM_SIZES,
        // Leading is independent of the web spacing multiplier and the icon size.
        label_leading: 'leading-[1.25rem]',
        // Compact density already scales web spacing. Keep one logical size on web and native.
        item_compact: {
            label_leading: 'leading-[1rem]',
            row: 'min-h-[36px] py-[6px]',
            circle: 'w-[24px] h-[24px]',
            icon_size: MENU_ITEM_SIZES.small.icon_size,
        },
        icon_size_grid: 24,
    },
    modal: {
        fog: ' bg-black/45 dark:bg-black/72 web:backdrop-blur-[2px] ',
        container:
        ' bg-popover overflow-hidden ',
        // A dialog over the dimmed scrim: crisp 1px edge (inset hairline in dark) + deep modal drop and 24px corners,
        // matching UNA's smooth-shadow-modal. A modal that fills the screen has no edge or corners.
        dialog: ' shadow-modal dark:shadow-modal-deep rounded-3xl ',
        dialog_native: ' shadow-modal dark:shadow-modal-deep rounded-3xl ',
        // Native full screen: behind the status bar and the home indicator, the panel's own colour.
        fullscreen_bg: ' bg-popover ',
        content: '',
        // A block's padding (16px) and title (`blocks.u-block-title`).
        header: ' p-4 min-h-14 items-start justify-start border-b border-border/60 ',
        // headerBorder={false} (Sheet on web and Android): the same bar without the line, as the iOS sheet.
        header_plain: ' p-4 min-h-14 items-start justify-start ',
        title: 'text-card-foreground text-lg leading-7 font-semibold tracking-tight',
    },
    cards: {
        // The card surface (bg-card/60) on every size: edge to edge with no outline shadow on
        // mobile, detached and rounded with the outline shadow from sm. Overlays use bg-popover.
        // Corners: 20px (`rounded-card`), as UNA's cards.
        'u-card-list': ' u-card-list bg-card/60 sm:shadow-card-outline sm:dark:shadow-card-outline-deep sm:rounded-card ',
        'u-card-list-padding': 'p-4 sm:rounded-card',
        // Feed posts sit in the page's column beside blocks (the composer, Get started), so they take the block's surface:
        // its outline (shadow-block-outline) and 20px corners (rounded-block), as UNA's timeline posts. Edge to edge on mobile.
        'u-card-feed': ' u-card-list u-card-feed bg-card/60 sm:shadow-block-outline sm:dark:shadow-block-outline-deep sm:rounded-block ',
        'u-card-feed-padding': 'p-4 sm:rounded-block',
        // Profile listings: photo + meta + actions on mobile, card chrome from sm (grid).
        // Mobile: edge-to-edge rows on the card surface, 1px apart (feed cards are 2px), like
        // the Messages and Notifications rows.
        'u-card-list-flush': ' u-card-list u-flush-nav relative isolate mt-px sm:mt-0 bg-card/60 sm:shadow-card-outline sm:dark:shadow-card-outline-deep sm:rounded-card transition-colors duration-200 ease-out active:bg-muted/60 group-active:bg-muted/60 sm:active:bg-muted/60 sm:group-active:bg-muted/60 ',
        'u-card-list-flush-padding': 'px-4 py-2 sm:p-4 sm:rounded-card',
        'u-card-base': 'u-card-base rounded-card bg-card/60 text-card-foreground shadow-card-outline dark:shadow-card-outline-deep ',
        'u-card-padding': 'py-4 ',
        'u-card-header': 'px-4',
        'u-card-icon': ' ',
        'u-card-title': 'font-semibold text-base tracking-tight text-secondary-foreground',
        'u-card-description': 'text-muted-foreground text-sm sm:text-base text-balance',
        'u-card-actions': ' ',
        'u-card-content': 'px-4 ',
        'u-card-footer': 'px-4 gap-1',
    },
    panels: {
        'u-panel-base': ' web:h-full min-w-0 flex-col ',
        // Invisible until hovered. Tailwind v4 applies variants left to right: `hover:before:` is
        // `:hover::before`, while `before:hover:` would be `::before:hover`, which never matches.
        // The line's `group-*` variants need the plain `group` marker PanelHandler puts on the handle.
        'u-panel-handler': 'relative z-1 w-0 web:before:absolute web:before:inset-y-0 web:before:-left-0.5 web:before:-right-0.5 web:before:bg-transparent web:hover:before:bg-accent web:active:before:bg-accent/50 web:before:duration-200 ',
        'u-panel-line':
            'absolute w-px web:h-full web:group-hover:bg-primary/50 web:group-active:bg-primary/50 rounded-full left-0 top-0 ',
        'u-panel-group': ' web:h-full flex ',
    },
    blocks: {
        // Compact density preserves Studio's title tier and leaves the input type scale alone.
        compact: {
            'u-block-title': 'text-foreground text-lg leading-[24px] font-semibold tracking-tight',
            'u-block-title-compact': 'text-foreground text-base leading-[20px] font-semibold tracking-tight',
            'u-block-title-large': 'text-foreground text-xl leading-[28px] font-semibold tracking-tight',
            'u-block-title-icon': 'items-center justify-center size-[24px] flex-none',
            'u-block-title-icon-compact': 'items-center justify-center size-[20px] flex-none',
            'u-block-title-icon-large': 'items-center justify-center size-[28px] flex-none',
            'u-block-header-icon': 'items-center justify-center size-[44px] rounded-lg bg-muted/50 flex-none',
            'u-block-header-icon-compact': 'items-center justify-center size-[40px] rounded-lg bg-muted/50 flex-none',
            'u-block-header-icon-large': 'items-center justify-center size-[48px] rounded-xl bg-muted/50 flex-none',
            glyphSize: { compact: 16, regular: 20, large: 24 },
            'u-block-description': 'text-foreground text-[13px] leading-[18px]',
            'u-block-name-stacked': 'flex-auto min-w-0 gap-[2px]',
            titleGap: 'gap-[6px]',
        },
        'u-block-base':
            ' text-card-foreground gap-block ',
        'u-block-bg':
            ' bg-card/60 shadow-block-outline dark:shadow-block-outline-deep ', // the card at 60%, as on the UNA site and in Studio: white/60, neutral-800/60 in dark
        // 16px on every screen size, like cards. Call sites and blocks that set padding per
        // breakpoint (designbox.padding) can still change it.
        'u-block-pad':
            ' p-block ',
        'u-block-pad-y':
            ' py-block ',
        'u-block-pad-x':
            ' px-block ',
        'u-block-pad-t':
            ' pt-block ',
        // Studio's "Padding" (UNA's `padding_size`): 8px compact, 24px large (20px at compact density). The gap between the title and the
        // content follows it (`u-block-gap-*` replaces the gap of `u-block-base`), as on the site.
        'u-block-pad-compact':
            ' p-block-sm ',
        'u-block-pad-y-compact':
            ' py-block-sm ',
        'u-block-pad-x-compact':
            ' px-block-sm ',
        'u-block-pad-t-compact':
            ' pt-block-sm ',
        'u-block-gap-compact':
            ' gap-block-sm ',
        'u-block-pad-large':
            ' p-block-lg ',
        'u-block-pad-y-large':
            ' py-block-lg ',
        'u-block-pad-x-large':
            ' px-block-lg ',
        'u-block-pad-t-large':
            ' pt-block-lg ',
        'u-block-gap-large':
            ' gap-block-lg ',
        // 20px (`rounded-block`), as UNA's blocks.
        // Blocks take these per breakpoint (lib/responsive-classes.ts), so every prefixed form is named here for
        // Tailwind to find: rounded-block sm:rounded-block lg:rounded-block.
        'u-block-rounded': 'rounded-block',
        // Corners of a block that doesn't set `designbox.rounded`, in layouts that don't say
        // where their padding is (home, profile, post ...). Elsewhere corners follow the page
        // padding: rounded where it keeps the block off the screen edge (block-wrapper.js).
        'u-block-rounded-default': 'sm:rounded-block',
        'u-block-header':
            ' flex-row gap-3  ',
        // A block's header is a row: the header icon, the title over the description, the actions.
        // Header icon (UNA's block "Header icon"): a tile as tall as the title over a description, the 4px gap and one
        // line of the description (20px): 48px for the regular title (24px line), 44px compact (20px line), 56px large
        // (32px line), the avatar and control sizes used elsewhere.
        'u-block-header-icon': 'items-center justify-center w-12 h-12 rounded-lg bg-muted/50 flex-none',
        'u-block-header-icon-size': 24,
        'u-block-header-icon-compact': 'items-center justify-center w-11 h-11 rounded-lg bg-muted/50 flex-none',
        'u-block-header-icon-size-compact': 24,
        'u-block-header-icon-large': 'items-center justify-center w-14 h-14 rounded-xl bg-muted/50 flex-none',
        'u-block-header-icon-size-large': 28,
        // Title icon (UNA's block "Title icon", `icon`): a 24px icon in a 28px box, no background, before the title on its line.
        'u-block-title-icon': 'items-center justify-center w-7 h-7 flex-none',
        'u-block-title-icon-size': 24,
        // Before the header icon: kept for forks that draw BlockIcon themselves.
        'u-block-icon': ' items-center w-9 h-9 justify-center bg-muted/50 rounded-lg text-card-foreground flex-none',
        'u-block-icon-size': 20,
        'u-block-name': ' flex-auto gap-1 ',
        // Titles and descriptions take the page's text colour (foreground), as UNA's block titles (.bx-db-title).
        // text-xl on every screen size; line height = the mini (legacy xs) button height, 28px, so the title lines up with header buttons.
        'u-block-title':
            'text-foreground text-xl leading-7 font-semibold tracking-tight',
        // The title over a description: 4px apart, the regular title on a 24px line.
        'u-block-name-stacked': 'flex-auto min-w-0 gap-1',
        'u-block-title-stacked':
            'text-foreground text-xl leading-6 font-semibold tracking-tight',
        // Studio's "Title size" (UNA's `title_size`): text-base on 24px (compact) or text-2xl on 32px (large) instead of
        // the regular text-xl on 28px. Over a description: 16px on 20px, 20px on 24px, 24px on 32px, so with the 4px gap
        // and the description's 20px line they are as tall as the header icon (44, 48, 56px).
        'u-block-title-compact':
            'text-foreground text-base leading-6 font-semibold tracking-tight',
        'u-block-title-large':
            'text-foreground text-2xl leading-8 font-semibold tracking-tight',
        'u-block-title-stacked-compact':
            'text-foreground text-base leading-5 font-semibold tracking-tight',
        'u-block-title-stacked-large':
            'text-foreground text-2xl leading-8 font-semibold tracking-tight',
        // 14px on a 20px line; it may wrap.
        'u-block-description': 'text-foreground text-sm leading-5',
        'u-block-content': 'gap-0.5 ',  
        'u-block-footer':
            'flex text-card-foreground gap-4',
        // The footer's separator is 16px under the content at every padding size, as on the site (Artificer
        // .bx-db-footer): offset the difference between the regular inset and the current title gap.
        'u-block-footer-offset': 'mt-0',
        'u-block-footer-offset-compact': 'mt-block-sm-offset',
        'u-block-footer-offset-large': 'mt-block-lg-offset',
        // A footer's notice (the terms under a sign-in or join form): small, muted, centred; 12px on an 18px line, as
        // the site's (Artificer .bx-db-footer).
        'u-block-notice': 'w-full text-center web:text-balance text-xs leading-notice text-muted-foreground',
        'u-block-notice-link': 'text-xs leading-notice text-muted-foreground underline web:underline-offset-2',
        'u-block-actions':
            'flex flex-row text-card-foreground gap-2  ',
        // Header "View all" link (small, 36px). -my-1 centres it on the 28px title line without making
        // the header taller; -me-1.5 pulls it 6px toward the content edge (its 12px padding keeps the label
        // inside). max-w-none: the link's own max-w-full would cap it at its narrower margin box and truncate the label.
        'u-block-more-link': '-my-1 -me-1.5 max-w-none',
        'u-block-animate':
            'animate-in fade-in slide-in-from-top-2 duration-200',
    },
   
    tables: {
        // Base
        'u-table-base':
            'w-full border border-border/60 bg-transparent border-collapse overflow-hidden rounded-lg',
        'u-table-header': 'border-border',
        'u-table-body': 'border-border',
        'u-table-footer': 'bg-muted/50 font-medium',
        'u-table-row':
            'flex overflow-hidden flex-row border-border border-b web:transition-colors web:hover:bg-muted/50 web:data-[state=selected]:bg-muted',
        'u-table-head':
            'text-muted-foreground text-left justify-center font-medium flex-1 h-12 px-4 text-sm',
        'u-table-cell':
            ' flex-row items-center text-foreground px-3 text-sm py-2',
        'u-table-head-text':
            'text-muted-foreground font-semibold tracking-tight leading-tight text-sm',
        'u-table-cell-text': 'text-foreground text-sm',
    },
    // Tooltip component styles and configuration
    tooltip: {            
        // Content container (no overflow-hidden to allow arrow to show)
        'tooltip-content': [
            'z-50 rounded-lg px-3 py-2',
            'bg-foreground shadow-lg',
        ].join(' '),
        
        // Text inside tooltip
        'tooltip-text': 'text-background text-sm font-medium',
        
        // Arrow base (rotated square approach - works with NativeWind)
        'tooltip-arrow': 'absolute w-3 h-3 bg-foreground rotate-45',
        
        // Arrow positions per placement
        'tooltip-arrow-bottom': '-top-1 left-1/2 -translate-x-1/2',   // tooltip below trigger
        'tooltip-arrow-top': '-bottom-1 left-1/2 -translate-x-1/2',   // tooltip above trigger
        'tooltip-arrow-left': '-right-1 top-1/2 -translate-y-1/2',    // tooltip left of trigger
        'tooltip-arrow-right': '-left-1 top-1/2 -translate-y-1/2',    // tooltip right of trigger
    }, 
}