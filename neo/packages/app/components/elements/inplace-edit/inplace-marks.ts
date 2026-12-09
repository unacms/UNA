/**
 * What the page marks for the edit mode's overlay (inplace-overlay.web.tsx), as UNA's site marks its own
 * (BxDolPageInplaceEdit.js): the marks are data attributes and change nothing on the screen.
 *
 * - `data-inplace-text`: a caption edited in place (JSON of its target: a block's title, the page's heading).
 * - `data-inplace-block`: a block (its id); `data-inplace-content`: a block's content edited where it is.
 * - `data-inplace-menu`: a menu (its object); `data-inplace-item`: one of its items (its name), with the texts the
 *   pencil edits (`data-inplace-edits`: title, info) and what they read (`data-inplace-title`, `data-inplace-info`).
 * - `data-inplace-form`: a form; `data-inplace-field`: one of its fields (its id in Studio), with its display
 *   (`data-inplace-display`) and, when the pencil edits it, its caption (`data-inplace-caption`).
 */

import { decodeTextNode, stripTags } from 'app/lib/util';

/** The overlay's pencil asks a block's content to be edited where it is: {detail: {id}}. */
export const INPLACE_CONTENT_EVENT = 'neo-inplace-edit-content';

type Marks = Record<string, string | undefined>;

/** A menu item's marks, from the item as UNA sends it (`inplace`: the texts shown as their own strings). */
export function inplaceItemMarks(item: { name?: string; title?: string; info?: string; inplace?: string[] } | null | undefined, decode: (s: string) => string = inplaceText): Marks {
    if (!item?.name || !Array.isArray(item.inplace)) return {};
    return {
        'data-inplace-item': String(item.name),
        'data-inplace-edits': item.inplace.join(','),
        'data-inplace-title': item.inplace.includes('title') ? decode(String(item.title || '')) : undefined,
        'data-inplace-info': item.inplace.includes('info') ? decode(String(item.info || '')) : undefined,
    };
}

/** A text as the page shows it: without tags, its entities decoded. */
export function inplaceText(text: string): string {
    return decodeTextNode(stripTags(text));
}

/** A menu's mark, when UNA lets the operator edit it. */
export function inplaceMenuMarks(menu: { object?: string; inplace?: boolean } | null | undefined): Marks {
    return menu?.inplace && menu.object ? { 'data-inplace-menu': String(menu.object) } : {};
}
