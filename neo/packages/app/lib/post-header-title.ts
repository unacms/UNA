type PostHeaderPageData = {
    module?: string;
    menu?: { title?: string } | string | null;
    cover_title?: string | null;
    name?: string | null;
} | null | undefined;

const BASIC_ENTITIES: Record<string, string> = {
    amp: '&',
    lt: '<',
    gt: '>',
    quot: '"',
    apos: "'",
    nbsp: ' ',
};

function decodeBasicEntities(text: string): string {
    return text.replace(/&(#x[0-9a-f]+|#\d+|[a-z]+);/gi, (match, body: string) => {
        if (body[0] === '#') {
            const code = body[1]?.toLowerCase() === 'x'
                ? Number.parseInt(body.slice(2), 16)
                : Number.parseInt(body.slice(1), 10);
            return Number.isFinite(code) && code > 0 && code <= 0x10ffff ? String.fromCodePoint(code) : match;
        }
        return BASIC_ENTITIES[body.toLowerCase()] ?? match;
    });
}

/**
 * Mobile/tablet header title for the `post` page layout: explicit `headerTitle`
 * (e.g. `"Task"`), `"Update"` for timeline items, otherwise UNA's localized
 * section/page title (`menu.title`, `cover_title`, `name`) so non-post entries
 * such as Market products aren't mislabeled as `"Post"`.
 */
export function resolvePostHeaderTitle(
    data: PostHeaderPageData,
    headerTitle?: string,
    decode: (text: string) => string = decodeBasicEntities,
): string {
    const explicit = typeof headerTitle === 'string' ? headerTitle.trim() : '';
    if (explicit) return explicit;

    if (data?.module === 'bx_timeline') return 'Update';

    const menuTitle = typeof data?.menu === 'object' && data.menu !== null ? data.menu.title : undefined;
    for (const candidate of [menuTitle, data?.cover_title, data?.name]) {
        if (typeof candidate !== 'string') continue;
        const decoded = decode(candidate).trim();
        if (decoded) return decoded;
    }

    return 'Post';
}
