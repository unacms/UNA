/**
 * "Show more" at the end of a long group of a UNA menu (the followed groups, people, projects...): UNA sends the first
 * rows and, after them, an item with `load_more`, the menu's params that ask for the next ones
 * (`BxBaseMenuProfileFollowings::getCodeAPI`). They come in the same form, with another such item while there are more.
 */
export type LoadMoreItem = { [key: string]: any };

const isMoreRow = (item: LoadMoreItem | null | undefined) =>
    !!item?.load_more || /^context-type-.+-more$/.test(String(item?.name ?? ''));

/**
 * A group's rows, and its "Show more" apart. A UNA that sends no `load_more` has nothing to ask for, so its
 * "Show more", which only runs a script on the site, is left out.
 */
export function splitMoreRow(items: unknown): { rows: LoadMoreItem[]; more: LoadMoreItem | null } {
    const list: LoadMoreItem[] = Array.isArray(items) ? items.filter(Boolean) : [];
    return {
        rows: list.filter((item) => !isMoreRow(item)),
        more: list.find((item) => !!item.load_more) ?? null,
    };
}

/** The rows "Show more" added, by menu object, then by viewer and group (`moreRowsKey`). */
export type MoreRows = Record<string, Record<string, LoadMoreItem[]>>;

/** Whose group it is: another member's added rows are never shown. */
export const moreRowsKey = (viewer: string | null, group: string) => `${viewer ?? ''}|${group}`;

/** A group as it shows: the menu's own rows, then the added ones, and the "Show more" of the last answer. */
export function groupWithMoreRows(items: unknown, added: LoadMoreItem[] | undefined): { rows: LoadMoreItem[]; more: LoadMoreItem | null } {
    const own = splitMoreRow(items);
    if (!added) return own;
    const { rows, more } = splitMoreRow(added);
    return { rows: appendMoreRows(own.rows, rows), more };
}

/** The added rows with an answer's rows after them; the answer's "Show more", or none, takes the place of the previous one. */
export function withMoreRows(all: MoreRows, object: string, key: string, next: LoadMoreItem[]): MoreRows {
    const added = splitMoreRow(all[object]?.[key]).rows;
    return { ...all, [object]: { ...all[object], [key]: appendMoreRows(added, next) } };
}

/** Without the rows added to a menu: it was asked for again, so it starts from its first rows. */
export function withoutMoreRows(all: MoreRows, object: string): MoreRows {
    if (!all[object]) return all;
    const { [object]: _dropped, ...rest } = all;
    return rest;
}

/** The rows with the next ones after them. One that is there already (the list moved meanwhile) isn't repeated. */
export function appendMoreRows(rows: LoadMoreItem[], next: LoadMoreItem[]): LoadMoreItem[] {
    const names = new Set(rows.map((row) => row.name));
    return [...rows, ...next.filter((item) => item && !names.has(item.name))];
}
