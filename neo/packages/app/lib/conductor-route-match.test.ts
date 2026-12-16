// Run with `node --test packages/app/lib/conductor-route-match.test.ts` from the NEO root.
import assert from 'node:assert/strict';
import test from 'node:test';
import {
    buildMenuCurrentUrl,
    conductorHref,
    conductorTabHref,
    findConductorRouteIndex,
    findConductorRouteIndexOrZero,
    isMenuItemActive,
    normalizeConductorLink,
    normalizeMenuUrl,
} from './conductor-route-match.ts';

const CONNECTIONS_TABS = [
    { key: 'network', link: 'network', canNavigate: true },
    { key: 'friends', link: 'friends', canNavigate: true },
    { key: 'followers', link: 'followers', canNavigate: true },
    { key: 'following', link: 'following', canNavigate: true },
];

test('normalizes conductor links and builds absolute hrefs', () => {
    assert.equal(normalizeConductorLink('/page/network?owner=1'), 'page/network?owner=1');
    assert.equal(normalizeConductorLink('page/network?owner=1'), 'network?owner=1');
    assert.equal(normalizeConductorLink('/friends'), 'friends');
    assert.equal(normalizeConductorLink('javascript:void(0)'), '');
    assert.equal(conductorHref('friends'), '/friends');
    assert.equal(conductorHref('javascript:void(0)'), undefined);
});

test('matches URLs with extra query parameters onto a query-less tab on the same exact path', () => {
    assert.equal(findConductorRouteIndex(CONNECTIONS_TABS, '/network?owner=1'), 0);
    assert.equal(findConductorRouteIndex(CONNECTIONS_TABS, 'network?owner=1'), 0);
    assert.equal(findConductorRouteIndex(CONNECTIONS_TABS, '/friends?owner=1'), 1);
    assert.equal(findConductorRouteIndexOrZero(CONNECTIONS_TABS, '/followers?owner=1'), 2);
});

test('prefers an exact match including query string when tabs use query parameters', () => {
    const tabs = [
        { key: 'posts', link: 'posts', canNavigate: true },
        { key: 'posts?category=news', link: 'posts?category=news', canNavigate: true },
    ];
    assert.equal(findConductorRouteIndex(tabs, 'posts?category=news'), 1);
    // Sibling tab distinguishes `posts` by query string, so an unknown query is not matched.
    assert.equal(findConductorRouteIndex(tabs, 'posts?category=sports'), -1);
});

test('does not fuzzy-match a nested URL with query parameters onto a parent tab', () => {
    const tabs = [{ key: 'groups/123', link: 'groups/123', canNavigate: true }];
    assert.equal(findConductorRouteIndex(tabs, 'groups/123/members'), 0);
    assert.equal(findConductorRouteIndex(tabs, 'groups/123/members?page=2'), -1);
});

test('skips non-navigable tabs and matches section menus by key', () => {
    const tabs = [
        { key: 'network', link: 'network', canNavigate: false },
        { key: 'friends', link: 'friends', canNavigate: true },
    ];
    assert.equal(findConductorRouteIndex(tabs, 'network?owner=1'), -1);
    assert.equal(findConductorRouteIndex(tabs, 'friends?owner=1'), 1);
    assert.equal(findConductorRouteIndex(tabs, 'network', true), 0);
    assert.equal(findConductorRouteIndexOrZero(tabs, 'unknown'), 0);
});

test('normalizeMenuUrl strips origins, hashes, slashes, and page.php wrappers', () => {
    assert.equal(normalizeMenuUrl('http://yasko.local:8088/posts-home?category=1#top'), 'posts-home?category=1');
    assert.equal(normalizeMenuUrl('page.php?i=posts-home&category=1'), 'posts-home?category=1');
    assert.equal(normalizeMenuUrl('/page/discussions-home/'), 'discussions-home');
    assert.equal(normalizeMenuUrl('javascript:void(0)'), '');
});

