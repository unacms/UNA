/// <reference types="node" />
import assert from 'node:assert/strict';
import test from 'node:test';
import { isInlineGuestAction, visibleActionCount } from './action-fit.ts';

const buttons = [0, 96, 88, 84];

test('an exact fit needs no second More button', () => {
    assert.equal(visibleActionCount(buttons, 292, 8, 50), 4);
    assert.equal(visibleActionCount([80, 24], 112, 8, 50), 2);
});

test('only reserve the overflow trigger if the complete row cannot fit', () => {
    assert.equal(visibleActionCount(buttons, 291, 8, 50), 3);
    assert.equal(visibleActionCount(buttons, 200, 8, 50), 2);
    assert.equal(visibleActionCount([96], 80, 8, 50), 0);
    assert.equal(visibleActionCount([], 0, 8, 50), 0);
});

test('hidden entries have no gap but keep their menu indices', () => {
    assert.equal(visibleActionCount([96, null, 88], 192, 8, 50), 3);
    assert.equal(visibleActionCount([96, null, 88], 191, 8, 50), 2);
    assert.equal(visibleActionCount([null, 96], 96, 8, 50), 2);
});

test('guest actions omit only the overflow marker and the separate view stat', () => {
    const views = { display_type: 'element', data: { type: 'views' } };
    assert.equal(isInlineGuestAction(views, 'label'), false);
    for (const mode of ['label', 'group', 'count']) {
        assert.equal(isInlineGuestAction({ name: 'more-auto' }, mode), false);
        assert.equal(isInlineGuestAction({ name: 'more' }, mode), true);
        assert.equal(isInlineGuestAction({ display_type: 'element', data: { type: 'reposts' } }, mode), true);
    }
    assert.equal(isInlineGuestAction(views, 'group'), true);
    assert.equal(isInlineGuestAction(views, 'count'), true);
});
