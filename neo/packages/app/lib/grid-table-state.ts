export type GridTableViewState = 'rows' | 'loading' | 'empty';

/**
 * Display state for a UNA grid table (`GridTable`).
 *
 * - `'rows'`: at least one row is available to render in the virtualized list.
 * - `'loading'`: no rows yet while the first page is still loading.
 * - `'empty'`: no rows after load completed (or failed with no next page), so the table
 *   renders a visible empty state without a blank 400px list box underneath.
 */
export function resolveGridTableState({
    rows,
    status,
    hasNextPage,
}: {
    rows: readonly unknown[] | null | undefined;
    status: string | undefined;
    hasNextPage?: boolean;
}): GridTableViewState {
    if (Array.isArray(rows) && rows.length > 0) {
        return 'rows';
    }
    if (status === 'pending' || hasNextPage) {
        return 'loading';
    }
    return 'empty';
}
