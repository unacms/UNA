import { test } from 'node:test';
import assert from 'node:assert/strict';
import { resolveBlockMenuPressed } from './block-menu.ts';

const ORDERS_TABS = [
    { link: 'payment-orders?type=processed' },
    { link: 'payment-orders?type=pending' },
];

test('distinguishes tabs sharing a path by query string (web url search param)', () => {
    assert.deepEqual(
        resolveBlockMenuPressed(ORDERS_TABS, '/payment-orders', { url: 'https://example.test/payment-orders?type=processed' }),
        [true, false]
    );
    assert.deepEqual(
        resolveBlockMenuPressed(ORDERS_TABS, '/payment-orders', { url: 'https://example.test/payment-orders?type=pending' }),
        [false, true]
    );
});

test('distinguishes tabs sharing a path by native search param map', () => {
    assert.deepEqual(
        resolveBlockMenuPressed(ORDERS_TABS, '/payment-orders', { type: 'pending' }),
        [false, true]
    );
});

test('honors server-provided selected flag even when URL has no query string', () => {
    const items = [
        { link: 'payment-orders?type=processed', selected: true },
        { link: 'payment-orders?type=pending', selected: false },
    ];
    assert.deepEqual(
        resolveBlockMenuPressed(items, '/payment-orders', { url: 'https://example.test/payment-orders' }),
        [true, false]
    );
});

test('explicit pressed boolean overrides URL and server selected state', () => {
    const items = [
        { link: 'payment-orders?type=processed', selected: true, pressed: false },
        { link: 'payment-orders?type=pending', selected: false, pressed: true },
    ];
    assert.deepEqual(resolveBlockMenuPressed(items, '/payment-orders', {}), [false, true]);
});

test('matches plain path links without query strings when no query-qualified item matches', () => {
    const items = [
        { link: 'products-licenses' },
        { link: 'products-licenses-administration' },
    ];
    assert.deepEqual(resolveBlockMenuPressed(items, '/products-licenses', {}), [true, false]);
});
