/**
 * Form submission lifecycle helpers shared by Form (`components/form.js`) and
 * FormFieldSubmit (`components/form-fields/submit.js`). Kept free of
 * React/React Native imports so the state transitions can be tested directly
 * with `node --test`.
 */

export const FORM_SUBMIT_SETTLE_DELAY_MS = 1000;

// The login API returns "/" on success. Only the configured inbox can replace
// that default. Never navigate to a URL supplied by the query string.
export function formRedirectPath(uri: string | undefined, name: string, search: string, inbox?: string): string {
    if (uri && uri !== '/') return uri;
    if (uri === '/' && name === 'sys_login' && search && inbox && /^\/[a-zA-Z0-9_-]+$/.test(inbox)) {
        const targets = new URLSearchParams(search).getAll('relocate');
        if (targets.length === 1 && targets[0] === inbox) return inbox;
    }
    return '/home';
}

export type FormSubmitEvent = {
    action: string;
    formInstanceId?: string | null;
    awaitsResponse?: boolean;
    data?: unknown;
};

export type FormSubmitDispatchResult = {
    submitted: boolean;
    awaitsResponse: boolean;
    error?: unknown;
};

/** Normalize UNA's form response payload (single item or array) to a list. */
function normalizeItems(responseData: unknown): any[] {
    if (responseData == null) return [];
    return Array.isArray(responseData) ? responseData : [responseData];
}

/** Item types that still need client handling (keep form open / set formBundle.extra). */
const FORM_RESPONSE_ACTIONABLE_TYPES = new Set(['form', 'redirect', 'msg', 'logout']);

/** True when the server response means the form flow is finished (close modal, refresh parent). */
export function isFormResponseComplete(responseData: any) {
    if (responseData == null) return true;

    if (Array.isArray(responseData)) {
        if (responseData.length === 0) return true;
        if (responseData.some((item) => item?.reload)) return true;
        return !responseData.some((item) => FORM_RESPONSE_ACTIONABLE_TYPES.has(item?.type));
    }

    if (typeof responseData === 'object') {
        if (responseData.reload) return true;
        if (FORM_RESPONSE_ACTIONABLE_TYPES.has(responseData.type)) return false;
        return true;
    }

    return true;
}

/** True when a UNA form response carries at least one non-empty field error. */
export function responseHasFieldErrors(responseData: unknown): boolean {
    const formItem = normalizeItems(responseData).find((item) => item?.type === 'form');
    const inputs = formItem?.data?.inputs;
    if (!inputs || typeof inputs !== 'object') return false;
    return Object.values(inputs).some((input: any) => {
        const err = input?.error;
        if (!err) return false;
        if (Array.isArray(err)) return !!String(err[0] || '').trim();
        return !!String(err).trim();
    });
}

/** Whether a form event targets this mounted form instance. */
export function shouldAcceptFormEvent(
    event: FormSubmitEvent | null | undefined,
    formInstanceId: string | null | undefined,
): boolean {
    if (!event) return false;
    if (formInstanceId != null && event.formInstanceId !== formInstanceId) return false;
    return true;
}

/**
 * How long the submit button stays busy after `'received'`:
 * - `0` ms when the request failed/aborted (`data === undefined`) or returned
 *   field validation errors, so the user can edit and retry right away;
 * - `settleDelayMs` on success/redirect to absorb accidental double-taps while
 *   navigation or modal dismissal runs.
 */
export function getSubmitClearDelay(
    event: FormSubmitEvent,
    settleDelayMs = FORM_SUBMIT_SETTLE_DELAY_MS,
): number {
    if (event.data === undefined || responseHasFieldErrors(event.data)) {
        return 0;
    }
    return settleDelayMs;
}

type TimerHandle = ReturnType<typeof setTimeout>;

export type SubmitStateControllerOptions = {
    formInstanceId: string | null | undefined;
    onChange: (isSubmitting: boolean) => void;
    settleDelayMs?: number;
    setTimer?: (callback: () => void, ms: number) => TimerHandle;
    clearTimer?: (handle: TimerHandle) => void;
};

/**
 * Controls a Submit button's submitting flag from `EVENTS.form(name)` events.
 * Always clears any pending timer on re-submit or cleanup, and resets the flag
 * to `false` on cleanup so effect re-subscriptions can never strand the button.
 */
export function createSubmitStateController({
    formInstanceId,
    onChange,
    settleDelayMs = FORM_SUBMIT_SETTLE_DELAY_MS,
    setTimer = (cb, ms) => setTimeout(cb, ms),
    clearTimer = (handle) => clearTimeout(handle),
}: SubmitStateControllerOptions) {
    let pendingTimer: TimerHandle | null = null;

    const cancelTimer = () => {
        if (pendingTimer !== null) {
            clearTimer(pendingTimer);
            pendingTimer = null;
        }
    };

    const handleEvent = (event: FormSubmitEvent | null | undefined) => {
        if (!shouldAcceptFormEvent(event, formInstanceId) || !event) return;

        if (event.action === 'submited') {
            cancelTimer();
            onChange(true);
            return;
        }

        if (event.action === 'received') {
            cancelTimer();
            const delay = getSubmitClearDelay(event, settleDelayMs);
            if (delay <= 0) {
                onChange(false);
            } else {
                pendingTimer = setTimer(() => {
                    pendingTimer = null;
                    onChange(false);
                }, delay);
            }
        }
    };

    const cleanup = () => {
        cancelTimer();
        onChange(false);
    };

    return { handleEvent, cleanup };
}

export type DispatchFormSubmitOptions = {
    hasPendingUploads: boolean;
    hasCustomHandler: boolean;
    hasRequestUrl: boolean;
    formInstanceId: string | null | undefined;
    emit: (event: FormSubmitEvent) => void;
    submit: () => unknown | Promise<unknown>;
};

/**
 * Emits `'submited'` and runs `submit()`, guaranteeing a matching `'received'`
 * event whenever no async fetch will follow (custom handler, missing request
 * URL, or an exception thrown before the fetch starts).
 */
export async function dispatchFormSubmit({
    hasPendingUploads,
    hasCustomHandler,
    hasRequestUrl,
    formInstanceId,
    emit,
    submit,
}: DispatchFormSubmitOptions): Promise<FormSubmitDispatchResult> {
    if (hasPendingUploads) {
        return { submitted: false, awaitsResponse: false };
    }

    const awaitsResponse = !hasCustomHandler && hasRequestUrl;
    emit({ action: 'submited', formInstanceId, awaitsResponse });

    let caughtError: unknown = undefined;
    let failed = false;

    try {
        await submit();
    } catch (error) {
        failed = true;
        caughtError = error;
    } finally {
        if (!awaitsResponse || failed) {
            emit({ action: 'received', formInstanceId });
        }
    }

    return failed
        ? { submitted: true, awaitsResponse, error: caughtError }
        : { submitted: true, awaitsResponse };
}

export type FinishFormResponseOptions = {
    rawData: unknown;
    formInstanceId: string | null | undefined;
    emit: (event: FormSubmitEvent) => void;
    run: () => void;
};

/**
 * Runs a form response handler and guarantees `'received'` is emitted in
 * `finally`, even on early returns (e.g. empty normalized items) or exceptions.
 */
export function finishFormResponseEffect({
    rawData,
    formInstanceId,
    emit,
    run,
}: FinishFormResponseOptions): void {
    try {
        run();
    } finally {
        emit({ action: 'received', formInstanceId, data: rawData });
    }
}
