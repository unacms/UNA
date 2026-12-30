import { test } from 'node:test';
import assert from 'node:assert/strict';
import { infoTimeFormat, infoTimeZone } from './entity-info-time.ts';

const start = { name: 'date_start', type: 'datetime', value: '2026-12-14 18:00:00Z' };
const end = { name: 'date_end', type: 'datetime', value: '2026-12-14 21:00:00Z' };
const zone = { name: 'timezone', type: 'select', value: 'Europe/Bucharest' };

test('an event start and end are read in the event zone the form shows beside them', () => {
    assert.equal(infoTimeZone(start, [start, end, zone]), 'UTC');
    assert.equal(infoTimeZone(end, [start, end, zone]), 'UTC');
});

test('without a time zone field a start keeps the viewer zone', () => {
    assert.equal(infoTimeZone(start, [start, end]), undefined);
    assert.equal(infoTimeZone(start, [start, { ...zone, value: '' }]), undefined);
});

test('activity timestamps keep the viewer zone and elapsed time', () => {
    const added = { name: 'added', type: 'datetime', value: 1797264000 };
    assert.equal(infoTimeFormat(added), undefined);
    assert.equal(infoTimeZone(added, [added, zone]), undefined);
    assert.equal(infoTimeFormat(start), 'datetime');
});

test('the end of a task claim is a set time in the viewer zone', () => {
    const until = { name: 'lease_until', type: 'datetime', value: 1798470886 };
    assert.equal(infoTimeFormat(until), 'datetime');
    assert.equal(infoTimeZone(until, [until]), undefined);
});
