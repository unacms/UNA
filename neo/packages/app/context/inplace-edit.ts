'use client';
import { useEffect } from 'react';
import { create } from 'zustand';
import { setPref, usePref } from 'app/context/prefs';

/**
 * Edit mode of pages, for the operator (UNA's `sys_page_inplace_edit`): text, HTML and raw blocks the page marks
 * with `inplace_edit` show an Edit button and are edited where they are (components/elements/inplace-edit).
 *
 * The mode is the operator's preference (`inplaceEditMode`), kept between visits. The switch shows only while the
 * page on screen has a block it can edit: each such block counts itself here while it is mounted.
 */
type InplaceEditStore = {
    blocks: number;
    add: () => void;
    remove: () => void;
};

const useInplaceEditStore = create<InplaceEditStore>()((set) => ({
    blocks: 0,
    add: () => set((state) => ({ blocks: state.blocks + 1 })),
    remove: () => set((state) => ({ blocks: Math.max(0, state.blocks - 1) })),
}));

/** Count a block that can be edited in place while it is mounted. */
export function useInplaceEditBlock(enabled: boolean) {
    useEffect(() => {
        if (!enabled) return;
        useInplaceEditStore.getState().add();
        return () => useInplaceEditStore.getState().remove();
    }, [enabled]);
}

/** Whether the page on screen has a block that can be edited in place. */
export const useHasInplaceEditBlocks = () => useInplaceEditStore((s) => s.blocks > 0);

export const useInplaceEditMode = () => usePref('inplaceEditMode');
export const setInplaceEditMode = (on: boolean) => setPref('inplaceEditMode', on);
