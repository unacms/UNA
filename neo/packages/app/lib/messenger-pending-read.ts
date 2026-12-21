/**
 * Messenger: the newest message from others that came while the open conversation was not on screen
 * (back at the list, another tab). It is marked read once that conversation is on screen again: the same
 * conversation reopened loads nothing, so nothing else would mark it read on UNA.
 */
export type ConvoId = number | string;
export type PendingRead = { lot: ConvoId; jot: ConvoId } | null;

/** A message from others arrived in the open conversation: read it now, or keep it for later. */
export function pendingOnIncoming(
    pending: PendingRead,
    { lot, jot, onScreen }: { lot: ConvoId; jot: ConvoId; onScreen: boolean }
): { pending: PendingRead; markRead: PendingRead } {
    return onScreen ? { pending: null, markRead: { lot, jot } } : { pending: { lot, jot }, markRead: null };
}

/**
 * The open conversation or its visibility changed: flush the kept message once it is on screen again;
 * another conversation drops it (opening a conversation loads it, which marks it read).
 */
export function pendingOnVisibility(
    pending: PendingRead,
    { convoId, onScreen }: { convoId: ConvoId; onScreen: boolean }
): { pending: PendingRead; markRead: PendingRead } {
    if (!pending) return { pending: null, markRead: null };
    if (String(pending.lot) !== String(convoId)) return { pending: null, markRead: null };
    if (!onScreen) return { pending, markRead: null };
    return { pending: null, markRead: pending };
}
