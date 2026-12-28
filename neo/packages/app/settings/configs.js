

export const settingsConfigs = {
    native: {
        // A link to the bare site address (config.app_url, with or without '/') opens in the in-app
        // browser instead of the app's home page; on Android in the Custom Tabs browser, so an App
        // Link site doesn't ask "Chrome or this app". false: it is the in-app path '/'.
        bare_site_url_external: false,
        app_version_pages: ['about'], // page uris that show the native app version + build at the bottom
        enable_screens: true, //OLD appSetting('layout', 'native_enable_screens')
        lazy_tabs_preload_delay: 1000, // ms after the first page shows before tabs not opened yet render in the background (0 = at once)
        disable_screenshots: false, // OLD appSetting('layout', 'disable_screenshots')
        show_tabs_non_logged: true, // OLD appSetting('layout', 'show_nav_non_logged_native')
        bluetooth: false, //OLD appSetting('layout', 'bluetooth')
        bluetooth_device_name_prefix: 'NEO', //OLD appSetting('layout', 'bluetooth_device_name_prefix')
        check_version: 'optional', // variants: [no, required, optional]
        collapsible_header: true,
        // A page pushed onto a tab's stack (Settings or Documentation from the dashboard, a post from
        // the feed) shows a back button in its header; tab roots never do. Swiping back works either way.
        backbutton_in_header: true,
        // Page uris (UNA page `uri`) that show the header back button on
        // native even when `backbutton_in_header` is off.
        backbutton_in_header_path: ['item'],
         // Paths not stored in tab back-stack (repeat tab tap / header back). String prefix or { prefix }, { regex } on path without query.
        tab_history_exclude: [],
        // Pages a tab drops when it is entered again from another tab: its button opens the tab's root in
        // one tap, and the Home (feed) tab always opens the feed. Same rule format as tab_history_exclude.
        // [] = off: a tab opens on the page it was left on.
        tab_reset_on_return: [],
        // iOS: conductor tab lists lift their content above the keyboard (ScrollView
        // automaticallyAdjustKeyboardInsets). false: the list leaves it to the page's own keyboard handling.
        tab_list_keyboard_insets: false,
        // Android Back at the root of a tab goes to the Home (feed) tab; only Back on the Home root closes
        // the app. false: Back at a tab root closes the app.
        back_to_home_tab: false,
        allow_font_scaling: true,
        // With allow_font_scaling on: the largest system font scale native text follows (e.g. 1.35, about
        // the top of the regular iOS Text Size slider). null or 0 = no cap.
        max_font_scale: null,
        // The font scale profile badge texts follow at most (1 = never larger). null = as other text.
        badge_max_font_scale: null,
        // Expo UI NeoButton (iOS SwiftUI / Android Material).
        expo_ui_buttons: true,
        // System tab bar (expo-router NativeTabs). Requires expo_ui_buttons.
        // false = JS tab bar while Expo UI buttons can stay on.
        expo_native_tabs: true,
        // Text under tab bar icons (web mobile footer + native JS / NativeTabs).
        // false = icon-only. Per-tab empty `title` still hides that label.
        tab_labels: true,
        // Tab drawn as the viewer's avatar (web mobile footer + native): 'profile', the own-profile
        // ({profile}) item, or 'dashboard'. A menu without a profile item uses the dashboard.
        tab_avatar: 'profile',
        // The viewer's menu, opened from the Menu button at the start of the header of a tab's first page: their
        // profile and the profile switcher (a guest: Log In and Sign Up), UNA's site panel menu (`menus.objects.panel`)
        // and the language, theme and sounds preferences. A sheet on an iPhone, a glass panel on an iPad, a drawer
        // on Android. Guests then get no menu button at the header's end.
        drawer: { member: true, guest: true },
    },
    urls: {
        embeds: '/oembed.php?html=1&a=get_link&l=',
        embeds_new: 'system/get_url_info/TemplServicePages&params[]=',
        // Bento grid: saves the tiles (block id, content id, content module follow) and gives a picture's address (file id).
        page_block_data_save: 'system/set_page_block_data/TemplServicePages&params[]=',
        page_block_image_data: 'system/get_page_block_image_data/TemplServicePages&params[]=',
        cmts: 'system/get_data_api/TemplCmtsServices',
        feed_item: 'bx_timeline/get/&params[]=',
    },
    cache: {
        // In-memory page / conductor / wiki caches.
        // Forks without the key keep caching on (`!== false`).
        enable_web: true,
        enable_native: true,
        // Next server cache for UNA get_page_by_request (seconds). 0 disables.
        // Viewer-keyed; person/org profiles keep a slightly longer window so
        // list → profile prefetch is reused on click.
        una_page_ttl: 20,
        una_page_profile_ttl: 30,
        // Next server cache for what every guest's first page needs (guest menus, analytics
        // settings), per UNA backend and language (seconds). 0 asks UNA on every page.
        una_shared_ttl: 60,
    },
    dashboard: {
        url: '/dashboard',
        // UNA's Settings page, which lists every settings page (email, password, notifications ...);
        // empty hides the dashboard's link.
        settings_url: '/settings',
        switch_theme: true,
        modules_list: [
            'friends',
            'followers',
            'bx_ads',
            'bx_forum',
            'bx_posts',
            'bx_events',
            'bx_groups',
            'bx_organizations',
            'bx_spaces',
        ],
    },
    notifications: {
        url: '/notifications-view', 
        count_in_title: true, 
        show_plain_text: true,
        // Notification url paths that only UNA shows (e.g. ['/site-admin'] for reported content):
        // such a notification opens on UNA in a new window instead of inside NEO.
        backend_paths: [],
        // Push notifications (app/lib/push). The provider is a key of `pushProviders`; '' turns push off.
        // OneSignal reads its app id from `config.api_keys.onesignal` (ONE_SIGNAL_API_KEY).
        push_provider: 'onesignal',
        // NEO's own dialog (`push_prompt` molecule) asks a member to turn notifications on, then the
        // system asks. false: never ask (members who allowed them stay linked to their device).
        push_prompt: true,
        // How long after a member's first page of a visit the dialog shows. null: two minutes, or the
        // older `onesignal_prompt_delay_ms` where a project still sets it.
        push_prompt_delay_ms: null,
        // How long "Not now" keeps the dialog away on that device.
        push_prompt_snooze_days: 14,
    },
    messenger: {
        url: '/messenger', 
        // Desktop: Enter sends the message (Shift+Enter is a new line). false: Enter is a new line.
        submit_on_enter_desktop: true,
        back_button: false, 
        // UNA counts every talk with unread messages, also ones the inbox doesn't list, so the bubble
        // may never reach 0. true: opening the messenger clears the bubble (like notifications), and it
        // then shows only talks that got unread messages after that visit.
        clear_badge_on_visit: false,
    },
    // Floating Agent for UNA operators (`user.operator`). Which agent, and the rest of
    // the block flags, come from the server (`get_block_ai_agent_operator`). These
    // keys are the float's own chrome: `enabled: false` hides it; `show_history`
    // is off because the panel is too narrow for a "Chats" list (the page block
    // still follows the server's `show_history`).
    ai: {
        operator_agent: { enabled: true, show_history: true },
        // A tapped quick reply: 'chips' = the highlighted button is the answer (no user bubble);
        // 'bubble' = the answer is also posted as the user's bubble.
        quick_reply_display: 'chips',
        // The time of each message next to its author's name (the bubble look; the chat look always shows it).
        show_message_time: false,
    },
    // Web smart app banner (iOS Safari meta + Android custom bar). Empty apple_app_id = no iOS meta.
    smart_app_banner: {
        apple_app_id: '',
        apple_app_argument: '',
        play_store_url: '',
        app_icon_url: '',
    },
    // Native app: ask for a store rating (iOS SKStoreReviewController / Google Play In-App Review).
    // Off until the store ids are set. The OS decides whether the dialog shows (iOS: 3 times a year)
    // and never reports the rating. The prompt is requested when any threshold is reached, then not
    // again before `cooldown_days`.
    store_review: {
        ios_app_id: '',          // App Store id, e.g. '6499588007'
        android_package: '',     // Play Store package, e.g. 'com.example.app'
        thresholds: {
            session: 10,         // app starts, or returns after `session_gap_min` in background
            post: 1,             // posts published
            notification: 0,     // opened notifications that match `notifications`; 0 = not counted
        },
        cooldown_days: 90,
        session_gap_min: 30,
        // Notifications that count, each { type, url_contains } (both optional, all given must match),
        // e.g. { type: 'bx_timeline', url_contains: '/view-post/' }.
        notifications: [],
        // Add "Rate the app" ({rate_app}) to the account menu, above Sign out.
        // A {rate_app} item from UNA's menu works the same way.
        account_menu: true,
    },
}