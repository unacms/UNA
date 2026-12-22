import { normalizeMenuUrl } from './conductor-route-match.ts'
import { unaAppPath } from './navigation/una-app-path.ts'

type TimelineMedia = {
    text?: string;
    images_attach?: unknown[];
    polls_attach?: unknown[];
    embed?: unknown;
};

/** Only a gallery opening the standalone item can be the lead photo. */
export function startsWithPhotos(content?: TimelineMedia | null) {
    return !!content?.images_attach?.length && !content.text && !content.embed && !content.polls_attach?.length
}

type Preview = { title?: string; url?: string; text?: string }

// UNA can use a slug, page/<uri> or page.php?i=<uri>. A repost can share
// the route with its source but point to another item by ID.
function pageIdentity(href: string) {
    const [path, query] = normalizeMenuUrl(href).split('?')
    return { path, id: new URLSearchParams(query).get('id') }
}

/** A standalone Timeline item can point to itself instead of a separate source. */
export function timelineSource(content: Preview | undefined, pageUrl: string | undefined, unaBase: string) {
    const title = typeof content?.title === 'string' ? content.title.trim() : ''
    if (!title || !content?.url) return null

    const href = unaAppPath(content.url, unaBase)
    if (!href) return null
    const source = pageIdentity(href)
    const current = pageIdentity(unaAppPath(pageUrl ?? '', unaBase) ?? '')
    if (!source.path || (source.path === current.path && source.id === current.id)) return null

    // A poll's preview can be just the question. Keep it once as the linked heading.
    return { href, title, repeatsText: typeof content.text === 'string' && content.text.trim() === title }
}
