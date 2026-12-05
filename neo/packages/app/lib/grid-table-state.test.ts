import { test } from 'node:test';
import assert from 'node:assert/strict';
import { resolveGridTableState } from './grid-table-state.ts';

test('returns rows whenever at least one row is present', () => {
    assert.equal(resolveGridTableState({ rows: [{ id: 1 }], status: 'success', hasNextPage: false }), 'rows');
    assert.equal(resolveGridTableState({ rows: [{ id: 1 }], status: 'pending', hasNextPage: true }), 'rows');
});

test('returns loading while initial query is pending or fetching next page with no rows', () => {
    assert.equal(resolveGridTableState({ rows: [], status: 'pending', hasNextPage: false }), 'loading');
    assert.equal(resolveGridTableState({ rows: [], status: 'success', hasNextPage: true }), 'loading');
});

test('returns empty when no rows remain after load completes or errors', () => {
    assert.equal(resolveGridTableState({ rows: [], status: 'success', hasNextPage: false }), 'empty');
    assert.equal(resolveGridTableState({ rows: [], status: 'error', hasNextPage: false }), 'empty');
    assert.equal(resolveGridTableState({ rows: undefined, status: 'success', hasNextPage: false }), 'empty');
});
