/// <reference types="node" />
import assert from 'node:assert/strict';
import test from 'node:test';
import { isUrl, safeSitePath } from './url-check.ts';

test('rejects numeric file IDs, decimals, and non-URLs', () => {
    assert.equal(isUrl('2966'), false);
    assert.equal(isUrl('3337'), false);
    assert.equal(isUrl('0'), false);
    assert.equal(isUrl('1.5'), false);
    assert.equal(isUrl('15.0.0'), false);
    assert.equal(isUrl('0x7f000001'), false);
    assert.equal(isUrl('not a url.com'), false);
    assert.equal(isUrl('javascript:alert(1)'), false);
    assert.equal(isUrl(''), false);
    assert.equal(isUrl(2966), false);
    assert.equal(isUrl(null), false);
});

test('accepts http(s) URLs, bare domains, ports, punycode TLDs, and IPv4', () => {
    assert.equal(isUrl('https://unacms.com/view-product/discussions'), true);
    assert.equal(isUrl('http://localhost:3000'), true);
    assert.equal(isUrl('unacms.com'), true);
    assert.equal(isUrl('sub.example.co.uk/path?a=1#hash'), true);
    assert.equal(isUrl('example.com:8080/app'), true);
    assert.equal(isUrl('example.xn--p1ai'), true);
    assert.equal(isUrl('192.168.1.1/status'), true);
    assert.equal(isUrl('999.999.999.999'), false);
});

test('safeSitePath keeps same-site paths', () => {
    assert.equal(safeSitePath('home'), '/home');
    assert.equal(safeSitePath('/groups?x=1#c'), '/groups?x=1#c');
    assert.equal(safeSitePath('search?q=a:b'), '/search?q=a:b');
});

test('safeSitePath rejects other origins and junk', () => {
    for (const value of ['\\evil.com', '/\\evil.com', '//evil.com', '///evil.com', 'https://evil.com', 'javascript:alert(1)',
        'java\tscript:alert(1)', '/a\nb', '', '   ', null, undefined, 42]) {
        assert.equal(safeSitePath(value), null, String(value));
    }
});
