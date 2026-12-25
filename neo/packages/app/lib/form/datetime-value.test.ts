import { test } from 'node:test';
import assert from 'node:assert/strict';
import { datetimeFieldValue } from './datetime-value.ts';

const date = new Date(2026, 2, 5, 14, 7);

test('a date-only field sends the date alone, whatever its db.pass', () => {
    for (const type of ['datepicker', 'dateselect']) {
        for (const pass of ['Date', 'DateTs', 'DateUtc', 'DateTimeUtc', undefined]) {
            assert.equal(datetimeFieldValue(date, { type, pass }), '2026-03-05');
        }
    }
});

test('a datetime field sends the time, unless it is saved as a date', () => {
    assert.equal(datetimeFieldValue(date, { type: 'datetime', pass: 'DateTimeTs' }), '2026-03-05 14:07:00Z');
    assert.equal(datetimeFieldValue(date, { type: 'datetime' }), '2026-03-05 14:07:00Z');
    assert.equal(datetimeFieldValue(date, { type: 'datetime', pass: 'Date' }), '2026-03-05');
});
