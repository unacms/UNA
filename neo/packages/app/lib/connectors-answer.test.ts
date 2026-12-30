import { test } from 'node:test';
import assert from 'node:assert/strict';
import { answerItem, answerMessage } from './connectors-answer.ts';

test('answerItem finds a block by its type and survives any other answer', () => {
    const created = { type: 'api_token_created', data: { token: 't' } };
    assert.equal(answerItem({ data: [{ type: 'form' }, created] }, 'api_token_created'), created);
    for (const response of [undefined, null, {}, { data: '' }, { data: { msg: 'x' } }, { data: [null] }])
        assert.equal(answerItem(response, 'form'), undefined);
});

test('answerMessage reads a refusal in each form UNA sends it', () => {
    assert.equal(answerMessage({ data: { msg: 'Failed' } }), 'Failed');
    assert.equal(answerMessage({ data: [{ type: 'msg', data: 'Too many' }] }), 'Too many');
    assert.equal(answerMessage({ status: 403, error: 'Access denied' }), 'Access denied');
});

test('answerMessage is empty for an action that went through', () => {
    for (const response of [undefined, {}, { data: [] }, { data: [3] }, { data: { disconnected: true } }, { data: [{ type: 'form', data: {} }] }])
        assert.equal(answerMessage(response), '');
});
