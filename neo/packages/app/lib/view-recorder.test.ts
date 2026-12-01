import { test } from 'node:test';
import assert from 'node:assert/strict';
import { BATCH_MAX, DWELL_MS, FLUSH_MS, SENT_TTL_MS, createDwell, createViewRecorder, isSeen, isViewRecord, type ViewRecordItem } from './view-recorder.ts';

function fakeTimers() {
    let now = 0;
    let id = 0;
    const timers = new Map<number, { at: number; fn: () => void }>();
    return {
        setTimer: (fn: () => void, ms: number) => {
            id++;
            timers.set(id, { at: now + ms, fn });
            return id as unknown as ReturnType<typeof setTimeout>;
        },
        clearTimer: (timer: ReturnType<typeof setTimeout>) => {
            timers.delete(timer as unknown as number);
        },
        advance(ms: number) {
            now += ms;
            for (const [key, timer] of [...timers]) {
                if (timer.at <= now) {
                    timers.delete(key);
                    timer.fn();
                }
            }
        },
    };
}

const record = (id: number) => ({ system: 'bx_posts', object_id: id, key: 'k' + id });

test('a record needs a system, an id and a key', () => {
    assert.equal(isViewRecord(record(1)), true);
    assert.equal(isViewRecord({ system: 'bx_posts', object_id: 0, key: 'k' }), false);
    assert.equal(isViewRecord({ system: 'bx_posts', object_id: 1 }), false);
    assert.equal(isViewRecord(null), false);
});

test('half a card on screen is seen, a tall card needs half the screen', () => {
    assert.equal(isSeen(0, 200, 800), true);
    assert.equal(isSeen(700, 200, 800), true); // 100 of 200 visible
    assert.equal(isSeen(750, 200, 800), false);
    assert.equal(isSeen(-150, 200, 800), false);
    assert.equal(isSeen(100, 3000, 800), true); // 700 visible: more than half the screen
    assert.equal(isSeen(500, 3000, 800), false); // 300 visible
    assert.equal(isSeen(900, 200, 800), false);
});

test('views wait for others and go in one request', () => {
    const timers = fakeTimers();
    const batches: ViewRecordItem[][] = [];
    const recorder = createViewRecorder({ ...timers, transport: (items) => { batches.push(items); } });

    assert.equal(recorder.record(record(1)), true);
    assert.equal(recorder.record(record(2)), true);
    assert.equal(batches.length, 0);

    timers.advance(FLUSH_MS);
    assert.deepEqual(batches, [[{ s: 'bx_posts', o: 1, k: 'k1' }, { s: 'bx_posts', o: 2, k: 'k2' }]]);
});

test('an object goes once', () => {
    const timers = fakeTimers();
    const batches: ViewRecordItem[][] = [];
    const recorder = createViewRecorder({ ...timers, transport: (items) => { batches.push(items); } });

    recorder.record(record(1));
    assert.equal(recorder.record(record(1)), false);
    timers.advance(FLUSH_MS);
    assert.equal(recorder.record(record(1)), false);
    timers.advance(FLUSH_MS);
    assert.equal(batches.length, 1);
    assert.equal(batches[0]?.length, 1);
});

test('a full batch goes at once', () => {
    const timers = fakeTimers();
    const batches: ViewRecordItem[][] = [];
    const recorder = createViewRecorder({ ...timers, transport: (items) => { batches.push(items); } });

    for (let i = 1; i <= BATCH_MAX; i++) recorder.record(record(i));
    assert.equal(batches.length, 1);
    assert.equal(batches[0]?.length, BATCH_MAX);
    assert.equal(recorder.pending(), 0);
});

test('hiding the app sends what waits', () => {
    const timers = fakeTimers();
    const sent: Array<{ items: ViewRecordItem[]; unload: boolean }> = [];
    const recorder = createViewRecorder({ ...timers, transport: (items, { unload }) => { sent.push({ items, unload }); } });

    recorder.record(record(1));
    recorder.flush(true);
    assert.equal(sent.length, 1);
    assert.equal(sent[0]?.unload, true);
});

test('views wait for the transport', () => {
    const timers = fakeTimers();
    const batches: ViewRecordItem[][] = [];
    const recorder = createViewRecorder({ ...timers });

    recorder.record(record(1));
    timers.advance(FLUSH_MS);
    assert.equal(recorder.pending(), 1);

    recorder.setTransport((items) => { batches.push(items); });
    timers.advance(FLUSH_MS);
    assert.equal(batches.length, 1);
});

test('a new viewer counts the same object again', () => {
    const recorder = createViewRecorder({ ...fakeTimers() });
    recorder.record(record(1));
    recorder.reset();
    assert.equal(recorder.has(record(1)), false);
    assert.equal(recorder.record(record(1)), true);
});

test('the counted totals reach the listener', async () => {
    const timers = fakeTimers();
    const counted: unknown[] = [];
    const recorder = createViewRecorder({
        ...timers,
        transport: async (items) => items.map((item) => ({ system: item.s, object_id: item.o, count: 7 })),
        onCounted: (list) => counted.push(...list),
    });

    recorder.record(record(3));
    recorder.flush();
    await new Promise((resolve) => setImmediate(resolve));
    assert.deepEqual(counted, [{ system: 'bx_posts', object_id: 3, count: 7 }]);
});

test('a card counts after a second on screen without a break', () => {
    const timers = fakeTimers();
    let seen = 0;
    const dwell = createDwell(() => seen++, timers);

    dwell.update(true);
    timers.advance(DWELL_MS - 1);
    dwell.update(false);
    timers.advance(DWELL_MS);
    assert.equal(seen, 0);

    dwell.update(true);
    dwell.update(true);
    timers.advance(DWELL_MS);
    assert.equal(seen, 1);
    assert.equal(dwell.isDone(), true);

    dwell.update(false);
    dwell.update(true);
    timers.advance(DWELL_MS);
    assert.equal(seen, 1);
});

test('an object sent long ago goes again, and the server applies its period', () => {
    let clock = 0;
    const recorder = createViewRecorder({ ...fakeTimers(), now: () => clock });
    recorder.record(record(1));
    clock += SENT_TTL_MS - 1;
    assert.equal(recorder.has(record(1)), true);
    clock += 1;
    assert.equal(recorder.has(record(1)), false);
    assert.equal(recorder.record(record(1)), true);
});
