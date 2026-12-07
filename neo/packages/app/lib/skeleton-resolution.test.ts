// Run with `node --test packages/app/lib/skeleton-resolution.test.ts` from the NEO root.
import assert from 'node:assert/strict';
import test from 'node:test';
import {
    getLegacySkeletonName,
    getSkeletonModuleName,
    resolveSkeleton,
    skeletonCountFor,
    skeletonSlotsForLayout,
} from './skeleton-resolution.ts';

test('falls back to the registry skeleton when an uninitialized tab has no resolved module', () => {
    assert.deepEqual(
        resolveSkeleton({
            name: undefined,
            layout: 'w-full',
            useNewSkeletons: true,
            hasRenderItem: true,
            skeletonMap: { person_friends: 'bx_persons' },
        }),
        { kind: 'legacy', key: 'feed', fallbackKey: 'feed' }
    );
});

test('falls back to the registry skeleton when renderItem is omitted (endpoint unit not yet loaded)', () => {
    assert.deepEqual(
        resolveSkeleton({
            name: 'bx_persons',
            layout: 'w-full sm:w-1/2',
            useNewSkeletons: true,
            hasRenderItem: false,
            skeletonMap: {},
        }),
        { kind: 'legacy', key: 'bx_persons', fallbackKey: 'default' }
    );
});

test('uses the unit skeleton when new_skeletons, renderItem, and module are all present', () => {
    assert.deepEqual(
        resolveSkeleton({
            name: ['system', 'person_friends'],
            layout: 'w-full @list-sm/list:w-1/2',
            useNewSkeletons: true,
            hasRenderItem: true,
            skeletonMap: { person_friends: 'bx_persons' },
        }),
        { kind: 'unit', module: 'bx_persons' }
    );
});

test('uses default card fallback for grid layouts and feed fallback for single-column layouts', () => {
    assert.deepEqual(
        resolveSkeleton({
            name: undefined,
            layout: 'w-full @list-sm/list:w-1/2',
            useNewSkeletons: true,
            hasRenderItem: false,
        }),
        { kind: 'legacy', key: 'default', fallbackKey: 'default' }
    );
    assert.deepEqual(
        resolveSkeleton({
            name: '',
            layout: 'w-full',
            useNewSkeletons: false,
            hasRenderItem: true,
        }),
        { kind: 'legacy', key: 'feed', fallbackKey: 'feed' }
    );
});

test('resolves array and mapped skeleton names cleanly', () => {
    assert.equal(getSkeletonModuleName(['bx_timeline', 'feed'], {}), 'feed');
    assert.equal(getSkeletonModuleName(['system', 'friends'], { friends: 'bx_persons' }), 'bx_persons');
    assert.equal(getSkeletonModuleName(['bx_posts', undefined], {}), 'bx_posts');
    assert.equal(getSkeletonModuleName(undefined, {}), '');

    assert.equal(getLegacySkeletonName(['bx_timeline', 'feed']), 'feed');
    assert.equal(getLegacySkeletonName(['system', 'person_friends']), 'system_person_friends');
    assert.equal(getLegacySkeletonName(undefined), '');
});

test('computes skeleton counts and grid slots', () => {
    assert.equal(skeletonCountFor(1, true), 5);
    assert.equal(skeletonCountFor(1, false), 2);
    assert.equal(skeletonCountFor(0, true), 0);
    assert.equal(skeletonSlotsForLayout('w-full'), 1);
    assert.equal(skeletonSlotsForLayout('w-full @list-sm/list:w-1/2'), 5);
});
