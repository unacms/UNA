import { test } from 'node:test';
import assert from 'node:assert/strict';
import { appendDictated, startDictation } from './dictation.ts';

/** Stands in for the browser's SpeechRecognition; `available` only where a test sets it. */
function fakeRecognition(available?: () => Promise<string>) {
    const made: any[] = [];
    class Fake {
        calls: string[] = [];
        constructor() { made.push(this); }
        start() { this.calls.push('start'); }
        stop() { this.calls.push('stop'); }
        abort() { this.calls.push('abort'); }
    }
    return { Class: Object.assign(Fake, available ? { available } : null) as any, made };
}

function begin(available?: () => Promise<string>) {
    const { Class, made } = fakeRecognition(available);
    const log: string[] = [];
    const session = startDictation(Class, {
        onText: (text) => log.push(`text:${text}`),
        onError: (error) => log.push(`error:${error}`),
        onEnd: () => log.push('end'),
    });
    return { session, recognition: made[0], log };
}

const tick = () => new Promise((resolve) => setTimeout(resolve, 0));
const results = (...texts: string[]) => ({ results: texts.map((transcript) => [{ transcript }]) });

test('dictated text goes after the draft with one space', () => {
    assert.equal(appendDictated('', ' hello'), 'hello');
    assert.equal(appendDictated('Hi', 'there'), 'Hi there');
    assert.equal(appendDictated('Hi ', ' there'), 'Hi there');
    assert.equal(appendDictated('Hi', ''), 'Hi');
    assert.equal(appendDictated('\u4f60\u597d', '\u4e16\u754c'), '\u4f60\u597d\u4e16\u754c');
});

test('all phrases since the start arrive as one text', async () => {
    const { recognition, log } = begin();
    await tick();
    assert.deepEqual(recognition.calls, ['start']);
    recognition.onresult(results('one', ' two'));
    recognition.onend();
    assert.deepEqual(log, ['text:one two', 'end']);
});

test('phrases without spaces of their own are not glued together', async () => {
    const { recognition, log } = begin();
    await tick();
    recognition.onresult(results('one', 'two', ' three'));
    assert.deepEqual(log, ['text:one two three']);
});

test('cancel drops late words and ends once', async () => {
    const { session, recognition, log } = begin();
    await tick();
    session.cancel();
    recognition.onresult(results('late'));
    recognition.onend();
    assert.deepEqual(recognition.calls, ['start', 'abort']);
    assert.deepEqual(log, ['end']);
});

test('cancel before the start never opens the microphone', async () => {
    const { session, recognition } = begin(() => Promise.resolve('available'));
    session.cancel();
    await tick();
    assert.deepEqual(recognition.calls, []);
});

test('recognition is on the device only when the language is installed', async () => {
    const installed = begin(() => Promise.resolve('available'));
    const missing = begin(() => Promise.resolve('downloadable'));
    const broken = begin(() => Promise.reject(new Error('unsupported')));
    await tick();
    assert.equal(installed.recognition.processLocally, true);
    assert.equal(missing.recognition.processLocally, false);
    assert.deepEqual(broken.recognition.calls, ['start']);
});

test('silence is not an error, a refused microphone is', async () => {
    const { recognition, log } = begin();
    await tick();
    recognition.onerror({ error: 'no-speech' });
    recognition.onerror({ error: 'not-allowed' });
    recognition.onerror({ error: 'network' });
    assert.deepEqual(log, ['error:denied', 'error:failed']);
});
