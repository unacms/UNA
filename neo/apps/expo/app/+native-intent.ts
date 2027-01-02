import { isShareIntent } from 'app/lib/navigation/shared-message';
import { isCheckoutReturn } from 'app/lib/payment/checkout-params';
import { isCheckoutRunning } from 'app/lib/payment/checkout-state';

/**
 * Links that open the app, before expo-router follows them. The return from Stripe's page is not a place to go to
 * while the checkout that opened it is waiting (Android sends it to both): the member stays on the page they paid from.
 */
export async function redirectSystemPath({ path, initial }: { path: string; initial: boolean }): Promise<string | null> {
    if (!initial && isCheckoutRunning() && isCheckoutReturn(path)) return null;
    if (isShareIntent(path)) {
        try {
            const { receiveShare } = await import('../receive-share');
            return receiveShare();
        } catch {
            // Older native binaries do not contain ExpoSharing.
            return '/';
        }
    }
    return path;
}
