import { Platform } from 'react-native';
import i18n from 'i18next';
import { appSetting, UNA_URL, APP_URL, APP_ORIGIN, MULTITENANT } from 'app/config';
import { xhrRequest } from 'app/lib/xhr-request';

/**
 * UNA request: an `/api.php?r=…` path, or a tuple
 * `[path, token?, body?, origin?, headers?, onResponse?]` (body → POST, e.g. FormData).
 */
export type FetcherRequest =
    | string
    | [
        path: string,
        token?: string | null,
        data?: BodyInit | null,
        origin?: string | null,
        headers?: Record<string, string>,
        callback?: (response: Response) => void,
    ];

export type FetchOptions = {
    /** Abort the request (throws an `AbortError` with `aborted: true`). */
    signal?: AbortSignal;
    /** Per-attempt timeout; defaults to `config.fetch_timeout_ms`. */
    timeoutMs?: number;
    /**
     * Attempts on a network error; defaults to 3 for GET, 1 for POST. A timeout is not
     * retried: the server got the request and is still working on it, so sending it again
     * only adds load (PHP keeps running an aborted request to the end).
     */
    maxAttempts?: number;
    /** Don't log failures to the console. */
    silent?: boolean;
    /** Report request body progress (0..1); sends over XMLHttpRequest instead of `fetch`. */
    onUploadProgress?: (fraction: number) => void;
    /** Let the request outlive the page (`fetch` keepalive), e.g. a hit sent as the page is hidden. */
    keepalive?: boolean;
};

/**
 * Which NEO client sends a request (`X-Neo-Platform`: web, ios, android), so UNA records
 * site actions (sign-ups, posts, comments) with the right platform. Native always sends it.
 * Web sends it only when the request stays on its own origin (the `/api` proxy) or runs on
 * the server: in a cross-origin browser request a custom header needs a CORS preflight,
 * which older UNA versions don't allow for this header.
 */
function neoPlatformHeader(host: string): string | null {
    if (Platform.OS === 'ios' || Platform.OS === 'android') return Platform.OS;
    if (Platform.OS !== 'web') return null;
    if (typeof window === 'undefined') return 'web';
    const origin = window.location.origin;
    return host === origin || host.startsWith(origin + '/') ? 'web' : null;
}

let analyticsVisitorId = '';

/**
 * The analytics visitor id this device keeps when UNA's analytics uses persistent visitor
 * ids ('' otherwise), set by the analytics tracker. Sent as `X-Analytics-Vid` where
 * `X-Neo-Platform` is, so a sign-up or another site action joins this device's visit. Never
 * from the web server: one module instance serves every viewer there.
 */
export function setAnalyticsVisitorId(id: string): void {
    analyticsVisitorId = id;
}

function analyticsVisitorHeader(neoPlatform: string | null): string | null {
    if (!analyticsVisitorId || !neoPlatform) return null;
    if (Platform.OS === 'web' && typeof window === 'undefined') return null;
    return analyticsVisitorId;
}

/**
 * Percent-encodes what a URL can't hold as it is (`[`, `]`, `{`, `"`, spaces, non-ASCII
 * text) and a `%` that starts no escape, and leaves `%XX` escapes alone.
 *
 * Native `fetch` (expo/fetch) turns the string into a Swift `URL`. Since iOS 17 an
 * invalid string is encoded as a whole, `%` included, so `params[]=%7B…` reaches UNA as
 * `params%5B%5D=%257B…` and the JSON in it no longer decodes. Browsers and Android keep
 * valid escapes; a URL that is already valid gets the same treatment on iOS.
 */
