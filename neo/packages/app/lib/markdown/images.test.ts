/// <reference types="node" />
// Run with `node --test packages/app/lib/markdown/images.test.ts` from the NEO root.
import assert from 'node:assert/strict'
import test from 'node:test'
import { resolveMarkdownImagePreviewUrl, splitSizedMarkdownImages } from './images.ts'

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
