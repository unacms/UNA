/**
 * Where the "See more" link goes in HTML that `truncateHTML` has cut.
 *
 * The link belongs at the end of the cut text: inside the last block that
 * closes there (a paragraph, a list item, a quote), after any inline tag the
 * cut closed, so it is never part of a link or bold text. Text that does not
 * end in such a block (bare text, a line break, an image, a table) gets the
 * link appended.
 */

// Closing tags the link can go in front of. A list is not one of them: the
// link must be inside its last item, and a run that starts with `</ol>` has
// no item to hold it.
const TRAILING_BLOCKS = /(?:\s*<\/(?:p|li|ol|ul|div|blockquote|h[1-6])>)+\s*$/i;
const LIST_CLOSER = /^\s*<\/(?:ol|ul)>/i;

/** `html` with `link` (the ellipsis and the "See more" markup) at the end of its text. */
export function withSeeMore(html: string, link: string): string {
    const match = TRAILING_BLOCKS.exec(html);
    if (!match || LIST_CLOSER.test(match[0])) return html + link;
    return html.slice(0, match.index) + link + html.slice(match.index);
}
