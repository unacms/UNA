/// <reference types="node" />
import assert from 'node:assert/strict';
import test from 'node:test';
import { canStackPostSidebar, followsPostComments } from './post-sidebar.ts';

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

const thread = { ...comments, content: [{ type: 'comments' }] };
const info = { source: 'example:entity_info', content: [{ type: 'entity_info' }] };
const page = {
    guest_first_page: true as const, module: 'example', unit: 'card', request_url: '/browse',
    params: { start: 0, type: 'featured', view: 'extended' }, data: [{ id: 1 }],
};
const list = { ...featured, content: [{ type: 'browse', data: page }] };

test('the default Info and Featured pair can stack beneath an inline thread', () => {
    assert.ok(canStackPostSidebar(layout, thread, [info, list]));
    assert.equal(canStackPostSidebar('custom', thread, [info, list]), false);
    assert.equal(canStackPostSidebar(layout, null, [info, list]), false);
    assert.equal(canStackPostSidebar(layout, { ...thread, content: [...thread.content, { type: 'form' }] }, [info, list]), false);
});

test('the preview preserves block visibility, order, membership and Studio customizations', () => {
    for (const blocks of [
        [null, list], [info, null], [list, info], [info, list, info],
        [{ ...info, source: 'other:entity_info' }, list],
        [{ ...info, content: [...info.content, { type: 'form' }] }, list],
        [{ ...info, config_api: { compact: true } }, list],
        [info, { ...list, hidden_on: 'tablet' }],
        [info, { ...list, config_api: { showTitle: true } }],
        [info, { ...list, source: 'other:browse_featured' }],
    ]) assert.equal(canStackPostSidebar(layout, thread, blocks), false);
});

test('an empty, missing, filtered, showcase or later page stays in its normal layout', () => {
    assert.equal(canStackPostSidebar(layout, thread, [info, featured]), false);
    for (const data of [
        { ...page, data: [] },
        { ...page, filter_form: {} },
        { ...page, params: { ...page.params, view: 'showcase' } },
        { ...page, params: { ...page.params, start: 12 } },
    ]) {
        const block = { ...featured, content: [{ type: 'browse', data }] };
        assert.equal(canStackPostSidebar(layout, thread, [info, block]), false);
    }
});

const context = {
    source: 'example:entity_context',
    content: [{ type: 'profiles_list', data: { guest_context: {}, data: [{ id: 5 }] } }],
};

test('the default guest context stays between the comments and Featured list', () => {
    assert.ok(canStackPostSidebar(layout, thread, [context, info, list]));
    assert.equal(canStackPostSidebar(layout, thread, [info, context, list]), false);
    assert.equal(canStackPostSidebar(layout, thread, [context, list, info]), false);
    assert.equal(canStackPostSidebar(layout, thread, [context, info, list, list]), false);
});

test('context overrides and unrelated or missing profile lists retain their placement', () => {
    for (const block of [
        null, { ...context, source: 'other:entity_context' },
        { ...context, hidden_on: 'mobile' }, { ...context, config_api: { position: 'top' } },
        { ...context, content: [...context.content, { type: 'form' }] },
        { ...context, content: [{ type: 'profiles_list' }] },
        { ...context, content: [{ type: 'profiles_list', data: { guest_context: {}, data: [] } }] },
    ]) assert.equal(canStackPostSidebar(layout, thread, [block, info, list]), false);
});
