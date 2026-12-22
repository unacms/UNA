/**
 * Rules of the call state, kept apart from React and the network so they can be tested
 * (`node --test packages/app/lib/calls/call-state.test.ts`).
 *
 * UNA sends `call_<profile id>` on the `bx_messenger` channel to the members of a chat:
 * `start` when someone starts a call there, `stop` when it ends, `joined` when the member took it
 * (or declined it) on another device, `declined` to the one who started it when another member
 * does not take it. Events carry ids only; anything else is read through the API.
 */

/** The call this device is in. */
export type ActiveCall = {
    /** Chat (lot) id. */
    lot: number;
    url: string;
    token: string;
    /** Members of the chat when the call started: a one-to-one call ends when the other declines. */
    parts: number;
    audioOnly: boolean;
    /** This device's participant in the room: leaving with it keeps the member's other devices in the call. */
    identity?: string;
    /** The call's id: leaving touches this call only, not one started in the chat since. */
    call?: number;
};

/** A call ringing on this device. */
export type IncomingCall = {
    lot: number;
    /** Profile that started the call. */
    from: number;
};

export type CallState = {
    active: ActiveCall | null;
    incoming: IncomingCall | null;
    /** A call that failed on this device: UNA's message to show, '' for the general one, null when none. */
    error?: string | null;
};

export type CallEvent = {
    convo?: number | string;
    call?: string;
    user_id?: number | string;
};

export const emptyCallState: CallState = { active: null, incoming: null };

/**
 * The state after an event from UNA. `leave` names the chat whose call this device should leave
 * (the other member of a one-to-one call declined it).
 */
export function nextCallState(state: CallState, event: CallEvent | null | undefined): { state: CallState; leave?: number } {
    const lot = Number(event?.convo) || 0;
    if (!lot) return { state };

    switch (event?.call) {
        case 'start':
            // Busy in a call, or already in this one: no ringing.
            if (state.active || state.incoming?.lot === lot) return { state };
            return { state: { ...state, incoming: { lot, from: Number(event.user_id) || 0 } } };

        case 'stop':
        case 'joined':
            if (state.incoming?.lot !== lot) return { state };
            return { state: { ...state, incoming: null } };

        case 'declined':
            if (state.active?.lot !== lot || state.active.parts > 2) return { state };
            return { state: { ...state, active: null }, leave: lot };
    }

    return { state };
}

/** Who a participant of a call is, from the metadata UNA signs into their token. */
export type CallParticipantInfo = { id: number; avatar: string; color: string };

/**
 * The participant's profile id, picture ('' when they have not uploaded one: their initial shows then) and the colour
 * of their initial, from their LiveKit metadata; empty values for metadata that is missing or not UNA's.
 */
export function parseCallParticipant(metadata: string | null | undefined): CallParticipantInfo {
    let data: unknown = null;
    try {
        data = metadata ? JSON.parse(metadata) : null;
    } catch {
        data = null;
    }
    const value = data && typeof data === 'object' ? data as Record<string, unknown> : {};
    return {
        id: Number(value.profile) || 0,
        avatar: typeof value.avatar === 'string' ? value.avatar : '',
        color: typeof value.color === 'string' ? value.color : '',
    };
}

/**
 * The length of an ended call for its message, '' when it is not known: a call left open (nobody ended it) is closed
 * with its end at its start, and an older one may still have no end at all.
 */
export function callMessageDuration(start: number, end: number): string {
    return end > start ? formatCallDuration(start, end) : '';
}

/** Call length for a call message: `m:ss`, or `h:mm:ss` from an hour. */
export function formatCallDuration(start: number, end: number): string {
    const total = Math.max(0, Math.floor(end - start));
    const hours = Math.floor(total / 3600);
    const minutes = Math.floor((total % 3600) / 60);
    const seconds = String(total % 60).padStart(2, '0');
    return hours ? `${hours}:${String(minutes).padStart(2, '0')}:${seconds}` : `${minutes}:${seconds}`;
}
