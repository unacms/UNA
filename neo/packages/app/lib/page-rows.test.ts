import { test } from 'node:test';
import assert from 'node:assert/strict';
import { layoutBeforeMenu, rowPadding, visibleRows } from './page-rows.ts';

const rows = [{ columns: [1], full: true }, { columns: [1, 2], full: false }];

test('profile chrome, home splash and the project signup screen keep precedence over rows', () => {
    assert.equal(layoutBeforeMenu('group', true, false, rows), 'profile');
    assert.equal(layoutBeforeMenu('home', false, false, rows), 'home');
    assert.equal(layoutBeforeMenu('create-account', false, true, rows), 'create-account');
    assert.equal(layoutBeforeMenu('create-account', false, false, rows), 'layout_rows');
    assert.equal(layoutBeforeMenu('about', false, false, rows), 'layout_rows');
    assert.equal(layoutBeforeMenu('about', false, false, []), '');
});

test('apply vertical padding once, retaining responsive and directional overrides', () => {
    assert.deepEqual(rowPadding(' p-4 sm:p-0 lg:p-4 '), {
        horizontal: 'px-4 sm:px-0 lg:px-4',
        vertical: 'py-4 sm:py-0 lg:py-4',
    });
    assert.deepEqual(rowPadding('px-2 pt-4 pb-0'), { horizontal: 'px-2', vertical: 'pt-4 pb-0' });
    assert.deepEqual(rowPadding(), { horizontal: '', vertical: '' });
});

test('omitting empty rows preserves cell identities and weights after a hidden block', () => {
    assert.deepEqual(visibleRows(rows, { cell_1: [], cell_3: [{}] }), [
        { full: false, columns: [
            { key: 'cell_2', weight: 1, populated: false },
            { key: 'cell_3', weight: 2, populated: true },
        ] },
    ]);
});
