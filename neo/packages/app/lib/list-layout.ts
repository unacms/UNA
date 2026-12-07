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

/**
 * Content card grid (posts, videos, photos, albums, ads, market, files, polls, snipcart):
 * 12px mobile inset, 2/3/4/4 responsive columns from @list-sm with 8px gutter.
 */
export const CONTENT_CARD_LIST_LAYOUT =
    'w-full px-3 pt-3 @list-sm/list:w-1/2 @list-md/list:w-1/3 @list-lg/list:w-1/4 @list-xl/list:w-1/4 @list-sm/list:p-2';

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
