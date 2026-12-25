import assert from 'node:assert/strict';
import { test } from 'node:test';
import { timeParts, withTimePart } from './time-value.ts';

test('reads what the site and the database send', () => {
    assert.deepEqual(timeParts('09:30'), ['09', '30']);
    assert.deepEqual(timeParts('9:30'), ['09', '30']);
    assert.deepEqual(timeParts('23:59:00'), ['23', '59']);
    assert.deepEqual(timeParts('00:00'), ['00', '00']);
});

test('no time, or not a time, is empty', () => {
    for (const value of ['', null, undefined, '24:00', '12:60', 'noon'])
        assert.deepEqual(timeParts(value), ['', '']);
});

test('a time always has both parts, or none', () => {
    assert.equal(withTimePart('', 'h', '08'), '08:00');
    assert.equal(withTimePart('', 'm', '15'), '00:15');
    assert.equal(withTimePart('08:15:00', 'h', '10'), '10:15');
    assert.equal(withTimePart('08:15', 'm', '45'), '08:45');
    assert.equal(withTimePart('08:15', 'h', ''), '');
});
