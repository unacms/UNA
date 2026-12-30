// Run with `node --test packages/app/lib/conductor-addon.test.ts` from the NEO root (Node 24 strips the types).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { buildConductorRouteAddon, resolveConductorAddon, withFreshAddons, type ConductorAddonInput } from './conductor-addon.ts';

test('friend-requests route keeps its primary badge when count is positive', () => {
    const fromNumber = buildConductorRouteAddon(2, 'friend-requests');
    assert.deepEqual(fromNumber, { text: 2, variant: 'primary' });
    assert.deepEqual(resolveConductorAddon(fromNumber, true), { text: 2, variant: 'primary' });
    assert.deepEqual(resolveConductorAddon(fromNumber, 'primary'), { text: 2, variant: 'primary' });

    const fromString = buildConductorRouteAddon('2', 'friend-requests');
    assert.deepEqual(fromString, { text: '2', variant: 'primary' });
    assert.deepEqual(resolveConductorAddon(fromString, true), { text: '2', variant: 'primary' });
    assert.deepEqual(resolveConductorAddon(fromString, 'primary'), { text: '2', variant: 'primary' });
});

test('friend-requests route renders no badge when count is zero or empty', () => {
    for (const empty of [0, '0', '', undefined, null, false] as const) {
        const built = buildConductorRouteAddon(empty, 'friend-requests');
        assert.equal(resolveConductorAddon(built, true), null);
        assert.equal(resolveConductorAddon(built, 'primary'), null);
    }
});

test('regular routes pass through positive counts and upgrade them under primary mode', () => {
    const friends = buildConductorRouteAddon(5, 'friends');
    assert.equal(friends, 5);
    assert.equal(resolveConductorAddon(friends, true), 5);
    assert.deepEqual(resolveConductorAddon(friends, 'primary'), { variant: 'primary', text: 5 });

    const sent = buildConductorRouteAddon('2', 'sent-friend-requests');
    assert.equal(resolveConductorAddon(sent, true), '2');
    assert.deepEqual(resolveConductorAddon(sent, 'primary'), { variant: 'primary', text: '2' });

    const overview = buildConductorRouteAddon('', 'network');
    assert.equal(resolveConductorAddon(overview, true), null);
});

test('show_nav_counters off hides both raw and styled addons', () => {
    const friendRequests = buildConductorRouteAddon(2, 'friend-requests');
    for (const off of [false, null, undefined, ''] as const) {
        assert.equal(resolveConductorAddon(friendRequests, off), null);
        assert.equal(resolveConductorAddon(5, off), null);
    }
});

test('object addons keep extra fields and do not double-nest under primary mode', () => {
    const neutral = { text: 3, variant: 'neutral', position: 'bottom' };
    assert.deepEqual(resolveConductorAddon(neutral, true), neutral);
    assert.deepEqual(resolveConductorAddon(neutral, 'primary'), { text: 3, variant: 'primary', position: 'bottom' });

    const wrappedFriendReq = buildConductorRouteAddon(neutral, 'friend-requests');
    assert.deepEqual(wrappedFriendReq, { text: 3, variant: 'primary', position: 'bottom' });
    assert.deepEqual(resolveConductorAddon(wrappedFriendReq, true), { text: 3, variant: 'primary', position: 'bottom' });
});

test('non-positive and non-numeric values produce null', () => {
    const invalidValues: ConductorAddonInput[] = [
        0,
        -1,
        NaN,
        Infinity,
        '',
        '   ',
        '0',
        '-5',
        'abc',
        null,
        undefined,
        false,
        { text: 0, variant: 'primary' },
        { text: '0', variant: 'primary' },
        { text: '', variant: 'primary' },
        { text: -2, variant: 'primary' },
        { text: 'abc', variant: 'primary' },
        { text: null, variant: 'primary' },
    ];
    for (const invalid of invalidValues) {
        assert.equal(resolveConductorAddon(invalid, true), null);
        assert.equal(resolveConductorAddon(invalid, 'primary'), null);
    }
});

test('newer menu items update the counters of the tabs, and only those', () => {
    const route = (name: string, link: string, addon: ConductorAddonInput) =>
        ({ link, item: { name, addon }, addon: buildConductorRouteAddon(addon, link), data: [name] });
    const routes = [route('friends', 'friends', 98), route('friend-requests', 'friend-requests', 1), route('own', 'own', 3)];

    const next = withFreshAddons(routes, [{ name: 'friends', addon: 99 }, { name: 'friend-requests', addon: 0 }]);
    assert.equal(next[0]?.addon, 99);
    assert.equal(resolveConductorAddon(next[1]?.addon, true), null);
    assert.deepEqual(next[1]?.data, ['friend-requests']);
    assert.equal(next[2], routes[2]);

    assert.equal(withFreshAddons(routes, [{ name: 'friends', addon: 98 }]), routes);
    assert.equal(withFreshAddons(routes, undefined), routes);
});
