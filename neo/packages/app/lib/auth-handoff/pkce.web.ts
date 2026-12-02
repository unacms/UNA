import { base64Url } from './url';
import type { PkcePair } from './pkce.types';

/** A PKCE pair from the browser's Web Crypto. */
export async function createPkcePair(): Promise<PkcePair> {
    const verifier = base64Url(crypto.getRandomValues(new Uint8Array(48)));
    const digest = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(verifier));
    return { verifier, challenge: base64Url(new Uint8Array(digest)) };
}
