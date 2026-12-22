import { test } from 'node:test'
import assert from 'node:assert/strict'
import { startsWithPhotos, timelineSource } from './timeline-source.ts'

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

test('distinguishes source pages and item IDs without SEO permalinks', () => {
    const current = 'page.php?i=item&id=12'
    const post = { title: 'Garden', url: base + 'page.php?i=view-post&id=5' }
    assert.equal(timelineSource(post, current, base)?.href, '/page.php?i=view-post&id=5')
    assert.equal(timelineSource({ ...post, url: '/item?id=10' }, 'item?id=42', base)?.href, '/item?id=10')
})

test('recognizes the same item across UNA route formats', () => {
    for (const url of ['/item?id=12', '/page.php?id=12&i=item', 'page/item?id=12#comments']) {
        assert.equal(timelineSource({ title: 'Garden', url }, 'page/item?id=12', base), null)
    }
})

test('only an opening photo gallery can receive the entry image priority', () => {
    const gallery = { images_attach: [{}, {}] }
    assert.equal(startsWithPhotos(gallery), true)
    assert.equal(startsWithPhotos({ ...gallery, text: '', polls_attach: [] }), true)
    for (const content of [undefined, null, {}, { images_attach: [] }, { ...gallery, text: 'Body' },
        { ...gallery, embed: {} }, { ...gallery, polls_attach: [{}] }])
        assert.equal(startsWithPhotos(content), false)
})
