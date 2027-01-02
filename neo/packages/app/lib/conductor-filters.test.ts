import assert from 'node:assert/strict';
import test from 'node:test';
import { resizedTabEndpoint } from './conductor-filters.ts';

const next = { request_url: 'list', params: { per_page: 12 } };
const previous = { request_url: 'list', params: { per_page: 5, filters: { keyword: 'cats' } } };

test('search events have filters but no raw form values', () => {
    assert.deepEqual(resizedTabEndpoint(previous, next), {
        request_url: 'list', params: { per_page: 12, filters: { keyword: 'cats' } },
    });
});

test('form values and cleared filters survive resizing', () => {
    const form = { keyword: '' };
    const cleared = { request_url: 'list', params: { filters: {} }, filterFormValues: form };
    assert.deepEqual(resizedTabEndpoint(cleared, next), {
        request_url: 'list', params: { per_page: 12, filters: {} }, filterFormValues: form,
    });
});

test('a missing list, another endpoint or an unfiltered list keeps the response intact', () => {
    assert.equal(resizedTabEndpoint(previous, null), null);
    assert.equal(resizedTabEndpoint({ ...previous, request_url: 'other' }, next), next);
    assert.equal(resizedTabEndpoint({ request_url: 'list' }, next), next);
});
