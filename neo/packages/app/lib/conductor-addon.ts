/**
 * Nav counter badge payloads for Conductor routes (sidebar links, subtabs and overflow menu).
 * A route's `addon` starts as UNA's raw count (a number or numeric string), or as a styled
 * descriptor such as `{ text: 2, variant: 'primary' }` (e.g. `friend-requests`).
 * No app imports, so `node --test packages/app/lib/conductor-addon.test.ts` runs it from the NEO root.
 */

export type ConductorAddonObject = {
    text?: number | string | null;
    variant?: string;
    hideZero?: boolean;
    position?: string;
};

export type ConductorAddonInput = number | string | ConductorAddonObject | null | undefined | false;
export type ConductorAddonOutput = number | string | ConductorAddonObject | null;
export type ShowNavCounters = boolean | string | null | undefined;

function isAddonObject(value: unknown): value is ConductorAddonObject {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function hasPositiveCount(value: unknown): value is number | string {
    if (typeof value === 'number') return Number.isFinite(value) && value > 0;
    if (typeof value === 'string') {
        const trimmed = value.trim();
        if (!trimmed) return false;
        const n = Number(trimmed);
        return Number.isFinite(n) && n > 0;
    }
    return false;
}

/** Route-level addon built from a menu item's raw `addon` and normalized route link. */
export function buildConductorRouteAddon(rawAddon: ConductorAddonInput, routeLink: string): ConductorAddonInput {
    if (routeLink !== 'friend-requests') return rawAddon;
    if (isAddonObject(rawAddon)) {
        return { ...rawAddon, text: rawAddon.text ?? '', variant: 'primary' };
    }
    return { text: rawAddon || '', variant: 'primary' };
}

/**
 * Nav counter payload from a route's `addon` and the `conductor.show_nav_counters` setting.
 * Supports both raw counts (`5`, `'5'`) and styled addon objects (`{ text: 2, variant: 'primary' }`).
 */
export function resolveConductorAddon(addon: ConductorAddonInput, show: ShowNavCounters): ConductorAddonOutput {
    if (!show || addon == null || addon === false) return null;

    const isObj = isAddonObject(addon);
    const rawText = isObj ? addon.text : addon;
    if (!hasPositiveCount(rawText)) return null;

    if (show === 'primary') {
        return isObj ? { ...addon, variant: 'primary', text: rawText } : { variant: 'primary', text: rawText };
    }

    return addon;
}
