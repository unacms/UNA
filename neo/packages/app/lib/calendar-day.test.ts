import { test } from 'node:test';
import assert from 'node:assert/strict';
import { calendarDayLinks, calendarDayRequest } from './calendar-day.ts';

test('a calendar request preserves the supplied scope and advances the civil date', () => {
    for (const params of [{ type: 'event', event: '42' }, { type: 'browse' }, { type: 'context', context_id: 3 }]) {
        const endpoint = 'bx_events/calendar_data&params[]=' + JSON.stringify({ params });
        const request = calendarDayRequest(endpoint, '2026-12-31');
        assert.ok(request);
        const query = new URL(request, 'https://example.org').searchParams;
        assert.equal(query.get('r'), 'bx_events/calendar_data');
        assert.deepEqual(JSON.parse(query.get('params[]') ?? 'null'), { params: { ...params, start: '2026-12-31', end: '2027-01-01' } });
        assert.equal(calendarDayRequest(endpoint, '2026-02-29'), null);
    }
    for (const endpoint of [undefined, 'other/endpoint', 'bx_events/calendar_data&params[]={}', 'bx_events/calendar_data&params[]=invalid'])
        assert.equal(calendarDayRequest(endpoint, '2026-12-15'), null);
});

test('the calendar excludes neighbouring days, includes ongoing events and only links within this site', () => {
    const item = { title: 'Concert', url: '/view-event-profile/concert', start: '2026-12-15T13:00:00' };
    const data = [
        item, { ...item, url: '//other.org' }, { ...item, url: '/\\other.org' },
        { ...item, start: '2026-12-16T00:00:00' },
        { ...item, start: '2026-12-14T18:00:00', end: '2026-12-15T00:00:00' },
        { ...item, title: 'Show', url: '/show', start: '2026-12-14T18:00:00', end: '2026-12-15T00:01:00' },
    ];
    const links = calendarDayLinks({ status: 200, data: { data } }, '2026-12-15');
    assert.deepEqual(links, [{ title: item.title, url: item.url }, { title: 'Show', url: '/show' }]);
});

test('an empty schedule is distinct from a failed request with either response shape', () => {
    for (const data of [[], { data: [] }])
        assert.deepEqual(calendarDayLinks({ status: 200, data }, '2026-12-15'), []);
    for (const response of [undefined, { status: 403, data: [] }, { status: 200, error: 'denied', data: [] },
        { status: 500, error: 'failed', data: '' }, { status: 200, data: {} }])
        assert.equal(calendarDayLinks(response, '2026-12-15'), null);
});
