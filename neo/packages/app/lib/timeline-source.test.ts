import { test } from 'node:test'
import assert from 'node:assert/strict'
import { timelineSource } from './timeline-source.ts'

const base = 'https://example.org/community/'
const page = 'item/garden'

test('links the configured source and keeps a distinct preview', () => {
    const content = { title: 'Garden', text: 'Garden beds', url: base + 'view-group/garden?tab=photos' }
    assert.deepEqual(timelineSource(content, page, base), {
        href: '/view-group/garden?tab=photos', title: 'Garden', repeatsText: false,
    })
})

test('shows a repeated question only as the linked heading', () => {
    const content = { title: 'Which game?', text: ' Which game? ', url: '/view-poll/1' }
    assert.deepEqual(timelineSource(content, page, base), {
        href: '/view-poll/1', title: 'Which game?', repeatsText: true,
    })
})

test('leaves untitled and unlinked previews alone', () => {
    assert.equal(timelineSource(undefined, page, base), null)
    assert.equal(timelineSource({ title: ' ', url: '/view-group/garden' }, page, base), null)
    for (const url of [undefined, '', '/item/garden', base + page + '/?view=1#top', 'https://other.example/garden', 'javascript:void(0)']) {
        assert.equal(timelineSource({ title: 'Garden', url }, page, base), null)
    }
})
