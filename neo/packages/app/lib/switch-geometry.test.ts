import test from 'node:test';
import assert from 'node:assert/strict';
import { switchGeometry, switchGlass } from './switch-geometry.ts';

test('switch tracks keep the same inset in both states and densities', () => {
    for (const [size, compact, width, height] of [
        ['regular', false, 64, 28], ['regular', true, 55, 24],
        ['small', false, 46, 20], ['small', true, 37, 16],
        ['large', false, 64, 32], ['large', true, 64, 28],
    ] as const) {
        const track = switchGeometry(size, compact);
        assert.equal(track.width, width);
        assert.equal(track.height, height);
        assert.equal(track.travel + track.thumb + 2 * track.inset, width);
        assert.equal(track.thumbHeight + 2 * track.inset, height);
    }
});

test('explicit styling wins over the Designer default', () => {
    assert.equal(switchGlass('', 'liquid'), true);
    assert.equal(switchGlass(undefined, 'standard'), false);
    assert.equal(switchGlass('glass', 'standard'), true);
    assert.equal(switchGlass('regular', 'liquid'), false);
    assert.equal(switchGlass('plain', 'liquid'), false);
});
