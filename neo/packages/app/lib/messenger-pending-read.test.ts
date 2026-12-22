import { test } from 'node:test'
import assert from 'node:assert/strict'
import { pendingOnIncoming, pendingOnVisibility } from './messenger-pending-read.ts'

test('a message while the chat is hidden is kept, not read', () => {
    const step = pendingOnIncoming(null, { lot: 5, jot: 42, onScreen: false })
    assert.deepEqual(step, { pending: { lot: 5, jot: 42 }, markRead: null })
})

test('a message while the chat is on screen is read at once', () => {
    assert.deepEqual(pendingOnIncoming(null, { lot: 5, jot: 42, onScreen: true }), { pending: null, markRead: { lot: 5, jot: 42 } })
})

test('back on screen in the same chat: read once, then nothing', () => {
    const hidden = pendingOnVisibility({ lot: 5, jot: 42 }, { convoId: 5, onScreen: false })
    assert.deepEqual(hidden, { pending: { lot: 5, jot: 42 }, markRead: null })
    const shown = pendingOnVisibility(hidden.pending, { convoId: '5', onScreen: true })
    assert.deepEqual(shown, { pending: null, markRead: { lot: 5, jot: 42 } })
    assert.deepEqual(pendingOnVisibility(shown.pending, { convoId: 5, onScreen: true }), { pending: null, markRead: null })
})

test('another conversation drops the kept message', () => {
    assert.deepEqual(pendingOnVisibility({ lot: 5, jot: 42 }, { convoId: 7, onScreen: true }), { pending: null, markRead: null })
})
