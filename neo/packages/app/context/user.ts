import { create } from 'zustand';
import { Platform } from 'react-native';
import { isObjectsEqual, appSetting, clearNotif } from 'app/lib/util'
import { useShallow } from 'zustand/react/shallow';

/**
 * Signed-in profile as UNA returns it in page data (`data.user`). Only the fields the
 * app reads are listed; UNA may send more (hence the index signature).
 */
export type CurrentUser = {
    id: number | string;
    display_name?: string;
    url?: string;
    avatar?: string;
    confirmed?: boolean | number;
    hash?: string;
    /** Unread notifications; kept in sync with `counters.bx_notifications`. */
    notifications?: number;
    notificationsTs?: number | string;
    /** Messenger count already seen in the messenger (`messenger.clear_badge_on_visit`). */
    messengerSeen?: number;
    counters?: { bx_notifications?: number; [module: string]: number | undefined };
    /** Account settings (module-specific; mutated in place by some screens). */
    settings?: Record<string, any>;
    /** Account menu from UNA. */
    menu?: { items: any[] };
    membership?: number | string;
    membership_name?: string;
    membership_icon?: string;
    membership_icon_url?: string;
    /** Active context (e.g. organization) id when acting on behalf of another profile. */
    current_context?: number | string;
    informer?: any[];
    /**
     * UNA's "Accounts without a profile" (Studio > Settings > Account, `sys_account_require_profile`) is "Required" and this
     * account has no profile of its own yet: every page shows profile creation instead (components/layouts.js).
     */
    profile_required?: boolean;
    /**
     * UNA's "Accounts without a profile" is "Ask after sign-in", this account has no profile of its own and hasn't been
     * asked since it signed in: the "Create your profile" window's title and text (components/elements/profile-prompt).
     */
    profile_prompt?: { title?: string; text?: string } | false;
    /**
     * The items of UNA's member toolbar (`sys_toolbar_member`) this viewer gets in the apps, by name: the header
     * shows Notifications and Messages only while it has them (ui/molecules/header/header-element.js).
     */
    toolbar?: string[];
    operator?: boolean | number;
    moderator?: boolean | number;
    /** HTTP-like status of the user's page (503 = maintenance). */
    page_status?: number;
    badges?: any;
    profiles_count?: number;
    profiles_limit?: number;
    [key: string]: any;
};

/** `null`: not known yet (before seeding); `false`: guest; object: signed in. */
export type CurrentUserState = CurrentUser | false | null;

type CurrentUserStore = {
    currentUser: CurrentUserState;
    /**
     * Merge a partial user into the current one (skipped when deep-equal); falsy sets guest/unknown.
     * `requestedAt`: when the server request behind this update was sent (profile_info).
     */
    setCurrentUser: (userUpdate: Partial<CurrentUser> | false | null, options?: { requestedAt?: number | null }) => void;
    /** The messenger is open: the messages counted so far no longer show in the bubble. */
    markMessengerSeen: () => void;
};

const MESSENGER_SEEN_KEY = 'messenger:seen:';

function readMessengerSeen(userId: unknown): number {
    try {
        return Number(globalThis.localStorage?.getItem(MESSENGER_SEEN_KEY + userId)) || 0;
    } catch {
        return 0;
    }
}

function writeMessengerSeen(userId: unknown, value: number) {
    try {
        globalThis.localStorage?.setItem(MESSENGER_SEEN_KEY + userId, String(value));
    } catch {
        // Storage off: the mark lives for this run only.
    }
}

const getMessengerRaw = (user: any): number => Number(user?.counters?.bx_messenger_new_messages) || 0;

/**
 * The messenger bubble: UNA's count of talks with unread messages, or with
 * `messenger.clear_badge_on_visit` only those that got unread messages after the last messenger visit.
 */
export function getMessengerUnread(user: any): number {
    const raw = getMessengerRaw(user);
    if (!appSetting('messenger', 'clear_badge_on_visit')) return raw;
    return Math.max(0, raw - (Number(user?.messengerSeen) || 0));
}

/**
 * Web: page JSON from the server is enough to render guest UI before Zustand is seeded.
 * Logged-in pages still wait for currentUser (seeded on the client from data.user).
 */
export function isWebAuthReady(pageData: { user?: unknown } | null | undefined, currentUser: CurrentUserState): boolean {
    if (currentUser !== null) {
        return true;
    }
    if (Platform.OS !== 'web' || pageData == null) {
        return false;
    }
    return !pageData.user;
}

/**
 * Web-only: seed the global store from page props (call from useLayoutEffect in Root).
 * No-op on native (tabs bootstrap keeps currentUser === null).
 */
