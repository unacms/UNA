import { test } from 'node:test';
import assert from 'node:assert/strict';
import { stripTags } from './strip-tags.ts';

test('inserts spaces at block and line-break boundaries', () => {
    assert.equal(stripTags('<h3>Environment</h3><p>UNA CMS 15.0</p>'), 'Environment UNA CMS 15.0');
    assert.equal(stripTags('Line 1<br>Line 2<br />Line 3'), 'Line 1 Line 2 Line 3');
    assert.equal(stripTags('<ul><li>One</li><li>Two</li></ul>'), 'One Two');
});

test('keeps inline markup inside a word seamless', () => {
    assert.equal(stripTags('<p><strong>Hel</strong>lo <em>world</em></p>'), 'Hello world');
});

test('passes falsy values through unchanged', () => {
    assert.equal(stripTags(''), '');
    assert.equal(stripTags(null), null);
    assert.equal(stripTags(undefined), undefined);
});
