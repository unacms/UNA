import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import vm from 'node:vm'

function load(file, context) {
    const source = readFileSync(new URL('../../../../modules/boonex/' + file, import.meta.url), 'utf8')
    vm.runInNewContext(source, context)
    return context
}

function timeline(fetch) {
    const context = load('timeline/js/view.js', {
        BxTimelineMain: function () {},
        window: { fetch },
        $: { param: data => new URLSearchParams([['type', data.type], ...data.id.map(id => ['id[]', id])]).toString() },
    })
    return Object.assign(Object.create(context.BxTimelineView.prototype), {
        _sActionsUrl: '/timeline/',
        _aMarkAsViewed: [12, 13],
        _aMarkedAsViewed: [9],
        _getDefaultData: () => ({ type: 'public' }),
    })
}

test('Timeline sends one nonblocking form and removes only acknowledged IDs', async () => {
    const requests = []
    const view = timeline(async (url, options) => {
        requests.push({ url, options })
        return { ok: true, json: async () => ({ id: ['12', '13'] }) }
    })
    const first = view.sendMarkPostAsViewed()
    view.sendMarkPostAsViewed()
    view._aMarkAsViewed.push(14)
    await first
    assert.equal(requests.length, 1)
    const [{ url, options }] = requests
    assert.equal(url, '/timeline/mark_as_read/')
    assert.equal(options.method, 'POST')
    assert.equal(options.keepalive, true)
    assert.equal(options.credentials, 'same-origin')
    assert.deepEqual([...new URLSearchParams(options.body)], [['type', 'public'], ['id[]', '12'], ['id[]', '13']])
    assert.deepEqual([...view._aMarkAsViewed], [14])
    assert.deepEqual([...view._aMarkedAsViewed], [9, 12, 13])
})

test('Timeline retains pending items after an error and skips empty batches', async () => {
    let calls = 0
    const view = timeline(async () => {
        if (++calls === 1) throw new Error('offline')
        return { ok: true, json: async () => ({ id: [12, 13] }) }
    })
    await view.sendMarkPostAsViewed()
    assert.deepEqual([...view._aMarkAsViewed], [12, 13])
    await view.sendMarkPostAsViewed()
    await view.sendMarkPostAsViewed()
    assert.equal(calls, 2)
    assert.deepEqual([...view._aMarkAsViewed], [])
})

test('Connect waits for each session response and rejects failed sessions without leaking data', async () => {
    const StripeConnect = { init: options => options }
    const calls = []
    const responses = [{ code: 0, secret: 'first' }, { code: '0', secret: 'second' }, { code: 1 }, null]
    const { BxStripeConnectEmbeds } = load('stripe_connect/js/embeds.js', {
        window: { StripeConnect }, StripeConnect,
        $: { ajax: async options => {
            calls.push(options)
            const value = responses.shift()
            if (!value) throw new Error('private response')
            return value
        } },
    })
    const embed = new BxStripeConnectEmbeds({ sActionUrl: '/connect/', iProfileId: 17 })
    StripeConnect.onLoad()
    const session = embed._oStripeConnect.fetchClientSecret
    const pending = session()
    assert.equal(typeof pending.then, 'function')
    assert.equal(await pending, 'first')
    assert.equal(await session(), 'second')
    await assert.rejects(session(), /session unavailable/)
    await assert.rejects(session(), /session unavailable/)
    assert.equal(calls.length, 4)
    for (const call of calls) {
        assert.notEqual(call.async, false)
        assert.equal(call.url, '/connect/account_session_create/17')
    }
})
