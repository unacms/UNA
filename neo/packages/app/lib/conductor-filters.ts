type TabEndpoint = {
    request_url?: string;
    params?: Record<string, unknown>;
    filterFormValues?: unknown;
};

/** Keep the reader's filters on the same list. Search can set filters
 * through the conductor event without mounting a filter form. */
export function resizedTabEndpoint(previous?: TabEndpoint | null, next?: TabEndpoint | null) {
    if (!next?.request_url || previous?.request_url !== next.request_url) return next;
    const filters = previous.params?.filters;
    const form = previous.filterFormValues;
    if (filters == null && form == null) return next;
    return {
        ...next,
        ...(filters != null ? { params: { ...next.params, filters } } : {}),
        ...(form != null ? { filterFormValues: form } : {}),
    };
}
