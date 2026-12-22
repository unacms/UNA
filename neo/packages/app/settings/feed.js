

export const settingsFeed = {
    feed: {
        feed_container: 'relative flex-auto mx-auto w-full max-w-3xl  ',
        show_html: false,
        // The feeds and their switcher follow UNA's "Timeline view" menu (Studio > Navigation, the items on for the
        // apps), as the site's do; false keeps `list` and `default_feed` below, which also apply to a UNA that sends none.
        follow_una: true,
        default_feed: 'foryou',
        // web: post modal opened from the feed keeps the feed URL (+ #fi=<post>) so reload reopens it over the feed; false = address bar shows the post URL
        modal_hash: false,
        // web: a post page (layout `uri`) is shown only as the feed popup, under its own single URL. A direct load
        // draws the ?bg= page (the page the popup was opened on) or `feed_url` under it; a guest gets an empty page,
        // and closing goes to `guest_close_url`. `show_bg`: add ?bg=<page under the popup> to the post URL, so a
        // reload draws that page under it. false/null: off.
        item_direct_modal: false, // e.g. { uri: 'item', feed_url: '/home', guest_close_url: '/', show_bg: true }
        list: [
            { name: 'foryou', icon: 'Sparkle', title: 'For you', showTitle: true },
            // { name: 'account', icon: 'Binoculars', title: 'Following', showTitle: true },
            // { name: 'hot', icon: 'Flame', title: 'Hot', showTitle: true },
            // { name: 'public', icon: 'Egg', title: 'Public', showTitle: true },
            // { name: 'channels', icon: 'Hash', title: 'News', showTitle: true },
        ],
        units: {
            bx_market: 'MarketView',
            bx_ads: 'AdView',
            bx_groups: 'GroupView',
            bx_events: 'GroupView',
            bx_courses: 'GroupView',
            bx_spaces: 'GroupView',
            bx_polls: 'PollView',
            bx_posts: 'PostsView',
        },
        actions_menu: {
            show_action: true, // show action part or not
            show_counter: false, // show counter part or not
            show_combined: true, // leave true
            button_show_title_from_size: '',
            button_full_width: false,
            button_size: 'sm',
            button_variant: 'text',
            menu_width: '',
            button_rounded: false,
            justify_items: 'start',
            menu_gap: 'gap-1',
            bare_items: true,
            no_gap_between_buttons: false, // is false no gap between buttons + right margin, is true  gap between buttons + no margin
        },
        counters_menu: {
            show_action: false,
            show_counter: true,
            show_combined: true,
            menu_width: '',
            button_variant: 'default', // bordered: a counter is a small button, its fill lines it up with the card's edges
            rounded: true,
            button_size: 'xs',
            button_rounded: true, // capsules
            justify_items: 'end',
            no_gap_between_buttons: false,
            counter_button_class: '', // row gap spaces visible counters; zero-count widgets return null with no wrapper
            menu_item_spacing: '',
            menu_gap: 'gap-1.5',
            bare_items: true,
        },
        /*
        FOR COMBINED BUTTONS SHOULD BE SET IN THE FOLLOWING WAY:
        , actions_menu : {
            show_action: true,
            show_counter: true,
            show_combined: true,
            }

        */
    },
}