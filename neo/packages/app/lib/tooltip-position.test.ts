import test from 'node:test';
import assert from 'node:assert/strict';
import { tooltipPosition } from './tooltip-position.ts';

const bubble = { width: 100, height: 32 };
const anchor = { top: 150, bottom: 178, left: 270, width: 28 };

test('flip before clamping to the viewport so the trigger remains clear', () => {
    assert.deepEqual(tooltipPosition(anchor, bubble, 300, 200, 'bottom'), { left: 192, top: 108 });
    assert.deepEqual(tooltipPosition({ ...anchor, top: 10, bottom: 38, left: 0 }, bubble, 300, 200, 'top'), { left: 8, top: 48 });
});

test('prefer the requested side, hiding when neither side fits', () => {
    assert.equal(tooltipPosition(anchor, bubble, 400, 400, 'top')?.top, 108);
    assert.equal(tooltipPosition(anchor, bubble, 400, 400, 'bottom')?.top, 188);
    assert.equal(tooltipPosition(anchor, { ...bubble, height: 170 }, 300, 200, 'top'), null);
    assert.equal(tooltipPosition(anchor, bubble, 400, 100, 'top'), null);
});
