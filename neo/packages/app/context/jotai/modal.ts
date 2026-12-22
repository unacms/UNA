import { atom, useSetAtom, useAtomValue } from 'jotai';
import { getPageData } from 'app/lib/util';

import type { ReactNode } from 'react';

export type ModalState = {
    visible: boolean;
    loading: boolean;
    /** Page URL for `mode: 'url'`. */
    url: string;
    /** Web address-bar URL while the modal is open; empty → `url`. */
    historyUrl: string;
    /** Web: navigate here on close instead of restoring the previous URL (a post opened by a direct link). */
    closeUrl: string;
    /** Loaded page data; `'loading'` while fetching, `false` when none. */
    pageData: any;
    mode: 'url' | 'content';
    /** Rendered body for `mode: 'content'`. */
    content: ReactNode;
    title: ReactNode;
};

export const defaultModalState: ModalState = {
    visible: false,
    loading: false,
    url: '',
    historyUrl: '',
    closeUrl: '',
    pageData: false,
    mode: 'url',
    content: null,
    title: null,
};

export const modalAtom = atom<ModalState>(defaultModalState);

// Id of the latest open/close: a page request that finishes after the modal was closed
// (or another one opened) must not show it again.
let modalRequestId = 0;


export const openModalByUrlAtom = atom(
    null,
    async (_get, set, url: string | undefined, historyUrl: string = '', options: { closeUrl?: string } = {}) => {
        if (!url) return;
        const closeUrl = options?.closeUrl || '';
        const requestId = ++modalRequestId;

        set(modalAtom, {
            visible: true,
            loading: true,
            url,
            historyUrl,
            closeUrl,
            pageData: 'loading',
            mode: 'url',
            content: null,
            title: null,
        });

        try {
            const sResponse = await getPageData(url, false);
            if (requestId !== modalRequestId) return;
            set(modalAtom, {
                visible: true,
                loading: false,
                url,
                historyUrl,
                closeUrl,
                pageData: sResponse?.data || false,
                mode: 'url',
                content: null,
                title: null,
            });
        } catch {
            if (requestId !== modalRequestId) return;
            set(modalAtom, defaultModalState);
        }
    }
);

export const openModalWithContentAtom = atom(
    null,
    (_get, set, payload: { content: ReactNode; title?: ReactNode }) => {
        if (!payload?.content) return;
        modalRequestId++;
        set(modalAtom, {
            ...defaultModalState,
            visible: true,
            mode: 'content',
            content: payload.content,
            title: payload.title ?? null,
        });
    }
);

export const closeModalAtom = atom(
    null,
    (_get, set) => {
        modalRequestId++;
        set(modalAtom, defaultModalState);
    }
);


export const useModal = () => useAtomValue(modalAtom);
export const useOpenModalByUrl = () => useSetAtom(openModalByUrlAtom);
export const useOpenModalWithContent = () => useSetAtom(openModalWithContentAtom);
export const useCloseModal = () => useSetAtom(closeModalAtom);