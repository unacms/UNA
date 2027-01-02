import assert from 'node:assert/strict'
import { test } from 'node:test'
import { feedItemUrl } from './feed-item-url.ts'

test('a preview without a destination has no link or modal target', () => {
    for (const value of [undefined, null, false, '', '  ', {}])
        assert.equal(feedItemUrl(value), undefined)
})

test('real destinations retain the item, query and fragment', () => {
    assert.equal(feedItemUrl('view-photo/sunrise?id=2#cmts'), '/view-photo/sunrise?id=2#cmts')
    for (const url of ['/', '/view-photo/sunrise', 'https://example.org/view-video/1'])
        assert.equal(feedItemUrl(url), url)
})
