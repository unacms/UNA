import { test } from 'node:test';
import assert from 'node:assert/strict';
import { appendMoreRows, groupWithMoreRows, moreRowsKey, splitMoreRow, withMoreRows, withoutMoreRows } from './menu-load-more.ts';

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

const menu = 'sys_profile_followings';
const key = moreRowsKey('user-3', 'projects');

test('added rows stay when the menu comes as a new copy (another page, another screen size, UNA\'s answer over the kept one)', () => {
    const all = withMoreRows({}, menu, key, [row(3), more(20)]);
    for (let i = 0; i < 2; i++)
        assert.deepEqual(groupWithMoreRows([row(1), row(2), more(10)], all[menu]?.[key]), { rows: [row(1), row(2), row(3)], more: more(20) });
});

test('the last answer without "Show more" ends the group; the menu\'s own first one does not come back', () => {
    const all = withMoreRows(withMoreRows({}, menu, key, [row(3), more(20)]), menu, key, [row(4)]);
    assert.deepEqual(groupWithMoreRows([row(1), row(2), more(10)], all[menu]?.[key]), { rows: [row(1), row(2), row(3), row(4)], more: null });
});

test('a new first row in the menu does not repeat an added one', () => {
    const all = withMoreRows({}, menu, key, [row(2), row(3)]);
    assert.deepEqual(groupWithMoreRows([row(9), row(1), row(2), more(10)], all[menu]?.[key]).rows, [row(9), row(1), row(2), row(3)]);
});

test('another viewer, another group and a menu asked for again start from the first rows', () => {
    const all = withMoreRows({}, menu, key, [row(3)]);
    assert.equal(all[menu]?.[moreRowsKey('user-4', 'projects')], undefined);
    assert.equal(all[menu]?.[moreRowsKey('user-3', 'groups')], undefined);
    assert.deepEqual(withoutMoreRows(all, menu), {});
    assert.equal(withoutMoreRows(all, 'sys_site'), all);
});
