import { test } from 'node:test';
import assert from 'node:assert/strict';
import { applyAccessibilityState, extractWebAccessibilityProps } from './web-accessibility.ts';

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

test('extractWebAccessibilityProps consumes accessibilityLabel into accessibleLabel and omits it from domProps', () => {
    const { domProps, accessibleLabel } = extractWebAccessibilityProps({
        accessibilityLabel: 'Comments: 5',
        id: 'comments-link',
        'data-testid': 'forum-comments',
    });

    assert.equal(accessibleLabel, 'Comments: 5');
    assert.equal('accessibilityLabel' in domProps, false);
    assert.equal('aria-label' in domProps, false);
    assert.deepEqual(domProps, { id: 'comments-link', 'data-testid': 'forum-comments' });
});

test('extractWebAccessibilityProps prioritizes alt, then aria-label, then accessibilityLabel, then childrenText', () => {
    assert.equal(
        extractWebAccessibilityProps(
            { 'aria-label': 'Aria label', accessibilityLabel: 'RN label' },
            { alt: 'Alt label', childrenText: 'Child text' },
        ).accessibleLabel,
        'Alt label',
    );

    assert.equal(
        extractWebAccessibilityProps(
            { 'aria-label': 'Aria label', accessibilityLabel: 'RN label' },
            { childrenText: 'Child text' },
        ).accessibleLabel,
        'Aria label',
    );

    assert.equal(
        extractWebAccessibilityProps(
            { accessibilityLabel: 'RN label' },
            { childrenText: 'Child text' },
        ).accessibleLabel,
        'RN label',
    );

    assert.equal(
        extractWebAccessibilityProps({}, { childrenText: 'Child text' }).accessibleLabel,
        'Child text',
    );

    assert.equal(
        extractWebAccessibilityProps({}).accessibleLabel,
        undefined,
    );
});

test('extractWebAccessibilityProps maps accessibilityRole and accessibilityState without leaking RN props', () => {
    const { domProps } = extractWebAccessibilityProps({
        accessibilityRole: 'button',
        accessibilityState: { selected: true, expanded: false },
        accessibilityHint: 'Opens comments',
        accessibilityElementsHidden: true,
        accessibilityViewIsModal: false,
        accessibilityLiveRegion: 'polite',
        accessibilityValue: { now: 5 },
        accessibilityActions: [{ name: 'activate' }],
        accessibilityDisabled: false,
        importantForAccessibility: 'yes',
        accessible: true,
        'aria-current': 'page',
        title: 'View comments',
    });

    assert.deepEqual(domProps, {
        role: 'button',
        'aria-selected': true,
        'aria-expanded': false,
        'aria-current': 'page',
        title: 'View comments',
    });
    assert.equal('accessibilityRole' in domProps, false);
    assert.equal('accessibilityState' in domProps, false);
    assert.equal('accessibilityHint' in domProps, false);
    assert.equal('importantForAccessibility' in domProps, false);
    assert.equal('accessible' in domProps, false);
});

test('extractWebAccessibilityProps preserves explicit role and aria-* over RN equivalents', () => {
    const { domProps } = extractWebAccessibilityProps({
        role: 'tab',
        accessibilityRole: 'button',
        'aria-selected': false,
        accessibilityState: { selected: true, disabled: true },
    });

    assert.deepEqual(domProps, {
        role: 'tab',
        'aria-selected': false,
        'aria-disabled': true,
    });
});
