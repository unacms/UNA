// Run with `node --test packages/app/lib/split-centered-classes.test.ts` from the NEO root.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { sidePaddingTiers } from './page-inset.ts';
import {
    SPLIT_CENTERED_DEFAULTS,
    resolveSplitCenteredLayoutClasses,
} from './split-centered-classes.ts';

test('keeps centered layout defaults when page config does not set padding or gap', () => {
    const result = resolveSplitCenteredLayoutClasses({
        pageConfig: {},
        pageClasses: {
            contentWidth: 'w-full max-w-8xl',
            padding: 'p-4',
            paddingTiers: true,
            gap: 'sm:gap-4',
        },
        fallbackContentWidth: 'w-full max-w-8xl',
        getSidePaddingTiers: sidePaddingTiers,
    });

    assert.equal(result.padding, SPLIT_CENTERED_DEFAULTS.padding);
    assert.equal(result.paddingTiers, true);
    assert.equal(result.gap, SPLIT_CENTERED_DEFAULTS.gap);
    assert.equal(result.columnGap, SPLIT_CENTERED_DEFAULTS.columnGap);
    assert.equal(result.contentWidth, 'w-full max-w-8xl');
});

test('honors config.padding: false and config.gap: false even when generic defaults are in pageClasses', () => {
    const result = resolveSplitCenteredLayoutClasses({
        pageConfig: { padding: false, gap: false },
        pageClasses: {
            contentWidth: 'w-full max-w-8xl',
            padding: 'p-4',
            paddingTiers: true,
            gap: 'sm:gap-4',
        },
        fallbackContentWidth: 'w-full max-w-8xl',
        getSidePaddingTiers: sidePaddingTiers,
    });

    assert.equal(result.padding, '');
    assert.equal(result.paddingTiers, false);
    assert.equal(result.gap, '');
    assert.equal(result.columnGap, '');
});

test('honors responsive pageClasses padding, paddingTiers, and gap when page config sets tiers', () => {
    const result = resolveSplitCenteredLayoutClasses({
        pageConfig: { padding: ['desktop'], gap: ['tablet', 'desktop'] },
        pageClasses: {
            contentWidth: 'w-full max-w-6xl',
            padding: 'p-0 lg:p-4',
            paddingTiers: ['desktop'],
            gap: 'gap-0 sm:gap-4',
        },
        fallbackContentWidth: 'w-full max-w-8xl',
        getSidePaddingTiers: sidePaddingTiers,
    });

    assert.equal(result.padding, 'p-0 lg:p-4');
    assert.deepEqual(result.paddingTiers, ['desktop']);
    assert.equal(result.gap, 'gap-0 sm:gap-4');
    assert.equal(result.columnGap, 'gap-0 sm:gap-4');
    assert.equal(result.contentWidth, 'w-full max-w-6xl');
});

test('honors empty array tiers and per-layout padding tier overrides', () => {
    const result = resolveSplitCenteredLayoutClasses({
        pageConfig: {},
        layoutPaddingTiers: [],
        pageClasses: {
            padding: '',
            paddingTiers: false,
        },
        fallbackContentWidth: 'w-full max-w-8xl',
        getSidePaddingTiers: sidePaddingTiers,
    });

    assert.equal(result.padding, '');
    assert.equal(result.paddingTiers, false);
    assert.equal(result.gap, SPLIT_CENTERED_DEFAULTS.gap);
    assert.equal(result.columnGap, SPLIT_CENTERED_DEFAULTS.columnGap);
});
