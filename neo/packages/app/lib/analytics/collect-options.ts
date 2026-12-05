/**
 * Pure request configuration for UNA analytics collector POSTs (`bx_analytics/collect`).
 * Kept free of app/React imports so `node --test` can verify it directly.
 */

export const COLLECT_URL = '/api.php?r=bx_analytics/collect';
export const REQUEST_TIMEOUT_MS = 10 * 1000;

export type CollectFetchOptions = {
    silent: true;
    maxAttempts: 1;
    timeoutMs: number;
    keepalive: boolean;
};

/**
 * Fetch options for `bx_analytics/collect`. Defaults `keepalive` to `true` so
 * analytics events flush reliably across page navigations, unloads, and sign-outs
 * without being aborted (`status: 0`).
 */
export function buildCollectFetchOptions(keepalive = true): CollectFetchOptions {
    return {
        silent: true,
        maxAttempts: 1,
        timeoutMs: REQUEST_TIMEOUT_MS,
        keepalive,
    };
}
