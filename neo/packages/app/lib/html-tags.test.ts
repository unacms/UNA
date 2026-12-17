/// <reference types="node" />
// Run with `node --test packages/app/lib/html-tags.test.ts` from the NEO root (Node 24 strips the types).
import assert from 'node:assert/strict';
import test from 'node:test';
import { decodeHtmlEntities, dropSourceLineBreaks, replaceInTags } from './html-tags.ts';

const ENTITIES: Record<string, string> = { '&lt;': '<', '&gt;': '>', '&amp;': '&', '&quot;': '"', '&mdash;': '\u2014', '&#60;': '<', '&#600;': '\u0258' };
const decode = (s: string) => s.replace(/&#?\w+;/g, (m) => ENTITIES[m] ?? m);
const dropHandlers = (s: string) => s.replace(/\son[a-z]+\s*=\s*("[^"]*"|'[^']*'|[^\s>]+)/gi, '');

test('escaped code stays text', () => {
    const code = '<code>i&lt;n &amp;&amp; &lt;?php &lt;!-- x --&gt; &#60;b&#62; &amp;lt;</code>';
    assert.equal(decodeHtmlEntities(code, decode), code);
    assert.equal(decodeHtmlEntities('<p>a &mdash; b &quot;c&quot; &#600;</p>', decode), '<p>a \u2014 b "c" \u0258</p>');
});

test('a link keeps its query, and a quote can not end an attribute', () => {
    assert.equal(decodeHtmlEntities('<a href="/x?a=1&amp;b=2">x</a>', decode), '<a href="/x?a=1&b=2">x</a>');
    const quoted = '<a title="&quot; onclick=&quot;x">x</a>';
    assert.equal(decodeHtmlEntities(quoted, decode), quoted);
});

test('a tag ends where the browser ends it, not at the first ">"', () => {
    const attribute = '<a title="a > b" data-x="&quot; target=&quot;_blank">x</a>';
    assert.equal(decodeHtmlEntities(attribute, decode), attribute);
    const text = '<p>if (a < b &amp;lt; c > d)</p>';
    assert.equal(decodeHtmlEntities(text, decode), text);
});

test('next to markup that is read in its own way, nothing that could be markup is decoded', () => {
    const embed = '<iframe src="/x?a=1&amp;b=2"></iframe><p>&lt;b&gt; &amp;lt; &quot;</p>';
    assert.equal(decodeHtmlEntities(embed + '&mdash;', decode), embed + '\u2014');
});

test('only a pre keeps its line breaks', () => {
    assert.equal(dropSourceLineBreaks('<p>a</p>\r\n<pre>x\n  y\n</pre>\n<p>b</p>'), '<p>a</p><pre>x\n  y\n</pre><p>b</p>');
});

test('text that looks like an attribute is kept, a real one is dropped', () => {
    assert.equal(
        replaceInTags('<pre><code>let one = 1; &lt;b onclick="x"&gt; 1 < 2 on = 3</code></pre><img src="a" onerror="x">', dropHandlers),
        '<pre><code>let one = 1; &lt;b onclick="x"&gt; 1 < 2 on = 3</code></pre><img src="a">',
    );
});

test('a handler can not hide behind a ">" or an unusual tag', () => {
    for (const html of [
        '<img alt=">" onerror=x>',
        "<img alt='<p>' onerror=x>",
        '<img a"b onerror=x>',
        '<img alt="<p>" title=\'">\' onerror=x>',
        '<a b=\u00a0"><img title=">" onerror=x>',
        '<!-- <a b=\' --><img title=\'>\' onerror=x>',
        '<textarea><a b=\'</textarea><img title=\'>\' onerror=x>',
        '<svg><a b=c><img title=\'>\' onerror=x></svg>',
        '<img alt="unclosed onerror=x>',
        '<img src=a onerror=x',
    ]) assert.doesNotMatch(replaceInTags(html, dropHandlers), /onerror/, html);
});
