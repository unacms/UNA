import { test } from 'node:test';
import assert from 'node:assert/strict';
import { applyAccessibilityState } from './web-accessibility.ts';

test('maps all five accessibilityState keys to ARIA attributes', () => {
    const domProps: Record<string, unknown> = {};
    applyAccessibilityState(domProps, {
        selected: true,
        checked: 'mixed',
        expanded: true,
        disabled: true,
        busy: true,
    });

    assert.equal(domProps['aria-selected'], true);
    assert.equal(domProps['aria-checked'], 'mixed');
    assert.equal(domProps['aria-expanded'], true);
    assert.equal(domProps['aria-disabled'], true);
    assert.equal(domProps['aria-busy'], true);
});

test('preserves explicit false values', () => {
    const domProps: Record<string, unknown> = {};
    applyAccessibilityState(domProps, {
        selected: false,
        checked: false,
        expanded: false,
        disabled: false,
        busy: false,
    });

    assert.equal(domProps['aria-selected'], false);
    assert.equal(domProps['aria-checked'], false);
    assert.equal(domProps['aria-expanded'], false);
    assert.equal(domProps['aria-disabled'], false);
    assert.equal(domProps['aria-busy'], false);
});

test('does not override explicit aria-* props already on domProps', () => {
    const domProps: Record<string, unknown> = {
        'aria-selected': false,
        'aria-checked': true,
        'aria-expanded': false,
        'aria-disabled': false,
        'aria-busy': false,
    };
    applyAccessibilityState(domProps, {
        selected: true,
        checked: false,
        expanded: true,
        disabled: true,
        busy: true,
    });

    assert.equal(domProps['aria-selected'], false);
    assert.equal(domProps['aria-checked'], true);
    assert.equal(domProps['aria-expanded'], false);
    assert.equal(domProps['aria-disabled'], false);
    assert.equal(domProps['aria-busy'], false);
});

test('ignores undefined, null, and omitted state keys', () => {
    const domProps: Record<string, unknown> = { role: 'tab' };
    applyAccessibilityState(domProps, undefined);
    applyAccessibilityState(domProps, null);
    applyAccessibilityState(domProps, { selected: true });

    assert.deepEqual(domProps, { role: 'tab', 'aria-selected': true });
    assert.equal('aria-checked' in domProps, false);
    assert.equal('aria-expanded' in domProps, false);
});
