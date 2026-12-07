/**
 * Pure helpers for the email confirmation gate (`ui/molecules/auth/confirm-email.js`)
 * and the shell chrome that hides member navigation/creation while an unconfirmed
 * account is locked behind it.
 */

export const CONFIRM_EMAIL_ENDPOINT = '/api.php?r=system/confirm_email/TemplServiceAccount';
export const RESEND_EMAIL_ENDPOINT = '/api.php?r=system/email_confirmation/TemplServiceAccount';
export const RESEND_COOLDOWN_SECONDS = 60;

export type ConfirmLockUser = {
    confirmed?: boolean | number | null;
    confirm_pending?: boolean | null;
} | false | null | undefined;

export type ConfirmEmailResult = {
    ok: boolean;
    alreadyConfirmed: boolean;
    redirect: string | null;
};

export type ResendEmailResult = {
    ok: boolean;
    alreadyConfirmed: boolean;
    message: string | null;
};

/**
 * Whether the full-site email confirmation gate is active for this viewer.
 * `confirm_pending` keeps the lock up while post-confirm page data refetches,
 * since socket events can mark `confirmed: true` before the new page arrives.
 */
export function isEmailConfirmationLocked(
    currentUser: ConfirmLockUser,
    lockUnconfirmed: unknown,
): boolean {
    if (!currentUser || !lockUnconfirmed) return false;
    return !currentUser.confirmed || Boolean(currentUser.confirm_pending);
}

/**
 * Only the desktop account menu (sign out / identity) stays in the header toolbar
 * while the email confirmation gate is active; creation (`add`), search, launcher,
 * notifications and messages are hidden so inert buttons are not shown.
 */
export function isToolbarItemAllowedWhileConfirmLocked(component: string | undefined): boolean {
    return component === 'account';
}

/**
 * Build the POST FormData body for `system/confirm_email/TemplServiceAccount`.
 * Returns `null` when the code is blank so callers skip sending an empty request.
 */
export function buildConfirmEmailBody(code: string): FormData | null {
    const trimmed = String(code ?? '').trim();
    if (!trimmed) return null;
    const body = new FormData();
    body.append('params[]', trimmed);
    // Second param tells UNA we understand `{ result, redirect }` as well as plain `true`.
    body.append('params[]', '1');
    return body;
}

/**
 * Build the POST FormData body for `system/email_confirmation/TemplServiceAccount` resend.
 * Using POST + `{ maxAttempts: 1 }` avoids automatic GET retries and duplicate emails.
 */
export function buildResendEmailBody(): FormData {
    const body = new FormData();
    body.append('resend', '1');
    return body;
}

function findAlreadyConfirmedBlock(data: unknown): Record<string, unknown> | null {
    if (!Array.isArray(data)) return null;
    for (const item of data) {
        if (item && typeof item === 'object' && (item as Record<string, unknown>).already_confirmed === true) {
            return item as Record<string, unknown>;
        }
    }
    return null;
}

/** Interpret the UNA `api.php` envelope returned by `system/confirm_email/TemplServiceAccount`. */
export function parseConfirmEmailResponse(response: any): ConfirmEmailResult {
    const data = response?.data;
    if (data === true) {
        return { ok: true, alreadyConfirmed: false, redirect: null };
    }
    if (data && typeof data === 'object' && !Array.isArray(data) && data.result) {
        const redirect = typeof data.redirect === 'string' && data.redirect ? data.redirect : null;
        return { ok: true, alreadyConfirmed: false, redirect };
    }
    if (findAlreadyConfirmedBlock(data)) {
        return { ok: true, alreadyConfirmed: true, redirect: null };
    }
    return { ok: false, alreadyConfirmed: false, redirect: null };
}

/** Interpret the UNA `api.php` envelope returned by `system/email_confirmation/TemplServiceAccount` resend. */
export function parseResendEmailResponse(response: any): ResendEmailResult {
    if (!response || typeof response !== 'object' || response.data === undefined) {
        return { ok: false, alreadyConfirmed: false, message: null };
    }
    const data = response.data;
    const alreadyBlock = findAlreadyConfirmedBlock(data);
    if (alreadyBlock) {
        const message = typeof alreadyBlock.data === 'string' && alreadyBlock.data ? alreadyBlock.data : null;
        return { ok: true, alreadyConfirmed: true, message };
    }
    if (Array.isArray(data)) {
        const msgBlock = data.find(
            (item): item is { type?: string; data?: unknown } =>
                Boolean(item && typeof item === 'object' && (item as { type?: string }).type === 'msg'),
        );
        const message = typeof msgBlock?.data === 'string' && msgBlock.data ? msgBlock.data : null;
        return { ok: true, alreadyConfirmed: false, message };
    }
    if (typeof data === 'string' && data) {
        return { ok: true, alreadyConfirmed: false, message: data };
    }
    return { ok: Boolean(data), alreadyConfirmed: false, message: null };
}

/** Whole seconds remaining until `cooldownUntilMs`, clamped to `>= 0`. */
export function remainingCooldownSeconds(cooldownUntilMs: number, nowMs: number = Date.now()): number {
    if (!Number.isFinite(cooldownUntilMs) || cooldownUntilMs <= nowMs) return 0;
    return Math.ceil((cooldownUntilMs - nowMs) / 1000);
}

/**
 * Synchronous single-flight gate for button actions: a second click before React
 * commits `loading` / `disabled` is ignored rather than firing a duplicate request.
 */
export function createSingleFlight() {
    let active = false;
    return {
        isActive: () => active,
        async run<T>(task: () => Promise<T>): Promise<{ ran: boolean; value?: T }> {
            if (active) return { ran: false };
            active = true;
            try {
                const value = await task();
                return { ran: true, value };
            } finally {
                active = false;
            }
        },
    };
}
