import test from 'node:test';
import assert from 'node:assert/strict';
import { blockElementType } from './block-element.ts';

test('a configured preview still renders its replacement message', () => {
    const config = { content_type: 'browse_simple', empty_state: true };
    const message = { type: 'msg', data: '', empty_state: { title: 'No discussions yet' } };
    assert.equal(blockElementType({ ...config, ...message }), 'msg');
    assert.equal(blockElementType({ ...config, type: 'browse' }), 'browse_simple');
    assert.equal(blockElementType({ type: 'browse' }), 'browse');
});
