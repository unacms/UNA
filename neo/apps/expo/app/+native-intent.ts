import { isCheckoutReturn } from 'app/lib/payment/checkout-params';
import { isCheckoutRunning } from 'app/lib/payment/checkout-state';

/**
 * Links that open the app, before expo-router follows them. The return from Stripe's page is not a place to go to
 * while the checkout that opened it is waiting (Android sends it to both): the member stays on the page they paid from.
 */
export function redirectSystemPath({ path, initial }: { path: string; initial: boolean }): string | null {
    if (!initial && isCheckoutRunning() && isCheckoutReturn(path)) return null;
    return path;
}
