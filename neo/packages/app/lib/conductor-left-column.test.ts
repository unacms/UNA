import test from 'node:test';
import assert from 'node:assert/strict';
import {
    canStackGuestProfileInfo,
    filterMobileLeftColumnItems,
    filterVisibleLeftColumnItems,
    partitionVisibleLeftColumn,
    stacksAboveList,
} from './conductor-left-column.ts';

const desktopOnlyCategories = {
    id: 'block-1',
    data: {
        hidden_on: ['phone', 'tablet'],
        config_api: {},
    },
};

const visibleFilter = {
    id: 'block-2',
    data: {
        hidden_on: false,
        config_api: {},
    },
};

const dropdownMenu = {
    id: 'block-3',
    data: {
        hidden_on: ['phone'],
        config_api: { use_as_menu: true },
    },
};

const mobileAppHidden = {
    id: 'block-4',
    data: {
        hidden_on: ['mobile-app'],
        config_api: {},
    },
};

test('drops desktop-only left-column blocks on phone and tablet so no Filters trigger appears', () => {
    for (const tier of ['phone', 'tablet']) {
        const { menuBlocks, filterBlocks } = partitionVisibleLeftColumn(
            [desktopOnlyCategories],
            'navigator',
            () => false,
            { tier, isApp: false }
        );
        assert.deepEqual(menuBlocks, [], `no menu blocks on ${tier}`);
        assert.deepEqual(filterBlocks, [], `no filter blocks on ${tier}`);
    }

    const desktop = partitionVisibleLeftColumn(
        [desktopOnlyCategories],
        'navigator',
        () => false,
        { tier: 'desktop', isApp: false }
    );
    assert.equal(desktop.filterBlocks.length, 1);
});

test('keeps visible left-column filter and dropdown blocks while dropping hidden ones', () => {
    const phone = partitionVisibleLeftColumn(
        [desktopOnlyCategories, visibleFilter, dropdownMenu, mobileAppHidden],
        'navigator',
        (item) => item.id === 'block-3',
        { tier: 'phone', isApp: true }
    );
    assert.deepEqual(phone.menuBlocks, []);
    assert.deepEqual(phone.filterBlocks.map((b) => b.id), ['block-2']);

    const tabletWeb = partitionVisibleLeftColumn(
        [desktopOnlyCategories, visibleFilter, dropdownMenu, mobileAppHidden],
        'navigator',
        (item) => item.id === 'block-3',
        { tier: 'tablet', isApp: false }
    );
    assert.deepEqual(tabletWeb.menuBlocks.map((b) => b.id), ['block-3']);
    assert.deepEqual(tabletWeb.filterBlocks.map((b) => b.id), ['block-2', 'block-4']);
});

test('filterMobileLeftColumnItems respects tier, mobile-app, and excludedIds', () => {
    assert.deepEqual(
        filterMobileLeftColumnItems(
            [desktopOnlyCategories, visibleFilter, mobileAppHidden],
            new Set(['block-2']),
            { tier: 'tablet', isApp: true }
        ),
        []
    );

    assert.deepEqual(
        filterVisibleLeftColumnItems([desktopOnlyCategories, visibleFilter], { tier: 'desktop' }).map((b) => b.id),
        ['block-1', 'block-2']
    );
});

test('only a single unrestricted profile info block can stack before the screen tier is known', () => {
    const info = { content: [{ type: 'entity_info' }], hidden_on: false };
    assert.equal(canStackGuestProfileInfo([{ data: info }]), true);
    assert.equal(canStackGuestProfileInfo([{ data: { ...info, hidden_on: [] } }]), true);
    assert.equal(canStackGuestProfileInfo(), false);
    assert.equal(canStackGuestProfileInfo([]), false);
    assert.equal(canStackGuestProfileInfo([{ data: info }, visibleFilter]), false);
    for (const overrides of [
        { hidden_on: ['phone'] },
        { hidden_on: 'tablet' },
        { config_api: { use_as_filter: true } },
        { config_api: { use_as_menu: true } },
        { content: [{ type: 'form' }] },
        { content: [...info.content, { type: 'form' }] },
    ]) {
        assert.equal(canStackGuestProfileInfo([{ data: { ...info, ...overrides } }]), false);
    }
});

test('a stacked score card stays out of Filters on mobile web and native', () => {
    const card = { id: 'score', data: { config_api: { stack_on_mobile: true } } };
    const filter = { id: 'filter', data: {} };
    for (const isApp of [false, true]) {
        const result = partitionVisibleLeftColumn([card, filter], 'navigator', () => false, { tier: 'phone', isApp });
        assert.deepEqual(result, { menuBlocks: [], filterBlocks: [filter] });
    }
});

test('search forms stay above results even when dropdown links are available', () => {
    const form = { id: 'search', data: { config_api: { use_as_filter: true, use_as_menu: true } } };
    assert.equal(stacksAboveList(form), true);
    for (const tier of ['phone', 'tablet'] as const) {
        for (const isApp of [false, true]) {
            const result = partitionVisibleLeftColumn([form], 'navigator', () => true, { tier, isApp });
            assert.deepEqual(result, { menuBlocks: [], filterBlocks: [] });
        }
    }
});
