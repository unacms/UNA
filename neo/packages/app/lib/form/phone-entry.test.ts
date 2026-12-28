import assert from 'node:assert/strict';
import { test } from 'node:test';
import { phoneEntry } from './phone-entry.ts';

test('unprefixed digits require an explicit country and preserve an empty value', () => {
    assert.equal(phoneEntry('0412 345 678').value, '0412 345 678');
    assert.equal(phoneEntry('0412 345 678', 'AU').value, '+61 412 345 678');
    assert.equal(phoneEntry('', 'AU').value, '');
    assert.equal(phoneEntry('020 7946 0123', 'GB').value, '+44 20 7946 0123');
});

test('international paste can replace a selection and preserve long numbers', () => {
    const result = phoneEntry('+49 30 1234567891', 'US');
    assert.equal(result.value, '+49 30 1234567891');
    assert.equal(result.country, 'DE');
    assert.equal(phoneEntry('+1 (415) 555-0123').value, '+1 415 555 0123');
    assert.equal(phoneEntry('+1 415 555 0123', 'GB', true).value.replaceAll(' ', ''), '+444155550123');
});

test('do not silently truncate or reinterpret invalid input', () => {
    for (const value of ['+1 212 555 0123 ext 4', '12+34', '++', '+1 234567890123456789'])
        assert.equal(phoneEntry(value).value, value);
});

test('switching to a longer numbering plan keeps the digits and replaces the old prefix', () => {
    assert.deepEqual(phoneEntry('+354 555 1234', 'US', true), { value: '+1 5551234', country: 'US' });
    assert.equal(phoneEntry('+44 20', 'US').country, '');
});
