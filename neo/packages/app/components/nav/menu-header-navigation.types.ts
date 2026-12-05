/**
 * Props of the `menu_navigation` header-toolbar component (`header_toolbar` item `props`).
 * The web / Android popup passes the rest to its NeoButton trigger.
 */
export type MenuHeaderNavigationProps = {
    /** Trigger icon (Lucide name). */
    image?: string;
    /** Legacy name for `image`. */
    startDecorator?: string;
    accessibilityLabel?: string;
    /** Legacy name for `accessibilityLabel`. */
    alt?: string;
    /**
     * Guests below `sm`: Log In and Sign Up in the menu too, for a toolbar that has no
     * Log In button of its own there.
     */
    auth?: boolean;
    /** Include a Search entry that opens the global search window when the mobile header omits Search. */
    showSearch?: boolean;
    /** The page's URL path (without the leading slash) and UNA URI, to mark its row as the current one. */
    url?: string;
    uri?: string;
    [key: string]: unknown;
};
