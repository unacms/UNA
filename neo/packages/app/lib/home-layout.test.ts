import { test } from 'node:test';
import assert from 'node:assert/strict';
import { settingsLayout } from '../settings/layout.js';
import { resolvePanelProps, type PanelSizeProps, type ResponsivePanelSizes } from './panel-layout.ts';

type CellSetting = PanelSizeProps & {
    breakpoint?: string;
    responsive?: ResponsivePanelSizes;
};

function resolveCell(cell: CellSetting, bpName: string): PanelSizeProps {
    const { breakpoint: _bp, responsive, ...base } = cell;
    return resolvePanelProps(base, responsive, bpName);
}

const { cells } = settingsLayout.layouts.home;

test('home column breakpoints align with UNA layout_top_area_bar_content_bar', () => {
    assert.equal(cells.left.breakpoint, 'md');
    assert.equal(cells.right.breakpoint, 'lg');
});

test('phone breakpoints (< md) render a single center column (0 / 100 / 0)', () => {
    for (const bp of ['', 'sm']) {
        const left = resolveCell(cells.left, bp);
        const center = resolveCell(cells.center, bp);
        const right = resolveCell(cells.right, bp);

        assert.deepEqual(
            [left.defaultSize, center.defaultSize, right.defaultSize],
            [0, 100, 0],
            `expected 0/100/0 at "${bp}"`,
        );
    }
});

test('tablet breakpoint (md) keeps left column and drops right column (25 / 75 / 0)', () => {
    const left = resolveCell(cells.left, 'md');
    const center = resolveCell(cells.center, 'md');
    const right = resolveCell(cells.right, 'md');

    assert.deepEqual([left.defaultSize, center.defaultSize, right.defaultSize], [25, 75, 0]);
    assert.equal(left.minSize, 25);
    assert.equal(left.maxSize, 25);
    assert.equal(center.minSize, 75);
    assert.equal(center.maxSize, 75);
    assert.equal(right.minSize, 0);
    assert.equal(right.maxSize, 25);
});

test('desktop breakpoints (>= lg) render all 3 columns at 25 / 50 / 25', () => {
    for (const bp of ['lg', 'xl', '2xl']) {
        const left = resolveCell(cells.left, bp);
        const center = resolveCell(cells.center, bp);
        const right = resolveCell(cells.right, bp);

        assert.deepEqual(
            [left.defaultSize, center.defaultSize, right.defaultSize],
            [25, 50, 25],
            `expected 25/50/25 at "${bp}"`,
        );
        assert.deepEqual([left.minSize, left.maxSize], [25, 25]);
        assert.deepEqual([center.minSize, center.maxSize], [50, 50]);
        assert.deepEqual([right.minSize, right.maxSize], [25, 25]);
    }
});

test('resolved sizes sum to 100 and stay within min/max constraints at every breakpoint', () => {
    for (const bp of ['', 'sm', 'md', 'lg', 'xl', '2xl']) {
        const resolved = [
            resolveCell(cells.left, bp),
            resolveCell(cells.center, bp),
            resolveCell(cells.right, bp),
        ];

        const sum = resolved.reduce((acc, cell) => acc + (cell.defaultSize ?? 0), 0);
        assert.equal(sum, 100, `panel sizes must sum to 100 at "${bp}"`);

        for (const cell of resolved) {
            assert.ok(
                typeof cell.minSize === 'number' &&
                    typeof cell.defaultSize === 'number' &&
                    typeof cell.maxSize === 'number',
                `numeric bounds required at "${bp}"`,
            );
            assert.ok(
                cell.minSize <= cell.defaultSize && cell.defaultSize <= cell.maxSize,
                `defaultSize ${cell.defaultSize} outside [${cell.minSize}, ${cell.maxSize}] at "${bp}"`,
            );
        }
    }
});
