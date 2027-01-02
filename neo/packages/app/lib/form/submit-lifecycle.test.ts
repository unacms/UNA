import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    FORM_SUBMIT_SETTLE_DELAY_MS,
    createSubmitStateController,
    dispatchFormSubmit,
    finishFormResponseEffect,
    getSubmitClearDelay,
    isFormResponseComplete,
    formRedirectPath,
    responseHasFieldErrors,
    type FormSubmitEvent,
} from './submit-lifecycle.ts';

function createFakeTimers() {
    let nextId = 1;
    const timers = new Map<number, { cb: () => void; ms: number }>();
    const cleared: number[] = [];

    const setTimer = (cb: () => void, ms: number) => {
        const id = nextId++;
        timers.set(id, { cb, ms });
        return id as unknown as ReturnType<typeof setTimeout>;
    };

    const clearTimer = (handle: ReturnType<typeof setTimeout>) => {
        const id = handle as unknown as number;
        if (timers.delete(id)) cleared.push(id);
    };

    const flush = () => {
        for (const [id, entry] of [...timers.entries()]) {
            timers.delete(id);
            entry.cb();
        }
    };

    return { setTimer, clearTimer, timers, cleared, flush };
}

test('dispatchFormSubmit bails out when uploads are pending without emitting submited', async () => {
    const events: FormSubmitEvent[] = [];
    let submitCalled = false;

    const result = await dispatchFormSubmit({
        hasPendingUploads: true,
        hasCustomHandler: false,
        hasRequestUrl: true,
        formInstanceId: 'form-1',
        emit: (e) => events.push(e),
        submit: () => {
            submitCalled = true;
        },
    });

    assert.equal(result.submitted, false);
    assert.equal(submitCalled, false);
    assert.deepEqual(events, []);
});

test('dispatchFormSubmit always emits received when request URL is missing', async () => {
    const events: FormSubmitEvent[] = [];

    const result = await dispatchFormSubmit({
        hasPendingUploads: false,
        hasCustomHandler: false,
        hasRequestUrl: false,
        formInstanceId: 'form-1',
        emit: (e) => events.push(e),
        submit: () => {},
    });

    assert.equal(result.submitted, true);
    assert.equal(result.awaitsResponse, false);
    assert.deepEqual(events, [
        { action: 'submited', formInstanceId: 'form-1', awaitsResponse: false },
        { action: 'received', formInstanceId: 'form-1' },
    ]);
});

test('dispatchFormSubmit awaits custom handler and emits received even when it rejects', async () => {
    const events: FormSubmitEvent[] = [];
    const boom = new Error('network failed');

    const result = await dispatchFormSubmit({
        hasPendingUploads: false,
        hasCustomHandler: true,
        hasRequestUrl: false,
        formInstanceId: 'form-2',
        emit: (e) => events.push(e),
        submit: async () => {
            throw boom;
        },
    });

    assert.equal(result.submitted, true);
    assert.equal(result.error, boom);
    assert.deepEqual(events, [
        { action: 'submited', formInstanceId: 'form-2', awaitsResponse: false },
        { action: 'received', formInstanceId: 'form-2' },
    ]);
});

test('dispatchFormSubmit awaits fetch on normal submit and emits received if submit throws', async () => {
    const okEvents: FormSubmitEvent[] = [];
    const okResult = await dispatchFormSubmit({
        hasPendingUploads: false,
        hasCustomHandler: false,
        hasRequestUrl: true,
        formInstanceId: 'form-3',
        emit: (e) => okEvents.push(e),
        submit: () => {},
    });

    assert.equal(okResult.submitted, true);
    assert.equal(okResult.awaitsResponse, true);
    assert.deepEqual(okEvents, [
        { action: 'submited', formInstanceId: 'form-3', awaitsResponse: true },
    ]);

    const errEvents: FormSubmitEvent[] = [];
    const boom = new Error('FormData failed');
    const errResult = await dispatchFormSubmit({
        hasPendingUploads: false,
        hasCustomHandler: false,
        hasRequestUrl: true,
        formInstanceId: 'form-3',
        emit: (e) => errEvents.push(e),
        submit: () => {
            throw boom;
        },
    });

    assert.equal(errResult.error, boom);
    assert.deepEqual(errEvents, [
        { action: 'submited', formInstanceId: 'form-3', awaitsResponse: true },
        { action: 'received', formInstanceId: 'form-3' },
    ]);
});

test('finishFormResponseEffect emits received on early returns and thrown exceptions', () => {
    const earlyEvents: FormSubmitEvent[] = [];
    finishFormResponseEffect({
        rawData: [],
        formInstanceId: 'form-4',
        emit: (e) => earlyEvents.push(e),
        run: () => {
            // Simulates `if (!items.length) return;`
            return;
        },
    });

    assert.deepEqual(earlyEvents, [
        { action: 'received', formInstanceId: 'form-4', data: [] },
    ]);

    const throwEvents: FormSubmitEvent[] = [];
    assert.throws(() => {
        finishFormResponseEffect({
            rawData: { type: 'form', data: {} },
            formInstanceId: 'form-4',
            emit: (e) => throwEvents.push(e),
            run: () => {
                throw new Error('render boom');
            },
        });
    }, /render boom/);

    assert.deepEqual(throwEvents, [
        { action: 'received', formInstanceId: 'form-4', data: { type: 'form', data: {} } },
    ]);
});

