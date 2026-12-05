import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { buildCollectFetchOptions, COLLECT_URL, REQUEST_TIMEOUT_MS } from './collect-options.ts';

test('buildCollectFetchOptions enables keepalive by default', () => {
    assert.equal(COLLECT_URL, '/api.php?r=bx_analytics/collect');
    assert.deepEqual(buildCollectFetchOptions(), {
        silent: true,
        maxAttempts: 1,
        timeoutMs: REQUEST_TIMEOUT_MS,
        keepalive: true,
    });
});

test('buildCollectFetchOptions honors explicit keepalive flag', () => {
    assert.equal(buildCollectFetchOptions(false).keepalive, false);
    assert.equal(buildCollectFetchOptions(true).keepalive, true);
});

test('tracker.ts defaults collect submissions to keepalive: true', () => {
    const source = readFileSync(new URL('./tracker.ts', import.meta.url), 'utf8');
    assert.match(source, /function submit\(hits: AnalyticsHit\[\], keepalive = true\)/);
    assert.match(source, /async function post\(hits: AnalyticsHit\[\], keepalive = true\)/);
    assert.match(source, /await post\(batch, true\)/);
    assert.match(source, /buildCollectFetchOptions\(keepalive\)/);
});
