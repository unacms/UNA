'use client';
import { createContext, useContext, useEffect } from 'react';
import { create } from 'zustand';
import { setPref, usePref } from 'app/context/prefs';
import { useCurrentUserStore } from 'app/context/user';

/**
 * Edit mode of pages, for the operator (UNA's `sys_page_inplace_edit`): text, HTML and raw blocks the page marks
 * with `inplace_edit` show an Edit button and are edited where they are (components/elements/inplace-edit).
 * A page that UNA sends with `inplace` (BxDolPage::getInplaceEditAPI) also lets the mode edit captions in place
 * (a pencil), move blocks, menu items and form fields, and open Studio's settings of a block, a menu, a menu item,
 * a form or a field.
 *
 * The mode is the operator's preference (`inplaceEditMode`), kept between visits. The switch shows only while the
 * page on screen has something it can edit: each such block or page counts itself here while it is mounted.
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

/** Count a block (or a page) that can be edited in place while it is mounted. */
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

/** What the edit mode may do on the page (UNA's `inplace` of the page: BxDolPage::getInplaceEditAPI). */
export type InplaceCaps = {
    text?: boolean;
    order?: boolean;
    /** The kinds whose Studio settings open: menu_item, menu, field, form, block. */
    settings?: string[];
};

export type InplacePage = {
    /** The page's URI, which the edit services take. */
    page: string;
    caps: InplaceCaps;
    /** The page's blocks by cell (`cell_<n>`), to move a block among its cell's blocks. */
    elements?: Record<string, any>;
};

/** The page on screen, when UNA lets the operator edit it (layouts.js provides it). */
export const InplacePageContext = createContext<InplacePage | null>(null);

/**
 * Whether the operator's edit mode is on, for the parts outside the page's own content (the header's site menu,
 * a section's tabs, the footer), which mark their menus for the overlay as the page's blocks do. UNA says per menu
 * whether the operator may edit it (`inplace`), so a mark needs both.
 */
export function useInplaceMarksOn(): boolean {
    const on = !!useInplaceEditMode();
    const operator = useCurrentUserStore((state) => !!(state.currentUser as { operator?: unknown } | null)?.operator);
    return on && operator;
}

/** The page's edit mode while it is on, else null. */
export function useInplacePage(): InplacePage | null {
    const page = useContext(InplacePageContext);
    const on = !!useInplaceEditMode();
    return on && page ? page : null;
}
