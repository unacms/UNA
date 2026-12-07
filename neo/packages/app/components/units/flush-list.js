// Profile & context listings (people, orgs, groups, events, spaces, channels, courses,
// jobs, connections) render as flush rows on mobile: each row is its own edge-to-edge
// surface; CardList chrome belongs to the sm+ grid. Shared by the units
// (components/units/helpers.js) and the list layout/padding (default/functions.js).
export const FLUSH_LIST_MODULES = new Set([
    'bx_persons',
    'bx_organizations',
    'bx_groups',
    'bx_events',
    'bx_spaces',
    'bx_channels',
    'bx_courses',
    'bx_jobs',
    'system',
]);