test('buildMenuCurrentUrl merges web and native search params even when url prop is query-less or empty', () => {
    // Web: block passes query-less url="photos-home", live href carries ?category=1
    assert.equal(
        buildMenuCurrentUrl('photos-home', '/photos-home', { url: 'http://localhost:3000/photos-home?category=1' }),
        '/photos-home?category=1',
    );
    // Web: clearing category back to /photos-home does not resurrect stale query params
    assert.equal(
        buildMenuCurrentUrl('/photos-home?category=1', '/photos-home', { url: 'http://localhost:3000/photos-home' }),
        '/photos-home',
    );
    // Web: layout omits url prop completely (e.g. posts-home or mobile discussions-home)
    assert.equal(
        buildMenuCurrentUrl(undefined, '/posts-home', { url: 'http://localhost:3000/posts-home' }),
        '/posts-home',
    );
    assert.equal(
        buildMenuCurrentUrl(undefined, '/discussions-home', { url: 'http://localhost:3000/discussions-home' }),
        '/discussions-home',
    );
    // Native expo-router: searchParams holds category directly plus internal catch-all path
    assert.equal(
        buildMenuCurrentUrl('posts-home', '/posts-home', { path: ['posts-home'], category: '1' }),
        '/posts-home?category=1',
    );
    // SSR fallback: searchParams.url is empty, pathname gives base route
    assert.equal(
        buildMenuCurrentUrl('', '/discussions-home', { url: '' }),
        '/discussions-home',
    );
});

test('isMenuItemActive matches categories accurately across posts, photos, and discussions', () => {
    // /photos-home -> All active, category=1 inactive
    assert.equal(isMenuItemActive('/photos-home', '/photos-home'), true);
    assert.equal(isMenuItemActive('/photos-home?category=1', '/photos-home'), false);

    // /photos-home?category=1 -> All inactive, category=1 active
    assert.equal(isMenuItemActive('/photos-home', '/photos-home?category=1'), false);
    assert.equal(isMenuItemActive('/photos-home?category=1', '/photos-home?category=1'), true);
    assert.equal(isMenuItemActive('/photos-home?category=7', '/photos-home?category=1'), false);

    // /posts-home and /posts-home?category=1 (including full origin and extra sort param)
    assert.equal(isMenuItemActive('/posts-home', '/posts-home'), true);
    assert.equal(isMenuItemActive('/posts-home', '/posts-home?sort=recent'), true);
    assert.equal(isMenuItemActive('/posts-home', '/posts-home?category=1&sort=recent'), false);
    assert.equal(isMenuItemActive('http://yasko.local:8088/posts-home?category=1', '/posts-home?category=1&sort=recent'), true);

    // /discussions-home and /discussions-category?category=2 (vertical & horizontal chips)
    assert.equal(isMenuItemActive('/discussions-home', '/discussions-home'), true);
    assert.equal(isMenuItemActive('/discussions-category?category=2', '/discussions-home'), false);
    assert.equal(isMenuItemActive('/discussions-home', '/discussions-category?category=2'), false);
    assert.equal(isMenuItemActive('/discussions-category?category=2', '/discussions-category?category=2'), true);
});

test('tab anchors keep the configured page URL and skip actions and local state', () => {
    const route = { canNavigate: true, link: 'page/info/amara?view=public#bio' };
    assert.equal(conductorTabHref(route), '/info/amara?view=public#bio');
    assert.equal(conductorTabHref({ ...route, canNavigate: false }), undefined);
    assert.equal(conductorTabHref({ ...route, item: { disabled: true } }), undefined);
    assert.equal(conductorTabHref({ canNavigate: true, key: 'menu-2' }), undefined);
    assert.equal(conductorTabHref({ ...route, link: 'example.org', item: { link: '//example.org' } }), undefined);
    assert.equal(conductorTabHref({ ...route, link: 'example.org', item: { url: '//example.org' } }), undefined);
    for (const link of [' //example.org', '#details', '?section=posts', 'javascript:void(0)', 'https://example.org', '\\example.org']) {
        assert.equal(conductorTabHref({ ...route, link }), undefined);
    }
});
