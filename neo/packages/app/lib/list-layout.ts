import type { GuestPage } from './browse-query/guest-page';
import { FLUSH_LIST_MODULES } from '../components/units/flush-list.js';

export type ListLayoutEndpoint =
    | string
    | {
          module?: string;
          request_url?: string;
          unit?: string;
          params?: { request_url?: string };
      }
    | null
    | undefined;

/**
 * Profile & context card grid (people, orgs, groups, events, spaces, channels, courses, jobs):
 * flush edge-to-edge rows on phones, 2/3/4/4 responsive columns from @list-sm with 8px gutter.
 */
export const PROFILE_CARD_LIST_LAYOUT =
    'w-full @list-sm/list:w-1/2 @list-md/list:w-1/3 @list-lg/list:w-1/4 @list-xl/list:w-1/4 @list-sm/list:p-2';

/** Match the profile grid tiers for a measured preview, irrespective of screen width. */
export function suggestionColumns(width: number, tiers: { sm: number; md: number; lg: number }): number {
    if (width >= tiers.lg) return 4;
    if (width >= tiers.md) return 3;
    return width >= tiers.sm ? 2 : 1;
}

/**
 * Content card grid (posts, videos, photos, albums, ads, market, files, polls, snipcart):
 * 12px mobile inset, 2/3/4/4 responsive columns from @list-sm with 8px gutter.
 */
export const CONTENT_CARD_LIST_LAYOUT =
    'w-full px-3 pt-3 @list-sm/list:w-1/2 @list-md/list:w-1/3 @list-lg/list:w-1/4 @list-xl/list:w-1/4 @list-sm/list:p-2';

/**
 * Shared card surface for stacked single-column list rows (e.g. Discussions):
 * one outer rounded card with crisp outline shadow and single 1px hairline dividers,
 * preventing doubled per-row borders and matching `Overview` (`browse-simple`).
 */
export const UNIFIED_CARD_LIST_SURFACE_CLASS =
    'w-full rounded-card bg-card/60 shadow-card-outline dark:shadow-card-outline-deep overflow-hidden divide-y divide-border/60';

/**
 * Full-page variant for lists that sit edge-to-edge on phones (`< sm`) and inset `sm:m-4`
 * from `sm` up: square where the list meets the phone screen edge, `rounded-card` once inset.
 */
export const UNIFIED_CARD_LIST_PAGE_SURFACE_CLASS =
    'w-full sm:rounded-card bg-card/60 shadow-card-outline dark:shadow-card-outline-deep overflow-hidden divide-y divide-border/60';

/**
 * Whether a browse endpoint renders as a unified single-column card list (stacked rows
 * sharing one outer card container with `divide-y` hairlines, rather than a card grid).
 */
export function isUnifiedCardListEndpoint(endpoint: ListLayoutEndpoint, unitMode = ''): boolean {
    if (!endpoint || unitMode === 'search') return false;
    const moduleName = typeof endpoint === 'string' ? endpoint : endpoint?.module;
    const requestUrl = typeof endpoint === 'string' ? endpoint : endpoint?.request_url;
    const paramsRequestUrl = typeof endpoint === 'string' ? undefined : endpoint?.params?.request_url;
    return (
        moduleName === 'bx_forum' ||
        Boolean(requestUrl?.includes('r=bx_forum')) ||
        Boolean(paramsRequestUrl?.includes('r=bx_forum'))
    );
}

/**
 * Short rows share a single surface. Rendering just its first two items puts the
 * footer inside the viewport until Virtuoso measures the rest. Use only the
 * matched first page already embedded by UNA. Grids still start with two rows.
 */
export function guestListInitialCount(page: Pick<GuestPage, 'module' | 'request_url' | 'data'> | undefined, slots: number): number {
    // Keep room for page blocks even on short or empty results. ListBody
    // clamps the count to the actual rows after placing those blocks.
    const initial = 2 * slots;
    return page && isUnifiedCardListEndpoint(page) ? Math.max(initial, page.data.length) : initial;
}

/**
 * Responsive grid/row width and padding classes for a browse list cell.
 * Shared by `default/functions.js#layoutForList`.
 */
export function resolveLayoutForList(endpoint: ListLayoutEndpoint, unitMode = ''): string {
    const moduleName = typeof endpoint === 'string' ? endpoint : endpoint?.module;
    const requestUrl = typeof endpoint === 'string' ? endpoint : endpoint?.request_url;
    const paramsRequestUrl = typeof endpoint === 'string' ? undefined : endpoint?.params?.request_url;
    const unitName = typeof endpoint === 'string' ? '' : endpoint?.unit;

    if (unitMode === 'search') {
        if (moduleName === 'bx_timeline' || requestUrl?.includes('_cmts')) {
            return 'w-full @list-lg/list:w-1/2';
        }
    }

    if (
        !endpoint ||
        requestUrl?.includes('bx_timeline') ||
        paramsRequestUrl?.includes('bx_timeline') ||
        unitName === 'notifications'
    ) {
        return 'w-full';
    }

    // Forum rows: stacked as a unified compact list with hairline dividers.
    if (moduleName === 'bx_forum' || requestUrl?.includes('r=bx_forum')) {
        return 'w-full';
    }

    if (moduleName && FLUSH_LIST_MODULES.has(moduleName)) {
        return PROFILE_CARD_LIST_LAYOUT;
    }

    return CONTENT_CARD_LIST_LAYOUT;
}
