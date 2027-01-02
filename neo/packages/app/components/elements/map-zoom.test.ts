import assert from 'node:assert/strict';
import { test } from 'node:test';
import { mapZoom } from './map-zoom.ts';

test('the map camera uses the supplied integer zoom', () => {
    for (const zoom of [1, 5, 7, 11, 13, 16, 22]) {
        assert.equal(mapZoom(zoom), zoom);
    }
});

test('absent and malformed zoom leave the original camera setting intact', () => {
    for (const zoom of [undefined, null, 0, -1, 23, Infinity, NaN, 1.5, '7', {}]) {
        assert.equal(mapZoom(zoom), 14);
    }
});
