import test from 'node:test';
import assert from 'node:assert/strict';
import { resolveNavigatorMenu } from './navigator-menu.ts';

test('keeps menu unchanged when an item name matches the page uri', () => {
    const menu = {
        title: 'Discussions',
        items: [
            { id: 1, name: 'discussions', title: 'Overview', link: 'discussions' },
            { id: 2, name: 'discussions-home', title: 'All discussions', link: 'discussions-home' },
        ],
    };

    const result = resolveNavigatorMenu(menu, {
        uri: 'discussions',
        url: 'discussions',
        title: 'Discussions',
    });

    assert.equal(result.items.length, 2);
    assert.deepEqual(result.items.map((item) => item.title), ['Overview', 'All discussions']);
});

test('does not prepend a duplicate tab when item name differs from uri but links to the same URL', () => {
    const menu = {
        title: 'Discussions',
        items: [
            { id: 1, name: 'discussions-overview', title: 'Overview', link: 'page/discussions' },
            { id: 2, name: 'discussions-home', title: 'All discussions', link: 'discussions-home' },
        ],
    };

    const result = resolveNavigatorMenu(menu, {
        uri: 'discussions',
        url: '/discussions',
        title: 'Discussions',
    });

    assert.equal(result.items.length, 2);
    assert.deepEqual(result.items.map((item) => item.title), ['Overview', 'All discussions']);
});

test('prepends a hub tab when the submenu is titled after the page and lacks a matching item', () => {
    const menu = {
        title: 'Notifications',
        items: [
            { id: 10, name: 'invitations', title: 'Invitations', link: 'invitations' },
        ],
    };

    const result = resolveNavigatorMenu(menu, {
        uri: 'notifications',
        url: 'notifications',
        title: 'Notifications',
    });

    assert.equal(result.items.length, 2);
    assert.equal(result.items[0]?.id, -1);
    assert.equal(result.items[0]?.name, 'notifications');
    assert.equal(result.items[0]?.title, 'Notifications');
    assert.equal(result.items[0]?.link, 'notifications');
    assert.equal(result.items[1]?.name, 'invitations');
});

test('appends a hidden route when an unrelated page is missing from the menu', () => {
    const menu = {
        title: 'Discussions',
        items: [
            { id: 1, name: 'discussions', title: 'Overview', link: 'discussions' },
        ],
    };

    const result = resolveNavigatorMenu(menu, {
        uri: 'discussions-category',
        url: 'discussions-category?category=3',
        title: 'General',
    });

    assert.equal(result.items.length, 2);
    assert.equal(result.items[1]?.id, -1);
    assert.equal(result.items[1]?.hideInTop, true);
    assert.equal(result.items[1]?.link, 'discussions-category?category=3');
});
