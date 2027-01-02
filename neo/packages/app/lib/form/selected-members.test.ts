/// <reference types="node" />
import assert from 'node:assert/strict';
import test from 'node:test';
import { selectedMembers } from './selected-members.ts';

test('a form reset replaces the preview, including a switch back to an empty manual selection', () => {
    const first = { id: 9, display_name: 'First' };
    const second = { id: 10, display_name: 'Second' };
    const additions = [first];
    assert.deepEqual(selectedMembers({ value: [], profiles: [], additions }), []);
    assert.deepEqual(selectedMembers({ value: ['10'], profiles: [second], additions }), [second]);
    assert.deepEqual(selectedMembers({ value: '10,9', profiles: [second], additions }), [second, first]);
    assert.deepEqual(selectedMembers({ value: [], profiles: [second], additions }), []);
});

test('remove and re-add keep ID order and prefer the latest profile returned by UNA', () => {
    const additions = [{ id: '1', display_name: 'Old name' }, { id: '2', display_name: 'Local' }];
    const profiles = [{ id: '1', display_name: 'New name' }];
    assert.deepEqual(selectedMembers({ value: [2], profiles, additions }), [additions[1]]);
    assert.deepEqual(selectedMembers({ value: [2, 1, '1'], profiles, additions }), [additions[1], profiles[0]]);
    assert.deepEqual(selectedMembers({ value: 1, profiles, additions }), profiles);
});
