import { Platform } from 'react-native';
import { APP_ORIGIN } from 'app/config';
import { fetcher } from 'app/lib/fetcher';
import { sessionCacheGet, sessionCacheSet } from 'app/lib/util/storage';
import { createPkcePair } from './pkce';
import { HANDOFF_PENDING_MS, handoffCodeFromUrl, handoffReturnUrl, handoffStartUrl } from './url';

export { handoffCodeFromUrl } from './url';

/**
 * Sign-in with a connect app whose sign-in runs on UNA's pages (Facebook, LinkedIn, X ...): UNA's
 * `{type: 'redirect'}` methods. The app opens the method's `start_url` with its return address and a PKCE
 * challenge; after the provider, UNA sends the browser back to `/auth/complete?code=...` (BxDolAuthHandoff),
 * and the app exchanges the code with the verifier it kept (`system/auth_code_exchange`). The verifier never
 * leaves the app, so a code someone else got, or sent to this app, signs nobody in.
 */

/** A sign-in this tab (web) or this app run (native) started and has not finished. */
type PendingHandoff = { verifier: string; returnUrl: string; method: string; at: number };

const STORAGE_KEY = 'auth-handoff';

/** The address UNA sends the code to: this site's `/auth/complete`, or `neo://app/auth/complete` in the apps. */
export function appReturnUrl(): string | null {
    if (Platform.OS === 'web')
        return typeof window === 'undefined' ? null : handoffReturnUrl(window.location.origin);
    return APP_ORIGIN ? handoffReturnUrl(String(APP_ORIGIN)) : null;
}

/** The address to open for a method's start, keeping the verifier for the exchange; null without a return address. */
export async function startHandoff(startUrl: string, method: string): Promise<{ url: string; returnUrl: string } | null> {
    const returnUrl = appReturnUrl();
    if (!returnUrl) return null;

    const { verifier, challenge } = await createPkcePair();
    const pending: PendingHandoff = { verifier, returnUrl, method, at: Date.now() };
    sessionCacheSet(STORAGE_KEY, pending);
    return { url: handoffStartUrl(startUrl, returnUrl, challenge), returnUrl };
}

/** The started sign-in, once: whoever takes it does the exchange (on Android both the auth session and the deep link see the code). */
export function takePendingHandoff(): PendingHandoff | null {
    const pending = sessionCacheGet(STORAGE_KEY) as PendingHandoff | null;
    if (!pending) return null;
    sessionCacheSet(STORAGE_KEY, null);
    if (typeof pending.verifier !== 'string' || typeof pending.returnUrl !== 'string') return null;
    return Date.now() - Number(pending.at) <= HANDOFF_PENDING_MS ? pending : null;
}

export type HandoffResult = { ok: true } | { ok: false; error: string };

type ApiBlock = { type?: string; data?: unknown };

/** Exchange the code UNA sent for a session (the session cookie comes with the answer). */
export async function exchangeHandoffCode(code: string, pending: PendingHandoff): Promise<HandoffResult> {
    // The code goes in the POST body, never in a URL that ends up in logs.
    const body = new FormData();
    body.append('params[]', JSON.stringify({ code, verifier: pending.verifier, return: pending.returnUrl, remember: true }));
    const result = await fetcher(['/api.php?r=system/auth_code_exchange/TemplServiceLogin', null, body]).catch(() => null);

    const items: ApiBlock[] = Array.isArray(result?.data) ? result.data : [];
    if (items.some((item) => item?.type === 'redirect')) return { ok: true };

    const msg = items.find((item) => item?.type === 'msg')?.data;
    return { ok: false, error: typeof msg === 'string' ? msg : '' };
}

/** Take the code from a return address and exchange it; `null` when there is nothing to finish here. */
export async function completeHandoffFromUrl(url: string): Promise<HandoffResult | null> {
    const pending = takePendingHandoff();
    if (!pending) return null;
    const code = handoffCodeFromUrl(url, pending.returnUrl);
    if (!code) return { ok: false, error: '' };
    return exchangeHandoffCode(code, pending);
}

/** Exchange a code the return page got; `null` when this tab or app run started no sign-in (a code it didn't ask for). */
export async function completeHandoff(code: string): Promise<HandoffResult | null> {
    const pending = takePendingHandoff();
    if (!pending) return null;
    if (!/^[0-9a-f]{64}$/.test(code)) return { ok: false, error: '' };
    return exchangeHandoffCode(code, pending);
}
