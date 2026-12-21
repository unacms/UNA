import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    getNotAllowedActions,
    guestPageAccess,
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
