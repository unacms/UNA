import { HEADER_CENTER_DEFAULT } from '../lib/header-layout.ts';

export const settingsLayout = {
    layout: {
        body: ' bg-background ',
        defaults: {
            theme: 'auto',
            lang: 'en',
            feed_unit: 'default',
        },
        // The home feed's cards: `default` (full posts) or `small` (a short preview and a thumbnail). Labels: `feed_unit_<id>`.
        // WIP: restore 'small' here when compact cards are ready. This also gates saved preferences.
        avaliable_feed_units: ['default'],
        avaliable_langs: ['auto', 'en', 'ru', 'es', 'de', 'fr'],
        screen: ' w-full  ',


      

        max_width: ' w-full flex-auto web:h-full  ',
        page_content_width_default: ' w-full max-w-8xl  ',
        // Web: the page's width, which `max-w-8xl` follows. null: UNA's Designer, per page layout and audience
        // (`page_width` of the page JSON); a CSS length ('88rem') or 'full' sets it for every page.
        page_width: null,
        // Web: the page's layout. null: UNA's, per page and audience (`header.layout` of the page JSON); 'standard'
        // never shows the Application layout's sidebar, 'application' shows it on every page.
        page_layout: null,
        
        page_content_width:{
            layout_1_column_thin: 'w-full max-w-md',
            layout_1_column_half: 'w-full max-w-4xl',
            chat: 'w-full',
            // Page URI or layout name. Forks override in customization/settings.js.
            'tasks-home': 'w-full',
            task: 'w-full',
            'view-task': 'w-full',
        },
        page_content_padding: ' p-4 ',
        page_content_padding_default: ' p-4 ',
        // Per-layout padding tiers for `responsiveClasses` (same values as UNA page `config.padding`).
        // Missing key → `page_content_padding_default`. `[]` = off. `true` = all breakpoints.
        // UNA `config.padding` still wins when the page sends it.
        page_content_padding_layouts: {
            chat: [],
        },
        page_content_gap: ' gap-4 ',
        page_content_gap_default: ' sm:gap-4 ',
       
        max_width_landing: 'w-full max-w-8xl ',
        max_width_block: ' max-w-8xl ',
       
        // Lists from 40rem sit 16px in (with the items' 8px padding), as the side panels do;
        // narrower lists run their cards to the edges.
        padding_content: ' @list-sm/list:m-2',
        feed_container: ' w-full flex-1 max-w-3xl sm:p-4 mx-auto ',
        post_container: ' max-w-3xl w-full flex-1 bg-card text-card-foreground rounded-2xl p-3 sm:py-4 lg:my-4 mx-auto ', // for hor = max-w-screen-xl, for ver = max-w-screen-lg

        search: true,
        // Phones: the header's global Search opens Explore, the apps' search page (its field and chips, featured content until a search)
        search_explore: true,
        /**
         * The site footer (PageFooter). Its width, as UNA's Designer sets it per page layout and audience (Designer >
         * Settings > Page, header and footer) and sends it with each page (`footer`; lib/header-layout.ts). null
         * follows UNA; a fork can fix it for the app: `page` (as wide as the page's content, its separator included)
         * or `full` (the window).
         */
        footer: {
            width: null,
            // The footer's box at each width: `page` is as wide as the page's content (`page_content_width_default`)
            // with its 16px sides, from desktop width; phones and tablets keep the footer across the screen.
            content_width: { page: 'mx-auto lg:max-w-8xl lg:px-4', full: '' },
            // The footer's row (its separator and links) in that box: at `page` the box has the side padding.
            content: { page: 'lg:px-0', full: '' },
        },
        // The site footer at the end of pages in the iOS / Android apps (PageFooter). Off: the tab bar
        // holds the pages and the member menu the footer's links. Web always shows it.
        native_page_footer: false,
        sidebar_search: true,
        extended_search: true,
        apps: true,
        // The desktop header's More also lists the launcher's apps (`menu_items.objects.launcher`, UNA's homepage
        // grid). Off by default: More holds only the site menu's items that don't fit, as on UNA's site.
        apps_in_more: false,
        add_menu: true,
        show_profile_info: true,
        tooltips: true,
        hide_header_for_non_logged: false,
        hide_header_for_all: false,
        card_animation_duration: 100,
        background_image_color: '', 
        background_image: '', 
        background_image_dark: '', 

        /** Interface sounds (Cuelume cues, `app/lib/sound`). Users can turn them off in their settings; false turns them off for everyone. */
        sounds: true,
        tab_sounds: false,

        show_login_modal: 0,
        //redirect_on_forbidden: '/home',
        lock_unconfirmed: true,
        allow_create_new_profile: true,

        button_style_for_actions: 'secondary',

        share_text: '',
        // The logo in the header: true draws the site's own logo and mark from UNA (Studio > Designer, sent with every
        // page as `logo`), with UNA's artwork where the site has none; false always draws UNA's artwork. A fork with
        // its own logo component replaces `logo` in customization/static.js instead.
        logo_from_una: true,
        default_icon_stroke_width: 2,
        tablet_mode_from: 'lg',
        show_tabbar_on_mobile_non_logged: false,

        header: {
            // Below lg the header shows the logo's mark in a glass button; false: the full logo link at every width.
            logo_mark_below_lg: true,
            // Members on phones and tablets: true shows the logo on every page, before the page title and in place
            // of the section's icon; false keeps it to Home (the tab bar's Home is their way back).
            logo_for_members: false,
            // The mark and its two insets fill the regular button at each density.
            logo: {
                regular: { height: 36, inset: 4 },
                compact: { height: 32, inset: 2 },
            },
            container: ' w-full z-50 header-fixed web:fixed native:absolute native:top-0 native:left-0 native:right-0  web:top-0  web:transition-[transform,background-color,border-color] web:duration-300 web:ease-in-out ',
            /**
             * Color wash behind glass chrome. Applied as an overlay that
             * extends `fade_extend` below the measured header.
             */
            fade: 'bg-linear-to-b from-background to-background/0',
            /** Extra px the color wash extends below the header. */
            fade_extend: 0,
            /**
             * Native wash where `fade_blur` is off (Android): solid through the
             * header, easing out over `extend` px below it — like the iOS blur —
             * so content scrolling underneath (chat) doesn't show through the
             * title row. `extend` is visual only (lists keep `fade_extend`).
             * null falls back to `fade` / `fade_extend`.
             */
            fade_native: { className: 'bg-linear-to-b from-background from-75% to-background/0', extend: 16 },
            /**
             * iOS: progressive blur instead of the `fade` wash, like native
             * bars — a SwiftUI material masked by an eased gradient (fully
             * blurred for `hold` of the height, then eases out). `extend` = px
             * past the header. `tint` = opacity of `bg-background` over the
             * material per scheme (dark `thin` alone reads as `bg-card`).
             * null keeps the `fade` wash.
             */
            // Transparency knobs: `opacity` (peak strength, blur + tint) is the
            // gentlest; `material` (ultraThin → thick), `hold`, `tint` also help.
            fade_blur: { material: 'thin', hold: 0.5, opacity: 0.8, extend: 16, tint: { dark: 0.75 } },
            /** Optional. When set (non-blank), appended to `container` while scrollY > 0 (full-width bar: shadow, border, etc.). */
            container_scrolled: ' shadow-none ',
            // The card surface (bg-card/60) like blocks; the blur only once the page scrolls under it.
            // Each side keeps its own edge inset (content_left ps-4, content_right pe-4); the gap spaces the sides from each
            // other, so no two paddings stack between them. From `lg`, with the site menu between them, the sections are 8px
            // apart (gap-2), as the tabs and the toolbar's buttons, and the logo's side keeps 16px more (lg:pe-4), as UNA's
            // header (_page_toolbar.html): a menu at the end stands 8px from the actions, one at the start 24px from the logo's side,
            // which holds the logo with the page title or a context switcher (their own gap-3 is not changed).
            content: ' items-center justify-between gap-4 lg:gap-2 h-16 lg:bg-card/60 lg:shadow-border-b dark:lg:shadow-border-b-deep mx-auto w-full ',
            /** Optional. When set (non-blank), applied to header content only while scrollY > 0. If unset, legacy `content_pinned_fixed` behavior is unchanged. */
            // On web below `lg`, give the floating header the card fill, hairline border and blur once scrolled so pages with `band={false}` do not overlap scrolled body text.
            content_scrolled: ' web:bg-card/80 lg:bg-card/60 web:shadow-border-b web:dark:shadow-border-b-deep web:backdrop-blur-lg ',
            content_pinned_fixed: '  ',
            // Shrinks (the page title truncates) so the actions on the right keep their room.
            content_left: 'min-w-0 shrink ps-4 lg:pe-4 gap-3',
            // The site menu's bar, from `lg`: as wide as its tabs, up to `menu_max_width` and to the room between the
            // logo and the actions; its tabs sit at its start, its middle or its end (`content_center_align`), as
            // UNA's Designer places the main menu. 44px high, the tabs' height: before the fit is measured the row
            // wraps and shows its first line only (components/nav/menu-top.tsx).
            content_center: HEADER_CENTER_DEFAULT,
            content_right: ' items-end flex-none pe-4 gap-3',
            // The sides from `lg`, per place of the main menu, web only. A side that grows takes the room the bar
            // leaves, never less than its own content. In the middle both grow, so they are equal while the header
            // has the room and the bar is centred on the header; when it has not, the wider side keeps its content,
            // the other takes the rest and the bar fills what is left between them. From `2xl`, while the header row
            // (`@container/header`, page-header-parts.js) is 66rem or wider, a centred menu has sides of at least 20rem
            // each besides their 16px padding (`min-w-84`; UNA's site: min-w-80 in its header's px-4 from 64rem of
            // content, _page_toolbar.html), so the bar is centred on the header whatever the logo and the actions are.
            // A narrower page-width header (Designer allows 480px) keeps its sides flexible and the room for the menu.
            content_left_align: { start: '', center: 'web:lg:flex-1 web:lg:min-w-max web:2xl:@min-[66rem]/header:flex-none web:2xl:@min-[66rem]/header:min-w-84', end: 'web:lg:flex-1 web:lg:min-w-max' },
            content_right_align: { start: 'web:lg:flex-1 web:lg:min-w-max', center: 'web:lg:flex-1 web:lg:min-w-max web:2xl:@min-[66rem]/header:flex-none web:2xl:@min-[66rem]/header:min-w-84', end: '' },
            // The widest the main menu's bar gets, in px; null for no limit (it then takes all the room between the
            // logo and the actions, and is centred on the header only when all its tabs fit). The fit counts with it:
            // tabs that don't fit in it go under More. 768 (Tailwind's max-w-3xl, 48rem), as UNA's site
            // (.bx-ti-menu .bx-inline-smenu-main in Artificer's general.css).
            menu_max_width: 768,
            /**
             * The header's width and the main menu's place, as UNA's Designer sets them per page layout (Designer >
             * Settings > Header) and sends them with each page (`header`; lib/header-layout.ts). null follows UNA; a
             * fork can fix either for the app: width `page` or `full`, align `start`, `center` or `end`.
             */
            width: null,
            align: null,
            // The header's row at each width: `page` is as wide as the page's content (`page_content_width_default`).
            content_width: { page: 'lg:max-w-8xl', full: '' },
            // The tabs in the bar per place (components/nav/menu-top.tsx).
            content_center_align: { start: 'justify-start', center: 'justify-center', end: 'justify-end' },
            // The current page's tab: a line under it (none by default; e.g. 10px under the 44px tabs, on the bottom
            // edge of the 64px header: 'absolute -bottom-2.5 left-0 h-0.5 rounded-full flex-none bg-ring') and the fill
            // behind it, which slides from tab to tab: the accent row of UNA's current tab and More's current row
            // (accent-200 at 60%, accent-900 in dark; Artificer tailwind.css `#bx-toolbar .bx-menu-main`).
            active_item_indicator: '',
            active_item_indicator_bg: 'absolute bottom-0 left-0 h-11 w-full overflow-hidden rounded-xl flex-none bg-accent-200/60 dark:bg-accent-900/60',
            /**
             * Band behind the header at rest on phones and tablets (below lg): part of the
             * content, so it scrolls away with it while the header's glass buttons stay.
             * A fork can give it a brand colour, e.g. 'bg-accent-500 lg:bg-transparent'.
             */
            band: 'bg-card/60 lg:bg-transparent',
            /**
             * Whether pages show the band unless they say otherwise. Off: a page opts in with
             * `<PageHeaderOptions band />` (the member feed does), and every other page gets
             * the floating buttons over its own background. A fork that wants the band on
             * most pages sets it to true; landing pages keep it off with `band={false}`.
             */
            band_by_default: false,
            /**
             * Colour scheme of the header's buttons and page title while they rest on the band
             * (iOS: SwiftUI glass chrome and labels; web: the buttons' colour tokens; the title
             * through Uniwind's ScopedTheme). On web a selected button (the active tab) takes the
             * opposite scheme, so it stands out from the band. 'auto' picks by the band colour's
             * contrast (white or dark labels, whichever reads better); 'light' | 'dark' set it;
             * null keeps the app's scheme. The app's scheme also applies once the header floats
             * over content, and at widths where `band` resolves to no fill (`lg:bg-transparent`).
             */
            band_scheme: null,
        },
        /**
         * iOS: native progressive blur behind bottom composers (post comments,
         * messenger / agent) and in-panel overlay headers, instead of their
         * `bg-linear-to-* … to-transparent` wash — same shape as
         * `header.fade_blur` (`hold` is measured from the anchored edge;
         * `extend` is unused, the containers carry their own fade run-up).
         * null keeps the wash.
         */
        footer_fade_blur: { material: 'thin', hold: 0.45, opacity: 0.8, tint: { dark: 0.75 } },
        /**
         * iOS NativeTabs: native blur behind the floating tab bar on tab
         * screens, matching `header.fade_blur`. Height = the tab screen's bottom
         * safe-area inset (home indicator + tab bar, 83pt on iPhone 15 Pro) +
         * `extend`. null leaves only the system edge effect.
         */
        tabbar_fade_blur: { material: 'thin', hold: 0.5, opacity: 0.8, extend: 44, tint: { dark: 0.75 } },
        vertical: {
            blocks: [
                /*  {
                    name: 'system/profile_menu/TemplServiceProfiles',
                    showTitle: false,
                    showBg: false,
                },*/
            ],
        },
        external_scripts: [],
    },
    layouts: {
        '/': {
            // For the splash screen (home page when not logged in)
            max_width: '',
        },
        '/login': {
            max_width: '',
        },
        '/create-account': {
            max_width: '',
        },
        // UNA's Sign up page (two columns: the picture and the words, and the form): its columns
        // keep UNA's widths, with no handle to drag between them, and its blocks keep their gap on
        // phones too, where the form's card comes under the words. Used while UNA sends no config
        // for the page; a project's own entry replaces it.
        'create-account': {
            sizable: false,
            gap: true,
        },
        copilot: {
            layout: 'chat',
        },
        // Default layout for `/search-keyword` when UNA's `sys_search_keyword` has no `config_api`
        // (keeps the search input box visible on the results page).
        'search-keyword': {
            layout: 'navigator_search',
        },
        // Matches UNA's layout_top_area_bar_content_bar.html:
        // < md: 1 column (center 100%); md: 2 columns (left 25%, center 75%, right drops);
        // >= lg: 3 columns (left 25%, center 50%, right 25%).
        home: {
            adjustable: false,
            sizable: false,
            cells: {
                left: {
                    defaultSize: 0,
                    minSize: 0,
                    maxSize: 25,
                    breakpoint: 'md',
                    responsive: {
                        md: {
                            defaultSize: 25,
                            minSize: 25,
                            maxSize: 25,
                        },
                        lg: {
                            defaultSize: 25,
                            minSize: 25,
                            maxSize: 25,
                        },
                        xl: {
                            defaultSize: 25,
                            minSize: 25,
                            maxSize: 25,
                        },
                        '2xl': {
                            defaultSize: 25,
                            minSize: 25,
                            maxSize: 25,
                        },
                    },
                },
                center: {
                    defaultSize: 100,
                    minSize: 50,
                    maxSize: 100,
                    responsive: {
                        md: {
                            defaultSize: 75,
                            minSize: 75,
                            maxSize: 75,
                        },
                        lg: {
                            defaultSize: 50,
                            minSize: 50,
                            maxSize: 50,
                        },
                        xl: {
                            defaultSize: 50,
                            minSize: 50,
                            maxSize: 50,
                        },
                        '2xl': {
                            defaultSize: 50,
                            minSize: 50,
                            maxSize: 50,
                        },
                    },
                },
                right: {
                    defaultSize: 0,
                    minSize: 0,
                    maxSize: 25,
                    breakpoint: 'lg',
                    responsive: {
                        lg: {
                            defaultSize: 25,
                            minSize: 25,
                            maxSize: 25,
                        },
                        xl: {
                            defaultSize: 25,
                            minSize: 25,
                            maxSize: 25,
                        },
                        '2xl': {
                            defaultSize: 25,
                            minSize: 25,
                            maxSize: 25,
                        },
                    },
                },
            },
        },
        wiki: {
            adjustable: false,
            sizable: true,
            'panel-line': 'bg-border/0 web:hover:bg-accent-foreground/60 w-1 duration-300',
            cells: {
                left: {
                    defaultSize: 0,
                    minSize: 0,
                    maxSize: 25,
                    // Nav is primary — show from lg; TOC waits for xl.
                    breakpoint: 'lg',
                    responsive: {
                        lg: {
                            defaultSize: 25,
                            minSize: 25,
                            maxSize: 25,
                        },
                        xl: {
                            defaultSize: 25,
                            minSize: 25,
                            maxSize: 25,
                        },
                        '2xl': {
                            defaultSize: 20,
                            minSize: 15,
                            maxSize: 25,
                        },
                    },
                },
                center: {
                    defaultSize: 100,
                    minSize: 50,
                    maxSize: 100,
                    responsive: {
                        lg: {
                            defaultSize: 75,
                            minSize: 75,
                            maxSize: 75,
                        },
                        xl: {
                            defaultSize: 50,
                            minSize: 50,
                            maxSize: 50,
                        },
                        '2xl': {
                            defaultSize: 60,
                            minSize: 40,
                            maxSize: 70,
                        },
                    },
                },
                right: {
                    defaultSize: 0,
                    minSize: 0,
                    maxSize: 35,
                    breakpoint: 'xl',
                    responsive: {
                        xl: {
                            defaultSize: 25,
                            minSize: 25,
                            maxSize: 25,
                        },
                        '2xl': {
                            defaultSize: 20,
                            minSize: 15,
                            maxSize: 30,
                        },
                    },
                },
            },
        },
        chat: {
            adjustable: true,
            sizable: true,
            cells: {
                left: {
                    defaultSize: 30,
                    minSize: 20,
                    maxSize: 40,
                    breakpoint: 'lg',
                },
                center: { defaultSize: 70, minSize: 40, maxSize: 80 },
            },
        },
        'cols-c': {
            adjustable: true,
            sizable: true,
            cells: {

                center: { defaultSize: 100, minSize: 50, maxSize: 100 },
            },
        },
        'cols-l-c-r': {
            adjustable: true,
            sizable: true,
            cells: {
                left: {
                    defaultSize: 25,
                    minSize: 20,
                    maxSize: 30,
                    breakpoint: 'lg',
                },
                center: { defaultSize: 50, minSize: 40, maxSize: 60 },
                right: {
                    defaultSize: 25,
                    minSize: 20,
                    maxSize: 30,
                    breakpoint: 'xl',
                },
            },
        },
        // A left column beside the content, as UNA's bar_left layout (template/layout_bar_left.html, md:w-1/3):
        // a third of the page at every width, so a Search tab's form is as wide as on the site.
        'cols-l-c': {
            adjustable: true,
            sizable: true,
            cells: {
                left: {
                    defaultSize: 33.33,
                    minSize: 15,
                    maxSize: 40,
                    breakpoint: 'lg',
                },
                center: { defaultSize: 66.67, minSize: 60, maxSize: 85 },
            },
        },
        // Discussions pages match UNA's layout_top_area_bar_left / layout_bar_left (2 columns:
        // left Categories from md / 768px + full-width discussions column), keeping Categories
        // aligned across Overview, Home, and Category views and in sync with bx_forum_categories
        // (hidden on phone) and bx_forum_categories_hor (hidden on tablet/desktop).
        discussions: {
            adjustable: true,
            sizable: true,
            cells: {
                left: {
                    defaultSize: 33.33,
                    minSize: 15,
                    maxSize: 40,
                    breakpoint: 'md',
                },
                center: { defaultSize: 66.67, minSize: 60, maxSize: 85 },
            },
        },
        'discussions-home': {
            adjustable: true,
            sizable: true,
            cells: {
                left: {
                    defaultSize: 33.33,
                    minSize: 15,
                    maxSize: 40,
                    breakpoint: 'md',
                },
                center: { defaultSize: 66.67, minSize: 60, maxSize: 85 },
            },
        },
        'discussions-category': {
            adjustable: true,
            sizable: true,
            cells: {
                left: {
                    defaultSize: 33.33,
                    minSize: 15,
                    maxSize: 40,
                    breakpoint: 'md',
                },
                center: { defaultSize: 66.67, minSize: 60, maxSize: 85 },
            },
        },
        'cols-c-r': {
            adjustable: true,
            sizable: true,
            cells: {
                center: { 
                    defaultSize: 60, 
                    minSize: 50, 
                    maxSize: 70,
                    responsive: {
                        '2xl':{
                            defaultSize: 70,
                            minSize: 65,
                            maxSize: 75,
                            breakpoint: 'xl',
                        }
                    }
                },
                right: {
                    defaultSize: 40,
                    minSize: 30,
                    maxSize: 50,
                    breakpoint: 'lg',
                    responsive: {
                        '2xl':{
                            defaultSize: 30,
                            minSize: 25,
                            maxSize: 35,
                            breakpoint: 'xl',
                        }
                    }
                },
            },
        },
    }
}