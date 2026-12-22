// HTML steps that must tell tags from text, so code written in a post ("if (a &lt; b)",
// "let size = 10") is never read as markup. No imports, so
// `node --test packages/app/lib/html-tags.test.ts` runs it.

// HTML's own spaces: \s also has the no-break space, which a browser reads as part of a value.
const TAG_NAME = /<\/?[a-z][^\t\n\f\r />]*/iy
// One attribute as browsers read it: a name, then maybe a quoted or a bare value.
const ATTRIBUTE = /[\t\n\f\r /]*[^\t\n\f\r />][^\t\n\f\r />=]*(?:[\t\n\f\r ]*=[\t\n\f\r ]*(?:"[^"]*"|'[^']*'|[^\t\n\f\r >"'][^\t\n\f\r >]*))?/y
const TAG_END = /[\t\n\f\r /]*>/y

// Where a browser does not read "<" as plain HTML does (comments, raw text, SVG and MathML).
const OTHER_MARKUP = /<[!?]|<\/?(?:textarea|title|xmp|iframe|noembed|noframes|noscript|plaintext|template|select|svg|math)\b/i

/** Index just after the tag that opens at `start`, or -1 when no tag opens or ends there. */
function tagEnd(html: string, start: number) {
    TAG_NAME.lastIndex = start
    if (!TAG_NAME.test(html)) return -1
    let pos = TAG_NAME.lastIndex
    for (;;) {
        TAG_END.lastIndex = pos
        if (TAG_END.test(html)) return TAG_END.lastIndex
        ATTRIBUTE.lastIndex = pos
        if (!ATTRIBUTE.test(html)) return -1
        pos = ATTRIBUTE.lastIndex
    }
}

type Change = (part: string) => string

/**
 * `html` with its tags and the text between them changed apart. What can't be told from a
 * tag for certain goes to `unsure` as a whole: everything, or the rest after an open tag.
 */
function changeParts(html: string, tag: Change, text: Change, unsure: Change) {
    if (OTHER_MARKUP.test(html)) return unsure(html)
    let out = ''
    let last = 0
    for (let open = html.indexOf('<'); open !== -1; open = html.indexOf('<', last)) {
        out += text(html.slice(last, open))
        if (!/^<\/?[a-z]/i.test(html.slice(open, open + 3))) {
            out += '<'
            last = open + 1
            continue
        }
        const end = tagEnd(html, open)
        if (end === -1) return out + unsure(html.slice(open))
        out += tag(html.slice(open, end))
        last = end
    }
    return out + text(html.slice(last))
}

/**
 * `html` with `change` applied to its tags only. It is used to strip scripts, so what may
 * be a tag is changed too.
 */
export function replaceInTags(html: string, change: Change) {
    return changeParts(html, change, (text) => text, change)
}

// &lt; &gt; &amp; (also as numbers) are text that would become markup once decoded.
const MARKUP_ENTITY = /(&(?:lt|gt|amp|#0*(?:38|60|62)(?!\d)|#[xX]0*(?:26|3[cCeE])(?![\da-fA-F]));?)/
// In a tag "&amp;" is part of a link and is decoded; a quote would end the attribute.
const ATTRIBUTE_ENTITY = /(&(?:lt|gt|quot|apos|#0*(?:34|39|60|62)(?!\d)|#[xX]0*(?:22|27|3[cCeE])(?![\da-fA-F]));?)/

/** `decode` for everything but the entities `kept` finds. */
const decodeExcept = (kept: RegExp, decode: Change): Change => (part) => (
    // split() with a capturing group puts the kept entities at odd indexes.
    part.split(kept).map((piece, i) => (i % 2 ? piece : decode(piece))).join('')
)

/** Decode the entities of `html`, except those that would turn its text into markup. */
export function decodeHtmlEntities(html: string, decode: Change) {
    if (!html.includes('&')) return html
    const tag = decodeExcept(ATTRIBUTE_ENTITY, decode)
    const text = decodeExcept(MARKUP_ENTITY, decode)
    return changeParts(html, tag, text, decodeExcept(MARKUP_ENTITY, tag))
}

/** Line breaks in the HTML source are not content, except in a `<pre>`. */
export function dropSourceLineBreaks(html: string) {
    return html.replace(/(<pre\b[^>]*>[\s\S]*?<\/pre\s*>)|[\r\n]+/gi, (_match, pre?: string) => pre ?? '')
}
