import { test } from 'node:test'
import assert from 'node:assert/strict'
import { emptyProfileFeedFirst, guestProfileScene, isEmptyGuestTextBlock, matchingGuestPage, type GuestPage } from './guest-page.ts'

const page: GuestPage = {
    guest_first_page: true, module: 'test', unit: 'card', request_url: '/browse',
    params: { start: 0, per_page: '12' }, data: [{ id: 1 }],
}
const endpoint = { ...page, guestPage: page }

test('server data includes genuinely empty lists, never an ordinary unrequested browse placeholder', () => {
    assert.equal(matchingGuestPage(endpoint), page)
    assert.deepEqual(matchingGuestPage({ ...endpoint, guestPage: { ...page, data: [] } })?.data, [])
    assert.equal(matchingGuestPage(page), undefined)
    assert.equal(matchingGuestPage(), undefined)
})

test('a new filter, endpoint, unit, module or subsequent page must fetch its own data', () => {
    for (const change of [{ params: { ...page.params, filters: { topic: 'new' } } },
        { request_url: '/other' }, { unit: 'list' }, { module: 'other' }]) {
        assert.equal(matchingGuestPage({ ...endpoint, ...change }), undefined)
    }
    const next = { ...page, params: { start: 12 } }
    assert.equal(matchingGuestPage({ ...next, guestPage: next }), undefined)
})

test('only an absent biography can be dropped from the initial guest profile rows', () => {
    const empty = { type: 'entity_text', data: false }
    const block = (content: typeof empty[]) => ({ type: 'block', data: { content } })
    assert.equal(isEmptyGuestTextBlock(block([empty])), true)
    assert.equal(isEmptyGuestTextBlock(block([{ ...empty, data: true }])), false)
    assert.equal(isEmptyGuestTextBlock(block([{ ...empty, type: 'form' }])), false)
    assert.equal(isEmptyGuestTextBlock(block([empty, { ...empty, type: 'info' }])), false)
    assert.equal(isEmptyGuestTextBlock({ ...block([empty]), type: 'feed' }), false)
    assert.equal(isEmptyGuestTextBlock(), false)
})

test('only the initially supplied profile shares the biography loading boundary', () => {
    const bio = { type: 'block', data: { content: [{ type: 'entity_text', data: 'Bio' }] } }
    const route = { link: '/profile', data: [bio] }
    assert.deepEqual(guestProfileScene(route, route.link), { ...route, initialGuestProfile: true })
    assert.equal(guestProfileScene(route, '/info'), route)
    assert.equal(guestProfileScene(route), route)
    assert.equal(guestProfileScene(undefined), undefined)
    const empty = { type: 'block', data: { content: [{ type: 'entity_text', data: false }] } }
    const other = { link: '/info', data: [empty, bio] }
    assert.deepEqual(guestProfileScene(other, route.link), { ...other, data: [bio], initialGuestProfile: false })
    assert.equal(other.data.length, 2)
})

test('the empty guest feed precedes sidebar rows without displacing configured blocks', () => {
    const empty = { type: 'block', data: { content: [{ type: 'entity_text', data: false }] } }
    const profile = { link: '/profile', data: [empty], endpoint: { unit: 'feed' } }
    const initial = guestProfileScene(profile, profile.link)
    assert.equal(emptyProfileFeedFirst(initial), true)
    assert.equal(emptyProfileFeedFirst({ ...initial, data: [{ type: 'block' }] }), false)
    assert.equal(emptyProfileFeedFirst({ ...initial, endpoint: { unit: 'card' } }), false)
    assert.equal(emptyProfileFeedFirst({ ...initial, initialGuestProfile: false }), false)
    assert.equal(emptyProfileFeedFirst(undefined), false)
})
