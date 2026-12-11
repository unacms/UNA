'use client';

import { useEffect } from 'react';
import { applyWebGlassConfig } from 'app/context/web-glass-settings';

/**
 * Syncs UNA's web glass settings (Studio > Designer > Settings > Glass buttons)
 * from each page response (`data.glass`) into NEO's live web glass store.
 * Mirrors `PageAccentStyle`: pages without an own `glass` key keep the last value
 * instead of flashing back to defaults.
 */
export default function PageGlassStyle({ data }: { data?: Record<string, unknown> | null }) {
    const hasOwn = data !== undefined && data !== null && Object.prototype.hasOwnProperty.call(data, 'glass');
    const glass = hasOwn ? (data.glass as Partial<Record<string, unknown>> | null | undefined) : undefined;

    useEffect(() => {
        if (!hasOwn) return;
        applyWebGlassConfig(glass);
    }, [hasOwn, glass]);

    return null;
}
