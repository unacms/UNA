/// <reference types="node" />
import assert from 'node:assert/strict';
import test from 'node:test';
import { resolvePostHeaderTitle } from './post-header-title.ts';

test('explicit headerTitle wins over page data', () => {
    assert.equal(
        resolvePostHeaderTitle({ module: 'bx_tasks', menu: { title: 'Tasks' } }, 'Task'),
        'Task',
    );
});

test('timeline items stay labeled Update', () => {
    assert.equal(
        resolvePostHeaderTitle({ module: 'bx_timeline', menu: { title: 'Timeline' } }),
        'Update',
    );
});

test('market products and other modules use UNA menu title instead of Post', () => {
    assert.equal(
        resolvePostHeaderTitle({ module: 'bx_market', menu: { title: 'Marketplace' } }),
        'Marketplace',
    );
    assert.equal(
        resolvePostHeaderTitle({ module: 'bx_market', menu: { title: 'Affiliate &amp; Referral' } }),
        'Affiliate & Referral',
    );
    assert.equal(
        resolvePostHeaderTitle({ module: 'bx_forum', menu: { title: 'Discussions' } }),
        'Discussions',
    );
});

test('falls back through cover_title, name, and finally Post', () => {
    assert.equal(
        resolvePostHeaderTitle({ module: 'bx_market', cover_title: 'Store &amp; Apps' }),
        'Store & Apps',
    );
    assert.equal(
        resolvePostHeaderTitle({ module: 'bx_market', name: 'Affiliate System' }),
        'Affiliate System',
    );
    assert.equal(resolvePostHeaderTitle({ module: 'bx_posts' }), 'Post');
    assert.equal(resolvePostHeaderTitle(undefined), 'Post');
});
