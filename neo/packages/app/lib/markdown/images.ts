// Enriched Markdown has no per-image attributes or custom renderer API. Extract
// explicitly sized images before rendering and leave ordinary Markdown images
// to Enriched's native renderer.
const sizedMarkdownImagePattern = /!\[([^\]]*)\]\(\s*<?([^)\s>]+)>?\s+=\s*(\d{1,4})x(\d{1,4})\s*\)/gi
const htmlImagePattern = /<img\b[^>]*>/gi
const htmlAttributePattern = /([^\s=/>]+)(?:\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s"'=<>`]+)))?/g
const cssWidthPattern = /(?:^|;)\s*width\s*:\s*(\d{1,4})(?:px)?\s*(?:;|$)/i
const cssHeightPattern = /(?:^|;)\s*height\s*:\s*(\d{1,4})(?:px)?\s*(?:;|$)/i

function decodeHtmlAttribute(value: any) {
    const decodeCodePoint = (match: any, code: string, radix = 10) => {
        const codePoint = Number.parseInt(code, radix)
        return Number.isSafeInteger(codePoint) && codePoint <= 0x10FFFF
            ? String.fromCodePoint(codePoint)
            : match
    }

    return String(value || '')
        .replace(/&#(\d+);/g, (match, code) => decodeCodePoint(match, code))
        .replace(/&#x([\da-f]+);/gi, (match, code) => decodeCodePoint(match, code, 16))
        .replace(/&quot;/gi, '"')
        .replace(/&apos;/gi, "'")
        .replace(/&lt;/gi, '<')
        .replace(/&gt;/gi, '>')
        .replace(/&amp;/gi, '&')
}

function parseDimension(value: any) {
    const match = String(value || '').trim().match(/^(\d{1,4})(?:px)?$/i)
    if (!match) return null

    const dimension = Number(match[1])
    return dimension > 0 && dimension <= 4096 ? dimension : null
}

function readHtmlImage(tag: string) {
    const attributes: Record<string, string> = {}
    const attributeSource = tag.replace(/^<img\b/i, '').replace(/>$/, '')

    for (const attributeMatch of attributeSource.matchAll(htmlAttributePattern)) {
        const name = attributeMatch[1]!.toLowerCase()
        attributes[name] = decodeHtmlAttribute(
            attributeMatch[2] ?? attributeMatch[3] ?? attributeMatch[4] ?? '',
        )
    }

    const style = attributes.style || ''
    return {
        src: attributes.src || '',
        alt: attributes.alt || '',
        width: parseDimension(attributes.width ?? style.match(cssWidthPattern)?.[1]),
        height: parseDimension(attributes.height ?? style.match(cssHeightPattern)?.[1]),
    }
}

function parseHtmlImage(match: any) {
    const { src, alt, width, height } = readHtmlImage(match[0])

    if (!src || (!width && !height)) return null

    return {
        index: match.index,
        length: match[0].length,
        kind: 'image',
        alt,
        src,
        width,
        height,
    }
}

function collectSizedImages(markdown: string) {
    const images = []

    for (const match of markdown.matchAll(sizedMarkdownImagePattern)) {
        const width = parseDimension(match[3])
        const height = parseDimension(match[4])
        if (!width || !height) continue

        images.push({
            index: match.index,
            length: match[0].length,
            kind: 'image',
            alt: match[1],
            src: match[2],
            width,
            height,
        })
    }

    for (const match of markdown.matchAll(htmlImagePattern)) {
        const image = parseHtmlImage(match)
        if (image) images.push(image)
    }

    return [...images].sort((left, right) => left.index - right.index)
}

/** `<storage object>/<32-character file id>`, as UNA's wiki stores uploads of any module. */
export const unaStoragePathPattern = /^\/?(?:sys_[^/]+_files\/|[a-z0-9_]+\/[a-z0-9]{32}(?:\.[a-z0-9]+)?$)/i
const markdownImagePreviewWidth = 1920

/**
 * Resolve a Markdown image source for preview inside the web editor without
 * altering the stored Markdown URL (e.g. `sys_wiki_files/<hash>`).
 */
export function resolveMarkdownImagePreviewUrl(source: string, unaBaseUrl = ''): string {
    const trimmed = String(source || '').trim()
    if (!trimmed) return ''

    if (
        trimmed.startsWith('/_next/image?')
        || /^(?:data:image\/|blob:)/i.test(trimmed)
        || trimmed.startsWith('/static/')
    ) {
        return trimmed
    }

    if (/^https?:\/\//i.test(trimmed)) {
        return trimmed
    }

    if (/^[a-z][a-z0-9+.-]*:/i.test(trimmed)) {
        return ''
    }

    let resolved = trimmed
    if (unaStoragePathPattern.test(resolved)) {
        resolved = `/s/${resolved.replace(/^\/+/, '')}`
    }

    const base = String(unaBaseUrl || '').replace(/\/$/, '')
    if (!base) {
        return resolved.startsWith('/') ? resolved : `/${resolved}`
    }

    const fullUrl = `${base}/${resolved.replace(/^\/+/, '')}`
    return `/_next/image?url=${encodeURIComponent(fullUrl)}&w=${markdownImagePreviewWidth}&q=75`
}

const codeSpanOrHtmlImagePattern = /(`+)[^`][\s\S]*?\1|<img\b[^>]*>/gi

/**
 * `<img>` without a size, as a Markdown image: Enriched drops raw HTML. Code spans stay as typed.
 * A tag that is alone on its line becomes a paragraph, so a wrapper such as `<p align="center">`
 * doesn't keep it inside raw HTML.
 */
function convertUnsizedHtmlImages(markdown: string) {
    return markdown.replace(codeSpanOrHtmlImagePattern, (tag, codeSpan, offset: number) => {
        if (codeSpan) return tag
        const { src, alt, width, height } = readHtmlImage(tag)
        if (!src || width || height) return tag

        const destination = src.trim().replace(/[\s()<>]/g, (character) => (
            `%${character.charCodeAt(0).toString(16).toUpperCase().padStart(2, '0')}`
        ))
        const image = `![${alt.replace(/[[\]\s]+/g, ' ').trim()}](${destination})`
        const lineStart = markdown.lastIndexOf('\n', offset - 1) + 1
        const lineEnd = markdown.indexOf('\n', offset)
        const line = markdown.slice(lineStart, lineEnd < 0 ? undefined : lineEnd)
        const isAloneOnLine = /^</.test(line) && !line.replace(/<[^>]*>/g, '').trim()
        return isAloneOnLine ? `\n\n${image}\n\n` : image
    })
}

export function splitSizedMarkdownImages(markdown: string) {
    const source = convertUnsizedHtmlImages(String(markdown || ''))
    const images = collectSizedImages(source)
    if (!images.length) return [{ kind: 'markdown', markdown: source }]

    const segments = []
    let cursor = 0

    for (const image of images) {
        if (image.index < cursor) continue

        const precedingMarkdown = source.slice(cursor, image.index)
        if (precedingMarkdown.trim()) {
            segments.push({ kind: 'markdown', markdown: precedingMarkdown })
        }

        const { index: _index, length: _length, ...imageSegment } = image
        segments.push(imageSegment)
        cursor = image.index + image.length
    }

    const trailingMarkdown = source.slice(cursor)
    if (trailingMarkdown.trim()) {
        segments.push({ kind: 'markdown', markdown: trailingMarkdown })
    }

    return segments
}
