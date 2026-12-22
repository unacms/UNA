/**
 * Column inset classes for page blocks rendered inside a Conductor list on web.
 *
 * `TabSceneColumns` (`web-ui.js`) omits `sm:px-4 sm:pt-4` when `layoutName === 'navigator'`
 * and the tab has a browse list (`endpoint.request_url`), because grid lists supply their own
 * 16px inset via `paddingForList` + card padding. Page blocks and chrome rendered outside that
 * list margin (blocks above a grid such as Featured Products on `/products-home`, filter forms,
 * tablet left-column blocks, search results shells, or a leading block in an unpadded
 * single-column list) still need the column's 16px side inset and a single 16px top inset from
 * `sm` up, while keeping 0px top inset on phones (`< sm`) and on native.
 */

export type NavigatorBlockInset = {
    /** Side inset for blocks outside the list's own margin (`sm:px-4` or `''`). */
    readonly side: string
    /** Top inset for the first block at the top of the column (`sm:pt-4` or `''`). */
    readonly top: string
}

const navigatorInset = { side: 'sm:px-4', top: 'sm:pt-4' } as const
export const navigatorBlockClass = joinClasses(navigatorInset.side, navigatorInset.top)

export function joinClasses(...parts: readonly (string | null | undefined | false)[]): string {
    return parts.filter(Boolean).join(' ')
}

/**
 * Inset classes for blocks inside a navigator list tab on web, where `TabSceneColumns` skips
 * `sm:px-4 sm:pt-4`. Returns empty strings whenever `TabSceneColumns` already pads the center
 * column (non-navigator layouts, or navigator tabs without a list endpoint).
 */
export function getNavigatorBlockInset(
    layoutName: string | undefined,
    hasListEndpoint: boolean
): NavigatorBlockInset {
    if (layoutName !== 'navigator' || !hasListEndpoint) {
        return { side: '', top: '' }
    }
    return navigatorInset
}

/** Whether `paddingForList` already gives the list its own side margin (`m-2`, `m-2.5`, …). */
export function hasListSideMargin(paddings: string | undefined): boolean {
    return /(^|\s)(\S+:)?m-/.test(paddings || '')
}

/** Whether `paddingForList` already puts vertical space above the list's first row. */
export function hasListTopSpace(paddings: string | undefined): boolean {
    return /(^|\s)(\S+:)?(m-|my-|mt-|p-|py-|pt-)/.test(paddings || '')
}

export type ChromeInsetOptions = {
    readonly blockClassName: string
    readonly blockTopClassName: string
    readonly hasBlocksAboveGrid: boolean
    readonly hasForm: boolean
    readonly leftColumnClassName: string
}

export type ChromeInsetClasses = {
    /** `blockClassName` for `blocksAboveGrid[0]`. */
    readonly firstBlockAboveGrid: string
    /** `blockClassName` for `blocksAboveGrid[1..]`. */
    readonly blockAboveGrid: string
    /** Wrapper className for `ListForm`. */
    readonly form: string
    /** `className` for `LeftColumnContent`. */
    readonly leftColumn: string
}

/**
 * Inset classes for each piece of `scene.chrome` (blocks above a grid, filter form, mobile
 * left-column blocks). Only the topmost present piece receives `blockTopClassName`, so stacked
 * blocks keep a single 16px vertical gap.
 */
export function resolveChromeInsetClasses({
    blockClassName,
    blockTopClassName,
    hasBlocksAboveGrid,
    hasForm,
    leftColumnClassName,
}: ChromeInsetOptions): ChromeInsetClasses {
    const first = joinClasses(blockClassName, blockTopClassName)
    return {
        firstBlockAboveGrid: first,
        blockAboveGrid: blockClassName,
        form: joinClasses('w-full', hasBlocksAboveGrid ? blockClassName : first),
        leftColumn: joinClasses(
            leftColumnClassName,
            hasBlocksAboveGrid || hasForm ? blockClassName : first
        ),
    }
}

export type RowBlockInsetOptions = {
    readonly blockClassName: string
    readonly blockTopClassName: string
    readonly paddings: string | undefined
    readonly hasChrome: boolean
}

export type RowBlockInsetClasses = {
    /** `blockClassName` for a page block at row index 0. */
    readonly first: string
    /** `blockClassName` for any later page block row. */
    readonly rest: string
}

/**
 * Inset classes for page blocks rendered inside `UniList` rows (non-grid lists).
 * Blocks take side padding only when the list has no `m-*` margin of its own, and the first
 * row takes top padding only when nothing precedes it (no `chrome` and no list top spacing).
 */
export function resolveRowBlockInsetClasses({
    blockClassName,
    blockTopClassName,
    paddings,
    hasChrome,
}: RowBlockInsetOptions): RowBlockInsetClasses {
    const rest = hasListSideMargin(paddings) ? '' : blockClassName
    const needsTop = !hasChrome && !hasListTopSpace(paddings)
    return {
        first: needsTop ? joinClasses(rest, blockTopClassName) : rest,
        rest,
    }
}

export type ResultsShellInsetOptions = {
    readonly blockClassName: string
    readonly blockTopClassName: string
    readonly hasChrome: boolean
    readonly hasRowsBefore: boolean
}

export type ResultsShellInsetClasses = {
    /** `blockClassName` for `rowsBefore[0]`. */
    readonly firstRowBefore: string
    /** `blockClassName` for `rowsBefore[1..]` and `rowsAfter`. */
    readonly otherRow: string
    /** `wrapperClassses` for the results `BlockWrapper`. */
    readonly shellWrapper: string
}

/**
 * Inset classes for `ResultsShell` (search results block + surrounding page blocks).
 * Applies `blockTopClassName` at most once — to `rowsBefore[0]` when present, else to the
 * results block itself — and skips it whenever `chrome` already sits above the shell.
 */
export function resolveResultsShellInsetClasses({
    blockClassName,
    blockTopClassName,
    hasChrome,
    hasRowsBefore,
}: ResultsShellInsetOptions): ResultsShellInsetClasses {
    const top = hasChrome ? '' : blockTopClassName
    return {
        firstRowBefore: joinClasses(blockClassName, top),
        otherRow: blockClassName,
        shellWrapper: joinClasses(
            'w-full',
            hasRowsBefore ? '' : top,
            'mb-0.5 sm:mb-4',
            blockClassName
        ),
    }
}
