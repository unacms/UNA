export type GridStatusTone = 'success' | 'warning' | 'danger' | 'neutral';

const STATUS_COL_RE = /^(status(_admin)?|state)$/i;

const SUCCESS_STATUSES = new Set([
    'active',
    'published',
    'approved',
    'paid',
    'completed',
    'confirmed',
    'enabled',
]);

const WARNING_STATUSES = new Set([
    'pending',
    'awaiting',
    'unconfirmed',
    'draft',
    'scheduled',
]);

const DANGER_STATUSES = new Set([
    'suspended',
    'failed',
    'rejected',
    'deleted',
    'cancelled',
    'canceled',
    'banned',
    'expired',
]);

const NEUTRAL_STATUSES = new Set([
    'hidden',
    'inactive',
    'disabled',
]);

export const GRID_STATUS_PILL_CLASSES: Record<GridStatusTone, { container: string; text: string }> = {
    success: {
        container: 'bg-emerald-500/12 dark:bg-emerald-400/15',
        text: 'text-emerald-700 dark:text-emerald-300',
    },
    warning: {
        container: 'bg-amber-500/14 dark:bg-amber-400/15',
        text: 'text-amber-700 dark:text-amber-300',
    },
    danger: {
        container: 'bg-rose-500/12 dark:bg-rose-400/15',
        text: 'text-rose-700 dark:text-rose-300',
    },
    neutral: {
        container: 'bg-neutral-950/[0.06] dark:bg-neutral-50/[0.08]',
        text: 'text-muted-foreground',
    },
};

/**
 * Resolve semantic pill tone for a grid status cell.
 * Explicit `cellType === 'status'` or `rawStatus` always resolves to a tone;
 * plain text cells only resolve when the column name is a status column.
 */
export function resolveGridStatusTone({
    rawStatus,
    text,
    column,
    cellType,
}: {
    rawStatus?: string | null;
    text?: string | null;
    column?: string | null;
    cellType?: string | null;
}): GridStatusTone | null {
    const isExplicit = cellType === 'status' || Boolean(rawStatus);
    const isStatusCol = typeof column === 'string' && STATUS_COL_RE.test(column);
    if (!isExplicit && !isStatusCol) {
        return null;
    }

    const candidate = String(rawStatus || text || '').trim().toLowerCase();
    if (!candidate) {
        return null;
    }

    if (SUCCESS_STATUSES.has(candidate)) return 'success';
    if (WARNING_STATUSES.has(candidate)) return 'warning';
    if (DANGER_STATUSES.has(candidate)) return 'danger';
    if (NEUTRAL_STATUSES.has(candidate)) return 'neutral';

    return isExplicit ? 'neutral' : null;
}

export type GridRowActionLike = {
    name?: string;
    type?: string;
};

/**
 * Partition row actions into at most `maxVisible` direct inline triggers plus an overflow list.
 * Keeps a single `type === 'menu'` trigger directly when total actions fit `maxVisible + 1`
 * so a `…` menu is not wrapped inside another `…` menu.
 */
export function splitRowActions<T extends GridRowActionLike>(
    actions: readonly T[],
    maxVisible = 2
): { visible: T[]; folded: T[] } {
    if (actions.length <= maxVisible) {
        return { visible: [...actions], folded: [] };
    }

    const last = actions[actions.length - 1];
    if (actions.length === maxVisible + 1 && last?.type === 'menu') {
        return { visible: [...actions], folded: [] };
    }

    const direct = actions.filter((a) => a.type !== 'menu');
    const menus = actions.filter((a) => a.type === 'menu');

    if (direct.length <= maxVisible && menus.length > 0) {
        return {
            visible: [...direct, menus[0]!],
            folded: menus.slice(1),
        };
    }

    return {
        visible: direct.slice(0, maxVisible),
        folded: [...direct.slice(maxVisible), ...menus],
    };
}

export type GridColumnLike = {
    name: string;
    label?: string;
};

const PRIMARY_COL_RE = /^(title|fullname|name|text)$/i;
const STATUS_OR_SWITCH_COL_RE = /^(switcher|switcher_api|status|status_admin|state)$/i;

/**
 * Whether an `order` cell is a drag handle, so the grid's rows can be reordered.
 * Some grids have a data column of the same name: an order number in Credits is a `text` cell.
 */
export function isDragHandleCell(cell: { type?: string } | null | undefined): boolean {
    return cell?.type === 'order';
}

/**
 * Partition columns of a grid row into structured slots for `<768px` mobile stacked cards.
 */
export function partitionMobileCardColumns<T extends GridColumnLike>(
    columns: readonly T[],
    item: Record<string, { type?: string } | undefined> | null | undefined
): {
    checkboxCol: T | null;
    primaryCol: T | null;
    statusCol: T | null;
    actionsCol: T | null;
    metaCols: T[];
} {
    let checkboxCol: T | null = null;
    let primaryCol: T | null = null;
    let statusCol: T | null = null;
    let actionsCol: T | null = null;

    for (const col of columns) {
        if (col.name === 'checkbox' && !checkboxCol) {
            checkboxCol = col;
        } else if (col.name === 'actions' && !actionsCol) {
            actionsCol = col;
        } else if (!primaryCol && PRIMARY_COL_RE.test(col.name)) {
            primaryCol = col;
        } else if (!statusCol && STATUS_OR_SWITCH_COL_RE.test(col.name)) {
            statusCol = col;
        }
    }

    if (!primaryCol) {
        primaryCol =
            columns.find((col) => {
                if (col === checkboxCol || col === actionsCol || col === statusCol || col.name === 'order') {
                    return false;
                }
                const cellType = item?.[col.name]?.type;
                return cellType === 'link' || cellType === 'profile';
            }) ??
            columns.find(
                (col) => col !== checkboxCol && col !== actionsCol && col !== statusCol && col.name !== 'order'
            ) ??
            null;
    }

    const reserved = new Set([checkboxCol, primaryCol, statusCol, actionsCol].filter(Boolean));
    // A drag handle has nothing to read in a card; an `order` with data (an order number) does.
    const metaCols = columns.filter(
        (col) => !reserved.has(col) && (col.name !== 'order' || (!!item?.order && !isDragHandleCell(item.order)))
    );

    return { checkboxCol, primaryCol, statusCol, actionsCol, metaCols };
}
