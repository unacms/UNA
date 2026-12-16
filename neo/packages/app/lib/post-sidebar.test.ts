/// <reference types="node" />
import assert from 'node:assert/strict';
import test from 'node:test';
import { followsPostComments } from './post-sidebar.ts';

const layout = 'layout_topbottom_area_bar_right';
const comments = { source: 'example:entity_comments', config_api: '' };
const featured = { source: 'example:browse_featured', content: [{ type: 'browse' }] };

test('default folded Featured list follows the matching inline comments', () => {
    assert.ok(followsPostComments(layout, comments, featured));
});

test('custom layout, block overrides and mixed content retain their existing order', () => {
    assert.equal(followsPostComments('custom', comments, featured), false);
    assert.equal(followsPostComments(layout, comments, { ...featured, config_api: { position: 'top' } }), false);
    assert.equal(followsPostComments(layout, { ...comments, config_api: { compact: true } }, featured), false);
    assert.equal(followsPostComments(layout, comments, { ...featured, content: [...featured.content, { type: 'form' }] }), false);
});

test('missing thread, other modules and normal side lists do not move', () => {
    assert.equal(followsPostComments(layout, undefined, featured), false);
    assert.equal(followsPostComments(layout, comments, undefined), false);
    assert.equal(followsPostComments(layout, comments, { ...featured, source: 'other:browse_featured' }), false);
    assert.equal(followsPostComments(layout, comments, { ...featured, source: 'example:browse_latest' }), false);
});
