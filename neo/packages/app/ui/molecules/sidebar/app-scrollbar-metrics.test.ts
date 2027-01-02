import { test } from 'node:test';
import assert from 'node:assert/strict';
import { scrollForThumbMove, thumbMetrics } from './app-scrollbar-metrics.ts';

const page = { scrollTop: 0, scrollHeight: 4000, viewport: 1000, track: 800 };

test('the thumb is the part of the page in view, from the top of the track to its end', () => {
    assert.deepEqual(thumbMetrics(page), { height: 200, top: 0 });
    assert.deepEqual(thumbMetrics({ ...page, scrollTop: 1500 }), { height: 200, top: 300 });
    assert.deepEqual(thumbMetrics({ ...page, scrollTop: 3000 }), { height: 200, top: 600 });
});

test('a page that fits has no thumb', () => {
    assert.equal(thumbMetrics({ ...page, scrollHeight: 1000 }), null);
    assert.equal(scrollForThumbMove(10, { ...page, scrollHeight: 1000 }), 0);
});

test('on a long page the thumb stays large enough to grab and still reaches the end', () => {
    const long = { ...page, scrollHeight: 400000, scrollTop: 399000 };
    assert.deepEqual(thumbMetrics(long), { height: 32, top: 768 });
});

test('overscroll keeps the thumb on the track', () => {
    assert.equal(thumbMetrics({ ...page, scrollTop: -80 })?.top, 0);
    assert.equal(thumbMetrics({ ...page, scrollTop: 3080 })?.top, 600);
});

test('dragging the thumb over its whole way scrolls the whole page', () => {
    assert.equal(scrollForThumbMove(600, page), 3000);
});
