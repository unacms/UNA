import { test } from 'node:test';
import assert from 'node:assert/strict';
import { getAddProfileItems, hasProfileSwitcher, withoutStaleMenu } from './profile-switcher.ts';

const menu = { items: [{ name: 'create-persons-profile', title: 'Person' }] };

test('at the limit the switcher stays, without the buttons to add a profile', () => {
    const user = { profiles_count: 2, profiles_limit: 2 };
    assert.equal(hasProfileSwitcher(user), true);
    assert.deepEqual(getAddProfileItems(user), []);
});

test('one profile and nothing to add: no switcher', () => {
    assert.equal(hasProfileSwitcher({ profiles_count: 1, profiles_limit: 1 }), false);
    assert.equal(hasProfileSwitcher({ profiles_count: 1, profiles_limit: 5, menu: { items: [] } }), false);
    assert.equal(hasProfileSwitcher({ profiles_count: 1, profiles_limit: 1, operator: true, menu: { items: [] } }), false);
});

test('a profile to add is enough', () => {
    assert.equal(hasProfileSwitcher({ profiles_count: 0, profiles_limit: 1, menu }), true);
    assert.equal(hasProfileSwitcher({ profiles_count: 1, profiles_limit: 5, menu }), true);
});

test('staff acting as a one-profile account keep the way back', () => {
    assert.equal(hasProfileSwitcher({ profiles_count: 1, profiles_limit: 1, operator: true }), true);
    assert.equal(hasProfileSwitcher({ profiles_count: 1, profiles_limit: 5, operator: false }), true, 'moderator');
    assert.equal(hasProfileSwitcher({ profiles_count: 1, profiles_limit: 0, operator: false }), true, 'no limit');
});

test('guests have none', () => {
    assert.equal(hasProfileSwitcher(false), false);
    assert.equal(hasProfileSwitcher(null), false);
});

test('a whole user without a menu clears the old one, a patch keeps it', () => {
    const current = { id: 1, profiles_count: 1, menu };
    assert.equal({ ...current, ...withoutStaleMenu({ id: 1, profiles_count: 2 }) }.menu, undefined);
    assert.equal({ ...current, ...withoutStaleMenu({ avatar: 'a.png' } as any) }.menu, menu);
    assert.equal(withoutStaleMenu({ profiles_count: 1, menu }).menu, menu);
});
