import { stripMarkup } from './strip-tags.ts'
import { decodeEntities } from './splash/splash-html.ts'

type Part = { text: string; href?: string }

const plain = (html: string) => decodeEntities(stripMarkup(html)).replace(/[ \t\n\r\f]+/g, ' ')

/** Text and `<a href>` links of the notice, in order; any other markup is dropped. */
export function noticeParts(html: string): Part[] {
    const parts: Part[] = []
    const link = /<a\b[^>]*?\bhref\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s>]+))[^>]*>([\s\S]*?)<\/a>/gi
    let last = 0
    for (let m = link.exec(html); m; m = link.exec(html)) {
        if (m.index > last) parts.push({ text: plain(html.slice(last, m.index)) })
        // Only links to a page: http(s) or a path of the site. Anything else (javascript:, data:) stays text.
        const href = decodeEntities(m[1] ?? m[2] ?? m[3] ?? '').trim()
        parts.push({ text: plain(m[4] ?? ''), href: /^(https?:\/\/|\/(?!\/))/i.test(href) ? href : undefined })
        last = m.index + m[0].length
    }
    if (last < html.length) parts.push({ text: plain(html.slice(last)) })
    return parts.filter((part) => part.text !== '')
}
