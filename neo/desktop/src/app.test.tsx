import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { act, cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const native = vi.hoisted(() => ({
    calls: [] as string[],
    getSession: vi.fn<() => Promise<unknown>>(),
    listSessions: vi.fn<() => Promise<unknown[]>>(async () => []),
    signOut: vi.fn<() => Promise<unknown>>(async () => null),
    tokenRefused: vi.fn<() => Promise<unknown>>(async () => null),
    /** Rust has no token for the session's requests any more (its refresh was refused) */
    over: false,
}));

vi.mock('./lib/native', async (importOriginal) => {
    const actual = await importOriginal<typeof import('./lib/native')>();
    return {
        ...actual,
        showWindow: vi.fn(async (evenHidden?: boolean) => {
            native.calls.push(evenHidden ? 'show even hidden' : 'show');
        }),
        getSession: vi.fn(() => {
            native.calls.push('session');
            return native.getSession();
        }),
        listSessions: vi.fn(() => native.listSessions()),
        signOut: vi.fn(() => {
            native.calls.push('sign out');
            return native.signOut();
        }),
        takeDeepLinks: vi.fn(async () => []),
        tokenRefused: vi.fn(() => {
            native.calls.push('token refused');
            return native.tokenRefused();
        }),
    };
});

// What sessionFetch does in the app once Rust has no token for the session (lib/api.ts): the
// request goes nowhere and the page hears the session is over.
vi.mock('./lib/api', async (importOriginal) => {
    const actual = await importOriginal<typeof import('./lib/api')>();
    const { createUnaApi } = await import('una-api');
    return {
        ...actual,
        makeApi: (session: Parameters<typeof actual.makeApi>[0], onRefused: Parameters<typeof actual.makeApi>[1]) =>
            native.over
                ? createUnaApi({
                      siteUrl: session.siteUrl,
                      fetch: async () => {
                          onRefused('over');
                          throw new actual.SessionOverError();
                      },
                  })
                : actual.makeApi(session, onRefused),
    };
});

import { App } from './app';
import { agentChatsStorageKey } from './features/agents/agents';
import { draftKey, localStorageBackend } from './lib/drafts';
import { cacheKey, cacheStore } from './lib/persist';
import { tabsStorageKey } from './lib/tabs';

/** What the app keeps of a network on this computer (lib/forget-network.ts): a draft of each of its profiles, its tabs, an agent chat and the cache. */
async function keepWorkOf(siteUrl: string, key: string) {
    const drafts = localStorageBackend();
    await drafts.set(draftKey(siteUrl, '7', 'feed'), { text: 'Unsent post', updatedAt: Date.now() });
    await drafts.set(draftKey(siteUrl, '9', 'message-new'), { text: 'Unsent message', updatedAt: Date.now() });
    localStorage.setItem(tabsStorageKey(key), '{"v":1,"tabs":[]}');
    localStorage.setItem(`${agentChatsStorageKey(key)}|7`, '{"v":1,"chats":[]}');
    const me = { account: { id: '1' }, active_profile_id: '7', profiles: [{ id: '7' }, { id: '9' }], roles: ['member'] };
    await cacheStore.set(cacheKey(key), { version: 1, savedAt: Date.now(), state: { mutations: [], queries: [{ queryKey: ['me'], queryHash: '["me"]', state: { data: me, status: 'success', dataUpdatedAt: Date.now() } }] } });
}

function keptOf(key: string): string[] {
    return Object.keys(localStorage).filter((k) => k.startsWith('una-draft:') || k === tabsStorageKey(key) || k.startsWith(agentChatsStorageKey(key)));
}

function renderApp() {
    const client = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    return render(
        <QueryClientProvider client={client}>
            <App />
        </QueryClientProvider>,
    );
}

beforeEach(() => {
    native.calls.length = 0;
    native.getSession.mockReset();
    native.listSessions.mockReset().mockResolvedValue([]);
    native.signOut.mockReset().mockResolvedValue(null);
    native.tokenRefused.mockReset().mockResolvedValue(null);
    native.over = false;
    localStorage.clear();
});
afterEach(async () => {
    cleanup();
    vi.unstubAllGlobals();
    // the app's cache store is one for the whole file
    for (const k of ['http://desktop.localhost:8090|1', 'http://desktop.localhost:8090|2']) await cacheStore.delete(cacheKey(k));
});

describe('a network its site signed out', () => {
    const makers = { siteUrl: 'http://desktop.localhost:8090', generation: 4, key: 'http://desktop.localhost:8090|1', siteName: 'UNA Makers', accountName: 'Andrey', needsSignIn: true };
    const list = [
        { key: makers.key, siteUrl: makers.siteUrl, siteName: 'UNA Makers', accountName: 'Andrey', active: true, needsSignIn: true },
        { key: 'http://network2.localhost:8092|1', siteUrl: 'http://network2.localhost:8092', siteName: 'Riverside Network', accountName: 'Andrey', active: false },
    ];

    it('stays in the list and opens as its sign-in screen, with its address filled in', async () => {
        native.getSession.mockResolvedValue(makers);
        native.listSessions.mockResolvedValue(list);
        renderApp();

        expect(await screen.findByRole('heading', { name: 'Sign in to UNA Makers again' })).toBeTruthy();
        expect(screen.getByText(/UNA Makers signed you out as Andrey\. Sign in again to keep using it here\./)).toBeTruthy();
        expect((screen.getByLabelText('Network address') as HTMLInputElement).value).toBe('http://desktop.localhost:8090');
        // the other networks are a click away
        expect(await screen.findByRole('button', { name: /Riverside Network/ })).toBeTruthy();
        expect(native.calls).not.toContain('sign out');
    });

    it('leaves the list only when the person signs out of it', async () => {
        native.getSession.mockResolvedValue(makers);
        native.listSessions.mockResolvedValue(list);
        renderApp();

        // pressed as soon as it is drawn: the app knows the session it shows by then
        fireEvent.click(await screen.findByRole('button', { name: 'Sign out of UNA Makers' }));
        await waitFor(() => expect(native.calls).toContain('sign out'));
        expect(await screen.findByRole('heading', { name: 'Sign in to your network' })).toBeTruthy();
    });

    it('keeps the work of a network signed out by its site, and forgets it when the person signs out', async () => {
        await keepWorkOf(makers.siteUrl, makers.key);
        native.getSession.mockResolvedValue(makers);
        native.listSessions.mockResolvedValue(list);
        renderApp();

        fireEvent.click(await screen.findByRole('button', { name: 'Sign out of UNA Makers' }));
        await waitFor(() => expect(native.calls).toContain('sign out'));
        // the drafts of both profiles, found in the saved cache (memory has none after the refusal)
        await waitFor(() => expect(keptOf(makers.key)).toEqual([]));
        expect(await cacheStore.get(cacheKey(makers.key))).toBeUndefined();
    });
});

describe('a first launch whose sign-in the site refuses', () => {
    const live = { siteUrl: 'http://desktop.localhost:8090', generation: 4, key: 'http://desktop.localhost:8090|1', siteName: 'UNA Makers', accountName: 'Andrey', needsSignIn: false };

    // refused before the page asked: getSession answers it as signed out ('a network its site signed out' above)

    it('asks to sign in again when it was refused after the page had the session', async () => {
        // the page had the session, then the refresh was refused: its requests go nowhere
        native.getSession.mockResolvedValue(live);
        native.over = true;
        native.tokenRefused.mockResolvedValue({ ...live, generation: 5, needsSignIn: true });
        await keepWorkOf(live.siteUrl, live.key);
        renderApp();

        expect(await screen.findByRole('heading', { name: 'Sign in to UNA Makers again' })).toBeTruthy();
        expect(screen.queryByText('Signing in…')).toBeNull();
        expect(native.calls).toContain('token refused');
        expect(native.calls).not.toContain('sign out');
        // signing in again finds the work as it was
        expect(keptOf(live.key)).toHaveLength(4);
        expect(await cacheStore.get(cacheKey(live.key))).toBeDefined();
    });
});

describe('reading the sign-in', () => {
    it('shows the window first, then says "Signing in…" until the session is known', async () => {
        let answer: (value: unknown) => void = () => undefined;
        native.getSession.mockReturnValue(new Promise((resolve) => (answer = resolve)));
        renderApp();

        const status = await screen.findByText('Signing in…');
        expect(status.getAttribute('role')).toBe('status');
        // nothing above it holds its announcement back
        expect(status.closest('[aria-busy="true"]')).toBeNull();
        await waitFor(() => expect(native.calls).toEqual(['show', 'session']));
        expect(screen.queryByRole('heading', { name: 'Sign in to your network' })).toBeNull();

        await act(async () => answer(null));
        expect(await screen.findByRole('heading', { name: 'Sign in to your network' })).toBeTruthy();
        expect(screen.queryByText('Signing in…')).toBeNull();
        expect(screen.queryByRole('alert')).toBeNull();
    });

    it('a keychain that refuses shows the alert with Try again over the sign-in form', async () => {
        native.getSession.mockRejectedValueOnce("UNA couldn't read your sign-in from the keychain: User canceled the operation");
        renderApp();

        const alert = await screen.findByRole('alert');
        expect(alert.textContent).toContain('UNA couldn’t read your sign-in from the keychain.');
        expect(alert.textContent).toContain('User canceled the operation');
        // the headline once (Rust's message starts with the same sentence)
        expect(alert.textContent?.match(/read your sign-in from the keychain/g)).toHaveLength(1);
        // started at login with the window closed, the alert must still be seen
        await waitFor(() => expect(native.calls).toContain('show even hidden'));
        expect(screen.getByLabelText('Network address')).toBeTruthy();

        // allowed this time: the read is tried again, and the alert goes
        native.getSession.mockResolvedValueOnce(null);
        fireEvent.click(screen.getByRole('button', { name: 'Try again' }));
        await waitFor(() => expect(screen.queryByRole('alert')).toBeNull());
        expect(native.calls.filter((c) => c === 'session')).toHaveLength(2);
        expect(screen.getByRole('heading', { name: 'Sign in to your network' })).toBeTruthy();
    });

    it('Try again stays where it is while it reads, and a second press waits for it', async () => {
        native.getSession.mockRejectedValueOnce('UNA couldn’t read your sign-in from the keychain: locked');
        renderApp();
        const button = await screen.findByRole('button', { name: 'Try again' });

        let answer: (value: unknown) => void = () => undefined;
        native.getSession.mockReturnValueOnce(new Promise((_, reject) => (answer = reject)));
        fireEvent.click(button);
        expect(button.getAttribute('aria-busy')).toBe('true');
        expect(button.getAttribute('aria-disabled')).toBe('true');
        fireEvent.click(button);
        expect(native.calls.filter((c) => c === 'session')).toHaveLength(2);

        const first = screen.getByRole('alert');
        await act(async () => answer('UNA couldn’t read your sign-in from the keychain: still locked'));
        const again = await screen.findByRole('alert');
        expect(again.textContent).toContain('still locked');
        // a new alert element, so the failed retry is announced again
        expect(again).not.toBe(first);
        expect(again.textContent).toContain('UNA still couldn’t read your sign-in');
        expect(screen.getByRole('button', { name: 'Try again' }).getAttribute('aria-busy')).toBeNull();
    });
});

describe('signing out of a network that is open', () => {
    const live = { siteUrl: 'http://desktop.localhost:8090', generation: 4, key: 'http://desktop.localhost:8090|1', siteName: 'UNA Makers', accountName: 'Andrey', needsSignIn: false };
    const other = { key: 'http://desktop.localhost:8090|2', siteUrl: live.siteUrl, siteName: 'UNA Makers', accountName: 'Maria', active: false };

    // the site is down: the network shows "could not load" with Sign out, its screens mounted
    function siteDown() {
        vi.stubGlobal('fetch', async () => new Response(JSON.stringify({ title: 'Down', status: 500 }), { status: 500, headers: { 'content-type': 'application/problem+json' } }));
    }

    it('forgets its tabs and agent chats once its screens are gone, and every draft of the site no other account has', async () => {
        siteDown();
        await keepWorkOf(live.siteUrl, live.key);
        // memory and the cache know no profile: the site's drafts all go
        await cacheStore.delete(cacheKey(live.key));
        native.getSession.mockResolvedValue(live);
        native.listSessions.mockResolvedValue([{ key: live.key, siteUrl: live.siteUrl, siteName: 'UNA Makers', accountName: 'Andrey', active: true }]);
        renderApp();

        fireEvent.click(await screen.findByRole('button', { name: 'Sign out' }));
        await waitFor(() => expect(native.calls).toContain('sign out'));
        await waitFor(() => expect(keptOf(live.key)).toEqual([]));
    });

    it('keeps the site’s drafts when the networks left can’t be read and no profile is known', async () => {
        siteDown();
        await keepWorkOf(live.siteUrl, live.key);
        await cacheStore.delete(cacheKey(live.key));
        native.getSession.mockResolvedValue(live);
        // the list loads at launch, then can't be read after the sign-out
        native.listSessions.mockImplementation(async () => {
            if (native.calls.includes('sign out')) throw new Error('keychain locked');
            return [{ key: live.key, siteUrl: live.siteUrl, siteName: 'UNA Makers', accountName: 'Andrey', active: true }];
        });
        renderApp();

        fireEvent.click(await screen.findByRole('button', { name: 'Sign out' }));
        await waitFor(() => expect(native.calls).toContain('sign out'));
        await waitFor(() => expect(localStorage.getItem(tabsStorageKey(live.key))).toBeNull());
        await act(async () => {
            await new Promise((r) => setTimeout(r, 20));
        });
        expect(keptOf(live.key).filter((k) => k.startsWith('una-draft:'))).toHaveLength(2);
    });

    it('keeps the site’s drafts while another account on it is signed in and no profile is known', async () => {
        siteDown();
        await keepWorkOf(live.siteUrl, live.key);
        await cacheStore.delete(cacheKey(live.key));
        native.getSession.mockResolvedValue(live);
        native.listSessions.mockResolvedValue([{ key: live.key, siteUrl: live.siteUrl, siteName: 'UNA Makers', accountName: 'Andrey', active: true }, other]);
        renderApp();

        fireEvent.click(await screen.findByRole('button', { name: 'Sign out' }));
        await waitFor(() => expect(native.calls).toContain('sign out'));
        await waitFor(() => expect(localStorage.getItem(tabsStorageKey(live.key))).toBeNull());
        await act(async () => {
            await new Promise((r) => setTimeout(r, 20));
        });
        expect(keptOf(live.key).filter((k) => k.startsWith('una-draft:'))).toHaveLength(2);
    });
});
