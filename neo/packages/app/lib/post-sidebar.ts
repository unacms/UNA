import { guestFeaturedPage, type GuestPage } from './browse-query/guest-page.ts';

type GuestContext = { guest_context: unknown; data: readonly unknown[] };

type Block = {
    source?: string;
    config_api?: unknown;
    hidden_on?: unknown;
    content?: { type?: string; data?: GuestPage | GuestContext }[];
};

// Only fold the default recommendation list below its own inline comment thread.
// Leave unrelated lists, mixed blocks and Studio-configured layouts in place.
export function followsPostComments(layout: string, comments?: Block | null, featured?: Block | null): boolean {
    if (layout !== 'layout_topbottom_area_bar_right' || !comments?.source?.endsWith(':entity_comments'))
        return false;
    const module = comments.source.split(':')[0];
    return featured?.source === module + ':browse_featured'
        && featured.content?.length === 1
        && featured.content[0]?.type === 'browse'
        && !featured.config_api && !comments.config_api;
}

// Only the default guest context can precede Info. Other profile lists
// and custom blocks keep their configured position and loading behaviour.
export function canStackPostSidebar(layout: string, comments: Block | null | undefined, right: readonly (Block | null)[]): boolean {
    if (right.length !== 2 && right.length !== 3) return false;
    const featured = right.at(-1);
    const info = right.at(-2);
    if (!followsPostComments(layout, comments, featured)) return false;
    if (right.length === 3) {
        const context = right[0];
        const item = context?.content?.[0];
        const data = item?.data;
        if (!context || context.source !== comments?.source?.split(':')[0] + ':entity_context'
            || context.config_api || context.hidden_on || context.content?.length !== 1
            || item?.type !== 'profiles_list' || !data || typeof data !== 'object' || !('guest_context' in data)
            || !data.guest_context || !data.data?.[0]) return false;
    }
    const first = featured?.content?.[0]?.data;
    if (!first || typeof first !== 'object' || !('guest_first_page' in first)) return false;
    const page = guestFeaturedPage(first, featured?.source);
    return page?.params.view === 'extended' && page.data.length > 0
        && !comments?.hidden_on && !info?.hidden_on && !featured?.hidden_on
        && comments?.content?.length === 1 && comments.content[0]?.type === 'comments'
        && info?.source === comments.source?.split(':')[0] + ':entity_info'
        && !info.config_api && info.content?.length === 1 && info.content[0]?.type === 'entity_info';
}
