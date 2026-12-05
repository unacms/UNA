/**
 * Pure helpers for default page layout suppression and 403/404 recovery CTAs.
 * Kept free of React / RN imports so `node --test` can run them directly.
 */

export type RecoveryAction = {
    id: string;
    href: string;
    labelKey: string;
    style: 'prominent' | 'bordered' | 'borderless';
};

/**
 * Whether UNA page data holds at least one non-empty block in `elements`.
 * Cells may be arrays or plain objects keyed by index/id.
 */
export function hasPageBlocks(data: { elements?: unknown } | null | undefined): boolean {
    const elements = data?.elements;
    if (!elements || typeof elements !== 'object') return false;

    for (const cell of Object.values(elements as Record<string, unknown>)) {
        if (!cell) continue;
        if (Array.isArray(cell)) {
            if (cell.some((block) => block != null)) return true;
        } else if (typeof cell === 'object') {
            if (Object.values(cell as Record<string, unknown>).some((block) => block != null)) return true;
        }
    }
    return false;
}

/**
 * Whether `components/page-layout/default.js` should render its `<PageTitle>` and
 * block wrapper. When a custom static landing page (`components_<uri>`) replaces
 * a page that has no UNA blocks (and no error status), suppress the empty wrapper
 * and orphan `<PageTitle>` below the static page.
 */
export function shouldRenderDefaultPageBody(
    data: { elements?: unknown; page_status?: unknown } | null | undefined,
    hasStaticOverride: boolean,
): boolean {
    if (!hasStaticOverride) return true;
    if (data?.page_status) return true;
    return hasPageBlocks(data);
}

/**
 * Recovery CTAs for the 403 ("not allowed") page. Guests get Sign in and Sign up
 * alongside Home; signed-in members get Home.
 */
export function getNotAllowedActions(isGuest: boolean): RecoveryAction[] {
    if (isGuest) {
        return [
            { id: 'sign-in', href: '/login', labelKey: 'Log In', style: 'prominent' },
            { id: 'sign-up', href: '/create-account', labelKey: 'Sign Up', style: 'bordered' },
            { id: 'home', href: '/', labelKey: 'Go to the home page', style: 'borderless' },
        ];
    }
    return [
        { id: 'home', href: '/', labelKey: 'Go to the home page', style: 'bordered' },
    ];
}
