import { QueryClient } from '@tanstack/react-query';
import { beforeEach, describe, expect, it } from 'vitest';

import { agentChatsStorageKey } from '../features/agents/agents';
import { type Draft, type DraftBackend, draftKey, DraftStore, localStorageBackend } from './drafts';
import { forgetNetwork, profileIdsOf, savedProfileIds } from './forget-network';
import { cacheKey, memoryStore, snapshot } from './persist';
import { tabsStorageKey } from './tabs';

const site = 'https://makers.example';
const key = `${site}|1`;
// another account on the same site, and another site
const otherKey = `${site}|2`;
const elsewhere = 'https://riverside.example';

const me = (active: string, ...more: string[]) => ({ account: { id: '1' }, active_profile_id: active, profiles: [active, ...more].map((id) => ({ id })), roles: ['member'] });

function keep(store: DraftStore, siteUrl: string, profileId: string, text: string) {
    return store.set(draftKey(siteUrl, profileId, 'feed'), { text });
}

async function drafted(store: DraftStore): Promise<string[]> {
    return (await store.list('')).map(([k]) => k).sort();
}

async function savedCache(sessionKey: string, data: unknown) {
    const cache = memoryStore();
    const client = new QueryClient();
    client.setQueryData(['me'], data);
    client.setQueryData(['feed', 'home'], { pages: [], pageParams: [] });
    await cache.set(cacheKey(sessionKey), snapshot(client));
    return cache;
}

beforeEach(() => localStorage.clear());

describe('the profiles of an account', () => {
    it('are the acting one and the others, each once', () => {
        expect(profileIdsOf(me('7', '9', '7'))).toEqual(['7', '9']);
        expect(profileIdsOf(undefined)).toEqual([]);
        expect(profileIdsOf({ active_profile_id: 3 })).toEqual([]);
    });

    it('are read from the saved cache when memory has none (a refused session)', async () => {
        const cache = await savedCache(key, me('7', '9'));
        expect(await savedProfileIds(cache, key)).toEqual(['7', '9']);
        expect(await savedProfileIds(cache, otherKey)).toEqual([]);
    });
});

describe('signing out of a network', () => {
    it('forgets its drafts, tabs, agent chats, task contexts and cache, and nothing of the others', async () => {
        const drafts = new DraftStore(localStorageBackend());
        await keep(drafts, site, '7', 'mine');
        await keep(drafts, site, '9', 'my other profile');
        await keep(drafts, site, '8', 'the other account');
        await keep(drafts, elsewhere, '7', 'another site');
        localStorage.setItem(tabsStorageKey(key), '{}');
        localStorage.setItem(tabsStorageKey(otherKey), '{}');
        localStorage.setItem(`${agentChatsStorageKey(key)}|7`, '{}');
        localStorage.setItem(`${agentChatsStorageKey(key)}|9`, '{}');
        // account 12 starts like account 1
        localStorage.setItem(`${agentChatsStorageKey(`${site}|12`)}|7`, '{}');
        localStorage.setItem(`sidebar-task-contexts-open:${site}/`, '3');
        localStorage.setItem(`sidebar-task-contexts-open:${elsewhere}`, '4');
        localStorage.setItem('una-theme', 'dark');
        const cache = await savedCache(key, me('7', '9'));
        await cache.set(cacheKey(otherKey), { kept: true });

        await forgetNetwork({ key, siteUrl: `${site}/`, profileIds: ['7', '9'], siteShared: false }, { drafts, cache, storage: localStorage });

        expect(await drafted(drafts)).toEqual([draftKey(elsewhere, '7', 'feed'), draftKey(site, '8', 'feed')].sort());
        // drafts are listed above
        const stored = Object.keys(localStorage).filter((k) => !k.startsWith('una-draft:'));
        expect(stored.sort()).toEqual([tabsStorageKey(otherKey), `${agentChatsStorageKey(`${site}|12`)}|7`, `sidebar-task-contexts-open:${elsewhere}`, 'una-theme'].sort());
        expect(cache.keys()).toEqual([cacheKey(otherKey)]);
    });

    it('keeps what is kept per site while another account on it is signed in', async () => {
        localStorage.setItem(`sidebar-task-contexts-open:${site}`, '3');
        await forgetNetwork({ key, siteUrl: site, profileIds: ['7'], siteShared: true }, { drafts: new DraftStore(localStorageBackend()), cache: memoryStore(), storage: localStorage });
        expect(localStorage.getItem(`sidebar-task-contexts-open:${site}`)).toBe('3');
    });

    it('finds the profiles in the saved cache after a refusal', async () => {
        const drafts = new DraftStore(localStorageBackend());
        await keep(drafts, site, '9', 'my other profile');
        await keep(drafts, site, '8', 'the other account');
        const cache = await savedCache(key, me('7', '9'));

        await forgetNetwork({ key, siteUrl: site, profileIds: [], siteShared: true }, { drafts, cache, storage: localStorage });

        expect(await drafted(drafts)).toEqual([draftKey(site, '8', 'feed')]);
        expect(cache.keys()).toEqual([]);
    });

    it('with no profile known, forgets the site’s drafts only when no other account is on it', async () => {
        const drafts = new DraftStore(localStorageBackend());
        await keep(drafts, site, '7', 'mine');
        await keep(drafts, elsewhere, '7', 'another site');

        await forgetNetwork({ key, siteUrl: site, profileIds: [], siteShared: true }, { drafts, cache: memoryStore(), storage: localStorage });
        expect(await drafted(drafts)).toHaveLength(2);

        await forgetNetwork({ key, siteUrl: site, profileIds: [], siteShared: false }, { drafts, cache: memoryStore(), storage: localStorage });
        expect(await drafted(drafts)).toEqual([draftKey(elsewhere, '7', 'feed')]);
    });

    it('waits for a draft still being written (a box saving as it closed)', async () => {
        // a backend whose writes finish only when told
        const map = new Map<string, Draft>();
        const held: (() => void)[] = [];
        const slow: DraftBackend = {
            get: async (k) => map.get(k),
            set: (k, d) =>
                new Promise((resolve) => {
                    held.push(() => {
                        map.set(k, d);
                        resolve();
                    });
                }),
            delete: async (k) => void map.delete(k),
            entries: async () => [...map.entries()],
        };
        const drafts = new DraftStore(slow);
        const writing = keep(drafts, site, '7', 'typed just before signing out');

        const forgetting = forgetNetwork({ key, siteUrl: site, profileIds: ['7'], siteShared: false }, { drafts, cache: memoryStore(), storage: localStorage });
        // the write lands well after the sign-out started
        await new Promise((r) => setTimeout(r, 20));
        held.forEach((finish) => finish());
        await Promise.all([writing, forgetting]);

        expect([...map.keys()]).toEqual([]);
    });
});
