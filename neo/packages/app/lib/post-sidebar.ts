import { guestFeaturedPage, type GuestPage } from './browse-query/guest-page.ts';

type Block = {
    source?: string;
    config_api?: unknown;
    hidden_on?: unknown;
    content?: { type?: string; data?: GuestPage }[];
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

// The server paints the same cards below the inline thread on tablets. A
// context, custom block or showcase can have its own placement and controls.
export function canStackPostSidebar(layout: string, comments: Block | null | undefined, right: readonly (Block | null)[]): boolean {
    const [info, featured] = right;
    if (right.length !== 2 || !followsPostComments(layout, comments, featured)) return false;
    const page = guestFeaturedPage(featured?.content?.[0]?.data, featured?.source);
    return page?.params.view === 'extended' && page.data.length > 0
        && !comments?.hidden_on && !info?.hidden_on && !featured?.hidden_on
        && comments?.content?.length === 1 && comments.content[0]?.type === 'comments'
        && info?.source === comments.source?.split(':')[0] + ':entity_info'
        && !info.config_api && info.content?.length === 1 && info.content[0]?.type === 'entity_info';
}
