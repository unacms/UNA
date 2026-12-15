const BLOCK_TAG_RE = /<\/?(?:p|div|br|hr|h[1-6]|li|ul|ol|blockquote|pre|tr|td|th|section|article|header|footer|aside|table|thead|tbody|tfoot|dd|dt|dl|figure|figcaption)\b[^>]*>/gi;

/** Keep the spaces that separate an inline fragment from adjacent text or links. */
export function stripMarkup(html: string): string {
    return html.replace(BLOCK_TAG_RE, ' ').replace(/<[^>]+>/g, '');
}

/**
 * Strip HTML tags to single-line plain text while turning block and line-break tags
 * into spaces so headings/paragraphs never glue adjacent words together.
 */
export function stripTags<T>(s: T): T extends string ? string : T {
    if (s) {
        return stripMarkup(String(s)).replace(/\s+/g, ' ').trim() as any;
    }
    return s as any;
}
