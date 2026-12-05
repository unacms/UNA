/// <reference types="node" />
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import test from 'node:test';
import { wrapTablesForScroll } from './table-html.ts';

test('leaves html without tables untouched', () => {
    const html = '<p>Hello <strong>world</strong></p>';
    assert.equal(wrapTablesForScroll(html), html);
    assert.equal(wrapTablesForScroll(''), '');
});

test('wraps top-level tables in horizontal scroll container', () => {
    const html = '<p>Intro</p><table><thead><tr><th>Attachments</th><th>Discovery</th></tr></thead></table><p>End</p>';
    assert.equal(
        wrapTablesForScroll(html),
        '<p>Intro</p><div class="u-table-wrap"><table><thead><tr><th>Attachments</th><th>Discovery</th></tr></thead></table></div><p>End</p>',
    );
});

test('wraps multiple sibling tables independently and does not double-wrap nested tables', () => {
    const html = '<table><tr><td><table><tr><td>Inner</td></tr></table></td></tr></table><table><tr><td>Two</td></tr></table>';
    assert.equal(
        wrapTablesForScroll(html),
        '<div class="u-table-wrap"><table><tr><td><table><tr><td>Inner</td></tr></table></td></tr></table></div><div class="u-table-wrap"><table><tr><td>Two</td></tr></table></div>',
    );
});

test('closes wrapper cleanly for unclosed table and ignores stray closing tags', () => {
    assert.equal(
        wrapTablesForScroll('</table><TABLE class="wide"><tr><td>Cell</td></tr>'),
        '</table><div class="u-table-wrap"><TABLE class="wide"><tr><td>Cell</td></tr></div>',
    );
});

test('utilities.css resets mid-word breaking inside table cells and links and scrolls .u-table-wrap', () => {
    const cssPath = path.resolve(import.meta.dirname, '../design/styles/utilities.css');
    const css = fs.readFileSync(cssPath, 'utf8');
    assert.match(css, /\.u-vanilla-html \.u-table-wrap[\s\S]*overflow-x:\s*auto/);
    assert.match(css, /\.u-vanilla-html :is\(th, td\)[\s\S]*\.u-vanilla-html :is\(th, td\) :is\(a, \.link\)[\s\S]*overflow-wrap:\s*normal[\s\S]*word-break:\s*normal/);
});
