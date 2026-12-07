import { test } from 'node:test';
import assert from 'node:assert/strict';
import { resolveBrowseEmptyState, shouldShowEmptyState } from './empty-state.ts';

test('shows empty state when list is ready, empty, and has no next page (false or undefined)', () => {
    assert.equal(
        shouldShowEmptyState({
            hasRequestUrl: true,
            listReady: true,
            hasNextPage: false,
            isPending: false,
            isEmpty: true,
        }),
        true,
    );
    assert.equal(
        shouldShowEmptyState({
            hasRequestUrl: true,
            listReady: true,
            hasNextPage: undefined,
            isPending: false,
            isEmpty: true,
        }),
        true,
        'settled query with undefined hasNextPage still shows empty state',
    );
});

test('never shows empty state while loading, non-empty, more pages exist, or explicitly hidden', () => {
    assert.equal(
        shouldShowEmptyState({
            hasRequestUrl: true,
            listReady: false,
            hasNextPage: false,
            isEmpty: true,
        }),
        false,
    );
    assert.equal(
        shouldShowEmptyState({
            hasRequestUrl: true,
            listReady: true,
            hasNextPage: true,
            isEmpty: true,
        }),
        false,
    );
    assert.equal(
        shouldShowEmptyState({
            hasRequestUrl: true,
            listReady: true,
            hasNextPage: false,
            isEmpty: false,
        }),
        false,
    );
    assert.equal(
        shouldShowEmptyState({
            hideEmptyMsg: true,
            hasRequestUrl: true,
            listReady: true,
            hasNextPage: false,
            isEmpty: true,
        }),
        false,
    );
});

test('blank tab without a list request still shows empty state unless hidden', () => {
    assert.equal(shouldShowEmptyState({ isBlankTab: true }), true);
    assert.equal(shouldShowEmptyState({ isBlankTab: true, hideEmptyMsg: true }), false);
});

test('resolveBrowseEmptyState respects Studio custom overrides and API fallback', () => {
    const customPage = { custom: true, title: 'Custom videos message' };
    const defaultPage = { title: 'Page default' };
    const response = { title: 'No videos yet' };

    assert.equal(resolveBrowseEmptyState(customPage, response), customPage);
    assert.equal(resolveBrowseEmptyState(defaultPage, response), response);
    assert.equal(resolveBrowseEmptyState(defaultPage, null), defaultPage);
    assert.equal(resolveBrowseEmptyState(null, null), null);
});
