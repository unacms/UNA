// Run from neo with node --test apps/next/lib/wiki-markdown.test.ts
import assert from 'node:assert/strict'
import { createRequire, registerHooks } from 'node:module'
import test from 'node:test'
import { pathToFileURL } from 'node:url'
import { createElement } from 'react'
import { renderToReadableStream } from 'react-dom/server'

test('Wiki streams independent articles with one parser and leaves other Markdown client-only', async t => {
    const entry = pathToFileURL(createRequire(import.meta.url).resolve('react-native-enriched-markdown'))
    const renderer = new URL('./web/EnrichedMarkdownText.js', entry)
    const wasm = new URL('./web/wasm/md4c.js', entry)
    let loads = 0
    // Match Next's two aliases without requiring a generated .cjs copy or a Next build.
    const hooks = registerHooks({
        resolve(id, context, next) {
            if (id === 'react-native') return next('react-native-web', context)
            if (id === './wasm/md4c') {
                loads++
                return { url: wasm.href, format: 'commonjs', shortCircuit: true }
            }
            return next(id, context)
        },
    })
    t.after(() => hooks.deregister())
    const { EnrichedMarkdownText } = await import(renderer.href)
    async function render(markdown: string, renderOnServer?: boolean) {
        const stream = await renderToReadableStream(createElement(EnrichedMarkdownText, { markdown, renderOnServer }))
        await stream.allReady
        return new Response(stream).text()
    }

    assert.equal(await render('Other content'), '')
    assert.equal(loads, 0)
    const pages = await Promise.all(['One', 'Two'].map(title =>
        render(`# ${title}\n\n**${title}** and [Link](/about)`, true)
    ))
    for (const [index, title] of ['One', 'Two'].entries()) {
        assert.ok(pages[index].includes('>' + title + '</h1>'))
        assert.ok(pages[index].includes('>' + title + '</strong>'))
        assert.ok(pages[index].includes('href="/about"'))
        assert.equal(pages[index].includes(index ? 'One' : 'Two'), false)
    }
    assert.equal(loads, 1)
    assert.equal(await render('Other content'), '')
})
