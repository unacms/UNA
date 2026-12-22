import assert from 'node:assert/strict';
import test from 'node:test';
import { createNativePressGate } from './native-button-press.ts';

test('Compose takes over a regular tap but iOS cancellation blocks the native click', () => {
    for (const android of [true, false]) {
        const gate = createNativePressGate(android);
        gate.start(1000);
        gate.cancel(1010);
        assert.equal(gate.claim('host', 1100), android);
        assert.equal(gate.claim('host', 1150), false);
    }
});

test('a long Android hold fires on press-in only, in either responder order', () => {
    for (const responderFirst of [true, false]) {
        const gate = createNativePressGate(true);
        if (!responderFirst) gate.start(1000);
        assert.equal(gate.claim('pressIn', 1010), true);
        if (responderFirst) gate.start(1020);
        gate.cancel(1030);
        assert.equal(gate.claim('host', 2400), false);
        assert.equal(gate.claim('host', 3000), true);
    }
});

test('a completed wrapper tap owns the release and a later keyboard press works', () => {
    const gate = createNativePressGate(false);
    gate.start(1000);
    assert.equal(gate.claim('host', 1040), false);
    gate.end(1100);
    assert.equal(gate.claim('wrapper', 1110), true);
    assert.equal(gate.claim('host', 1200), false);
    assert.equal(gate.claim('host', 2000), true);
});

test('a new touch or a stale touch cannot trap accessibility activation', () => {
    const gate = createNativePressGate(true);
    assert.equal(gate.claim('host', 0), true);
    gate.start(1000);
    assert.equal(gate.claim('pressIn', 1010), true);
    gate.cancel(1020);
    gate.start(2000);
    gate.cancel(2010);
    assert.equal(gate.claim('host', 2110), true);
    gate.start(3000);
    assert.equal(gate.claim('host', 14000), true);
});

test('a previous tap cannot swallow a second Compose release or accessibility action', () => {
    for (const source of ['host', 'wrapper'] as const) {
        for (const release of [1500, 2200]) {
            const gate = createNativePressGate(true);
            gate.start(1000);
            if (source === 'host') gate.cancel(1010);
            else gate.end(1010);
            assert.equal(gate.claim(source, 1050), true);
            gate.start(1250);
            gate.cancel(1260);
            assert.equal(gate.claim('host', release), true);
        }
    }
});
