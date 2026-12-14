import test from 'node:test';
import assert from 'node:assert/strict';
import { blockElementType, hasMessageState } from './block-element.ts';

test('a configured preview still renders its replacement message', () => {
    const config = { content_type: 'browse_simple', empty_state: true };
    const message = { type: 'msg', data: '', empty_state: { title: 'No discussions yet' } };
    assert.equal(blockElementType({ ...config, ...message }), 'msg');
    assert.equal(blockElementType({ ...config, type: 'browse' }), 'browse_simple');
    assert.equal(blockElementType({ type: 'browse' }), 'browse');
});

test('a plain notice keeps its message and shell even when the block enables empty states', () => {
    for (const content_type of ['browse_simple', 'browse', 'browse_list']) {
        const item = { content_type, empty_state: true, type: 'msg', data: 'Access denied' };
        assert.equal(blockElementType(item), 'msg');
        assert.equal(hasMessageState(item.empty_state), false);
    }
    assert.equal(hasMessageState(undefined), false);
    assert.equal(hasMessageState(null), false);
    assert.equal(hasMessageState([]), false);
    assert.equal(hasMessageState({ title: 'No discussions yet' }), true);
});
