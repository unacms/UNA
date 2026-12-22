import { test } from 'node:test';
import assert from 'node:assert/strict';
import { FLUSH_LIST_MODULES } from '../components/units/flush-list.js';
import {
    CONTENT_CARD_LIST_LAYOUT,
    PROFILE_CARD_LIST_LAYOUT,
    UNIFIED_CARD_LIST_PAGE_SURFACE_CLASS,
    UNIFIED_CARD_LIST_SURFACE_CLASS,
    guestListInitialCount,
    isUnifiedCardListEndpoint,
    resolveLayoutForList,
    suggestionColumns,
} from './list-layout.ts';

test('FLUSH_LIST_MODULES includes all profile and context modules', () => {
    for (const mod of [
        'bx_persons',
        'bx_organizations',
        'bx_groups',
        'bx_events',
        'bx_spaces',
        'bx_channels',
        'bx_courses',
        'bx_jobs',
        'system',
    ]) {
        assert.equal(FLUSH_LIST_MODULES.has(mod), true, `${mod} should be in FLUSH_LIST_MODULES`);
    }
});

test('all content card modules share the exact normalized grid layout and padding', () => {
    for (const mod of ['bx_posts', 'bx_videos', 'bx_photos', 'bx_albums', 'bx_ads', 'bx_market', 'bx_files', 'bx_polls']) {
        assert.equal(resolveLayoutForList({ module: mod }), CONTENT_CARD_LIST_LAYOUT, mod);
        assert.equal(resolveLayoutForList(mod), CONTENT_CARD_LIST_LAYOUT, `${mod} string`);
    }
});

test('all profile and context modules share the normalized flush-mobile profile grid layout', () => {
    for (const mod of ['bx_persons', 'bx_organizations', 'bx_groups', 'bx_events', 'bx_spaces', 'bx_channels', 'bx_courses', 'bx_jobs']) {
        assert.equal(resolveLayoutForList({ module: mod }), PROFILE_CARD_LIST_LAYOUT, mod);
    }
});

test('timeline, notifications, and forum keep full-width single-column layout', () => {
    assert.equal(resolveLayoutForList(null), 'w-full');
    assert.equal(resolveLayoutForList({ request_url: '/api.php?r=bx_timeline/get_view' }), 'w-full');
    assert.equal(resolveLayoutForList({ params: { request_url: '/api.php?r=bx_timeline/get_view' } }), 'w-full');
    assert.equal(resolveLayoutForList({ unit: 'notifications', module: 'bx_notifications' }), 'w-full');
    assert.equal(resolveLayoutForList({ module: 'bx_forum' }), 'w-full');
    assert.equal(resolveLayoutForList({ request_url: '/api.php?r=bx_forum/browse' }), 'w-full');
});

test('timeline and comments search results keep two-column large layout', () => {
    assert.equal(resolveLayoutForList({ module: 'bx_timeline' }, 'search'), 'w-full @list-lg/list:w-1/2');
    assert.equal(resolveLayoutForList({ request_url: '/api.php?r=bx_posts_cmts/browse' }, 'search'), 'w-full @list-lg/list:w-1/2');
});

test('isUnifiedCardListEndpoint identifies bx_forum browse lists and excludes search mode', () => {
    assert.equal(isUnifiedCardListEndpoint({ module: 'bx_forum' }), true);
    assert.equal(isUnifiedCardListEndpoint({ request_url: '/api.php?r=bx_forum/browse_new' }), true);
    assert.equal(isUnifiedCardListEndpoint({ params: { request_url: '/api.php?r=bx_forum/browse_category' } }), true);
    assert.equal(isUnifiedCardListEndpoint({ module: 'bx_forum' }, 'search'), false);
    assert.equal(isUnifiedCardListEndpoint({ module: 'bx_posts' }), false);
    assert.equal(isUnifiedCardListEndpoint(null), false);
    assert.match(UNIFIED_CARD_LIST_SURFACE_CLASS, /rounded-card/);
    assert.match(UNIFIED_CARD_LIST_SURFACE_CLASS, /divide-y/);
    assert.match(UNIFIED_CARD_LIST_PAGE_SURFACE_CLASS, /sm:rounded-card/);
    assert.match(UNIFIED_CARD_LIST_PAGE_SURFACE_CLASS, /divide-y/);
});

test('guest unified lists start with the supplied page while grids and static sections keep two rows', () => {
    const page = { module: 'bx_forum', request_url: '/browse', data: Array.from({ length: 9 }) };
    assert.equal(guestListInitialCount(page, 1), 9);
    assert.equal(guestListInitialCount({ ...page, data: [1] }, 1), 2);
    assert.equal(guestListInitialCount({ ...page, data: [] }, 1), 2);
    assert.equal(guestListInitialCount({ ...page, module: 'bx_posts' }, 4), 8);
    assert.equal(guestListInitialCount(undefined, 1), 2);
});

test('suggestions switch from one row per profile to the profile grid at the list tiers', () => {
    const tiers = { sm: 640, md: 768, lg: 1024 };
    for (const [width, columns] of [[0, 1], [280, 1], [639, 1], [640, 2], [767, 2], [768, 3], [1024, 4], [1440, 4]] as const) {
        assert.equal(suggestionColumns(width, tiers), columns);
    }
    assert.equal(suggestionColumns(640, { ...tiers, sm: 700 }), 1);
});
