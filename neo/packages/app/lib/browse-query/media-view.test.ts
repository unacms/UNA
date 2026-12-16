import { test } from 'node:test'
import assert from 'node:assert/strict'
import { isStaticGallery, mediaViewPhoto } from './guest-page.ts'

test('static media photos stay in flow without opting ordinary posts or paged views in', () => {
    const photo = (source: string, src?: string) => ({
        type: 'block', data: { source, content: [{ type: 'entity_text', data: { image: { src } } }] },
    })
    const first = photo('custom:media_view', '/photo.jpg')
    const data = [first]
    assert.equal(mediaViewPhoto(first), first.data.content[0]?.data)
    assert.equal(mediaViewPhoto(photo('custom:entry_view', '/photo.jpg')), undefined)
    assert.equal(isStaticGallery({ data }), true)
    assert.equal(isStaticGallery({ data, endpoint: { request_url: '/browse' } }), false)
    assert.equal(isStaticGallery({ data: [photo('custom:media_view')] }), false)
    assert.equal(isStaticGallery({ data: [photo('custom:entry_view', '/photo.jpg')] }), false)
})
