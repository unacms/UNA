import test from 'node:test'
import assert from 'node:assert/strict'
import {
    resolveToolbarOpen,
    getToolbarScrollEdges,
    getToolbarScrollMask,
} from './editor-toolbar-state.ts'

test('resolveToolbarOpen defaults to collapsed uncontrolled state', () => {
    assert.equal(resolveToolbarOpen({ uncontrolledOpen: false }), false)
    assert.equal(resolveToolbarOpen({ uncontrolledOpen: true }), true)
})

test('resolveToolbarOpen prefers controlled open prop over internal state', () => {
    assert.equal(resolveToolbarOpen({ open: true, uncontrolledOpen: false }), true)
    assert.equal(resolveToolbarOpen({ open: false, uncontrolledOpen: true }), false)
})

test('resolveToolbarOpen stays open while HTML source view is active', () => {
    assert.equal(resolveToolbarOpen({ open: false, uncontrolledOpen: false, sourceActive: true }), true)
    assert.equal(resolveToolbarOpen({ uncontrolledOpen: false, sourceActive: true }), true)
})

test('getToolbarScrollEdges reports no overflow when content fits', () => {
    assert.deepEqual(getToolbarScrollEdges(0, 320, 320), {
        canScrollStart: false,
        canScrollEnd: false,
    })
    assert.deepEqual(getToolbarScrollEdges(0, 321, 320), {
        canScrollStart: false,
        canScrollEnd: false,
    })
})

test('getToolbarScrollEdges tracks start, middle, and end scroll positions', () => {
    assert.deepEqual(getToolbarScrollEdges(0, 600, 320), {
        canScrollStart: false,
        canScrollEnd: true,
    })
    assert.deepEqual(getToolbarScrollEdges(100, 600, 320), {
        canScrollStart: true,
        canScrollEnd: true,
    })
    assert.deepEqual(getToolbarScrollEdges(280, 600, 320), {
        canScrollStart: true,
        canScrollEnd: false,
    })
})

test('getToolbarScrollMask fades only overflowing edges', () => {
    assert.equal(getToolbarScrollMask({ canScrollStart: false, canScrollEnd: false }), undefined)
    assert.match(
        getToolbarScrollMask({ canScrollStart: false, canScrollEnd: true }) || '',
        /calc\(100% - 20px\), transparent 100%\)/,
    )
    assert.match(
        getToolbarScrollMask({ canScrollStart: true, canScrollEnd: false }) || '',
        /transparent 0, black 20px, black 100%\)/,
    )
    assert.match(
        getToolbarScrollMask({ canScrollStart: true, canScrollEnd: true }) || '',
        /transparent 0, black 20px, black calc\(100% - 20px\), transparent 100%\)/,
    )
})
