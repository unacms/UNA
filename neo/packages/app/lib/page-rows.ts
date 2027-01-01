type Row = { full: boolean; columns: number[] };

/** Dedicated screens own the cover, auth flow, and home splash. Generic navigation comes after rows. */
export function layoutBeforeMenu(uri: string, profile: boolean, ownSignup: boolean, rows?: Row[]) {
    if (profile) return 'profile';
    if (uri === 'home') return 'home';
    if (uri === 'create-account' && ownSignup) return 'create-account';
    return Array.isArray(rows) && rows.length ? 'layout_rows' : '';
}

/** Keep Studio's breakpoints, applying the vertical inset once for the whole page. */
export function rowPadding(classes = '') {
    const horizontal: string[] = [];
    const vertical: string[] = [];
    for (const token of classes.trim().split(/\s+/)) {
        const match = token.match(/^(.*:)?p([xytrblse]?)(-.+)$/);
        if (!match) continue;
        const [, prefix = '', side, size] = match;
        if (!side || /[xlrse]/.test(side)) horizontal.push(`${prefix}p${side || "x"}${size}`);
        if (!side || /[ytb]/.test(side)) vertical.push(`${prefix}p${side || "y"}${size}`);
    }
    return { horizontal: horizontal.join(' '), vertical: vertical.join(' ') };
}

/** Number every position before dropping empty rows. Later cells never change identity. */
export function visibleRows(rows: Row[], elements: Record<string, unknown[]>) {
    let cell = 0;
    return rows.map(({ full, columns }) => ({
        full,
        columns: columns.map(weight => {
            const key = `cell_${++cell}`;
            return { weight, key, populated: Boolean(elements[key]?.length) };
        }),
    })).filter(row => row.columns.some(column => column.populated));
}
