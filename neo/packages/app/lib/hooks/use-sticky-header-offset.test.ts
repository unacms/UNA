import { test } from 'node:test'
import assert from 'node:assert/strict'
import { computeHeaderFixedOffset, type HeaderFixedCandidate } from './sticky-header-offset.ts'

function candidate(overrides: Partial<HeaderFixedCandidate> = {}): HeaderFixedCandidate {
    return {
        isNested: false,
        isAriaHidden: false,
        position: 'fixed',
        display: 'flex',
        visibility: 'visible',
        opacity: 1,
        top: 0,
        bottom: 64,
        height: 64,
        marginTop: 0,
        marginBottom: 0,
        ...overrides,
    }
}

test('computeHeaderFixedOffset skips nested .header-fixed descendants inside PageHeader', () => {
    const offset = computeHeaderFixedOffset([
        candidate({ position: 'fixed', top: 0, bottom: 116, height: 116 }),
        candidate({ isNested: true, position: 'relative', top: 64, bottom: 116, height: 52 }),
    ])
    assert.equal(offset, 116)
})

test('computeHeaderFixedOffset skips non-fixed/non-sticky, hidden, and aria-hidden bars', () => {
    const offset = computeHeaderFixedOffset([
        candidate({ position: 'fixed', top: 0, bottom: 116, height: 116 }),
        // Tablet flow header copy (hidden + relative)
        candidate({ isAriaHidden: true, position: 'relative', visibility: 'hidden', top: 0, bottom: 116, height: 116 }),
        // Non-sticky tab bar below lg
        candidate({ position: 'relative', top: 64, bottom: 116, height: 52 }),
        // display:none / opacity:0 / collapsed offscreen fixed bar
        candidate({ display: 'none', top: 0, bottom: 64, height: 64 }),
        candidate({ opacity: 0, top: 0, bottom: 64, height: 64 }),
        candidate({ position: 'fixed', top: -64, bottom: 0, height: 64 }),
    ])
    assert.equal(offset, 116)
})

test('computeHeaderFixedOffset merges overlapping fixed layers and sums distinct sticky tab bars', () => {
    const offset = computeHeaderFixedOffset([
        // Two overlapping fixed header layers during transition
        candidate({ position: 'fixed', top: 0, bottom: 64, height: 64 }),
        candidate({ position: 'fixed', top: 0, bottom: 64, height: 64 }),
        // Desktop sticky tab bar below PageCoverBand
        candidate({ position: 'sticky', top: 264, bottom: 320, height: 56 }),
    ])
    assert.equal(offset, 120)
})
