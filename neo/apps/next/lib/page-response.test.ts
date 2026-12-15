import assert from 'node:assert/strict';
import { test } from 'node:test';
import { pageResponse } from './page-response.ts';

test('an empty API response is unavailable, never an anonymous page', () => {
    for (const value of [null, {}, [], { code: 200 }, { data: [] }, { data: {} }, { data: 'error' }]) {
        assert.deepEqual(pageResponse(value, 200), { code: 503 });
    }
    assert.deepEqual(pageResponse({ code: 500 }, 200), { code: 503 });
});

test('missing and restricted pages keep their status', () => {
    assert.deepEqual(pageResponse({ code: '403' }, 200), { code: 403 });
    assert.deepEqual(pageResponse(null, 404), { code: 404 });
});

test('the original page, redirect and viewer reach the client unchanged', () => {
    for (const data of [{ logged: 0 }, { redirect: '/about' }, { user: { id: 7 } }, { page_status: 403 }]) {
        assert.equal(pageResponse({ data, code: 200 }, 200).data, data);
    }
});
