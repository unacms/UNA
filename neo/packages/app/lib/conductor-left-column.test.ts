import test from 'node:test';
import assert from 'node:assert/strict';
import {
    filterMobileLeftColumnItems,
    filterVisibleLeftColumnItems,
    partitionVisibleLeftColumn,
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
