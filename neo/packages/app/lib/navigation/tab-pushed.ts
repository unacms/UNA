/**
 * Pages pushed onto a tab's stack (page.tsx screens) and tabs marked to reset when their stack is focused
 * next (`native.tab_reset_on_return`). Leaf module, no app imports: keys come canonical (`/tab0`), see
 * tab-history.ts, which wraps these with `parseTabKey`.
 */

const pushedScreensByTab = new Map<string, number>();
const pushedUrlsByTab = new Map<string, string[]>();
const resetOnFocusTabs = new Set<string>();

/** A pushed page while mounted; returns its cleanup. */
export function registerPushedKey(key: string, url?: string | null) {
    pushedScreensByTab.set(key, (pushedScreensByTab.get(key) ?? 0) + 1);
    if (url) pushedUrlsByTab.set(key, [...(pushedUrlsByTab.get(key) ?? []), url]);
    return () => {
        pushedScreensByTab.set(key, Math.max(0, (pushedScreensByTab.get(key) ?? 1) - 1));
        if (!url) return;
        const urls = [...(pushedUrlsByTab.get(key) ?? [])];
        const at = urls.lastIndexOf(url);
        if (at !== -1) urls.splice(at, 1);
        pushedUrlsByTab.set(key, urls);
    };
}

export function hasPushedKey(key: string) {
    return (pushedScreensByTab.get(key) ?? 0) > 0;
}

export function pushedUrlsOf(key: string): string[] {
    return pushedUrlsByTab.get(key) ?? [];
}

export function markResetOnFocusKey(key: string) {
    resetOnFocusTabs.add(key);
}

/** True once per mark. */
export function consumeResetOnFocusKey(key: string) {
    return resetOnFocusTabs.delete(key);
}

/**
 * A screen of the tab got focus: true once per mark, whichever screen it is (a pushed page, or the tab's
 * first screen that a switch by URL put on top), so a mark never outlives one focus of its tab.
 */
export function takeResetOnFocus(key: string | null, isFocused: boolean) {
    return !!key && isFocused && consumeResetOnFocusKey(key);
}

/** Every mark (viewer change). */
export function clearResetOnFocusKeys() {
    resetOnFocusTabs.clear();
}

/**
 * How Back (`native.back_to_home_tab`) opens the Home tab, as a press on its tab button does:
 * - `mark-and-root`: pages are pushed over Home and `tab_reset_on_return` is on: Home is marked, and the screen
 *   of Home that gets focus pops its stack and opens the feed (expo-screen);
 * - `root`: a listed page is open in Home, or with `tab_reset_on_return` Home can go back: its root;
 * - `last`: the page Home was left on.
 */
export function homeReturnAction({ resetOnReturn, hasPushed, shouldReset, canGoBack = false }: {
    resetOnReturn: boolean;
    hasPushed: boolean;
    shouldReset: boolean;
    canGoBack?: boolean;
}): 'mark-and-root' | 'root' | 'last' {
    if (resetOnReturn && hasPushed) return 'mark-and-root';
    if (shouldReset || (resetOnReturn && canGoBack)) return 'root';
    return 'last';
}
