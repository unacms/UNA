import { test } from 'node:test';
import assert from 'node:assert/strict';
import { settingsLayout } from '../../../settings/layout.js';
import {
    buildDiscussionMoreItems,
    computeOptimisticReactionCounts,
    discussionRowSurfaceClass,
    extractResponseReactions,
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

test('resolveDiscussionRowMetrics extracts reactions, scores, comments, postedTs, authorName, status flags, and category', () => {
    const metrics = resolveDiscussionRowMetrics({
        id: 42,
        url: '/view-discussion?id=42',
        added: 1700000000,
        author_data: { display_name: 'Kenji Watanabe' },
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
                    name: 'scores',
                    display_type: 'element',
                    data: {
                        type: 'scores',
                        system: 'bx_forum',
                        object_id: 42,
                        counter: { score: 12, count_up: 14, count_down: 2 },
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
    assert.equal(metrics.postedTs, 1700000000);
    assert.equal(metrics.authorName, 'Kenji Watanabe');
    assert.equal(metrics.isPinned, true);
    assert.equal(metrics.isLocked, false);
    assert.equal(metrics.isResolved, true);
    assert.equal(metrics.reactions?.object_id, 42);
    assert.equal(metrics.scores?.counter?.score, 12);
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
    assert.equal(metrics.scores, null);
    assert.equal(metrics.likesCount, 4);
    assert.equal(metrics.commentsCount, 0);
    assert.equal(metrics.commentsUrl, '/view-discussion?id=7');
    assert.equal(metrics.postedTs, null);
    assert.equal(metrics.authorName, '');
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

test('discussionRowSurfaceClass handles compact list wrapper vs stacked rows without doubled borders', () => {
    assert.equal(discussionRowSurfaceClass({ inCompactList: true, listIndex: 0, listCount: 3 }), '');

    const first = discussionRowSurfaceClass({ inCompactList: false, listIndex: 0, listCount: 3 });
    assert.match(first, /bg-card\/60/);
    assert.match(first, /rounded-t-card/);
    assert.match(first, /border-t/);
    assert.match(first, /border-b/);
    assert.match(first, /border-x/);
    assert.doesNotMatch(first, /rounded-b-card/);
    assert.doesNotMatch(first, /shadow-card-outline/);

    const middle = discussionRowSurfaceClass({ inCompactList: false, listIndex: 1, listCount: 3 });
    assert.match(middle, /bg-card\/60/);
    assert.match(middle, /border-b/);
    assert.match(middle, /border-x/);
    assert.doesNotMatch(middle, /border-t/);
    assert.doesNotMatch(middle, /rounded-t-card/);
    assert.doesNotMatch(middle, /rounded-b-card/);
    assert.doesNotMatch(middle, /shadow-card-outline/);

    const last = discussionRowSurfaceClass({ inCompactList: false, listIndex: 2, listCount: 3 });
    assert.match(last, /rounded-b-card/);
    assert.match(last, /border-b/);
    assert.match(last, /border-x/);
    assert.doesNotMatch(last, /border-t/);
    assert.doesNotMatch(last, /shadow-card-outline/);

    const single = discussionRowSurfaceClass({ inCompactList: false, listIndex: 0, listCount: 1 });
    assert.match(single, /rounded-card/);
    assert.match(single, /shadow-card-outline/);
    assert.match(single, /dark:shadow-card-outline-deep/);
    assert.doesNotMatch(single, /border-b/);
});

test('computeOptimisticReactionCounts increments, decrements, and replaces prior reactions', () => {
    const added = computeOptimisticReactionCounts([{ name: 'like', count: 2 }], null, [], 'like', false);
    assert.deepEqual(added, { count_like: 3 });

    const undone = computeOptimisticReactionCounts([{ name: 'like', count: 2 }], null, ['like'], 'like', true);
    assert.deepEqual(undone, { count_like: 1 });

    const replaced = computeOptimisticReactionCounts(
        [{ name: 'love', count: 1 }],
        { count_love: 1, count_like: 3 },
        ['love'],
        'like',
        false
    );
    assert.deepEqual(replaced, { count_love: 0, count_like: 4 });
});

test('extractResponseReactions handles array, single reaction, and empty responses', () => {
    assert.deepEqual(extractResponseReactions({ reactions: ['like', 'love'] }), ['like', 'love']);
    assert.deepEqual(extractResponseReactions({ is_voted: true, reaction: 'like' }), ['like']);
    assert.deepEqual(extractResponseReactions({ is_voted: false, reaction: 'like' }), []);
});

test('discussions layouts sync left-column breakpoint to md and keep 2-column panel sizes balanced', () => {
    for (const uri of ['discussions', 'discussions-home', 'discussions-category'] as const) {
        const layout = settingsLayout.layouts[uri];
        assert.equal(layout.cells.left.breakpoint, 'md', `${uri} left breakpoint should be md`);
        assert.equal('right' in layout.cells, false, `${uri} should match 2-column layout without phantom right panel`);
        assert.equal(
            layout.cells.left.defaultSize + layout.cells.center.defaultSize,
            100,
            `${uri} panel sizes should sum to 100`,
        );
    }
});
