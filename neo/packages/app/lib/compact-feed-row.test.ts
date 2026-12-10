import test from 'node:test';
import assert from 'node:assert/strict';
import {
    compactFeedRowSurfaceClass,
    extractCompactFeedPreview,
    filterCompactFeedActionItems,
} from './compact-feed-row.ts';

test('compactFeedRowSurfaceClass stitches first, middle, last, and single rows into one card', () => {
    const first = compactFeedRowSurfaceClass({ listIndex: 0, listCount: 3 });
    assert.ok(first.includes('rounded-t-card'));
    assert.ok(!first.includes('rounded-b-card'));
    assert.ok(first.includes('border-b'));

    const middle = compactFeedRowSurfaceClass({ listIndex: 1, listCount: 3 });
    assert.ok(!middle.includes('rounded-t-card'));
    assert.ok(!middle.includes('rounded-b-card'));
    assert.ok(middle.includes('border-b'));

    const last = compactFeedRowSurfaceClass({ listIndex: 2, listCount: 3 });
    assert.ok(!last.includes('rounded-t-card'));
    assert.ok(last.includes('rounded-b-card'));
    assert.ok(!last.includes('border-b'));

    const single = compactFeedRowSurfaceClass({ listIndex: 0, listCount: 1 });
    assert.ok(single.includes('rounded-t-card'));
    assert.ok(single.includes('rounded-b-card'));
    assert.ok(!single.includes('border-b'));
});

test('extractCompactFeedPreview promotes untitled text to primary line and keeps 1-line excerpt for titled posts', () => {
    const untitled = extractCompactFeedPreview({
        content: { title: '', text: '<p>Test post &amp; more</p>' },
    });
    assert.equal(untitled.hasTitle, false);
    assert.equal(untitled.primaryText, 'Test post & more');
    assert.equal(untitled.excerpt, '');
    assert.equal(untitled.thumb, null);

    const titled = extractCompactFeedPreview({
        mainImage: { src: 'https://cdn.example/display.jpg', src_orig: 'https://cdn.example/orig.jpg' },
        content: {
            title: 'Design review night',
            text: '<p>Bring one screen you are unsure about.</p>',
        },
    });
    assert.equal(titled.hasTitle, true);
    assert.equal(titled.primaryText, 'Design review night');
    assert.equal(titled.excerpt, 'Bring one screen you are unsure about.');
    assert.deepEqual(titled.thumb, { src: 'https://cdn.example/display.jpg' });
});

test('extractCompactFeedPreview falls back to video poster when no transcoded image exists', () => {
    const videoOnly = extractCompactFeedPreview({
        content: {
            title: 'Demo clip',
            videos_attach: [{ src_poster: 'https://cdn.example/poster.jpg' }],
        },
    });
    assert.deepEqual(videoOnly.thumb, { src: 'https://cdn.example/poster.jpg' });
});

test('filterCompactFeedActionItems drops share and repost while keeping reactions and comments', () => {
    const items = [
        { name: 'item-reaction', title: 'Like' },
        { name: 'item-comment', title: 'Comment' },
        { name: 'item-share', title: 'Share' },
        { name: 'item-repost', title: 'Repost' },
    ];
    assert.deepEqual(
        filterCompactFeedActionItems(items).map((item) => item.name),
        ['item-reaction', 'item-comment']
    );
});
