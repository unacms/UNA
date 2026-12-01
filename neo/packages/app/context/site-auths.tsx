import { createContext, useContext, useEffect, type ReactNode } from 'react';
import { Platform } from 'react-native';
import { atom, useAtomValue, useSetAtom } from 'jotai';
import { appSetting } from 'app/lib/util';

/**
 * The other sign-in methods UNA turns on (Studio: the connect apps and their settings), as the page sends them in
 * `auths` (BxBaseServiceLogin::serviceGetAuthsApi). `app` is what an app needs to sign in with the method on its
 * own, null when it can't; NEO shows the methods whose `app.type` it implements: `google` (its own token sign-in)
 * and `redirect` (a sign-in on UNA's pages handed over to the app, `app/lib/auth-handoff`).
 */
export type SiteAuth = {
    name: string;
    title: string;
    icon?: string;
    url?: string;
    app: ({ type: string } & Record<string, unknown>) | null;
};

export type GoogleClientIds = {
    web_client_id?: string;
    ios_client_id?: string;
    android_client_id?: string;
};

/** The page's list while the page renders (SSR included). `undefined`: no page here, or a UNA that sends no list. */
const SiteAuthsContext = createContext<SiteAuth[] | undefined>(undefined);

/** The last page's list, for the sign-in window, which opens outside the page's tree. Set after the page mounts. */
const lastSiteAuthsAtom = atom<SiteAuth[] | undefined>(undefined);

function readAuths(pageData: unknown): SiteAuth[] | undefined {
    const auths = (pageData as { auths?: unknown } | null | undefined)?.auths;
    return Array.isArray(auths) ? (auths.filter((a) => a && typeof a === 'object') as SiteAuth[]) : undefined;
}

export function SiteAuthsProvider({ pageData, children }: Readonly<{ pageData: unknown; children: ReactNode }>) {
    const auths = readAuths(pageData);
    const setLast = useSetAtom(lastSiteAuthsAtom);
    useEffect(() => {
        if (auths !== undefined) setLast(auths);
    }, [auths, setLast]);

    return <SiteAuthsContext.Provider value={auths}>{children}</SiteAuthsContext.Provider>;
}

/** The sign-in methods UNA turns on, or `undefined` when UNA sends none (an older UNA): the app's own settings apply then. */
export function useSiteAuths(): SiteAuth[] | undefined {
    const fromPage = useContext(SiteAuthsContext);
    const last = useAtomValue(lastSiteAuthsAtom);
    return fromPage ?? last;
}

/**
 * Google's client IDs: from UNA's Google Connect app when UNA sends its sign-in methods, so the button shows only
 * while that app is on and configured; from the app's own `auth.google` setting with an older UNA.
 */
export function useGoogleClientIds(): GoogleClientIds | null {
    const auths = useSiteAuths();
    if (auths === undefined) {
        const own = appSetting('auth', 'google');
        return own && typeof own === 'object' ? (own as GoogleClientIds) : null;
    }
    const google = auths.find((a) => a.app?.type === 'google')?.app as GoogleClientIds | undefined;
    return google ?? null;
}

/**
 * The methods the apps sign in with through UNA's own pages (`app.type: 'redirect'`, `app.start_url`): the connect apps
 * that hand the sign-in over to the app (BxDolAuthHandoff), Facebook, LinkedIn, X and the like.
 */
export function useRedirectAuths(): SiteAuth[] {
    const auths = useSiteAuths();
    return (auths || []).filter((a) => a.app?.type === 'redirect' && typeof a.app.start_url === 'string' && a.app.start_url !== '');
}

/** The client ID this platform signs in with, '' when there is none. */
export function googleClientIdForPlatform(ids: GoogleClientIds | null): string {
    if (!ids) return '';
    return (
        Platform.select({
            ios: ids.ios_client_id,
            android: ids.android_client_id,
            default: ids.web_client_id,
        }) || ''
    );
}
