/**
 * Addresses of UNA's sign-in hand-off (BxDolAuthHandoff): a connect app's sign-in runs on UNA's pages and sends the
 * browser back to the app's `/auth/complete` with a one-time code, which the app exchanges with its PKCE verifier.
 * Pure functions, so `node --test` runs them without the app.
 */

/** The page of the app that takes the code; UNA accepts no other path. */
export const HANDOFF_RETURN_PATH = '/auth/complete';

/** How long a started sign-in waits for its code, as on UNA (BxDolAuthHandoff::PENDING_TTL). */
export const HANDOFF_PENDING_MS = 30 * 60 * 1000;

/** The return address for an app origin: `https://neo.example` or `neo://app`, without a trailing slash. */
export function handoffReturnUrl(origin: string): string {
    let end = origin.length;
    while (end > 0 && origin[end - 1] === '/') end--;
    return origin.slice(0, end) + HANDOFF_RETURN_PATH;
}

/** The method's start address with the return address and the PKCE challenge. */
export function handoffStartUrl(startUrl: string, returnUrl: string, challenge: string): string {
    const [base, hash = ''] = startUrl.split('#', 2);
    const sep = base!.includes('?') ? '&' : '?';
    const query = `return=${encodeURIComponent(returnUrl)}&challenge=${encodeURIComponent(challenge)}`;
    return base + sep + query + (hash ? '#' + hash : '');
}

/** The code UNA put on the return address, null when the address isn't the return address or has none. */
export function handoffCodeFromUrl(url: string, returnUrl: string): string | null {
    if (!url.startsWith(returnUrl + '?')) return null;
    const match = /[?&]code=([0-9a-f]{64})(?:&|#|$)/.exec(url);
    return match ? match[1]! : null;
}

/** Base64url without padding (RFC 4648 section 5), the form PKCE uses. */
export function base64Url(bytes: Uint8Array): string {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
    let out = '';
    for (let i = 0; i < bytes.length; i += 3) {
        const b0 = bytes[i]!;
        const b1 = i + 1 < bytes.length ? bytes[i + 1]! : 0;
        const b2 = i + 2 < bytes.length ? bytes[i + 2]! : 0;
        out += alphabet[b0 >> 2];
        out += alphabet[((b0 & 3) << 4) | (b1 >> 4)];
        if (i + 1 < bytes.length) out += alphabet[((b1 & 15) << 2) | (b2 >> 6)];
        if (i + 2 < bytes.length) out += alphabet[b2 & 63];
    }
    return out;
}
