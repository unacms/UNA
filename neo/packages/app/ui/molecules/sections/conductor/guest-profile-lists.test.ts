import assert from 'node:assert/strict'
import { test } from 'node:test'
import { profileListSections } from './guest-profile-lists.ts'

const list = (id: number, type = 'browse', hidden_on: string[] = []) => ({
    id, content: [{ type, data: { request_url: '/browse', params: { id } } }], hidden_on,
})
const first = list(1)
const second = list(2, 'browse_list')
const intro = list(3, 'entity_text')
const middle = list(4, 'entity_info')
const end = list(5, 'msg')

test('keeps the normal path for one list or a block without a browse endpoint', () => {
    assert.equal(profileListSections(undefined), null)
    assert.equal(profileListSections([intro, first, end]), null)
    assert.equal(profileListSections([first, { id: 6, content: [{ type: 'browse' }] }]), null)
})

test('separate queries in Studio order even if the URL is shared', () => {
    const plan = profileListSections([intro, first, middle, second, end])
    assert.deepEqual(plan?.sections, [
        { list: first, before: [intro], after: [middle] },
        { list: second, before: [], after: [end] },
    ])
    assert.equal(plan?.primary, first)
    assert.equal(plan?.sections[1]?.list, second)
})

test('hidden lists do not take neighboring blocks or become the active list', () => {
    const phoneHidden = list(1, 'browse', ['phone'])
    const blocks = [intro, phoneHidden, middle, second, end]
    assert.equal(profileListSections(blocks, 'desktop')?.sections.length, 2)
    assert.deepEqual(profileListSections(blocks, 'phone')?.sections, [
        { list: second, before: [intro, middle], after: [end] },
    ])
    const allHidden = profileListSections([intro, phoneHidden, list(2, 'browse', ['phone']), end], 'phone')
    assert.deepEqual(allHidden?.standalone, [intro, end])
    assert.deepEqual(allHidden?.sections, [])
})
