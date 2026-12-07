import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    RESEND_COOLDOWN_SECONDS,
    buildConfirmEmailBody,
    buildResendEmailBody,
    createSingleFlight,
    isEmailConfirmationLocked,
    isToolbarItemAllowedWhileConfirmLocked,
    parseConfirmEmailResponse,
    parseResendEmailResponse,
    remainingCooldownSeconds,
} from './confirm-email.ts';

test('isEmailConfirmationLocked activates only for signed-in unconfirmed or confirm_pending users when enabled', () => {
    assert.equal(isEmailConfirmationLocked(null, true), false);
    assert.equal(isEmailConfirmationLocked(false, true), false);
    assert.equal(isEmailConfirmationLocked({ confirmed: true }, true), false);
    assert.equal(isEmailConfirmationLocked({ confirmed: false }, false), false);
    assert.equal(isEmailConfirmationLocked({ confirmed: false }, true), true);
    assert.equal(isEmailConfirmationLocked({ confirmed: 0 }, true), true);
    assert.equal(isEmailConfirmationLocked({ confirmed: true, confirm_pending: true }, true), true);
});

test('header toolbar hides create (+) and member nav tools while confirmation locked', () => {
    assert.equal(isToolbarItemAllowedWhileConfirmLocked('account'), true);
    assert.equal(isToolbarItemAllowedWhileConfirmLocked('add'), false);
    assert.equal(isToolbarItemAllowedWhileConfirmLocked('search'), false);
    assert.equal(isToolbarItemAllowedWhileConfirmLocked('launcher'), false);
    assert.equal(isToolbarItemAllowedWhileConfirmLocked('notifications'), false);
    assert.equal(isToolbarItemAllowedWhileConfirmLocked('link'), false);
    assert.equal(isToolbarItemAllowedWhileConfirmLocked('menu_navigation'), false);
});

test('buildConfirmEmailBody trims the code and rejects blank input', () => {
    assert.equal(buildConfirmEmailBody(''), null);
    assert.equal(buildConfirmEmailBody('   \t\n '), null);

    const body = buildConfirmEmailBody('  123456  ');
    assert.ok(body instanceof FormData);
    assert.deepEqual(body.getAll('params[]'), ['123456', '1']);
});

test('buildResendEmailBody creates a POST payload with resend=1', () => {
    const body = buildResendEmailBody();
    assert.ok(body instanceof FormData);
    assert.equal(body.get('resend'), '1');
});

test('parseConfirmEmailResponse handles plain true, { result, redirect }, already_confirmed, and errors', () => {
    assert.deepEqual(parseConfirmEmailResponse({ data: true }), {
        ok: true,
        alreadyConfirmed: false,
        redirect: null,
    });
    assert.deepEqual(parseConfirmEmailResponse({ data: { result: true, redirect: '/home' } }), {
        ok: true,
        alreadyConfirmed: false,
        redirect: '/home',
    });
    assert.deepEqual(
        parseConfirmEmailResponse({
            data: [{ type: 'msg', data: 'Your email address is already confirmed.', msg_type: 'info', already_confirmed: true }],
        }),
        { ok: true, alreadyConfirmed: true, redirect: null },
    );
    assert.deepEqual(
        parseConfirmEmailResponse({
            data: [{ type: 'msg', data: 'Error occurred...' }],
        }),
        { ok: false, alreadyConfirmed: false, redirect: null },
    );
    assert.deepEqual(parseConfirmEmailResponse({}), {
        ok: false,
        alreadyConfirmed: false,
        redirect: null,
    });
});

test('parseResendEmailResponse handles sent message, already_confirmed, and empty failure', () => {
    assert.deepEqual(
        parseResendEmailResponse({
            data: [{ type: 'msg', data: 'Email verification letter was sent, please check your inbox.' }],
        }),
        {
            ok: true,
            alreadyConfirmed: false,
            message: 'Email verification letter was sent, please check your inbox.',
        },
    );
    assert.deepEqual(
        parseResendEmailResponse({
            data: [{ type: 'msg', data: 'Your email address is already confirmed.', already_confirmed: true }],
        }),
        {
            ok: true,
            alreadyConfirmed: true,
            message: 'Your email address is already confirmed.',
        },
    );
    assert.deepEqual(parseResendEmailResponse({}), {
        ok: false,
        alreadyConfirmed: false,
        message: null,
    });
});

test('remainingCooldownSeconds rounds up and clamps at zero', () => {
    const start = 1_000_000;
    const until = start + RESEND_COOLDOWN_SECONDS * 1000;
    assert.equal(remainingCooldownSeconds(until, start), RESEND_COOLDOWN_SECONDS);
    assert.equal(remainingCooldownSeconds(until, start + 1500), RESEND_COOLDOWN_SECONDS - 1);
    assert.equal(remainingCooldownSeconds(until, until), 0);
    assert.equal(remainingCooldownSeconds(until, until + 5000), 0);
    assert.equal(remainingCooldownSeconds(0, start), 0);
});

test('createSingleFlight blocks duplicate calls while an async request is in flight', async () => {
    const gate = createSingleFlight();
    let calls = 0;
    let release!: () => void;
    const pending = new Promise<void>((resolve) => {
        release = resolve;
    });

    const first = gate.run(async () => {
        calls++;
        await pending;
        return 'ok';
    });
    assert.equal(gate.isActive(), true);

    const duplicate = await gate.run(async () => {
        calls++;
        return 'should-not-run';
    });
    assert.deepEqual(duplicate, { ran: false });
    assert.equal(calls, 1);

    release();
    assert.deepEqual(await first, { ran: true, value: 'ok' });
    assert.equal(gate.isActive(), false);

    // Subsequent call after completion runs normally.
    const next = await gate.run(async () => {
        calls++;
        return 'second';
    });
    assert.deepEqual(next, { ran: true, value: 'second' });
    assert.equal(calls, 2);
});
