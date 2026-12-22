import { test } from 'node:test'
import assert from 'node:assert/strict'
import { noticeParts } from './notice-parts.ts'

test('keeps the spaces around agreement links outside their click targets', () => {
    const links = '<a href="/terms">terms of service</a> and <a href="/privacy">privacy policy</a>'
    for (const action of ['signing in', 'signing up']) {
        const intro = `By ${action}, you agree to the `
        assert.deepEqual(noticeParts(intro + links + '.'), [
            { text: intro },
            { text: 'terms of service', href: '/terms' },
            { text: ' and ' },
            { text: 'privacy policy', href: '/privacy' },
            { text: '.' },
        ])
    }
})

test('preserves a space-only separator and leaves unspaced text and punctuation alone', () => {
    const line = (html: string) => noticeParts(html).map(part => part.text).join('')
    const link = '<a href="/terms"><b>Terms</b></a>'
    assert.equal(line(link + ' \n ' + link), 'Terms Terms')
    assert.equal(line(link + '&nbsp;&amp; ' + link), 'Terms\u00a0& Terms')
    assert.equal(line('「' + link + '」と' + link + '。'), '「Terms」とTerms。')
})

test('retains the label for unsupported links without making them interactive', () => {
    const [part] = noticeParts('<a href="data:text/plain,hi">Terms</a>')
    assert.equal(part?.text, 'Terms')
    assert.equal(part?.href, undefined)
})
