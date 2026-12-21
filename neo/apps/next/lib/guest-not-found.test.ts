import assert from 'node:assert/strict';
import { test } from 'node:test';
import { guestNotFound, missingPageRequest } from './guest-not-found.ts';

test('only the explicit guest 404 strings can reach the error view', () => {
    const safe = { title: 'Public heading', text: 'Public explanation' };
    const page = { page_status: 404, title: 'Private', description: 'Private', guest_not_found: { ...safe, id: 12 } };
    assert.deepEqual(guestNotFound(page), safe);
    assert.deepEqual(guestNotFound({ ...page, page_status: '404' }), safe);
    for (const unsafe of [
        null, undefined, { ...page, page_status: 403 }, { ...page, page_status: 200 },
        { ...page, user: { id: 5 } }, { ...page, redirect: '/login' },
        { ...page, guest_not_found: undefined }, { ...page, guest_not_found: { title: 'X', text: ' ' } },
        { ...page, guest_not_found: { title: {}, text: 'X' } },
    ]) assert.equal(guestNotFound(unsafe), undefined);
});

test('a 404 lookup can only send a single page path to UNA', () => {
    const url = missingPageRequest('/people/%C3%A9-1', '');
    assert.ok(url);
    assert.deepEqual(new URL(url, 'https://example.org').searchParams.getAll('params[]'), ['people/é-1']);
    for (const path of ['/', '//example.org', '/api/foo', '/_next/a', '/static/test', '/file.js', '/x%26y', '/bad%']) {
        assert.equal(missingPageRequest(path, ''), null);
    }
    assert.equal(missingPageRequest('/page', 'id=1'), null);
});
