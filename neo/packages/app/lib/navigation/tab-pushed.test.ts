import { test } from 'node:test'
import assert from 'node:assert/strict'
import {
    registerPushedKey,
    hasPushedKey,
    pushedUrlsOf,
    markResetOnFocusKey,
    consumeResetOnFocusKey,
    takeResetOnFocus,
    clearResetOnFocusKeys,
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

test('with reset on return, Home that can go back opens its root, as a tab press does', () => {
    assert.equal(homeReturnAction({ resetOnReturn: true, hasPushed: false, shouldReset: false, canGoBack: true }), 'root')
    assert.equal(homeReturnAction({ resetOnReturn: false, hasPushed: false, shouldReset: false, canGoBack: true }), 'last')
})

test('a mark is taken by the first focused screen of its tab, pushed or root, and only once', () => {
    // A pushed page gets focus.
    markResetOnFocusKey('/tab0')
    assert.equal(takeResetOnFocus('/tab0', false), false)
    assert.equal(takeResetOnFocus('/tab0', true), true)
    // Home's first screen put on top by a switch by URL gets focus instead.
    markResetOnFocusKey('/tab0')
    assert.equal(takeResetOnFocus('/tab1', true), false)
    assert.equal(takeResetOnFocus('/tab0', true), true)
    // A post opened later in the same tab sees no leftover mark.
    const cleanup = registerPushedKey('/tab0', '/item/2')
    assert.equal(takeResetOnFocus('/tab0', true), false)
    cleanup()
})

test('a viewer change drops every mark', () => {
    markResetOnFocusKey('/tab0')
    markResetOnFocusKey('/tab2')
    clearResetOnFocusKeys()
    assert.equal(takeResetOnFocus('/tab0', true), false)
    assert.equal(takeResetOnFocus('/tab2', true), false)
})
