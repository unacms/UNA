// Run with `node --test packages/app/ui/molecules/sections/conductor/layout-spacing.test.ts` from the NEO root.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import {
    getNavigatorBlockInset,
    resolveChromeInsetClasses,
    resolveResultsShellInsetClasses,
    resolveRowBlockInsetClasses,
} from './layout-spacing.ts'

test('navigator list tabs take both side and top inset from sm up; other tabs take none', () => {
    assert.deepEqual(getNavigatorBlockInset('navigator', true), {
        side: 'sm:px-4',
        top: 'sm:pt-4',
    })
    assert.deepEqual(getNavigatorBlockInset('navigator', false), { side: '', top: '' })
    assert.deepEqual(getNavigatorBlockInset('profile', true), { side: '', top: '' })
    assert.deepEqual(getNavigatorBlockInset(undefined, true), { side: '', top: '' })
})

test('blocks above a grid (such as Featured Products on /products-home) pad top only on the first block', () => {
    const classes = resolveChromeInsetClasses({
        blockClassName: 'sm:px-4',
        blockTopClassName: 'sm:pt-4',
        hasBlocksAboveGrid: true,
        hasForm: false,
        leftColumnClassName: 'gap-y-4 mb-0.5 sm:mb-4',
    })

    assert.equal(classes.firstBlockAboveGrid, 'sm:px-4 sm:pt-4')
    assert.equal(classes.blockAboveGrid, 'sm:px-4')
    assert.equal(classes.form, 'w-full sm:px-4')
    assert.equal(classes.leftColumn, 'gap-y-4 mb-0.5 sm:mb-4 sm:px-4')
})

test('tablet left-column blocks (such as Search form below lg) take both side and top inset when first', () => {
    const classes = resolveChromeInsetClasses({
        blockClassName: 'sm:px-4',
        blockTopClassName: 'sm:pt-4',
        hasBlocksAboveGrid: false,
        hasForm: false,
        leftColumnClassName: 'gap-y-4 mb-0.5 sm:mb-4',
    })

    assert.equal(classes.leftColumn, 'gap-y-4 mb-0.5 sm:mb-4 sm:px-4 sm:pt-4')
})

test('filter form takes top inset when it is the first chrome item, leaving left-column blocks without a second top inset', () => {
    const classes = resolveChromeInsetClasses({
        blockClassName: 'sm:px-4',
        blockTopClassName: 'sm:pt-4',
        hasBlocksAboveGrid: false,
        hasForm: true,
        leftColumnClassName: 'gap-y-4 mb-0.5 sm:mb-4',
    })

    assert.equal(classes.form, 'w-full sm:px-4 sm:pt-4')
    assert.equal(classes.leftColumn, 'gap-y-4 mb-0.5 sm:mb-4 sm:px-4')
})

test('native and padded columns (empty inset) add no web padding classes to chrome', () => {
    const classes = resolveChromeInsetClasses({
        blockClassName: '',
        blockTopClassName: '',
        hasBlocksAboveGrid: true,
        hasForm: true,
        leftColumnClassName: 'gap-y-4',
    })

    assert.equal(classes.firstBlockAboveGrid, '')
    assert.equal(classes.blockAboveGrid, '')
    assert.equal(classes.form, 'w-full')
    assert.equal(classes.leftColumn, 'gap-y-4')
})

test('non-grid list row blocks take top inset only on the first row of an unpadded list without chrome', () => {
    // Unpadded single-column list (e.g. Timeline without card): first block gets top + side inset.
    assert.deepEqual(
        resolveRowBlockInsetClasses({
            blockClassName: 'sm:px-4',
            blockTopClassName: 'sm:pt-4',
            paddings: '',
            hasChrome: false,
        }),
        { first: 'sm:px-4 sm:pt-4', rest: 'sm:px-4' }
    )

    // With chrome already above the list: no second top inset.
    assert.deepEqual(
        resolveRowBlockInsetClasses({
            blockClassName: 'sm:px-4',
            blockTopClassName: 'sm:pt-4',
            paddings: '',
            hasChrome: true,
        }),
        { first: 'sm:px-4', rest: 'sm:px-4' }
    )

    // Notifications (`sm:py-1.5`): list already has top padding, keep side inset only.
    assert.deepEqual(
        resolveRowBlockInsetClasses({
            blockClassName: 'sm:px-4',
            blockTopClassName: 'sm:pt-4',
            paddings: 'sm:py-1.5',
            hasChrome: false,
        }),
        { first: 'sm:px-4', rest: 'sm:px-4' }
    )

    // Grid list (`@list-sm/list:m-2` or `m-2.5`): list owns both side and top margins.
    assert.deepEqual(
        resolveRowBlockInsetClasses({
            blockClassName: 'sm:px-4',
            blockTopClassName: 'sm:pt-4',
            paddings: '@list-sm/list:m-2',
            hasChrome: false,
        }),
        { first: '', rest: '' }
    )
})

test('ResultsShell puts top inset on the shell when standalone, on rowsBefore[0] when present, and skips it after chrome', () => {
    // Desktop search: no chrome, no rowsBefore.
    assert.deepEqual(
        resolveResultsShellInsetClasses({
            blockClassName: 'sm:px-4',
            blockTopClassName: 'sm:pt-4',
            hasChrome: false,
            hasRowsBefore: false,
        }),
        {
            firstRowBefore: 'sm:px-4 sm:pt-4',
            otherRow: 'sm:px-4',
            shellWrapper: 'w-full sm:pt-4 mb-0.5 sm:mb-4 sm:px-4',
        }
    )

    // Search with blocks before results: only rowsBefore[0] takes top inset.
    assert.deepEqual(
        resolveResultsShellInsetClasses({
            blockClassName: 'sm:px-4',
            blockTopClassName: 'sm:pt-4',
            hasChrome: false,
            hasRowsBefore: true,
        }),
        {
            firstRowBefore: 'sm:px-4 sm:pt-4',
            otherRow: 'sm:px-4',
            shellWrapper: 'w-full mb-0.5 sm:mb-4 sm:px-4',
        }
    )

    // Tablet search: form sits in chrome above the shell, so the shell adds no second top inset.
    assert.deepEqual(
        resolveResultsShellInsetClasses({
            blockClassName: 'sm:px-4',
            blockTopClassName: 'sm:pt-4',
            hasChrome: true,
            hasRowsBefore: false,
        }),
        {
            firstRowBefore: 'sm:px-4',
            otherRow: 'sm:px-4',
            shellWrapper: 'w-full mb-0.5 sm:mb-4 sm:px-4',
        }
    )

    // Non-navigator layout (TabSceneColumns already provides sm:px-4 sm:pt-4).
    assert.deepEqual(
        resolveResultsShellInsetClasses({
            blockClassName: '',
            blockTopClassName: '',
            hasChrome: false,
            hasRowsBefore: false,
        }),
        {
            firstRowBefore: '',
            otherRow: '',
            shellWrapper: 'w-full mb-0.5 sm:mb-4',
        }
    )
})
