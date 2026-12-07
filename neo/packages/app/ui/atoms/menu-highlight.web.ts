import { useCallback, useRef } from 'react';

/** The list class the highlight's CSS hangs on (design/styles/global.web.css). */
export const MENU_HIGHLIGHT_CLASS = 'neo-menu-highlight';

/**
 * The same highlight for a bar of tabs (the header's main menu), whose row places children of its own: this class
 * leaves the children's positions alone. The row itself has to be positioned.
 */
export const MENU_HIGHLIGHT_BAR_CLASS = 'neo-menu-highlight-bar';

const INTERACTIVE = 'a, [tabindex]';

/**
 * One highlight that slides under a menu's items to the one under the pointer, or the one focused from the
 * keyboard, as UNA's popup menus do (bx_menu_highlight). Returns a ref for the list, whose children are the items;
 * the list also needs MENU_HIGHLIGHT_CLASS (or MENU_HIGHLIGHT_BAR_CLASS). Touch has no hover: taps don't move it. When the list's rows or its
 * width change under a lit item (a group opens, another closes above it), the highlight is put back on that item
 * at once, as the item itself moved. Native has no hover and gets a no-op (menu-highlight.ts).
 */
export function useMenuHighlight() {
    // The lists it is on (a sectioned menu has one per section), each with what takes it off again. A ref passed
    // through View is called with null when its list unmounts, without saying which, and what the callback returns
    // is dropped there: so a null drops the lists that have left the page.
    const attached = useRef<Map<HTMLElement, () => void> | null>(null);

    return useCallback((node: unknown) => {
        const lists = (attached.current ??= new Map<HTMLElement, () => void>());
        const list = node as HTMLElement | null;
        if (!list) {
            // Once React has removed the unmounted nodes.
            queueMicrotask(() => {
                lists.forEach((detach, mounted) => {
                    if (mounted.isConnected) return;
                    detach();
                    lists.delete(mounted);
                });
            });
            return;
        }
        if (typeof list.addEventListener !== 'function') return;
        lists.get(list)?.();

        const SKIP_SELECTOR = '.neo-menu-no-highlight, .neo-menu-destructive, .neo-menu-current, .bg-accent, [aria-current="page"], [aria-checked="true"]';

        // The item's interactive row surface inside this list: when a row's `.group` surface sits inside
        // nested wrappers (e.g. ElementMenu -> View -> depth View -> NeoButtonLink -> PressTransition -> NeoButton),
        // target that `.group` directly so the glider matches the exact 12px rounded row box instead of a 0px outer View.
        const itemOf = (target: EventTarget | null) => {
            const start = target instanceof HTMLElement ? target : null;
            if (!start || start.closest('.neo-menu-no-highlight')) return null;
            const nested = start.closest('.neo-menu-highlight');
            if (nested && nested !== list && list.contains(nested)) return null;

            const group = start.closest<HTMLElement>('.group');
            if (group && group !== list && list.contains(group) && group.closest('.neo-menu-highlight') === list) {
                if (group.matches(SKIP_SELECTOR) || group.querySelector(SKIP_SELECTOR)) return null;
                return group.matches(INTERACTIVE) || group.closest(INTERACTIVE) || group.querySelector(INTERACTIVE) ? group : null;
            }

            let el: HTMLElement | null = start;
            while (el && el.parentElement !== list) el = el.parentElement;
            if (!el || el.matches(SKIP_SELECTOR) || el.querySelector(SKIP_SELECTOR)) return null;
            return el.matches(INTERACTIVE) || el.querySelector(INTERACTIVE) ? el : null;
        };

        // The item the highlight is on, to put it back there when the list changes around it.
        let lit: HTMLElement | null = null;

        const move = (item: HTMLElement, inPlace = false) => {
            lit = item;
            // The item's own surface (a link, depth wrapper, or PressTransition holds it) gives the box and the corners.
            const surface = item.matches('.group')
                ? item
                : (item.querySelector<HTMLElement>(':scope > .group, :scope > * > .group, .neo-btn.group, .group') ?? item);
            const listBox = list.getBoundingClientRect();
            const box = surface.getBoundingClientRect();
            // The first item it lights fades in where it is (`-jump` transitions only the opacity), later ones slide
            // to theirs. One that follows its item (`inPlace`) is there at once, as the item is.
            const jump = inPlace || !list.classList.contains('neo-menu-highlight-on');
            list.classList.toggle('neo-menu-highlight-jump', jump);
            // Boxes are on screen, so scaled while the menu grows in: back to the list's own pixels. offsetWidth is a
            // whole number, so a list 189.8px wide is under a pixel off it without being scaled: taking that for a
            // scale would put the highlight further off its item the lower the item is.
            const scale = list.offsetWidth && Math.abs(listBox.width - list.offsetWidth) >= 1 ? listBox.width / list.offsetWidth : 1;
            list.style.setProperty('--neo-menu-highlight-x', `${(box.left - listBox.left) / scale - list.clientLeft}px`);
            list.style.setProperty('--neo-menu-highlight-y', `${(box.top - listBox.top) / scale - list.clientTop}px`);
            list.style.setProperty('--neo-menu-highlight-w', `${box.width / scale}px`);
            list.style.setProperty('--neo-menu-highlight-h', `${box.height / scale}px`);
            list.style.setProperty('--neo-menu-highlight-r', getComputedStyle(surface).borderRadius);
            if (jump) {
                // Laid out at its first item before it shows: otherwise the next move, which ends the jump, doesn't slide.
                list.getBoundingClientRect();
                list.classList.add('neo-menu-highlight-on');
            }
        };
        const hide = () => {
            lit = null;
            list.classList.remove('neo-menu-highlight-on');
        };

        // Rows added or removed, or a list that got wider or narrower: the lit item has another box now, and
        // neither the pointer nor the focus moved to say so.
        const follow = () => {
            if (!lit || !list.classList.contains('neo-menu-highlight-on')) return;
            if (list.contains(lit)) move(lit, true);
            else hide();
        };
        const rowsObserver = typeof MutationObserver === 'function' ? new MutationObserver(follow) : null;
        rowsObserver?.observe(list, { childList: true });
        const sizeObserver = typeof ResizeObserver === 'function' ? new ResizeObserver(follow) : null;
        sizeObserver?.observe(list);

        const onPointerOver = (event: PointerEvent) => {
            if (event.pointerType === 'touch') return;
            const item = itemOf(event.target);
            if (item) move(item);
            else if (event.target instanceof HTMLElement && (event.target.closest(SKIP_SELECTOR) || event.target.closest('.neo-menu-highlight') !== list)) hide();
        };
        const onFocusIn = (event: FocusEvent) => {
            const target = event.target as HTMLElement | null;
            const item = itemOf(target);
            if (item && target?.matches(':focus-visible')) move(item);
            else if (target?.closest(SKIP_SELECTOR)) hide();
        };
        const onFocusOut = (event: FocusEvent) => {
            if (!(event.relatedTarget instanceof Node) || !list.contains(event.relatedTarget)) hide();
        };

        list.addEventListener('pointerover', onPointerOver);
        list.addEventListener('pointerleave', hide);
        list.addEventListener('focusin', onFocusIn);
        list.addEventListener('focusout', onFocusOut);
        lists.set(list, () => {
            rowsObserver?.disconnect();
            sizeObserver?.disconnect();
            list.removeEventListener('pointerover', onPointerOver);
            list.removeEventListener('pointerleave', hide);
            list.removeEventListener('focusin', onFocusIn);
            list.removeEventListener('focusout', onFocusOut);
        });
    }, []);
}
