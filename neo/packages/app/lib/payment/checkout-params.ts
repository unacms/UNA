/**
 * Stripe checkout of UNA's payments module: the parameters both the site and the apps send.
 * Pure functions, so `node --test` runs them without the app.
 */

/** The page of the app Stripe's page comes back to; UNA accepts no other path (BxPaymentModule::APP_RETURN_PATH). */
export const CHECKOUT_RETURN_PATH = '/payment/complete';

/** What is paid for, as UNA's checkout answers name it. */
export type CheckoutOrder = { payment_type: string; seller_id: string | number; items: string };

/** The return address for an app origin (`neo://app`), without a trailing slash. */
export function checkoutReturnUrl(origin: string): string {
    let end = origin.length;
    while (end > 0 && origin[end - 1] === '/') end--;
    return origin.slice(0, end) + CHECKOUT_RETURN_PATH;
}

/** Whether Stripe's page came back with the payment made (`cancel`: the member left it). */
export function isCheckoutPaid(url: string, returnUrl: string): boolean {
    return url.startsWith(returnUrl + '?') && /[?&]status=success(?:&|#|$)/.test(url);
}

/** A link is the return address of a payment page, whatever the app's own scheme. */
export function isCheckoutReturn(url: string): boolean {
    return /^[a-z][a-z0-9+.-]*:\/\/[^/?#]+\/payment\/complete(?:[?#]|$)/i.test(url);
}

export function itemsToParam(items: unknown): string {
    if (Array.isArray(items)) return items.join('&');
    return items == null ? '' : String(items);
}

/** UNA's page the member sees after the payment, when UNA names none. */
export function defaultRedirectPath(paymentType: string): string {
    return paymentType === 'recurring' ? '/payment-sbs-list-my' : '/payment-cart-history';
}

/** The query that finishes a paid checkout; `redirect` is base64, as UNA's `urlEncode`. */
export function finalizeQuery({ payment_type, seller_id, items }: CheckoutOrder, sessionId: string): string {
    const params = [payment_type, seller_id, 'stripe_v3', items, btoa(defaultRedirectPath(payment_type))];
    return params.map((p) => `params[]=${encodeURIComponent(p)}`).join('&') + `&session_id=${encodeURIComponent(sessionId)}`;
}
