export type ContentPageTitleSource =
    | 'loading'
    | {
        name?: unknown;
        cover_title?: unknown;
        title?: unknown;
    }
    | null
    | undefined;

/**
 * Title for a `content_page` modal (`FormModal`):
 * keeps a non-blank post title (`"Alice's post"` from `getModalPostTitle`), and falls back
 * to the loaded page's own title (e.g. `"Edit profile"`) when there is no `entity_author` block.
 * Returns `' '` while loading so the modal header and close button stay rendered.
 */
export function resolveContentPageModalTitle(
    postTitle: unknown,
    pageData: ContentPageTitleSource,
    decode: (value: string) => string = (value) => value
): string {
    const trimmedPostTitle = typeof postTitle === 'string' ? postTitle.trim() : '';
    if (trimmedPostTitle) {
        return postTitle as string;
    }

    if (pageData && pageData !== 'loading') {
        const candidate = pageData.name || pageData.cover_title || pageData.title;
        if (typeof candidate === 'string' && candidate.trim()) {
            const decoded = decode(candidate).trim();
            if (decoded) {
                return decoded;
            }
        }
    }

    return typeof postTitle === 'string' && postTitle.length > 0 ? postTitle : ' ';
}
