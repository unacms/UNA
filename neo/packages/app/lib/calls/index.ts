import { useSyncExternalStore } from 'react';
import { fetcher } from 'app/lib/fetcher';
import { emptyCallState, nextCallState, type CallEvent, type CallState } from './call-state';

export type { ActiveCall, CallState, IncomingCall } from './call-state';
export { callMessageDuration, formatCallDuration } from './call-state';

/**
 * Video calls of Messenger chats, through LiveKit. UNA keeps the call (who started it, who is in it,
 * its message in the chat) and signs the token for its room; the media goes between the members and
 * LiveKit. `CallHost` (ui/molecules/call) shows the ringing and the call window from this state.
 */

/** What UNA says about calls in a chat (`get_convo` → `lot.call`). */
export type ChatCallInfo = {
    /** The member can start a call here, or join the one in progress. */
    enabled: boolean;
    active: boolean;
    author_data?: { id: number; display_name?: string; url_avatar?: string } | null;
};

let state: CallState = emptyCallState;
const listeners = new Set<() => void>();

function setState(next: CallState) {
    if (next === state) return;
    state = next;
    listeners.forEach((listener) => listener());
}

function subscribeState(listener: () => void) {
    listeners.add(listener);
    return () => listeners.delete(listener);
}

export function getCallState(): CallState {
    return state;
}

export function useCallState(): CallState {
    return useSyncExternalStore(subscribeState, getCallState, getCallState);
}

const api = (method: string, lot: number, extra: Record<string, string> = {}) =>
    '/api.php?r=bx_messenger/' + method + '/Services&params=' + encodeURIComponent(JSON.stringify({ lot, ...extra }));

/**
 * The leave_call request of this device's call: its identity, so the member's other devices stay in the call, and the
 * call's id, so a call started in the chat since is not touched.
 */
const leaveRequest = (lot: number, identity?: string, call?: number) =>
    api('leave_call', lot, { ...(identity ? { identity } : {}), ...(call ? { call: String(call) } : {}) });

/** An event of the member's `call_<profile id>` channel. */
export function handleCallEvent(event: CallEvent) {
    const identity = state.active?.identity;
    const call = state.active?.call;
    const { state: next, leave } = nextCallState(state, event);
    setState(next);
    if (leave) void fetcher(leaveRequest(leave, identity, call), false, { silent: true });
}

export async function getChatCallInfo(lot: number): Promise<ChatCallInfo | null> {
    const response = await fetcher(api('get_convo', lot), false, { silent: true });
    const call = response?.data?.lot?.call;
    return call && typeof call === 'object' ? call as ChatCallInfo : null;
}

let starting: { lot: number; promise: Promise<{ error?: string }> } | null = null;

/**
 * Starts a call in the chat, or joins the one in progress. Returns UNA's message when it refuses, and shows it.
 * A second press while the first is on its way gets the same answer.
 */
export function startCall(lot: number, options: { audioOnly?: boolean } = {}): Promise<{ error?: string }> {
    if (starting?.lot === lot) return starting.promise;

    const promise = requestCall(lot, options).finally(() => {
        if (starting?.promise === promise) starting = null;
    });
    starting = { lot, promise };
    return promise;
}

async function requestCall(lot: number, { audioOnly = false }: { audioOnly?: boolean }): Promise<{ error?: string }> {
    if (state.active) {
        if (state.active.lot === lot) return {};
        await leaveCall();
    }

    let data: { code?: unknown; message?: unknown; url?: string; token?: string; parts?: unknown; identity?: unknown; call?: unknown } | undefined;
    try {
        data = (await fetcher(api('start_call', lot)))?.data;
    } catch {
        data = undefined;
    }
    if (!data || Number(data.code) !== 0 || !data.url || !data.token) {
        const error = typeof data?.message === 'string' ? data.message : '';
        setState({ ...state, error });
        return { error };
    }

    setState({
        incoming: state.incoming?.lot === lot ? null : state.incoming,
        active: {
            lot,
            url: data.url,
            token: data.token,
            parts: Number(data.parts) || 0,
            audioOnly,
            identity: typeof data.identity === 'string' ? data.identity : undefined,
            call: Number(data.call) || undefined,
        },
    });
    return {};
}

/** The call window could not connect: it closes, the member leaves the call, and the error shows. */
export function failCall() {
    setState({ ...state, error: '' });
    void leaveCall();
}

/** The error was seen. */
export function clearCallError() {
    if (state.error !== undefined && state.error !== null) setState({ ...state, error: null });
}

/** Signing out: this device leaves its call, and nothing of the member's calls is left for the next one. */
export function resetCalls() {
    void leaveCall();
    setState(emptyCallState);
}

/** Leaves the call this device is in. */
export async function leaveCall() {
    const lot = state.active?.lot;
    if (!lot) return;
    const { identity, call } = state.active ?? {};
    setState({ ...state, active: null });
    await fetcher(leaveRequest(lot, identity, call), false, { silent: true });
}

/**
 * Leaves the call as the page goes away (a closed tab): the request outlives the page, and nothing waits for it.
 */
export function leaveCallOnExit() {
    const lot = state.active?.lot;
    if (!lot) return;
    const { identity, call } = state.active ?? {};
    setState({ ...state, active: null });
    void fetcher(leaveRequest(lot, identity, call), false, { silent: true, keepalive: true }).catch(() => undefined);
}

/** Declines the call ringing on this device. */
export async function declineCall() {
    const lot = state.incoming?.lot;
    if (!lot) return;
    setState({ ...state, incoming: null });
    await fetcher(api('decline_call', lot), false, { silent: true });
}
