import { CryptoDigestAlgorithm, digest, getRandomBytes } from 'expo-crypto';
import { base64Url } from './url';
import type { PkcePair } from './pkce.types';

/** A PKCE pair from expo-crypto (Hermes has no Web Crypto digest). */
export async function createPkcePair(): Promise<PkcePair> {
    const verifier = base64Url(getRandomBytes(48));
    const hash = await digest(CryptoDigestAlgorithm.SHA256, new TextEncoder().encode(verifier));
    return { verifier, challenge: base64Url(new Uint8Array(hash)) };
}
