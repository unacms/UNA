import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    hasAnyBrowseSimpleItems,
    normalizeBrowseSimpleTabs,
    pickBrowseSimpleTab,
    withTabHeaderMenu,
    type BlockHeaderMenuItem,
} from './browse-simple-tabs.ts';

test('normalizeBrowseSimpleTabs drops malformed entries and keeps valid tabs', () => {
    assert.deepEqual(normalizeBrowseSimpleTabs(null), []);
    assert.deepEqual(normalizeBrowseSimpleTabs('not-an-array'), []);

    const tabs = normalizeBrowseSimpleTabs([
        { name: '', title: 'Missing name', data: { data: [{ id: 1 }] } },
        { name: 'created', title: 'Created', data: { data: [{ id: 1 }], module: 'bx_forum' } },
        { name: 'commented', title: 'Commented', data: null },
        42,
    ]);
    assert.equal(tabs.length, 2);
    assert.equal(tabs[0]?.name, 'created');
    assert.equal(tabs[0]?.data.module, 'bx_forum');
    assert.equal(tabs[1]?.name, 'commented');
    assert.deepEqual(tabs[1]?.data.data, []);
});

test('hasAnyBrowseSimpleItems checks across all tabs', () => {
    const emptyTabs = normalizeBrowseSimpleTabs([
        { name: 'created', title: 'Created', data: { data: [] } },
        { name: 'commented', title: 'Commented', data: { data: [] } },
    ]);
    assert.equal(hasAnyBrowseSimpleItems(emptyTabs), false);

    const commentedOnly = normalizeBrowseSimpleTabs([
        { name: 'created', title: 'Created', data: { data: [] } },
        { name: 'commented', title: 'Commented', data: { data: [{ id: 9 }] } },
    ]);
    assert.equal(hasAnyBrowseSimpleItems(commentedOnly), true);
});

test('pickBrowseSimpleTab respects requested tab and falls back to first non-empty', () => {
    const tabs = normalizeBrowseSimpleTabs([
        { name: 'created', title: 'Created', data: { data: [] } },
        { name: 'commented', title: 'Commented', data: { data: [{ id: 7 }] } },
    ]);

    assert.equal(pickBrowseSimpleTab(tabs)?.name, 'commented');
    assert.equal(pickBrowseSimpleTab(tabs, 'created')?.name, 'created');
    assert.equal(pickBrowseSimpleTab(tabs, 'unknown')?.name, 'commented');
    assert.equal(pickBrowseSimpleTab([]), undefined);
});

test('withTabHeaderMenu builds pressed tab items without mutating base block', () => {
    const tabs = normalizeBrowseSimpleTabs([
        { name: 'created', title: 'Created', data: { data: [{ id: 1 }] } },
        { name: 'commented', title: 'Commented', data: { data: [{ id: 2 }] } },
    ]);
    const existingItem: BlockHeaderMenuItem = { name: 'extra', title: 'Extra' };
    const baseBlock = { id: 10, title: 'My discussions', menu: { items: [existingItem] } };
    const clicked: string[] = [];

    const next = withTabHeaderMenu(baseBlock, tabs, 'commented', (name) => clicked.push(name));
    assert.ok(next);
    if (!next) throw new Error('expected next block');
    assert.notEqual(next, baseBlock);
    assert.equal(baseBlock.menu.items.length, 1);

    const items = (next.menu as { items: BlockHeaderMenuItem[] }).items;
    assert.equal(items.length, 3);
    assert.equal(items[0]?.title, 'Created');
    assert.equal(items[0]?.pressed, false);
    assert.equal(items[1]?.title, 'Commented');
    assert.equal(items[1]?.pressed, true);
    assert.equal(items[2]?.name, 'extra');

    items[0]?.onPress?.();
    assert.deepEqual(clicked, ['created']);
});
