import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import vm from 'node:vm'

const template = readFileSync(new URL('../../../template/calendar.html', import.meta.url), 'utf8')
const script = template.split('<script>')[1].split('</script>')[0]
const source = '/m/events/calendar_data?type=context&context_id=42'
const range = { startStr: '2026-12-01T00:00:00+11:00', endStr: '2027-06-01T00:00:00+10:00' }

function calendar(fetch, options = {eventPageDays: 62}) {
    const context = {
        fetch, URL, AbortController,
        document: {baseURI: 'https://calendar.example/', getElementById: () => ({})},
        window: {}, __calendar_scripts__: [], __options__: {...options, eventSources: [source]},
        bx_get_scripts: (_, ready) => ready(), bx_sync_theme_color() {},
        bx_calendar_options: (_, settings) => settings,
        FullCalendar: {Calendar: class {
            constructor(_, settings) { this.settings = settings }
            render() {}
        }},
    }
    vm.runInNewContext(script, context)
    const settings = context.window.oBxFullCalendar.settings
    assert.equal('eventPageDays' in settings, false)
    return settings.eventSources[0]
}

test('other calendars keep their URL and let FullCalendar load it', () => {
    assert.equal(calendar(assert.fail, {}), source)
})

test('bounded local calendar dates keep context and distinct occurrences across DST', async () => {
    const calls = []
    const first = {id: 8, start: '2027-02-01'}
    const again = {id: 8, start: '2027-05-02'}
    const load = calendar(async url => {
        const params = url.searchParams
        assert.equal(params.get('type'), 'context')
        assert.equal(params.get('context_id'), '42')
        calls.push([params.get('start'), params.get('end')])
        return {ok: true, json: async () => calls.length <= 2 ? [first] : [again]}
    })
    const rows = await load(range)
    assert.deepEqual(Array.from(rows), [first, again])
    assert.deepEqual(calls, [
        ['2026-12-01', '2027-02-01'],
        ['2027-02-01', '2027-04-04'],
        ['2027-04-04', '2027-06-01'],
    ])
})

test('a later failed page cannot look like a successful partial result', async () => {
    let calls = 0
    const load = calendar(async () => ++calls === 1
        ? {ok: true, json: async () => [{id: 1, start: '2026-12-21'}]}
        : {ok: false, status: 503})
    await assert.rejects(load(range), /503/)
    assert.equal(calls, 2)
})

test('switching ranges aborts the old request and loads a short view once', async () => {
    let calls = 0
    const load = calendar((url, {signal}) => {
        if (++calls === 1)
            return new Promise((_, reject) => signal.addEventListener('abort', () => reject(signal.reason)))
        assert.equal(url.searchParams.get('end'), '2026-12-15')
        return {ok: true, json: async () => [{id: 4, start: '2026-12-13'}]}
    })
    const stale = load(range)
    const current = await load({...range, endStr: '2026-12-15'})
    assert.equal(current[0].id, 4)
    assert.equal((await stale).length, 0)
    assert.equal(calls, 2)
})
