const SCHEME_LESS_IPV4 = /^\d{1,3}(?:\.\d{1,3}){3}$/;
const SCHEME_LESS_DOMAIN = /\.(?:[a-z]{2,}|xn--[a-z0-9-]+)$/i;

/**
 * Whether `str` is an HTTP(S) URL or a bare host/domain (`example.com/path`).
 * Rejects integer/short-IPv4 strings (e.g. `"2966"`, `"1.5"`) that WHATWG
 * `new URL('https://' + value)` normalizes into dotted IPv4 hostnames.
 */
export function isUrl(str: unknown): boolean {
    if (typeof str !== 'string' || !str.trim()) return false;

    const value = str.trim();
    if (/\s/.test(value)) return false;

    // 1. Explicit scheme (e.g. https://..., http://..., javascript:..., mailto:...).
    // A bare `host:port` like `example.com:8080/app` has a dot before `:` and is handled in step 2.
    if (/^[a-z][a-z\d+-]*:/i.test(value)) {
        try {
            const url = new URL(value);
            return url.protocol === 'http:' || url.protocol === 'https:';
        } catch {
            return false;
        }
    }

    // 2. Scheme-less host/domain — try adding https://
    const rawHost = (value.split(/[/?#]/)[0] ?? '').replace(/:\d+$/, '');
    if (!SCHEME_LESS_DOMAIN.test(rawHost) && !SCHEME_LESS_IPV4.test(rawHost)) {
        return false;
    }
    try {
        const url = new URL('https://' + value);
        return url.hostname.includes('.');
    } catch {
        return false;
    }
}