export function escapeUrl(url: string): string {
    return url
        .replace(/%(?![0-9A-Fa-f]{2})/g, '%25')
        .replace(/[^A-Za-z0-9\-._~:/?#@!$&'()*+,;=%]/gu, (c) => encodeURIComponent(c));
}

type AbortErrorLike = Error & { aborted?: boolean };

/** Hears UNA requests that failed on the server (analytics: `http` errors). */
export type ServerErrorListener = (status: number, path: string) => void;

let serverErrorListener: ServerErrorListener | null = null;

export function setServerErrorListener(listener: ServerErrorListener | null): void {
    serverErrorListener = listener;
}

/**
 * UNA answers a service's own error (`{error, code}`: access denied, not found, a form
 * error) with HTTP 500 too, so only a failure counts: a body that isn't UNA's JSON (a PHP
 * fatal, a gateway error) or an error the service itself marks 5xx.
 */
function noteServerError(status: number, mixed: FetcherRequest, body: any): void {
    if (!serverErrorListener) return;
    if (body && typeof body === 'object' && 'error' in body && !(Number(body.code) >= 500)) return;
    try {
        serverErrorListener(status, Array.isArray(mixed) ? mixed[0] : mixed);
    } catch {
        // a listener never breaks a request
    }
}

const USE_PROXY_WEB = appSetting('config', 'use_proxy_web'); 
const USE_PROXY_NATIVE = appSetting('config', 'use_proxy_native');
const FETCH_TIMEOUT_MS: number = appSetting('config', 'fetch_timeout_ms') || 15000;

/**
 * The address a request to the UNA API starts with, from the proxy settings (web: same-origin
 * `/api` when `use_proxy_web`; native: UNA itself, or `APP_URL/api` when `use_proxy_native`).
 */
export function apiPrefix(useProxy = false): string {
    if (Platform.OS != 'web' && USE_PROXY_NATIVE) return APP_URL + "/api";
    if ((Platform.OS === 'web' && USE_PROXY_WEB) || useProxy) {
        const webBaseUrl = typeof window !== 'undefined' ? window.location.origin : APP_URL;
        return MULTITENANT ? webBaseUrl : webBaseUrl + "/api";
    }
    return UNA_URL;
}

/** Call the UNA API and parse JSON (`{}` when the body isn't JSON). */
export async function fetcher (mixed: FetcherRequest, useProxy = false, fetchOptions: FetchOptions = {}): Promise<any> {
    const prefix = apiPrefix(useProxy);

    const r = await fetcherRaw(prefix, mixed, fetchOptions).then(async (r) => {
        let a: any;
        try {
            a = await r.json();
        } catch (error: any) {
            a = {};
        }
        if (r.status >= 500) noteServerError(r.status, mixed, a);
        return a;
    });

    return r;
}

async function fetcherRawOnce(
    url: string,
    { data, headers, callback, signal, timeoutMs, onUploadProgress, keepalive }: {
        data?: BodyInit | null;
        headers: Record<string, string>;
        callback?: (response: Response) => void;
        signal?: AbortSignal;
        timeoutMs?: number;
        onUploadProgress?: (fraction: number) => void;
        keepalive?: boolean;
    },
): Promise<Response> {
    const controller = new AbortController();
    const timeout = timeoutMs ?? FETCH_TIMEOUT_MS;
    const onExternalAbort = () => controller.abort();
    if (signal?.aborted) {
        const err: AbortErrorLike = new Error('Aborted');
        err.name = 'AbortError';
        err.aborted = true;
        throw err;
    }
    signal?.addEventListener('abort', onExternalAbort);
    const timer = setTimeout(() => controller.abort(), timeout);

    try {
        const r = data && onUploadProgress
            ? await xhrRequest(url, {
                method: 'POST',
                body: data,
                headers,
                withCredentials: true,
                signal: controller.signal,
                onUploadProgress,
            })
            : await fetch(url, {
                method: data ? 'POST' : 'GET',
                body: data ? data : null,
                headers: headers,
                cache: 'no-store',
                credentials: 'include', // Set to true on UNA side - Access-Control-Allow-Credentials
                signal: controller.signal,
                ...(keepalive ? { keepalive: true } : null),
            });
        if (callback)
            callback(r);
        return r;
    } catch (error: any) {
        if (error?.name === 'AbortError') {
            if (signal?.aborted) {
                const err: AbortErrorLike = new Error('Aborted');
                err.name = 'AbortError';
                err.aborted = true;
                throw err;
            }
            throw new Error('Timeout');
        }
        throw error;
    } finally {
        clearTimeout(timer);
        signal?.removeEventListener('abort', onExternalAbort);
    }
}

/** Low-level fetch with retries; returns the raw `Response`. */
export async function fetcherRaw(host: string, mixed: FetcherRequest, fetchOptions: FetchOptions = {}): Promise<Response> {
    let path: string;
    let token: string | null | undefined;
    let data: BodyInit | null | undefined;
    let origin: string | null | undefined;
    let headers: Record<string, string> | undefined;
    let callback: ((response: Response) => void) | undefined;

    if (Array.isArray(mixed)){
        [path, token, data, origin, headers, callback] = mixed;
    }
    else {
        path = mixed;
    }
    // A copy: the caller's object may be reused for other requests.
    headers = { ...headers };

    // add token and origin headers when necessary
    if (token)
        headers['Authorization'] = 'Bearer ' + token;
    if (origin)
        headers['Origin'] = origin;
    else if ('web' !== Platform.OS)
        headers['Origin'] = APP_ORIGIN;
    const neoPlatform = neoPlatformHeader(host);
    if (neoPlatform && !headers['X-Neo-Platform'])
        headers['X-Neo-Platform'] = neoPlatform;
    const analyticsVisitor = analyticsVisitorHeader(neoPlatform);
    if (analyticsVisitor && !headers['X-Analytics-Vid'])
        headers['X-Analytics-Vid'] = analyticsVisitor;

   // headers['Content-Type'] = "application/json";
    headers['Cache-Control'] = "no-cache";
    headers['Pragma'] = "no-cache";
    // Direct browser requests use UNA's allowed cache headers above. Adding
    // Expires would cause the preflight to reject even a plain page lookup.
    if (Platform.OS !== 'web' || neoPlatform) headers['Expires'] = "0";
    // perform fetch
    const lang = i18n.language;

    const url = host + ('web' === Platform.OS ? path : escapeUrl(path)) + "&lang=" + lang;
    const {
        signal,
        timeoutMs,
        maxAttempts: maxAttemptsOverride,
        silent = false,
        onUploadProgress,
        keepalive,
    } = fetchOptions;
    const maxAttempts = maxAttemptsOverride ?? (data ? 1 : 3);
    const baseDelayMs = 300;
    let lastError: unknown = null;

    for (let attempt = 1; attempt <= maxAttempts; attempt++) {
        if (signal?.aborted) {
            const err: AbortErrorLike = new Error('Aborted');
            err.name = 'AbortError';
            err.aborted = true;
            throw err;
        }
        try {
            return await fetcherRawOnce(url, { data, headers, callback, signal, timeoutMs, onUploadProgress, keepalive });
        } catch (error: any) {
            lastError = error;
            if (error?.aborted) {
                throw error;
            }
            const isRetriable = error?.name === 'TypeError';
            if (!isRetriable || attempt >= maxAttempts) {
                if (!silent) {
                    if (error?.message === 'Timeout') {
                        console.error('Api call timeout:', timeoutMs ?? FETCH_TIMEOUT_MS, url);
                    } else {
                        console.error('Api call error: ', error, url);
                    }
                }
                throw error;
            }
            await new Promise((resolve) => setTimeout(resolve, baseDelayMs * attempt));
        }
    }

    throw lastError;
}