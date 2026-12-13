import { test } from 'node:test';
import assert from 'node:assert/strict';
import { callMessageDuration, emptyCallState, formatCallDuration, nextCallState, parseCallParticipant, type CallState } from './call-state.ts';

const active = (lot: number, parts = 2): CallState => ({
    active: { lot, url: 'wss://x', token: 't', parts, audioOnly: false },
    incoming: null,
});

test('a call started in a chat rings, with who started it', () => {
    const { state } = nextCallState(emptyCallState, { convo: '7', call: 'start', user_id: '3' });
    assert.deepEqual(state.incoming, { lot: 7, from: 3 });
});

test('no ringing while in a call', () => {
    const before = active(5);
    assert.equal(nextCallState(before, { convo: 7, call: 'start', user_id: 3 }).state, before);
});

test('ringing stops when the call ends or is taken on another device', () => {
    const ringing: CallState = { active: null, incoming: { lot: 7, from: 3 } };
    assert.equal(nextCallState(ringing, { convo: 7, call: 'stop' }).state.incoming, null);
    assert.equal(nextCallState(ringing, { convo: 7, call: 'joined' }).state.incoming, null);
    assert.equal(nextCallState(ringing, { convo: 8, call: 'stop' }).state, ringing, 'Another chat changes nothing.');
});

test('a declined one-to-one call ends; a group call goes on', () => {
    const one = nextCallState(active(7, 2), { convo: 7, call: 'declined' });
    assert.equal(one.state.active, null);
    assert.equal(one.leave, 7);

    const group = nextCallState(active(7, 4), { convo: 7, call: 'declined' });
    assert.notEqual(group.state.active, null);
    assert.equal(group.leave, undefined);
});

test('events without a chat or of an unknown kind change nothing', () => {
    assert.equal(nextCallState(emptyCallState, { call: 'start' }).state, emptyCallState);
    assert.equal(nextCallState(emptyCallState, { convo: 7, call: 'ring' }).state, emptyCallState);
    assert.equal(nextCallState(emptyCallState, null).state, emptyCallState);
});

test('call length', () => {
    assert.equal(formatCallDuration(100, 100), '0:00');
    assert.equal(formatCallDuration(0, 754), '12:34');
    assert.equal(formatCallDuration(0, 3725), '1:02:05');
    assert.equal(formatCallDuration(10, 5), '0:00');
});

test('who a participant is, from the metadata UNA signs', () => {
    assert.deepEqual(parseCallParticipant('{"profile":42,"avatar":"https://example.com/a.jpg","color":"#aabbcc"}'), { id: 42, avatar: 'https://example.com/a.jpg', color: '#aabbcc' });
    assert.deepEqual(parseCallParticipant('{"profile":42,"avatar":""}'), { id: 42, avatar: '', color: '' }, 'No picture: the initial shows.');
    assert.deepEqual(parseCallParticipant(''), { id: 0, avatar: '', color: '' });
    assert.deepEqual(parseCallParticipant('not json'), { id: 0, avatar: '', color: '' });
    assert.deepEqual(parseCallParticipant('[1]'), { id: 0, avatar: '', color: '' });
});

test('a call left open shows no length, not the time since it started', () => {
    assert.equal(callMessageDuration(100, 100), '', 'Closed when the chat\'s next call started: its end is not known.');
    assert.equal(callMessageDuration(100, 0), '', 'Still open, though not the chat\'s call any more.');
    assert.equal(callMessageDuration(0, 754), '12:34');
});
