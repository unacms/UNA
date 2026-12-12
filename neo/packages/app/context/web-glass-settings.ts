/**
 * Live store for UNA Studio > Designer > Settings > Glass buttons (web).
 *
 * Uses `useSyncExternalStore` so buttons, tabs, button groups, dock, and composer
 * react immediately when `data.glass` changes without adding a React Context provider.
 * On SSR and native, `getServerSnapshot` always returns `DEFAULT_RESOLVED_WEB_GLASS`
 * so one tenant's glass never leaks into another request on the server.
 */

import { useSyncExternalStore } from 'react';
import {
    DEFAULT_RESOLVED_WEB_GLASS,
    resolveWebGlassConfig,
    type ResolvedWebGlass,
} from 'app/lib/web-glass-config';

const isBrowser = typeof window !== 'undefined';

let currentKey = '';
let currentSnapshot: ResolvedWebGlass = DEFAULT_RESOLVED_WEB_GLASS;
const listeners = new Set<() => void>();

function subscribe(listener: () => void): () => void {
    listeners.add(listener);
    return () => {
        listeners.delete(listener);
    };
}

function getSnapshot(): ResolvedWebGlass {
    return isBrowser ? currentSnapshot : DEFAULT_RESOLVED_WEB_GLASS;
}

function getServerSnapshot(): ResolvedWebGlass {
    return DEFAULT_RESOLVED_WEB_GLASS;
}

/**
 * Apply raw `data.glass` from UNA's page API on the browser.
 * Passing `null` or `undefined` resets to the built-in iOS 27 Vertical Frosted default.
 */
export function applyWebGlassConfig(raw: Partial<Record<string, unknown>> | null | undefined): void {
    if (!isBrowser) return;
    const next = raw && typeof raw === 'object' ? resolveWebGlassConfig(raw) : DEFAULT_RESOLVED_WEB_GLASS;
    const nextKey = JSON.stringify(next.settings);
    if (nextKey === currentKey) return;
    currentKey = nextKey;
    currentSnapshot = next;
    for (const listener of listeners) {
        listener();
    }
}

/** Reactive resolved Web Liquid Glass config (default iOS 27 Vertical Frosted + Studio overrides). */
export function useWebGlassConfig(): ResolvedWebGlass {
    return useSyncExternalStore(subscribe, getSnapshot, getServerSnapshot);
}
