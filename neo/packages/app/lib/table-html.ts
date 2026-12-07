/**
 * Wrap top-level HTML `<table>...</table>` blocks in `<div class="u-table-wrap">`
 * so wide UNA HTML tables scroll horizontally instead of overflowing or breaking
 * header/cell words mid-word.
 */
export function wrapTablesForScroll(html: string): string {
    if (!html || typeof html !== 'string' || !/<table\b/i.test(html)) return html;

    const tokenRe = /<(\/)?table\b[^>]*>/gi;
    let out = '';
    let lastIndex = 0;
    let depth = 0;
    let match: RegExpExecArray | null;

    while ((match = tokenRe.exec(html)) !== null) {
        const isClosing = Boolean(match[1]);
        if (!isClosing) {
            if (depth === 0) {
                out += html.slice(lastIndex, match.index) + '<div class="u-table-wrap">' + match[0];
                lastIndex = match.index + match[0].length;
            }
            depth += 1;
        } else if (depth > 0) {
            depth -= 1;
            if (depth === 0) {
                out += html.slice(lastIndex, match.index + match[0].length) + '</div>';
                lastIndex = match.index + match[0].length;
            }
        }
    }

    out += html.slice(lastIndex);
    if (depth > 0) out += '</div>';
    return out;
}
