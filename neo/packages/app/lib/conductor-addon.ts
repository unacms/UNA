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

type AddonRoute = { link?: string; item?: { name?: string; addon?: ConductorAddonInput } };

/**
 * A route with its counter from newer menu items (matched by the item's name). The same route when its
 * item is not among them or the count did not change.
 */
export function withFreshAddon<R extends AddonRoute>(route: R, menuItems: unknown): R {
    const name = route.item?.name;
    if (!name || !Array.isArray(menuItems)) return route;
    const fresh = menuItems.find((item) => item?.name === name);
    if (!fresh || route.item?.addon === fresh.addon) return route;
    return {
        ...route,
        item: { ...route.item, addon: fresh.addon },
        addon: buildConductorRouteAddon(fresh.addon, route.link ?? ''),
    };
}

/** All routes with the counters of newer menu items; the same array when nothing changed. */
export function withFreshAddons<R extends AddonRoute>(routes: R[], menuItems: unknown): R[] {
    const next = routes.map((route) => withFreshAddon(route, menuItems));
    return next.some((route, i) => route !== routes[i]) ? next : routes;
}
