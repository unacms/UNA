import { test } from 'node:test';
import assert from 'node:assert/strict';
import { appendMoreRows, splitMoreRow } from './menu-load-more.ts';

const row = (id: number) => ({ name: `context-${id}`, title: `Project ${id}` });
const more = (start: number) => ({ name: 'context-type-bx-projects-more', title: 'Show more', load_more: { context_module: 'bx_projects', start } });

test('the rows and "Show more" apart', () => {
    assert.deepEqual(splitMoreRow([row(1), row(2), more(10)]), { rows: [row(1), row(2)], more: more(10) });
    assert.deepEqual(splitMoreRow([row(1)]), { rows: [row(1)], more: null });
    assert.deepEqual(splitMoreRow(undefined), { rows: [], more: null });
});

test('a UNA without load_more: no button that does nothing', () => {
    const { load_more: _, ...old } = more(10);
    assert.deepEqual(splitMoreRow([row(1), old]), { rows: [row(1)], more: null });
});

test('the next rows go after the shown ones, with the next "Show more"', () => {
    const second = appendMoreRows([row(1), row(2)], [row(3), more(20)]);
    assert.deepEqual(splitMoreRow(second), { rows: [row(1), row(2), row(3)], more: more(20) });
    assert.deepEqual(splitMoreRow(appendMoreRows(splitMoreRow(second).rows, [row(4)])), { rows: [row(1), row(2), row(3), row(4)], more: null });
});

test('a row that is there already is not repeated', () => {
    assert.deepEqual(appendMoreRows([row(1), row(2)], [row(2), row(3)]), [row(1), row(2), row(3)]);
});
