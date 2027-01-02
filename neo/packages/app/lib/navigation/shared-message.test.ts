import { test } from 'node:test'
import assert from 'node:assert/strict'
import { isShareIntent, messageValue, sharedMessage } from './shared-message.ts'

const photo = { shareType: 'image', mimeType: 'image/jpeg', value: 'content://photos/one' }
const movie = { shareType: 'video', mimeType: 'video/mp4', value: 'content://photos/two' }

test('only the Expo share handoff opens a draft, including custom app schemes', () => {
    for (const value of ['neo://expo-sharing', 'my-app://expo-sharing/']) assert.ok(isShareIntent(value))
    for (const value of ['/messenger', 'neo://expo-sharing?chat=2', 'neo://payment/complete', 'neo://expo-sharing.other'])
        assert.equal(isShareIntent(value), false)
})

test('shared URLs remain text and editor markup is escaped exactly once', () => {
    const caption = '<b>A & B</b>'
    const url = 'https://example.org/?q=1&x=2'
    const message = sharedMessage([{ shareType: 'text', value: caption }, { shareType: 'url', value: url }], 'ios')
    assert.equal(message?.text, caption + '\n' + url)
    assert.equal(messageValue(caption, false), caption)
    assert.equal(messageValue(caption + '\r\n' + url, true),
        '<p>&lt;b&gt;A &amp; B&lt;/b&gt;<br>https://example.org/?q=1&amp;x=2</p>')
})

test('Android shares preserve the caption and ordered attachments without trusting source names', () => {
    const message = sharedMessage([{ shareType: 'text', value: 'See this' }, photo, movie], 'android')
    assert.equal(message?.text, 'See this')
    assert.deepEqual(message?.media.map(item => item.fileName), ['shared-1.jpg', 'shared-2.mp4'])
})

test('the iOS extension provides a local app group copy', () => {
    const value = 'file:///private/var/mobile/Containers/Shared/AppGroup/foo/Library/Caches/expo-sharing/A123-1234/a%20b.jpg'
    assert.equal(sharedMessage([{ ...photo, value }], 'ios')?.media[0]?.uri, value)
    assert.equal(sharedMessage([{ ...photo, value }], 'android'), null)
    assert.equal(sharedMessage([photo], 'ios'), null)
})

test('reject empty, oversized and partially unsupported shares as a whole', () => {
    assert.equal(sharedMessage([], 'android'), null)
    assert.equal(sharedMessage([{ shareType: 'text', value: '  ' }], 'ios'), null)
    assert.equal(sharedMessage(Array(11).fill(photo), 'android'), null)
    assert.equal(sharedMessage([movie, { ...photo, mimeType: 'image/svg+xml' }], 'android'), null)
    assert.equal(sharedMessage([{ ...photo, mimeType: 'video/mp4' }], 'android'), null)
    for (const value of ['file:///data/photo.jpg', 'https://example.org/a.jpg', '/tmp/picture.jpg'])
        for (const platform of ['ios', 'android'])
            assert.equal(sharedMessage([{ ...photo, value }], platform), null)
})

test('normalize MIME parameters and JPEG aliases before checking the media type', () => {
    for (const mimeType of ['IMAGE/JPG', ' Image/JPEG; name=file.jpg']) {
        const message = sharedMessage([{ ...photo, mimeType }], 'android')
        assert.equal(message?.media[0]?.mimeType, 'image/jpeg')
    }
    assert.equal(sharedMessage([{ ...photo, mimeType: 'text/html; image/jpeg' }], 'android'), null)
})
