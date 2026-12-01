import { MULTITENANT, PREVIEW_DOMAIN, APP_URL } from 'app/config';

/** Multi-tenant mode and CI preview hosts: the Host header picks the UNA backend. */
export const hostPicksBackend = (): boolean => !!MULTITENANT || !!PREVIEW_DOMAIN;

/**
 * Origin of NEO's public URLs for a request with this Host header. Multi-tenant and preview
 * hosts use the Host header (the one the tenant is resolved from); otherwise APP_URL. Never
 * x-forwarded-host. '' when the Host header isn't a host name.
 */
export function siteOriginFor(host: string | null | undefined): string {
    if (!hostPicksBackend() && APP_URL) {
        try {
            return new URL(APP_URL).origin;
        } catch {
            // fall back to the Host header
        }
    }
    const value = host || '';
    if (!/^[a-z0-9.-]+(:\d+)?$/i.test(value)) return '';
    const local = /^(localhost|[^:]+\.localhost)(:\d+)?$/i.test(value);
    return (local ? 'http://' : 'https://') + value;
}
