// Run with `node --test apps/next/lib/search-indexing.test.ts` from the NEO root (Node 24 strips the types).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { isSiteNoindex, pageRobots } from './search-indexing.ts';

test('NEO_NOINDEX turns the site switch on', () => {
    for (const value of ['1', 'true', 'TRUE', ' yes ', 'on']) assert.equal(isSiteNoindex({ NEO_NOINDEX: value }), true, value);
    for (const value of [undefined, '', '0', 'false', 'no', 'off', 'maybe']) assert.equal(isSiteNoindex({ NEO_NOINDEX: value }), false, String(value));
});

test('a page without a rule prints no tag', () => {
    assert.equal(pageRobots(undefined), null);
    assert.equal(pageRobots(''), null);
    assert.equal(pageRobots('index, follow'), null);
    assert.equal(pageRobots('all'), null);
    assert.equal(pageRobots(42), null);
});

test("UNA's page rule is kept as written", () => {
    assert.equal(pageRobots('noindex'), 'noindex');
    assert.equal(pageRobots('NOINDEX,NOFOLLOW'), 'noindex, nofollow');
    assert.equal(pageRobots('none'), 'none');
    assert.equal(pageRobots('index, nosnippet'), 'nosnippet');
    assert.equal(pageRobots('noimageindex, max-snippet : 0'), 'noimageindex, max-snippet:0');
});

test('the site switch adds noindex to the page rule', () => {
    assert.equal(pageRobots(undefined, true), 'noindex');
    assert.equal(pageRobots('nosnippet', true), 'noindex, nosnippet');
    assert.equal(pageRobots('noindex, nofollow', true), 'noindex, nofollow');
    assert.equal(pageRobots('none', true), 'none');
});
