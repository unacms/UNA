import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    getNotAllowedActions,
    guestPageAccess,
    guestDenialTitle,
    guestDenialAccess,
    hasPageBlocks,
    shouldRenderDefaultPageBody,
} from './page-recovery.ts';

test('hasPageBlocks detects array and object cells with blocks', () => {
    assert.equal(hasPageBlocks(null), false);
    assert.equal(hasPageBlocks({}), false);
    assert.equal(hasPageBlocks({ elements: {} }), false);
    assert.equal(hasPageBlocks({ elements: { cell_1: [] } }), false);
    assert.equal(hasPageBlocks({ elements: { cell_1: {} } }), false);
    assert.equal(hasPageBlocks({ elements: { cell_1: [null] } }), false);
    assert.equal(hasPageBlocks({ elements: { cell_1: [{ id: 1 }] } }), true);
    assert.equal(hasPageBlocks({ elements: { cell_1: { b1: { id: 1 } } } }), true);
});

test('shouldRenderDefaultPageBody suppresses orphan title and wrapper for blockless static overrides', () => {
    assert.equal(shouldRenderDefaultPageBody({ elements: {} }, true), false);
    assert.equal(shouldRenderDefaultPageBody({ elements: { cell_1: [] } }, true), false);
    assert.equal(shouldRenderDefaultPageBody({ elements: { cell_1: [{ id: 1 }] } }, true), true);
    assert.equal(shouldRenderDefaultPageBody({ elements: {}, page_status: 404 }, true), true);
    assert.equal(shouldRenderDefaultPageBody({ elements: {} }, false), true);
});

test('getNotAllowedActions offers Sign in and Sign up recovery CTAs for guests', () => {
    const guestActions = getNotAllowedActions(true);
    assert.deepEqual(
        guestActions.map((a) => [a.id, a.href, a.labelKey]),
        [
            ['sign-in', '/login', 'Log In'],
            ['sign-up', '/create-account', 'Sign Up'],
            ['home', '/', 'Go to the home page'],
        ],
    );

    const memberActions = getNotAllowedActions(false);
    assert.deepEqual(
        memberActions.map((a) => [a.id, a.href, a.labelKey]),
        [['home', '/', 'Go to the home page']],
    );
});

test('a public guest prompt keeps server labels and only known recovery actions', () => {
    const prompt = { title: 'Title', text: 'Details', icon: 'log-in' };
    const buttons = [
        { title: 'Register', link: '/create-account' },
        { title: 'Outside', link: '//example.com' },
        { title: 'Enter', link: '/login' },
    ];
    assert.equal(guestPageAccess(undefined), undefined);
    assert.equal(guestPageAccess(prompt), undefined);
    assert.equal(guestPageAccess({ ...prompt, buttons: [buttons[1]!] }), undefined);
    const result = guestPageAccess({ ...prompt, buttons });
    assert.equal(result?.icon, prompt.icon);
    assert.equal(result?.heading, undefined);
    assert.equal(guestPageAccess({ ...prompt, buttons, page_heading: 'Tasks' })?.heading, 'Tasks');
    for (const page_heading of [' ', '{title}', '<b>Title</b>']) {
        assert.equal(guestPageAccess({ ...prompt, buttons, page_heading })?.heading, undefined);
    }
    assert.deepEqual(result?.actions.map(a => [a.href, a.label]), [['/create-account', 'Register'], ['/login', 'Enter']]);
});

test('guest denial titles only use the public heading of an actionable invitation', () => {
    const guest_access = {
        page_heading: 'Tasks', title: 'Sign in', text: 'Continue', buttons: [{ link: '/login', title: 'Sign in' }],
    };
    const page = { page_status: 403, title: 'Private', meta: { document_title: 'Private' }, guest_access };
    assert.equal(guestDenialTitle(page, 'Site'), 'Tasks');
    assert.equal(guestDenialTitle({ ...page, page_status: '403' }, 'Site'), 'Tasks');
    for (const access of [undefined, { ...guest_access, page_heading: '{title}' }, { ...guest_access, buttons: [] }])
        assert.equal(guestDenialTitle({ ...page, guest_access: access }, 'Site'), 'Site');
    for (const other of [{ page_status: 200 }, { page_status: 404 }, { user: { id: 1 } }, { redirect: '/login' }])
        assert.equal(guestDenialTitle({ ...page, ...other }, 'Site'), undefined);
});

test('only a guest 403 with usable sign-in actions qualifies for the dedicated screen', () => {
    const guest_access = { title: 'Sign in', text: 'Continue', buttons: [{ link: '/login', title: 'Sign in' }] };
    const page = { page_status: 403, title: 'Private', guest_access };
    assert.equal(guestDenialAccess(page), guest_access);
    assert.equal(guestDenialAccess({ ...page, page_status: '403' }), guest_access);
    for (const other of [
        null, undefined, { page_status: 403 }, { ...page, user: { id: 1 } }, { ...page, redirect: '/login' },
        { ...page, page_status: 404 }, { ...page, page_status: 200 }, { ...page, guest_access: {} },
        { ...page, guest_access: { ...guest_access, buttons: [{ link: '//outside.test', title: 'Sign in' }] } },
    ]) assert.equal(guestDenialAccess(other), undefined);
});
