import assert from 'node:assert/strict';
import test from 'node:test';
import { legacySearchTarget } from './legacy-search.ts';

function visit(method = 'GET', headers: Record<string, string> = {}, path = '/searchKeyword.php') {
    const url = new URL(path, 'https://community.example:8443');
    return legacySearchTarget({ method, headers: new Headers(headers), nextUrl: url });
}

test('legacy search links stay on the same site and keep the full query', () => {
    const query = '?keyword=hello+world%26more&section=people&section=posts&empty=&start=24';
    for (const method of ['GET', 'HEAD']) {
        const result = visit(method, { accept: 'text/html,application/xhtml+xml', 'sec-fetch-mode': 'navigate' }, '/searchKeyword.php' + query);
        assert.equal(result?.href, 'https://community.example:8443/search-keyword' + query);
    }
    assert.equal(visit()?.pathname, '/search-keyword');
    assert.equal(visit('HEAD', { accept: '*/*' })?.pathname, '/search-keyword');
});

test('API endpoints, content fragments and the destination itself do not redirect', () => {
    for (const path of ['/search-keyword', '/api/searchKeyword.php', '/searchKeywordContent.php', '/searchKeyword.php/extra', '/api.php?r=searchKeyword.php'])
        assert.equal(visit('GET', {}, path), null, path);
});

test('form submissions, background fetches and non-HTML clients keep the PHP endpoint', () => {
    for (const method of ['POST', 'PUT', 'DELETE', 'OPTIONS'])
        assert.equal(visit(method), null, method);
    for (const [key, value] of [
        ['X-Requested-With', 'XMLHttpRequest'], ['Sec-Fetch-Mode', 'cors'], ['Sec-Fetch-Mode', 'same-origin'],
        ['Accept', 'application/json'], ['Content-Type', 'application/x-www-form-urlencoded'],
        ['Content-Type', 'multipart/form-data; boundary=test'],
    ] as const)
        assert.equal(visit('GET', { [key]: value }), null, value);
});
