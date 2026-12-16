import { test } from 'node:test'
import assert from 'node:assert/strict'
import { guestGalleryLead, isStaticGallery, mediaViewPhoto } from './guest-page.ts'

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

test('only the initial visible gallery card gets the hint, behind a lead media photo', () => {
    const gallery = (view: string, data: unknown[]) => ({
        type: 'block', data: { content: [{ type: 'browse_simple', data: { params: { view }, data } }] },
    })
    const lead = { id: 1 }
    const data = [gallery('list', [{ id: 1 }]), gallery('gallery', [lead, { id: 2 }]), gallery('galery', [{ id: 3 }])]
    assert.equal(guestGalleryLead({ data }), lead)
    assert.equal(guestGalleryLead({ data, endpoint: { request_url: '/browse' } }), undefined)
    assert.equal(guestGalleryLead({ data: [gallery('gallery', [])] }), undefined)
    const photo = { type: 'block', data: { source: 'custom:media_view', content: [{ type: 'entity_text', data: { image: { src: '/photo.jpg' } } }] } }
    assert.equal(guestGalleryLead({ data: [photo, ...data] }), undefined)
})
