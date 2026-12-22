import assert from 'node:assert/strict';
import { test } from 'node:test';
import { pageResponse, usesNotFound } from './page-response.ts';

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

test('only actual missing pages use the framework noindex', () => {
    for (const page_status of [404, '404']) {
        assert.equal(usesNotFound({ code: 200, data: { page_status } }, 'missing'), true);
        assert.equal(usesNotFound({ code: 503, data: { page_status } }, 'missing'), false);
    }
    assert.equal(usesNotFound({ code: 404 }, 'missing.png'), true);
    for (const path of ['', 'home', 'index']) assert.equal(usesNotFound({ code: 404 }, path), false);
    assert.equal(usesNotFound({ code: 403 }, 'tasks-home'), false);
    assert.equal(usesNotFound({ code: 200, data: { page_status: 403 } }, 'tasks-home'), false);
    assert.equal(usesNotFound({ code: 200 }, 'about'), false);
});
