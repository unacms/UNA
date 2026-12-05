import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    buildDiscussionMoreItems,
    discussionRowSurfaceClass,
    resolveDiscussionActivity,
    resolveDiscussionRowMetrics,
    sumReactionCounterItems,
} from './bx-forum-helpers.ts';

test('resolveDiscussionActivity prefers last_reply when present and falls back to author post', () => {
    const replied = resolveDiscussionActivity({
        added: 1700000000,
        author_data: { display_name: 'Krista' },
        last_reply: {
            author_data: { display_name: 'Camille' },
            ts: 1700086400,
        },
    });
    assert.deepEqual(replied, {
        kind: 'reply',
        actorName: 'Camille',
        ts: 1700086400,
    });

    const posted = resolveDiscussionActivity({
        added: '1700000000',
        author_data: { display_name: 'Krista' },
        last_reply: null,
    });
    assert.deepEqual(posted, {
        kind: 'post',
        actorName: 'Krista',
        ts: '1700000000',
    });

    const fallbackDate = resolveDiscussionActivity({
        date: 1700001234,
        author_data: { name: 'Alex' },
    });
    assert.deepEqual(fallbackDate, {
        kind: 'post',
        actorName: 'Alex',
        ts: 1700001234,
    });
});

test('sumReactionCounterItems totals non-default counts from initial and live counters', () => {
    assert.equal(
        sumReactionCounterItems([
            { name: 'default', count: 99 },
            { name: 'like', count: 3 },
            { name: 'love', count: 2 },
        ]),
        5
    );

    assert.equal(
        sumReactionCounterItems(
            [{ name: 'like', count: 3 }],
            { count_default: 99, count_like: 4, count_haha: 1 }
        ),
        5
    );

    assert.equal(sumReactionCounterItems([]), 0);
});

test('resolveDiscussionRowMetrics extracts reactions, comments, status flags, and category', () => {
    const metrics = resolveDiscussionRowMetrics({
        id: 42,
        url: '/view-discussion?id=42',
        comments_count: 2,
        stick: 1,
        lock: 0,
        resolvable: 1,
        resolved: 1,
        category: { name: 'General' },
        meta: {
            items: [
                {
                    name: 'reactions',
                    display_type: 'element',
                    data: {
                        type: 'reactions',
                        system: 'bx_forum_reactions',
                        object_id: 42,
                        counter: { items: [{ name: 'like', count: 3 }] },
                    },
                },
                {
                    name: 'comments',
                    display_type: 'element',
                    data: {
                        action: { link: '/view-discussion?id=42#comments' },
                        counter: { count: 2 },
                    },
                },
            ],
        },
    });

    assert.equal(metrics.likesCount, 3);
    assert.equal(metrics.commentsCount, 2);
    assert.equal(metrics.commentsUrl, '/view-discussion?id=42#comments');
    assert.equal(metrics.categoryName, 'General');
    assert.equal(metrics.isPinned, true);
    assert.equal(metrics.isLocked, false);
    assert.equal(metrics.isResolved, true);
    assert.equal(metrics.reactions?.object_id, 42);
});

test('resolveDiscussionRowMetrics falls back cleanly when meta is absent', () => {
    const metrics = resolveDiscussionRowMetrics({
        id: 7,
        url: '/view-discussion?id=7',
        rvotes: 4,
        resolvable: 0,
        resolved: 1,
    });

    assert.equal(metrics.reactions, null);
    assert.equal(metrics.likesCount, 4);
    assert.equal(metrics.commentsCount, 0);
    assert.equal(metrics.commentsUrl, '/view-discussion?id=7');
    assert.equal(metrics.isResolved, false);
});

test('buildDiscussionMoreItems always includes Copy link when url exists plus viewer actions', () => {
    const guestItems = buildDiscussionMoreItems({ url: '/view-discussion?id=1' }, 'Copy link');
    assert.deepEqual(guestItems, [
        { id: 'copy-link', name: 'copy-link', title: 'Copy link', icon: 'Link' },
    ]);

    const ownerItems = buildDiscussionMoreItems(
        {
            url: '/view-discussion?id=1',
            actions: [
                { name: 'edit-discussion', title: 'Edit', link: '/edit-discussion?id=1' },
                { name: 'delete-discussion', title: 'Delete', link: '/delete-discussion?id=1' },
            ],
        },
        'Copy link'
    );
    assert.equal(ownerItems.length, 3);
    assert.equal(ownerItems[1]?.icon, 'PencilLine');
    assert.equal(ownerItems[2]?.icon, 'Trash2');
});

test('discussionRowSurfaceClass handles compact list wrapper vs stacked virtualized rows', () => {
    assert.equal(discussionRowSurfaceClass({ inCompactList: true, listIndex: 0, listCount: 3 }), '');

    const first = discussionRowSurfaceClass({ inCompactList: false, listIndex: 0, listCount: 3 });
    assert.match(first, /border-t/);
    assert.match(first, /rounded-t-xl/);
    assert.doesNotMatch(first, /rounded-b-xl/);

    const middle = discussionRowSurfaceClass({ inCompactList: false, listIndex: 1, listCount: 3 });
    assert.doesNotMatch(middle, /rounded-t-xl/);
    assert.doesNotMatch(middle, /rounded-b-xl/);

    const last = discussionRowSurfaceClass({ inCompactList: false, listIndex: 2, listCount: 3 });
    assert.match(last, /rounded-b-xl/);

    const single = discussionRowSurfaceClass({ inCompactList: false, listIndex: 0, listCount: 1 });
    assert.match(single, /rounded-t-xl/);
    assert.match(single, /rounded-b-xl/);
});
