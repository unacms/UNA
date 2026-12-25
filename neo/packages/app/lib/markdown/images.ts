// Enriched Markdown has no per-image attributes or custom renderer API. Extract
// explicitly sized images before rendering and leave ordinary Markdown images
// to Enriched's native renderer.
const sizedMarkdownImagePattern = /!\[([^\]]*)\]\(\s*<?([^)\s>]+)>?\s+=\s*(\d{1,4})x(\d{1,4})\s*\)/gi
const htmlImagePattern = /<img\b[^<>]*>/gi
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
        width: parseDimension(attributes.width ?? cssWidthPattern.exec(style)?.[1]),
        height: parseDimension(attributes.height ?? cssHeightPattern.exec(style)?.[1]),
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

const backticksOrHtmlImagePattern = /`+|<img\b[^<>]*>/gi

/** The Markdown image of an `<img>` without a size; null for one that has a size or no address. */
function toMarkdownImage(tag: string) {
    const { src, alt, width, height } = readHtmlImage(tag)
    if (!src || width || height) return null

    const destination = src.trim().replace(/[\s()<>]/g, (character) => (
        `%${character.codePointAt(0)!.toString(16).toUpperCase().padStart(2, '0')}`
    ))
    return `![${alt.replace(/[[\]\s]+/g, ' ').trim()}](${destination})`
}

/**
 * Whether the line at `offset` has only HTML tags and is part of raw HTML, which starts at `htmlStart` (the paragraph's
 * first line that begins with a tag) and lasts to the paragraph's end. An indented tag before that is a list item's text.
 */
function isRawHtmlLine(text: string, offset: number, htmlStart: number) {
    const lineStart = text.lastIndexOf('\n', offset) + 1
    const lineEnd = text.indexOf('\n', offset)
    const line = text.slice(lineStart, lineEnd < 0 ? undefined : lineEnd)
    return htmlStart >= 0 && lineStart >= htmlStart && !line.replace(/<[^<>]*>/g, '').trim()
}

function convertParagraphImages(paragraph: string) {
    const tokens = [...paragraph.matchAll(backticksOrHtmlImagePattern)]
    // For each run of backticks, the next run of the same length: it closes the code span.
    const closing: (number | undefined)[] = []
    const nextOfLength = new Map<number, number>()
    for (let index = tokens.length - 1; index >= 0; index -= 1) {
        const token = tokens[index]![0]
        if (!token.startsWith('`')) continue
        closing[index] = nextOfLength.get(token.length)
        nextOfLength.set(token.length, index)
    }

    const htmlStart = paragraph.search(/^</m)
    let result = ''
    let cursor = 0
    let codeSpanEnd = -1
    for (const [index, match] of tokens.entries()) {
        if (index <= codeSpanEnd) continue
        if (match[0].startsWith('`')) {
            codeSpanEnd = closing[index] ?? index
            continue
        }
        const image = toMarkdownImage(match[0])
        if (!image) continue
        result += paragraph.slice(cursor, match.index)
        result += isRawHtmlLine(paragraph, match.index, htmlStart) ? `\n\n${image}\n\n` : image
        cursor = match.index + match[0].length
    }
    return result + paragraph.slice(cursor)
}

/**
 * `<img>` without a size, as a Markdown image: Enriched drops raw HTML. Code spans stay as typed.
 * A tag that is alone on its line becomes a paragraph, so a wrapper such as `<p align="center">`
 * doesn't keep it inside raw HTML.
 */
function convertUnsizedHtmlImages(markdown: string) {
    // A code span ends with its paragraph.
    return markdown.split('\n\n').map(convertParagraphImages).join('\n\n')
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
