// Run with `node --test packages/app/lib/conductor-route-match.test.ts` from the NEO root.
import assert from 'node:assert/strict';
import test from 'node:test';
import {
    conductorHref,
    findConductorRouteIndex,
    findConductorRouteIndexOrZero,
    normalizeConductorLink,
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
