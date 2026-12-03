/**
 * Signing out of a network forgets what the app kept of it on this computer: what was read
 * (the offline cache), the drafts of its profiles, its open tabs, its open agent chats and the
 * task contexts unfolded in its sidebar. A session the site refused keeps all of it: the person
 * signs in again and finds their work (App's refusedIn never calls this).
 *
 * What is the person's own and kept app-wide (the theme, widths, recent hashtags) and what is
 * the site's (its branding) stays.
 */
import type { Schema } from 'una-api';

import { agentChatsStorageKey } from '../features/agents/agents';
import { type DraftStore, draftStore } from './drafts';
import { cacheKey, cacheStore, type KeyValueStore, removeCache } from './persist';
import { tabsStorageKey } from './tabs';

export type ForgetNetwork = {
    /** The session's key (`site|account`). */
    key: string;
    siteUrl: string;
    /** The account's profiles, where the app knew them; else read from the saved cache. */
    profileIds: string[];
    /** Another account on this site is still signed in: what is kept per site stays. */
    siteShared: boolean;
};

/** The site's address as keys are made of it. */
function siteOf(siteUrl: string): string {
    return siteUrl.replace(/\/+$/, '');
}

/** The account's profiles in GET /me, the acting one first. */
export function profileIdsOf(me: unknown): string[] {
    if (!me || typeof me !== 'object') return [];
    const m = me as Partial<Schema<'Me'>>;
    const ids = [m.active_profile_id, ...(Array.isArray(m.profiles) ? m.profiles.map((p) => p?.id) : [])];
    return [...new Set(ids.filter((id): id is string => typeof id === 'string' && id !== ''))];
}

/** The profiles in the account (`me`) the network's saved cache holds: after a refusal memory has none. */
export async function savedProfileIds(store: KeyValueStore, sessionKey: string): Promise<string[]> {
    try {
        const saved = (await store.get(cacheKey(sessionKey))) as { state?: { queries?: { queryKey?: unknown[]; state?: { data?: unknown } }[] } } | undefined;
        const me = saved?.state?.queries?.find((q) => Array.isArray(q.queryKey) && q.queryKey.length === 1 && q.queryKey[0] === 'me');
        return profileIdsOf(me?.state?.data);
    } catch {
        return [];
    }
}

/** Every localStorage key with this start; a storage that can't be read has none. */
function storedKeys(storage: Storage, prefix: string): string[] {
    const out: string[] = [];
    try {
        for (let i = 0; i < storage.length; i++) {
            const k = storage.key(i);
            if (k?.startsWith(prefix)) out.push(k);
        }
    } catch {
        // nothing to read
    }
    return out;
}

function remove(storage: Storage, key: string): void {
    try {
        storage.removeItem(key);
    } catch {
        // nothing kept there
    }
}

/**
 * Forget a network signed out of. Run it once the network's screens are gone: a draft box
 * saves what it holds as it closes, and the tabs and chats save as they change.
 */
export async function forgetNetwork(
    f: ForgetNetwork,
    {
        drafts = draftStore(),
        cache = cacheStore,
        storage = typeof localStorage === 'undefined' ? null : localStorage,
    }: { drafts?: DraftStore; cache?: KeyValueStore; storage?: Storage | null } = {},
): Promise<void> {
    const site = siteOf(f.siteUrl);
    const profileIds = f.profileIds.length ? f.profileIds : await savedProfileIds(cache, f.key);
    await removeCache(cache, f.key).catch(() => undefined);

    if (storage) {
        remove(storage, tabsStorageKey(f.key));
        for (const k of storedKeys(storage, `${agentChatsStorageKey(f.key)}|`)) remove(storage, k);
        if (!f.siteShared) {
            for (const k of storedKeys(storage, 'sidebar-task-contexts-open:')) {
                if (siteOf(k.slice('sidebar-task-contexts-open:'.length)) === site) remove(storage, k);
            }
        }
    }

    // a draft saved as its box closed is written by now; then the profiles' drafts go. With no
    // profile known, every draft of the site goes, unless another account on it has its own.
    await drafts.settled();
    const prefixes = profileIds.length ? profileIds.map((id) => `${site}|${id}|`) : f.siteShared ? [] : [`${site}|`];
    for (const prefix of prefixes) {
        const kept = await drafts.list(prefix).catch(() => [] as [string, unknown][]);
        await Promise.all(kept.map(([k]) => drafts.delete(k).catch(() => undefined)));
    }
}
