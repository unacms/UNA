import AsyncStorage from '@react-native-async-storage/async-storage';
import * as WebBrowser from 'expo-web-browser';
import { APP_ORIGIN, APP_URL, UNA_URL } from 'app/config';
import { fetcher } from 'app/lib/fetcher';
import { unaAppPath } from 'app/lib/navigation/una-app-path';
import { checkoutReturnUrl, finalizeQuery, isCheckoutPaid, type CheckoutOrder } from './checkout-params';
import { isCheckoutRunning, setCheckoutRunning } from './checkout-state';

/**
 * Stripe checkout in the iOS and Android apps: Stripe's own page, the one the site shows, in the system's
 * in-app browser. UNA makes the session (`stripe_v3_create_session_api` with `app_return`), Stripe's page comes
 * back to `neo://app/payment/complete`, and the app finishes the checkout with the member's session, as the site does.
 */

/** `message` is UNA's answer, which asking again doesn't change; '' when it didn't answer (no network). */
export type CheckoutResult = { status: 'paid'; url: string } | { status: 'cancelled' } | { status: 'error'; message: string };

/** `paid`: Stripe's page said the payment is made, so it must be finished and not paid again. */
type PendingCheckout = CheckoutOrder & { sessionId: string; at: number; paid?: boolean };

/**
 * The checkout under way. Kept on the device: Android may close the app while the browser is in front, and a payment
 * already made has to be finished at the next start (`resumeCheckout`).
 */
const STORAGE_KEY = 'payment:checkout:v1';
/** How long Stripe keeps a session open. */
const PENDING_MS = 24 * 60 * 60 * 1000;

type ApiBlock = { type?: string; data?: unknown };

/** The text of UNA's `msg` answer, '' when it isn't one. */
function messageOf(data: unknown): string {
    const msg = Array.isArray(data) ? (data as ApiBlock[]).find((item) => item?.type === 'msg')?.data : null;
    return typeof msg === 'string' ? msg : '';
}

/** UNA may name its page by the site's or the web app's full address; the app opens it by its path. */
function pagePath(url: string): string {
    return unaAppPath(url, UNA_URL) ?? (APP_URL ? unaAppPath(url, String(APP_URL)) : null) ?? url;
}

const remember = (pending: PendingCheckout) => AsyncStorage.setItem(STORAGE_KEY, JSON.stringify(pending)).catch(() => {});
const forget = () => AsyncStorage.removeItem(STORAGE_KEY).catch(() => {});

/**
 * Tells UNA to check the session with Stripe and give what was paid for. The checkout is forgotten once UNA
 * answers; without an answer it stays to be finished later. Safe to repeat: UNA takes a payment once.
 */
async function finalize(pending: PendingCheckout): Promise<CheckoutResult> {
    const res = await fetcher(`/api.php?r=bx_payment/initialize_checkout_api&${finalizeQuery(pending, pending.sessionId)}`);
    const url = res?.data?.url;
    const message = messageOf(res?.data);
    if (url || message) await forget();
    return url ? { status: 'paid', url: pagePath(String(url)) } : { status: 'error', message };
}

async function pay(order: CheckoutOrder): Promise<CheckoutResult> {
    const returnUrl = checkoutReturnUrl(String(APP_ORIGIN));
    const params = JSON.stringify({ type: order.payment_type, seller_id: order.seller_id, items: order.items, app_return: returnUrl });
    const res = await fetcher(`/api.php?r=bx_payment/stripe_v3_create_session_api&params[]=${encodeURIComponent(params)}`);
    const { url, sessionId } = res?.data ?? {};
    if (!url || !sessionId) return { status: 'error', message: messageOf(res?.data) };

    const pending: PendingCheckout = { ...order, sessionId, at: Date.now() };
    await remember(pending);

    // Ephemeral: iOS doesn't ask to "sign in" with the site before a payment.
    const session = await WebBrowser.openAuthSessionAsync(url, returnUrl, { preferEphemeralSession: true });
    if (session.type === 'success') {
        if (!isCheckoutPaid(session.url, returnUrl)) {
            await forget();
            return { status: 'cancelled' };
        }
        await remember({ ...pending, paid: true });
        return finalize(pending);
    }

    // The browser closed by hand may have been closed after the payment, so UNA is asked then too.
    const result = await finalize(pending);
    return result.status === 'error' ? { status: 'cancelled' } : result;
}

/** Opens Stripe's page for the order and finishes the checkout once it is paid. A payment left unfinished goes first. */
export async function payInApp(order: CheckoutOrder): Promise<CheckoutResult> {
    const unfinished = await resumeCheckout();
    if (unfinished) return unfinished;

    setCheckoutRunning(true);
    try {
        return await pay(order);
    } finally {
        setCheckoutRunning(false);
    }
}

/**
 * Finishes a checkout that ended without an answer from UNA; null when there is none, it runs now or it was not paid.
 * @param paid the app was opened by Stripe's page after the payment
 */
export async function resumeCheckout(paid = false): Promise<CheckoutResult | null> {
    if (isCheckoutRunning()) return null;
    let pending: PendingCheckout | null = null;
    try {
        pending = JSON.parse((await AsyncStorage.getItem(STORAGE_KEY)) || 'null');
    } catch {
        // nothing readable is nothing to finish
    }
    if (!pending?.sessionId || Date.now() - pending.at > PENDING_MS) return null;
    if (paid && !pending.paid) {
        pending = { ...pending, paid: true };
        await remember(pending);
    }
    const result = await finalize(pending);
    return result.status === 'error' && !pending.paid ? null : result;
}
