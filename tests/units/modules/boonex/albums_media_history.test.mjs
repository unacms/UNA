import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import vm from 'node:vm'

const script = readFileSync(new URL('../../../../modules/boonex/albums/js/media_view.js', import.meta.url), 'utf8')

test('album arrows and traversal preserve the first title without pushing during popstate', () => {
    const initial = 'https://example.org/photo/one'
    const location = { href: initial }
    const document = { title: 'First' }
    const pushes = []
    const reloads = []
    const handlers = new Map()
    const history = {
        pushState(state, title, url) {
            pushes.push(state)
            location.href = new URL(url, location.href).href
        },
    }
    let viewerMounted = true
    const $ = selector => ({
        length: selector === '.bx-albums-media-view' && viewerMounted ? 1 : 0,
        ready: fn => fn(),
        on(name, fn) { handlers.set(name, fn) },
        off(name) { handlers.delete(name); return this },
        each(fn) { fn() },
        attr() { return 'bx-page-block-7' },
    })
    const context = { $, window: { history }, location, document, history, loadDynamicBlock: (id, url) => reloads.push([id, url]) }
    vm.runInNewContext(script, context)
    const pop = handlers.get('popstate.bxAlbums')
    context.bx_albums_reload_page('/photo/two', 'Second')
    const second = location.href
    assert.equal(document.title, 'Second')
    location.href = initial
    pop({ originalEvent: { state: null } })
    assert.equal(document.title, 'First')
    location.href = second
    pop({ originalEvent: { state: pushes[0] } })
    assert.equal(document.title, 'Second')
    location.href += '#comments'
    pop({ originalEvent: { state: null } })
    location.href = 'https://example.org/people'
    document.title = 'People'
    pop({ originalEvent: { state: { htmx: true } } })
    assert.equal(document.title, 'People')
    viewerMounted = false
    pop({ originalEvent: { state: null } })
    pop({})
    assert.equal(document.title, 'People')
    assert.equal(pushes.length, 1)
    assert.deepEqual(reloads, [[7, '/photo/two'], [7, initial], [7, second]])
})

test('an existing History adapter owns navigation when loaded', () => {
    const pushes = []
    const History = {
        Adapter: { bind(target, name) { assert.equal(name, 'statechange') } },
        pushState(state) { pushes.push(state.url) },
    }
    const history = { pushState() { assert.fail('two history owners') } }
    const context = {
        window: { History, history }, History, history,
        location: { href: 'https://example.org/photo/one' }, document: {},
        $: () => ({ ready: fn => fn() }),
    }
    vm.runInNewContext(script, context)
    context.bx_albums_reload_page('/photo/two', 'Second', true, false)
    assert.deepEqual(pushes, ['/photo/two'])
})
