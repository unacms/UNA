/// <reference types="node" />
// Run with `node --test packages/app/lib/editor/source-html.test.ts` from the NEO root (Node 24 strips the types).
import assert from 'node:assert/strict';
import test from 'node:test';
import { codeBlocksToPre, htmlTableToMarkdown, preToCodeBlock, sourceToEditorHtml } from './source-html.ts';

test('a pre block keeps its lines, entities included', () => {
    assert.equal(
        preToCodeBlock('<p>x</p><pre><code>&lt;h1&gt;\n  &lt;neo-slot&gt;\n&lt;/h1&gt;</code></pre>'),
        '<p>x</p><codeblock><p>&lt;h1&gt;</p><p>  &lt;neo-slot&gt;</p><p>&lt;/h1&gt;</p></codeblock>',
    );
    assert.equal(preToCodeBlock('<pre>a<br>b<br/><b>c</b></pre>'), '<codeblock><p>a</p><p>b</p><p>c</p></codeblock>');
    assert.equal(preToCodeBlock('<pre>{ "group": "profile" }</pre>'), '<codeblock><p>{ "group": "profile" }</p></codeblock>');
});

test('a table becomes GFM Markdown with its header, alignment and inline formatting', () => {
    const table = `<table><thead><tr><th>Change</th><th style="text-align: center">RC4</th></tr></thead>
        <tbody><tr><td><strong>Remember</strong> me</td><td>No <a href="https://example.com/x">switch</a></td></tr>
        <tr><td>NEO font</td><td><code>a|b</code></td></tr></tbody></table>`;
    assert.equal(htmlTableToMarkdown(table), [
        '| Change | RC4 |',
        '| --- | :---: |',
        '| **Remember** me | No [switch](https://example.com/x) |',
        '| NEO font | `a\\|b` |',
    ].join('\n'));
});

test('short rows are padded, an empty table is dropped', () => {
    assert.equal(htmlTableToMarkdown('<table><tr><td>a</td><td>b</td></tr><tr><td>c</td></tr></table>'), '| a | b |\n| --- | --- |\n| c |  |');
    assert.equal(htmlTableToMarkdown('<table></table>'), null);
});

test('source HTML gets code blocks and table placeholders', () => {
    const out = sourceToEditorHtml('<p>a</p><table><tr><th>x</th></tr><tr><td>1</td></tr></table><pre>l1\nl2</pre>', (md) => `<p><img alt="${md.length}"></p>`);
    assert.equal(out, '<p>a</p><p><img alt="19"></p><codeblock><p>l1</p><p>l2</p></codeblock>');
    assert.equal(sourceToEditorHtml('<p>plain</p>', () => 'x'), '<p>plain</p>');
});

test('plain cell text keeps its meaning: Markdown characters are escaped', () => {
    assert.equal(
        htmlTableToMarkdown('<table><tr><th>[Docs](https://x.com) **bold** _x_ a\\b</th></tr></table>'),
        '| \\[Docs\\](https://x.com) \\*\\*bold\\*\\* \\_x\\_ a\\\\b |\n| --- |',
    );
});

test('code spans hold backticks and entities as written', () => {
    assert.equal(htmlTableToMarkdown('<table><tr><td><code>a`b</code></td><td><code>&lt;b&gt; | x</code></td></tr></table>'),
        '| ``a`b`` | `<b> \\| x` |\n| --- | --- |');
});

test('a blank line inside pre is kept as an empty line', () => {
    assert.equal(preToCodeBlock('<pre>\na\n\nb\n</pre>'), '<codeblock><p>a</p><p>&nbsp;</p><p>b</p></codeblock>');
});

test('a stray "<" in text is kept', () => {
    assert.equal(preToCodeBlock('<pre>< 5\nnext</pre>'), '<codeblock><p>< 5</p><p>next</p></codeblock>');
    assert.equal(htmlTableToMarkdown('<table><tr><td>< 5</td></tr></table>'), '| \\< 5 |\n| --- |');
});

test('a pipe in a link URL does not split the cell', () => {
    assert.equal(htmlTableToMarkdown('<table><tr><td><a href="https://e.com/?f=a|b">Open</a></td></tr></table>'),
        '| [Open](https://e.com/?f=a%7Cb) |\n| --- |');
});

test('a code block is saved as a standard pre, with its blank lines and indents', () => {
    assert.equal(
        codeBlocksToPre('<p>a</p><codeblock><p>if (a &lt; b) {</p><p>\u00a0   x &amp;&amp; y;</p><br><p>&nbsp;</p><p>}</p></codeblock><p>b</p>'),
        '<p>a</p><pre><code>if (a &lt; b) {\n    x &amp;&amp; y;\n\n\n}</code></pre><p>b</p>',
    );
    assert.equal(codeBlocksToPre('<codeblock>one</codeblock>'), '<pre><code>one</code></pre>');
});

test('line breaks inside a code line are kept', () => {
    assert.equal(codeBlocksToPre('<codeblock><p>foo<br>bar</p><p><br></p><p>baz</p></codeblock>'), '<pre><code>foo\nbar\n\nbaz</code></pre>');
    assert.equal(codeBlocksToPre('<codeblock>line1\nline2</codeblock>'), '<pre><code>line1\nline2</code></pre>');
});

test('lines written with the Code button are one block; inline code stays inline', () => {
    assert.equal(
        codeBlocksToPre('<p><code>for (;;) {</code></p><p><code>  i++;</code></p><br><p><code>}</code></p><p>text</p>'),
        '<pre><code>for (;;) {\n  i++;\n\n}</code></pre><p>text</p>',
    );
    for (const html of [
        '<p><code>one line</code></p><p>text</p>',
        '<p><code>a</code> and <code>b</code></p><p><code>c</code></p>',
        '<p>see <code>a</code></p><p><code>b</code></p>',
    ]) assert.equal(codeBlocksToPre(html), html);
});

test('code saved, opened and saved again does not change', () => {
    const saved = '<p>a</p><pre><code>if (a &lt; b) {\n    &lt;?php &lt;!-- x --&gt;\n\n}</code></pre><p>b</p>';
    assert.equal(codeBlocksToPre(preToCodeBlock(saved)), saved);
    // As UNA's own editor saves it: the last line break is not a line.
    assert.equal(
        codeBlocksToPre(preToCodeBlock('<pre class="ql-syntax" spellcheck="false">a\n  b\n</pre>')),
        '<pre><code>a\n  b</code></pre>',
    );
});
