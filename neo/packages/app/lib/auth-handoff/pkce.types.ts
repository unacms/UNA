/** A PKCE pair (RFC 7636, S256): the verifier the app keeps and the challenge it sends with the start. */
export type PkcePair = { verifier: string; challenge: string };
