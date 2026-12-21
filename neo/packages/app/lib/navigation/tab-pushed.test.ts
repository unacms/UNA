import { test } from 'node:test'
import assert from 'node:assert/strict'
import {
    registerPushedKey,
    hasPushedKey,
    pushedUrlsOf,
    markResetOnFocusKey,
    consumeResetOnFocusKey,
    homeReturnAction,
} from './tab-pushed.ts'

test('a post pushed onto Home is tracked until it unmounts', () => {
    const cleanup = registerPushedKey('/tab0', '/item/1')
    assert.equal(hasPushedKey('/tab0'), true)
    assert.deepEqual(pushedUrlsOf('/tab0'), ['/item/1'])
    cleanup()
    assert.equal(hasPushedKey('/tab0'), false)
    assert.deepEqual(pushedUrlsOf('/tab0'), [])
})

test('Back to Home with a pushed post marks Home and opens the feed', () => {
    const cleanup = registerPushedKey('/tab0', '/item/1')
    const action = homeReturnAction({ resetOnReturn: true, hasPushed: hasPushedKey('/tab0'), shouldReset: false })
    assert.equal(action, 'mark-and-root')
    markResetOnFocusKey('/tab0')
    // The pushed post consumes the mark once, when Home is focused.
    assert.equal(consumeResetOnFocusKey('/tab0'), true)
    assert.equal(consumeResetOnFocusKey('/tab0'), false)
    cleanup()
})

test('without reset on return, Back to Home keeps its pages', () => {
    assert.equal(homeReturnAction({ resetOnReturn: false, hasPushed: true, shouldReset: false }), 'last')
    assert.equal(homeReturnAction({ resetOnReturn: true, hasPushed: false, shouldReset: false }), 'last')
    assert.equal(homeReturnAction({ resetOnReturn: true, hasPushed: false, shouldReset: true }), 'root')
})
