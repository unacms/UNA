/// <reference types="node" />
// Run with `node --test packages/app/lib/markdown/images.test.ts` from the NEO root.
import assert from 'node:assert/strict'
import test from 'node:test'
import { resolveMarkdownImagePreviewUrl, splitSizedMarkdownImages, unaStoragePathPattern } from './images.ts'

test('resolves UNA storage paths to Next image optimizer preview URLs', () => {
    assert.equal(
        resolveMarkdownImagePreviewUrl('sys_wiki_files/abc123', 'https://api.unacms.com'),
        '/_next/image?url=https%3A%2F%2Fapi.unacms.com%2Fs%2Fsys_wiki_files%2Fabc123&w=1920&q=75',
    )
    assert.equal(
        resolveMarkdownImagePreviewUrl('/sys_wiki_files/abc123', 'https://api.unacms.com/'),
        '/_next/image?url=https%3A%2F%2Fapi.unacms.com%2Fs%2Fsys_wiki_files%2Fabc123&w=1920&q=75',
    )
    assert.equal(
        resolveMarkdownImagePreviewUrl('sys_wiki_files/abc123', ''),
        '/s/sys_wiki_files/abc123',
    )
})

test('preserves already-resolved and external http(s) preview URLs and rejects unsafe schemes', () => {
    assert.equal(
        resolveMarkdownImagePreviewUrl('https://cdn.example.com/shot.png', 'https://api.unacms.com'),
        'https://cdn.example.com/shot.png',
    )
    assert.equal(
        resolveMarkdownImagePreviewUrl('/static/logo.png', 'https://api.unacms.com'),
        '/static/logo.png',
    )
    assert.equal(
        resolveMarkdownImagePreviewUrl('/_next/image?url=foo&w=640&q=75', 'https://api.unacms.com'),
        '/_next/image?url=foo&w=640&q=75',
    )
    assert.equal(
        resolveMarkdownImagePreviewUrl('javascript:alert(1)', 'https://api.unacms.com'),
        '',
    )
})

test('splitSizedMarkdownImages still extracts sized images and keeps standard ones in markdown', () => {
    const parts = splitSizedMarkdownImages('Before\n\n![Hero](sys_wiki_files/hero =480x320)\n\n![Plain](sys_wiki_files/plain)')
    assert.equal(parts.length, 3)
    assert.equal(parts[1]?.kind, 'image')
})

test('an <img> without a size becomes a Markdown image', () => {
    const text = (markdown: string) => splitSizedMarkdownImages(markdown).map((part: any) => part.markdown ?? part.kind).join('|')
    assert.equal(text('See <img src="sys_wiki_files/a" alt="A [b]"> here'), 'See ![A b](sys_wiki_files/a) here')
    assert.equal(text('<p align="center"><img src="/a (1).png" width="100%"></p>').replace(/\s+/g, ' '), '<p align="center"> ![](/a%20%281%29.png) </p>')
    assert.equal(text('Use `<img src="a">` for it'), 'Use `<img src="a">` for it')
    assert.equal(text('<img src="a" width="100">'), 'image')
    // A stray backtick doesn't open a code span over the next paragraph.
    assert.equal(text('a ` b\n\nc <img src="a"> d ` e'), 'a ` b\n\nc ![](a) d ` e')
    assert.equal(text('``a ` <img src="a">`` <img src="b">'), '``a ` <img src="a">`` ![](b)')
})

test('an indented <img> leaves its HTML wrapper, but not its list item', () => {
    const text = (markdown: string) => splitSizedMarkdownImages(markdown).map((part: any) => part.markdown ?? part.kind).join('|')
    assert.equal(
        text('<p align="center">\n  <img src="sys_wiki_files/a" alt="Demo">\n</p>'),
        '<p align="center">\n  \n\n![Demo](sys_wiki_files/a)\n\n\n</p>',
    )
    assert.equal(text('1. Step\n   <img src="a">\n2. Next'), '1. Step\n   ![](a)\n2. Next')
})

test('storage paths of any module are recognized', () => {
    const id = 'iqmxpqwxxsgwwia7utbuhy3kzx7r9qvw'
    assert.ok(unaStoragePathPattern.test(`bx_wiki_files/${id}`))
    assert.ok(unaStoragePathPattern.test('sys_wiki_files/hero'))
    assert.ok(!unaStoragePathPattern.test('images/logo.png'))
    assert.ok(!unaStoragePathPattern.test(`https://example.com/a/${id}`))
})
