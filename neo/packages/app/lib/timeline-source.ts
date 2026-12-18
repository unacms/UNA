import { unaAppPath } from './navigation/una-app-path.ts'

type Preview = { title?: string; url?: string; text?: string }

function pagePath(href: string) {
    return href.split(/[?#]/, 1)[0]?.replace(/\/$/, '')
}

/** A standalone Timeline item can point to itself instead of a separate source. */
export function timelineSource(content: Preview | undefined, pageUrl: string, unaBase: string) {
    const title = typeof content?.title === 'string' ? content.title.trim() : ''
    if (!title || !content?.url) return null

    const href = unaAppPath(content.url, unaBase)
    if (!href) return null
    const path = pagePath(href)
    if (!path || path === pagePath(unaAppPath(pageUrl, unaBase) ?? '')) return null

    // A poll's preview can be just the question. Keep it once as the linked heading.
    return { href, title, repeatsText: typeof content.text === 'string' && content.text.trim() === title }
}
