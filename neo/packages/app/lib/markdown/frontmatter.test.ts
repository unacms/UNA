/// <reference types="node" />
// Run with `node --test packages/app/lib/markdown/frontmatter.test.ts` from the NEO root.
import assert from 'node:assert/strict'
import test from 'node:test'
import { getFrontMatterErrorLine, parseFrontMatter } from './frontmatter.ts'

test('a value with a colon needs quotes, and the error names its line in the page', () => {
    assert.equal(getFrontMatterErrorLine('---\ntitle: Intro\ndescription: every kind: communities\n---\n\nText'), 3)
    assert.equal(getFrontMatterErrorLine('---\r\ntitle: a: b\r\n---\r\nText'), 2)
    assert.equal(getFrontMatterErrorLine('---\ntitle: Intro\ndescription: "every kind: communities"\n---\n\nText'), null)
})

test('pages without front matter can be saved', () => {
    assert.equal(getFrontMatterErrorLine(''), null)
    assert.equal(getFrontMatterErrorLine('# Title\n\nNote: read this: now'), null)
    // A horizontal rule on the first line.
    assert.equal(getFrontMatterErrorLine('---\n\nNote: read this: now'), null)
})

test('broken front matter still renders as the page body', () => {
    const source = '---\ntitle: a: b\n---\nText'
    const { attributes, body, error } = parseFrontMatter(source)
    assert.equal(attributes, null)
    assert.equal(body, source)
    assert.ok(error)
})
