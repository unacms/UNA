import test from 'node:test';
import assert from 'node:assert/strict';
import { withSeeMore } from './see-more.ts';

const LINK = '… [more]';

test('a single paragraph keeps the link inside it', () => {
    assert.equal(withSeeMore('<p>Hello there</p>', LINK), '<p>Hello there… [more]</p>');
});

test('the last of several paragraphs takes the link', () => {
    assert.equal(withSeeMore('<p>One</p><p>Two</p>', LINK), '<p>One</p><p>Two… [more]</p>');
});

test('a list after the last paragraph: the link goes in its last item', () => {
    assert.equal(
        withSeeMore('<p>Hello</p><ol><li>Fixed.</li><li>Paginate</li></ol>', LINK),
        '<p>Hello</p><ol><li>Fixed.</li><li>Paginate… [more]</li></ol>',
    );
});

test('an item that ends in an image', () => {
    assert.equal(
        withSeeMore('<p>Hello</p><ul><li>Look<img src="a.png"></li></ul>', LINK),
        '<p>Hello</p><ul><li>Look<img src="a.png">… [more]</li></ul>',
    );
});

test('a paragraph inside an item', () => {
    assert.equal(
        withSeeMore('<ul><li><p>One</p></li><li><p>Two</p></li></ul>', LINK),
        '<ul><li><p>One</p></li><li><p>Two… [more]</p></li></ul>',
    );
});

test('a quote and a heading', () => {
    assert.equal(withSeeMore('<p>A</p><blockquote>Quoted</blockquote>', LINK), '<p>A</p><blockquote>Quoted… [more]</blockquote>');
    assert.equal(withSeeMore('<p>A</p><h2>Title</h2>', LINK), '<p>A</p><h2>Title… [more]</h2>');
});

test('never inside a link or bold text the cut closed', () => {
    assert.equal(withSeeMore('<p>See <a href="/x">this pa</a></p>', LINK), '<p>See <a href="/x">this pa</a>… [more]</p>');
    assert.equal(withSeeMore('<p><strong>Bold</strong></p>', LINK), '<p><strong>Bold</strong>… [more]</p>');
});

test('whitespace between and after the closing tags', () => {
    assert.equal(withSeeMore('<ol>\n<li>One</li>\n</ol>\n', LINK), '<ol>\n<li>One… [more]</li>\n</ol>\n');
});

test('text that does not end in a block gets the link appended', () => {
    assert.equal(withSeeMore('Plain text', LINK), 'Plain text… [more]');
    assert.equal(withSeeMore('<p>One</p>Two', LINK), '<p>One</p>Two… [more]');
    assert.equal(withSeeMore('<p>One</p><br>', LINK), '<p>One</p><br>… [more]');
    assert.equal(withSeeMore('<p>One</p><img src="a.png">', LINK), '<p>One</p><img src="a.png">… [more]');
    assert.equal(withSeeMore('<p>One</p><table><tr><td>x</td></tr></table>', LINK), '<p>One</p><table><tr><td>x</td></tr></table>… [more]');
    assert.equal(withSeeMore('', LINK), '… [more]');
});

test('a list with no item to hold the link', () => {
    assert.equal(withSeeMore('<p>One</p><ul></ul>', LINK), '<p>One</p><ul></ul>… [more]');
});