export function seedCurrentUserFromPageData(pageData: { user?: CurrentUser | null } | null | undefined): void {
    if (Platform.OS !== 'web' || pageData == null || typeof window === 'undefined') {
        return;
    }
    if (useCurrentUserStore.getState().currentUser !== null) {
        return;
    }
    useCurrentUserStore.getState().setCurrentUser(pageData.user ? pageData.user : false);
}

/*
 * Notifications bubble. Clearing it sets 0 at once and sends mark_as_read. A profile_info request
 * sent before the server stored that mark still returns the old count, so while mark_as_read is in
 * flight, and for requests sent before it finished, the count in the response is ignored.
 */
let notifClearsPending = 0;
let notifClearedAt = 0;

function isNotifCountStale(requestedAt?: number | null): boolean {
    return requestedAt != null && (notifClearsPending > 0 || requestedAt < notifClearedAt);
}

/** Notifications visited: the bubble goes to 0 here and on the server. */
export function clearNotifications() {
    const { currentUser, setCurrentUser } = useCurrentUserStore.getState();

    notifClearsPending++;
    setCurrentUser({
        notifications: 0,
        notificationsTs: Date.now(),
        counters: {
            ...(currentUser ? currentUser.counters : undefined),
            bx_notifications: 0,
        },
    });

    Promise.resolve(clearNotif())
        .catch(console.error)
        .finally(() => {
            notifClearsPending--;
            notifClearedAt = Date.now();
        });
}

export const useCurrentUserStore = create<CurrentUserStore>()((set, get) => ({
    currentUser: null, // Initial state

    // Setter function with deep comparison check using lodash's isEqual
    setCurrentUser: (userUpdate, options) => {
        const currentUser = get().currentUser;

        if (!userUpdate) {
            set({ currentUser: userUpdate as false | null });
            return;
        }

        // UNA's whole user (not a patch of ours) has no `menu` when the account can add no more profiles:
        // the one received before the limit was reached must not outlive it.
        if (userUpdate.profiles_count != null && !('menu' in userUpdate)) {
            userUpdate = { ...userUpdate, menu: undefined };
        }

        if (isNotifCountStale(options?.requestedAt)) {
            const kept = (currentUser || undefined)?.notifications ?? 0;
            userUpdate = { ...userUpdate, notifications: kept };
            if (userUpdate.counters != null) {
                userUpdate.counters = { ...userUpdate.counters, bx_notifications: kept };
            }
        }

        const hasCounters = userUpdate.counters != null;
        const nextNotifications = hasCounters
            ? (userUpdate.counters!.bx_notifications ?? 0)
            : (userUpdate.notifications ?? (currentUser || undefined)?.notifications ?? 0);

        const updatedUser = {
            ...currentUser, // Copy the current user object
            ...userUpdate,  // Merge the updates (e.g., notifications)
            notifications: nextNotifications,
        } as CurrentUser;

        if (appSetting('messenger', 'clear_badge_on_visit') && updatedUser.id) {
            const previous = currentUser || undefined;
            let seen = previous?.id == updatedUser.id && previous?.messengerSeen != null
                ? previous.messengerSeen
                : readMessengerSeen(updatedUser.id);
            // Talks were read since the visit: lower the mark so new ones show again.
            const raw = getMessengerRaw(updatedUser);
            if (raw < seen) {
                seen = raw;
                writeMessengerSeen(updatedUser.id, seen);
            }
            updatedUser.messengerSeen = seen;
        }
        // Only update if the objects are not deeply equal
        if (!isObjectsEqual(currentUser, updatedUser)) {
            set(() => ({ currentUser: updatedUser as CurrentUser }));
        }
    },

    markMessengerSeen: () => {
        const currentUser = get().currentUser;
        if (!currentUser || !currentUser.id || !appSetting('messenger', 'clear_badge_on_visit')) return;

        const raw = getMessengerRaw(currentUser);
        if (currentUser.messengerSeen === raw) return;

        writeMessengerSeen(currentUser.id, raw);
        const seenUser: CurrentUser = { ...currentUser, messengerSeen: raw };
        set(() => ({ currentUser: seenUser }));
    },
}));

export const useCurrentUser = () => {
    const currentUser = useCurrentUserStore((state) => state.currentUser);
    const setCurrentUser = useCurrentUserStore((state) => state.setCurrentUser);

    return { currentUser, setCurrentUser };
};

export const useCurrentUserNoCounters = () => {
    return useCurrentUserStore(
        useShallow((state) => {
            const u = state.currentUser;
            if (!u) return u; 
            const { counters, notifications, messengerSeen, ...brief } = u;
            return brief;
        })
    );
};