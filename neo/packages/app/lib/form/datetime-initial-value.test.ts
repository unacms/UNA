import { test } from 'node:test';
import assert from 'node:assert/strict';
import { datetimeInitialValue } from './datetime-initial-value.ts';

test('empty required datepicker (e.g. Birthday) stays empty instead of pre-filling today', () => {
    assert.equal(datetimeInitialValue({ type: 'datepicker', value: '', required: true }), '');
    assert.equal(datetimeInitialValue({ type: 'datepicker', value: undefined, required: true }), '');
    assert.equal(datetimeInitialValue({ type: 'datepicker', value: null, required: true }), '');
    assert.equal(datetimeInitialValue({ type: 'datepicker', value: 0, required: true }), '');
    assert.equal(datetimeInitialValue({ type: 'datepicker', value: '0', required: true }), '');
    assert.equal(datetimeInitialValue({ type: 'datepicker', value: '0000-00-00', required: true }), '');
    assert.equal(datetimeInitialValue({ type: 'datepicker', value: '0000-00-00 00:00:00Z', required: true }), '');
});

test('optional datepicker normalizes MySQL zero dates to empty string', () => {
    assert.equal(datetimeInitialValue({ type: 'datepicker', value: '0000-00-00', required: false }), '');
    assert.equal(datetimeInitialValue({ type: 'datepicker', value: '0000-00-00 00:00:00', required: false }), '');
    assert.equal(datetimeInitialValue({ type: 'datepicker', value: '0000-00-00 00:00:00Z', required: false }), '');
});

test('datepicker preserves valid explicit date strings and unix timestamps', () => {
    assert.equal(datetimeInitialValue({ type: 'datepicker', value: '1992-07-15', required: true }), '1992-07-15');
    assert.equal(datetimeInitialValue({ type: 'datepicker', value: '1992-07-15 12:30:00Z', required: true }), '1992-07-15');
    const tsValue = datetimeInitialValue({ type: 'datepicker', value: 1700000000, required: false });
    assert.match(tsValue, /^\d{4}-\d{2}-\d{2}$/);
});

test('required datetime still defaults to today at midnight while optional datetime stays empty', () => {
    const reqVal = datetimeInitialValue({ type: 'datetime', value: '', required: true });
    assert.match(reqVal, /^\d{4}-\d{2}-\d{2} 00:00:00Z$/);

    const reqZeroVal = datetimeInitialValue({ type: 'datetime', value: '0000-00-00 00:00:00Z', required: true });
    assert.match(reqZeroVal, /^\d{4}-\d{2}-\d{2} 00:00:00Z$/);

    assert.equal(datetimeInitialValue({ type: 'datetime', value: '', required: false }), '');
    assert.equal(datetimeInitialValue({ type: 'datetime', value: '0000-00-00 00:00:00Z', required: false }), '');
    assert.equal(
        datetimeInitialValue({ type: 'datetime', value: '2026-12-05 14:30:00Z', required: true }),
        '2026-12-05 14:30:00Z'
    );
});
