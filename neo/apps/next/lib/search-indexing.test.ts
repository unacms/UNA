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
    assert.equal(pageRobots(42), null);
});

test("UNA's page rule", () => {
    assert.deepEqual(pageRobots('noindex'), { index: false, follow: true });
    assert.deepEqual(pageRobots('NOINDEX,NOFOLLOW'), { index: false, follow: false });
    assert.deepEqual(pageRobots('nofollow'), { index: true, follow: false });
    assert.deepEqual(pageRobots('none'), { index: false, follow: false });
});

test('the site switch keeps every page out, links still followed', () => {
    assert.deepEqual(pageRobots(undefined, true), { index: false, follow: true });
    assert.deepEqual(pageRobots('nofollow', true), { index: false, follow: false });
});
