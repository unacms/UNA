type Block = {
    source?: string;
    config_api?: unknown;
    content?: { type?: string }[];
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
