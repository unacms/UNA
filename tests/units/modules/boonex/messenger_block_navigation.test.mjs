import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import vm from 'node:vm'

const scripts = ['connect', 'messenger'].map(name =>
    readFileSync(new URL(`../../../../modules/boonex/messenger/js/${name}.js`, import.meta.url), 'utf8')
)

test('group tabs mount each new conversation once on a single transport', () => {
    let root = { id: 1 }
    const editors = []
    const timers = new Set()
    const events = []
    const window = {
        history: { pushState() {} },
        location: { href: 'https://example.org/group' },
        oMessengerSelectors: {
            MAIN_PAGE: { messengerColumns: '.bx-messenger-columns' },
            HISTORY: {}, HISTORY_INFO: {}, TALKS_LIST: {}, TEXT_AREA: {}, CREATE_TALK: {}, JOT: {}
        }
    }
    const document = { hasFocus: () => true, querySelector: () => root }
    const elements = {
        attr() {}, on() { return this }, ready() {}, bxMsgTime() {}, initMenuBubbles() {}
    }
    function jQuery(value) {
        // Stub the DOM plugins on the real controller, retaining its lifecycle and lot settings.
        if (value?.mountConversation && !Object.hasOwn(value, 'initTextArea')) {
            value.initTextArea = () => editors.push([root, value.oSettings.lot, value.oSettings.group_id])
            value.initScrollArea = value.editOnClick = value.setPositionOnSelectedJot = () => {}
            value.updateCounters = value.showWelcomeMessage = value.blockSendMessages = () => {}
        }
        return elements
    }
    jQuery.fn = {}
    const context = vm.createContext({
        document, window, jQuery, createjs: null, sUrlRoot: '/',
        Primus: class { on(name) { events.push(name); return this } },
        setInterval(callback) { timers.add(callback); return callback },
        clearInterval(callback) { timers.delete(callback) }
    })
    const load = () => scripts.forEach(code => vm.runInContext(code, context))
    function visit(lot, groupId) {
        window.oRTWSF.init({ server: 'local' })
        window.oMessenger.init({ lot, group_id: groupId, block_version: 1 })
    }

    load()
    const first = root
    visit(5, 10)
    visit(5, 10)
    root = null
    visit(5, 10)
    load()
    const second = root = { id: 2 }
    visit(5, 10)
    const third = root = { id: 3 }
    visit(6, 11)
    assert.deepEqual(editors, [[first, 5, 10], [second, 5, 10], [third, 6, 11]])
    assert.equal(timers.size, 1)
    assert.equal(events.filter(name => name === 'data').length, 1)
})
