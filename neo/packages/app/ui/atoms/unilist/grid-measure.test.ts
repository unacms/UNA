import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    EMPTY_GRID_ITEM_PX,
    hasMeasuredGridItem,
    shouldTriggerGridRemeasure,
} from './grid-measure.ts';

test('unhydrated placeholder cells (< 24px) are not treated as measured cards', () => {
    assert.equal(hasMeasuredGridItem(0), false);
    assert.equal(hasMeasuredGridItem(1), false);
    assert.equal(hasMeasuredGridItem(EMPTY_GRID_ITEM_PX - 1), false);
    assert.equal(hasMeasuredGridItem(Number.NaN), false);
    assert.equal(hasMeasuredGridItem(EMPTY_GRID_ITEM_PX), true);
    assert.equal(hasMeasuredGridItem(320), true);
});

test('hydrating from a 1px placeholder to a real card triggers a grid re-measure', () => {
    assert.equal(shouldTriggerGridRemeasure(0, 310), true);
    assert.equal(shouldTriggerGridRemeasure(1, 310), true);
    assert.equal(shouldTriggerGridRemeasure(16, 280), true);
});

test('tiny sub-threshold jitter does not trigger a re-measure loop', () => {
    assert.equal(shouldTriggerGridRemeasure(310, 312), false);
    assert.equal(shouldTriggerGridRemeasure(310, 310), false);
    assert.equal(shouldTriggerGridRemeasure(0, 1), false);
    assert.equal(shouldTriggerGridRemeasure(1, 16), false);
});

test('significant card height growth (e.g. action buttons chunk hydrating) triggers re-measure', () => {
    assert.equal(shouldTriggerGridRemeasure(240, 310), true);
    assert.equal(shouldTriggerGridRemeasure(310, 260), true);
});