test('submit controller clears immediately on field errors and request failures', () => {
    const states: boolean[] = [];
    const fake = createFakeTimers();
    const controller = createSubmitStateController({
        formInstanceId: 'signup-1',
        onChange: (value) => states.push(value),
        setTimer: fake.setTimer,
        clearTimer: fake.clearTimer,
    });

    // Empty /create-account submit returns form with field validation errors
    controller.handleEvent({ action: 'submited', formInstanceId: 'signup-1', awaitsResponse: true });
    controller.handleEvent({
        action: 'received',
        formInstanceId: 'signup-1',
        data: [
            {
                type: 'form',
                data: {
                    inputs: {
                        email: { error: 'Email is not valid' },
                    },
                },
            },
        ],
    });

    assert.deepEqual(states, [true, false]);
    assert.equal(fake.timers.size, 0, 'validation errors re-enable immediately without waiting for timer');

    // Network error / empty response / abort emits received with data undefined
    controller.handleEvent({ action: 'submited', formInstanceId: 'signup-1', awaitsResponse: true });
    controller.handleEvent({ action: 'received', formInstanceId: 'signup-1' });

    assert.deepEqual(states, [true, false, true, false]);
    assert.equal(fake.timers.size, 0);
});

test('submit controller delays clear on redirect/success, cancels stale timer on re-submit, and resets on cleanup', () => {
    const states: boolean[] = [];
    const fake = createFakeTimers();
    const controller = createSubmitStateController({
        formInstanceId: 'forgot-1',
        onChange: (value) => states.push(value),
        setTimer: fake.setTimer,
        clearTimer: fake.clearTimer,
    });

    controller.handleEvent({ action: 'submited', formInstanceId: 'forgot-1' });
    controller.handleEvent({
        action: 'received',
        formInstanceId: 'forgot-1',
        data: [{ type: 'redirect', data: { uri: '/' } }],
    });

    assert.deepEqual(states, [true]);
    assert.equal(fake.timers.size, 1);
    assert.equal([...fake.timers.values()][0]?.ms, FORM_SUBMIT_SETTLE_DELAY_MS);

    // Another submit arrives before the settle timer fires: old timer must be cancelled.
    controller.handleEvent({ action: 'submited', formInstanceId: 'forgot-1' });
    assert.equal(fake.timers.size, 0);
    assert.equal(fake.cleared.length, 1);

    // Cleanup while submitting (e.g. form_name changes) resets submitting to false instead of stranding it.
    controller.cleanup();
    assert.equal(states[states.length - 1], false);
    assert.equal(fake.timers.size, 0);
});

test('submit controller ignores events from other form instances and clears after timer flush', () => {
    const states: boolean[] = [];
    const fake = createFakeTimers();
    const controller = createSubmitStateController({
        formInstanceId: 'login-a',
        onChange: (value) => states.push(value),
        setTimer: fake.setTimer,
        clearTimer: fake.clearTimer,
    });

    controller.handleEvent({ action: 'submited', formInstanceId: 'login-b' });
    assert.deepEqual(states, []);

    controller.handleEvent({ action: 'submited', formInstanceId: 'login-a' });
    controller.handleEvent({ action: 'received', formInstanceId: 'login-a', data: [{ type: 'msg', data: 'Sent' }] });
    assert.deepEqual(states, [true]);

    fake.flush();
    assert.deepEqual(states, [true, false]);
});

test('responseHasFieldErrors and getSubmitClearDelay handle string, tuple, and empty errors', () => {
    assert.equal(responseHasFieldErrors(null), false);
    assert.equal(responseHasFieldErrors([{ type: 'form', data: { inputs: { email: { error: '   ' } } } }]), false);
    assert.equal(responseHasFieldErrors([{ type: 'form', data: { inputs: { email: { error: ['Email is required.', '/help'] } } } }]), true);
    assert.equal(getSubmitClearDelay({ action: 'received' }), 0);
    assert.equal(getSubmitClearDelay({ action: 'received', data: [{ type: 'redirect', data: { uri: '/home' } }] }), FORM_SUBMIT_SETTLE_DELAY_MS);
});

test('login returns to the configured inbox only on a default success redirect', () => {
    const query = '?relocate=%2Fmy-inbox';
    assert.equal(formRedirectPath('/', 'sys_login', query, '/my-inbox'), '/my-inbox');
    assert.equal(formRedirectPath('/login-step2', 'sys_login', query, '/my-inbox'), '/login-step2');
    assert.equal(formRedirectPath('/', 'sys_join', query, '/my-inbox'), '/home');
    assert.equal(formRedirectPath(undefined, 'sys_login', query, '/my-inbox'), '/home');
    assert.equal(formRedirectPath('/', 'sys_login', query), '/home');
    for (const search of ['', '?relocate=/other', '?relocate=//example.org', query + '&relocate=/other']) {
        assert.equal(formRedirectPath('/', 'sys_login', search, '/my-inbox'), '/home');
    }
});

test('a logout response must mount the logout element before closing a form', () => {
    const logout = { type: 'logout', data: { uri: '/' } };
    assert.equal(isFormResponseComplete([logout]), false);
    assert.equal(isFormResponseComplete(logout), false);
    assert.equal(isFormResponseComplete([{ type: 'form' }]), false);
    assert.equal(isFormResponseComplete([{ type: 'redirect' }]), false);
    assert.equal(isFormResponseComplete([{ type: 'msg' }]), false);
    assert.equal(isFormResponseComplete([{ reload: true }]), true);
    assert.equal(isFormResponseComplete([]), true);
});
