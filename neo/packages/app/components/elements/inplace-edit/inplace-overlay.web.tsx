import { useCallback, useEffect, useRef, useState, type KeyboardEvent as ReactKeyboardEvent, type PointerEvent as ReactPointerEvent } from 'react';
import { createPortal } from 'react-dom';
import { useTranslation } from 'react-i18next';
import { Icon } from 'app/ui/atoms/icon';
import { useInplacePage, type InplacePage } from 'app/context/inplace-edit';
import { useMenuDataStore } from 'app/context/menu-data';
import { useRouter } from 'app/lib/hooks/router';
import {
    InplaceFormDialog,
    canInplaceSettings,
    inplaceSettingsWindow,
    inplaceTextWindow,
    reloadInplacePage,
    saveInplaceOrder,
    type InplaceTarget,
    type InplaceWindow,
} from './inplace-edit-parts';
import { INPLACE_CONTENT_EVENT } from './inplace-marks';

/**
 * The edit mode over the page, on the web, as on UNA's site (BxDolPageInplaceEdit.js): what the page marks
 * (inplace-marks) shows, under the pointer, an outline and
 * - the pencil's bar at a text (a block's title, the page's heading, a menu item's title or description, a field's
 *   caption) or at the top end corner of a block's content the operator edits in place;
 * - the object's bar on the start side of a form's field, a menu item or a block: the grip it is dragged by to
 *   another place among its own, the settings of it (Studio's window, as a form) and of the whole menu or form.
 * The page itself is drawn as it always is.
 */

type Rect = { left: number; top: number; right: number; bottom: number };

type TextHover = {
    el: HTMLElement;
    rect: Rect;
    /** a caption, or the content of a block (`i`: its id) */
    content?: string;
    target?: InplaceTarget;
};

type Settings = { kind: string; target: InplaceTarget; label: string };

type MoveKind = 'field' | 'item' | 'block';

type Move = {
    kind: MoveKind;
    el: HTMLElement;
    siblings: HTMLElement[];
    movable: boolean;
    settings: Settings | null;
    whole: (Settings & { el: HTMLElement }) | null;
};

type Drag = { move: Move; line: Rect | null; index: number };

const HIDE_MS = 400;
const BAR = 28;

function textRect(el: Element): Rect | null {
    let rect: Rect | null = null;
    const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    const range = document.createRange();
    for (let node = walker.nextNode(); node; node = walker.nextNode()) {
        if (!node.nodeValue?.trim()) continue;
        range.selectNodeContents(node);
        const r = range.getBoundingClientRect();
        if (r.width < 3 || r.height < 3) continue;
        const parent = node.parentElement;
        if (parent?.closest('.sr-only')) continue;
        rect = rect
            ? { left: Math.min(rect.left, r.left), top: Math.min(rect.top, r.top), right: Math.max(rect.right, r.right), bottom: Math.max(rect.bottom, r.bottom) }
            : { left: r.left, top: r.top, right: r.right, bottom: r.bottom };
    }
    return rect;
}

function boxRect(el: Element): Rect {
    const r = el.getBoundingClientRect();
    return { left: r.left, top: r.top, right: r.right, bottom: r.bottom };
}

function isIn(r: Rect, x: number, y: number, pad: number) {
    return x >= r.left - pad && x <= r.right + pad && y >= r.top - pad && y <= r.bottom + pad;
}

const norm = (s: string) => s.replace(/\s+/g, ' ').trim();

/** The element of the container's text that reads exactly so (an item's title, a field's caption). */
function findText(container: Element, text: string): HTMLElement | null {
    const wanted = norm(text);
    if (!wanted) return null;
    const walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT);
    for (let node = walker.nextNode(); node; node = walker.nextNode()) {
        const parent = node.parentElement;
        if (parent && norm(node.nodeValue || '') === wanted && !parent.closest('.sr-only')) return parent;
    }
    return null;
}

function parseTarget(value: string | null): InplaceTarget | null {
    if (!value) return null;
    try {
        return JSON.parse(value);
    } catch {
        return null;
    }
}

/** The text the pointer is at, else the content of a block edited in place. */
function getTextHover(el: HTMLElement, x: number, y: number): TextHover | null {
    if (el.closest('[data-inplace-ui], [data-inplace-window]')) return null;

    const own = el.closest<HTMLElement>('[data-inplace-text]');
    if (own) {
        const target = parseTarget(own.getAttribute('data-inplace-text'));
        const rect = textRect(own);
        if (target && rect && isIn(rect, x, y, 4)) return { el: own, rect, target };
    }

    const item = el.closest<HTMLElement>('[data-inplace-item]');
    const menu = item?.closest<HTMLElement>('[data-inplace-menu]');
    if (item && menu) {
        const edits = (item.getAttribute('data-inplace-edits') || '').split(',');
        for (const f of ['title', 'info']) {
            if (!edits.includes(f)) continue;
            const node = findText(item, item.getAttribute('data-inplace-' + f) || '');
            const rect = node ? textRect(node) : null;
            if (node && rect && isIn(rect, x, y, 4))
                return { el: node, rect, target: { t: 'menu', n: menu.getAttribute('data-inplace-menu') || '', i: item.getAttribute('data-inplace-item') || '', f } };
        }
    }

    const field = el.closest<HTMLElement>('[data-inplace-field]');
    if (field && field.getAttribute('data-inplace-caption')) {
        const node = findText(field, field.getAttribute('data-inplace-caption') || '');
        const rect = node ? textRect(node) : null;
        if (node && rect && isIn(rect, x, y, 4))
            return { el: node, rect, target: { t: 'form', i: field.getAttribute('data-inplace-field') || '' } };
    }

    const content = el.closest<HTMLElement>('[data-inplace-content]');
    if (content && content.offsetParent !== null) return { el: content, rect: boxRect(content), content: content.getAttribute('data-inplace-content') || '' };

    return null;
}

/** The block's cell in the page's data, and the blocks of that cell on the screen, in their order. */
function blockSiblings(page: InplacePage, id: string): { cell: string; els: HTMLElement[] } | null {
    for (const [cell, blocks] of Object.entries(page.elements || {})) {
        if (!blocks || typeof blocks !== 'object') continue;
        const ids = Object.values(blocks as Record<string, any>).map((b) => String(b?.id ?? ''));
        if (!ids.includes(id)) continue;
        const els = ids
            .map((bid) => document.querySelector<HTMLElement>(`[data-inplace-block="${CSS.escape(bid)}"]`))
            .filter((e): e is HTMLElement => !!e && e.offsetParent !== null);
        return { cell, els };
    }
    return null;
}

/** A menu's items of its first level, in their order: not those of a menu inside it, nor an item's own items. */
function menuItems(menu: HTMLElement): HTMLElement[] {
    return [...menu.querySelectorAll<HTMLElement>('[data-inplace-item]')].filter((item) => {
        // An item the menu keeps in its place (the header's Home) is neither moved nor counted among the others.
        if (item.closest('[data-inplace-menu]') !== menu || item.hasAttribute('data-inplace-fixed')) return false;
        const outer = item.parentElement?.closest<HTMLElement>('[data-inplace-item]');
        return !outer || !menu.contains(outer);
    });
}

/**
 * The flex or grid box the siblings are laid out in and, for each, the child of that box it is in: a move is shown by
 * the children's CSS order, as React keeps the elements where it put them. Null when they share no such box.
 */
function orderBox(siblings: HTMLElement[]): { box: HTMLElement; items: HTMLElement[] } | null {
    const first = siblings[0];
    let box = first?.parentElement ?? null;
    while (box && !siblings.every((s) => box!.contains(s) && s !== box)) box = box.parentElement;
    if (!box || !/flex|grid/.test(getComputedStyle(box).display)) return null;
    const items = siblings.map((s) => {
        let node = s;
        while (node.parentElement && node.parentElement !== box) node = node.parentElement;
        return node;
    });
    return new Set(items).size === items.length ? { box, items } : null;
}

/** The children of a box in the order they are shown. */
function shownChildren(box: HTMLElement): HTMLElement[] {
    const children = [...box.children].filter((c): c is HTMLElement => c instanceof HTMLElement);
    const at = (c: HTMLElement) => Number(getComputedStyle(c).order) || 0;
    return children.map((c, i) => ({ c, i, o: at(c) })).sort((a, b) => a.o - b.o || a.i - b.i).map((x) => x.c);
}

/** A box whose children a move put in another order (showOrder). */
const ORDERED = 'data-inplace-ordered';

/** The siblings in the order they are shown: a move shown earlier changed it without changing the page's elements. */
function inShownOrder(siblings: HTMLElement[]): HTMLElement[] {
    // Only a box a move reordered is read: this runs on every pointer move.
    if (siblings.length < 2 || !document.querySelector(`[${ORDERED}]`)) return siblings;
    const place = orderBox(siblings);
    if (!place || !place.box.hasAttribute(ORDERED)) return siblings;
    const shown = shownChildren(place.box);
    return siblings.map((s, i) => ({ s, at: shown.indexOf(place.items[i] as HTMLElement) })).sort((a, b) => a.at - b.at).map((x) => x.s);
}

/**
 * Shows the siblings in their new order at once, in the places they take among the box's children. Returns what puts
 * them back, or null when they can't be shown so.
 */
function showOrder(siblings: HTMLElement[], next: HTMLElement[]): (() => void) | null {
    const place = orderBox(siblings);
    if (!place) return null;
    const lifted = (s: HTMLElement) => place.items[siblings.indexOf(s)] as HTMLElement;
    const shown = shownChildren(place.box);
    const before = shown.map((c) => c.style.order);
    const mine = new Set(place.items);
    const queue = next.map(lifted);
    const result = shown.map((c) => (mine.has(c) ? (queue.shift() as HTMLElement) : c));
    const wasOrdered = place.box.hasAttribute(ORDERED);
    result.forEach((c, i) => {
        c.style.order = String(i);
    });
    place.box.setAttribute(ORDERED, '');
    return () => {
        shown.forEach((c, i) => {
            c.style.order = before[i] ?? '';
        });
        if (!wasOrdered) place.box.removeAttribute(ORDERED);
    };
}

/** A saved order the page's data doesn't have yet: kept on the screen until the data, loaded again, draws it. */
type SavedOrder = { kind: MoveKind; scope: string; keys: string[] };

function keyFor(kind: MoveKind, el: HTMLElement) {
    if (kind === 'field') return el.getAttribute('data-inplace-field') || '';
    if (kind === 'item') return el.getAttribute('data-inplace-item') || '';
    return el.getAttribute('data-inplace-block') || '';
}

const inPageOrder = (els: HTMLElement[]) => [...els].sort((a, b) => (a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1));

/** The lists on the screen that a saved order is for: a menu may be drawn twice (the header's bar and More). */
function savedOrderLists(saved: SavedOrder): HTMLElement[][] {
    const inKeys = (el: HTMLElement) => saved.keys.includes(keyFor(saved.kind, el));
    const byParent = (els: HTMLElement[]) => {
        const groups = new Map<Element | null, HTMLElement[]>();
        for (const el of els) groups.set(el.parentElement, [...(groups.get(el.parentElement) || []), el]);
        return [...groups.values()];
    };
    if (saved.kind === 'block') {
        const els = saved.keys
            .map((id) => document.querySelector<HTMLElement>(`[data-inplace-block="${CSS.escape(id)}"]`))
            .filter((el): el is HTMLElement => !!el);
        return [inPageOrder(els)];
    }
    if (saved.kind === 'field') {
        const els = [...document.querySelectorAll<HTMLElement>(`[data-inplace-field][data-inplace-display="${CSS.escape(saved.scope)}"]`)];
        return byParent(els.filter(inKeys));
    }
    const lists: HTMLElement[][] = [];
    for (const menu of document.querySelectorAll<HTMLElement>(`[data-inplace-menu="${CSS.escape(saved.scope)}"]`)) {
        const items = menuItems(menu).filter(inKeys);
        const near = byParent(items).filter((group) => group.length > 1);
        lists.push(...(near.length ? near : [items]));
    }
    return lists;
}

/**
 * Draws a saved order again on the lists that show it: the page's own order where its data has it (true), else the
 * saved one over it. React may have drawn other items in the elements a move reordered (a list keyed by place), so
 * the order is always put by the items' keys.
 */
function applySavedOrder(saved: SavedOrder): boolean {
    let fresh = true;
    for (const list of savedOrderLists(saved)) {
        if (list.length < 2) continue;
        const place = orderBox(list);
        if (!place) continue;
        if (place.box.hasAttribute(ORDERED)) {
            for (const child of place.box.children) (child as HTMLElement).style.order = '';
            place.box.removeAttribute(ORDERED);
        }
        const natural = inPageOrder(list);
        const want = [...natural].sort((a, b) => saved.keys.indexOf(keyFor(saved.kind, a)) - saved.keys.indexOf(keyFor(saved.kind, b)));
        if (want.some((el, i) => el !== natural[i])) {
            fresh = false;
            showOrder(natural, want);
        }
    }
    return fresh;
}

/** Load again the data of what was moved: the menus loaded apart from the page (header, footer) and the page. */
function refreshMenus(object: string) {
    const { menus, fetchMenu } = useMenuDataStore.getState();
    for (const key of Object.keys(menus)) {
        let named: unknown = key;
        if (key.startsWith('{')) {
            try {
                named = JSON.parse(key);
            } catch {
                continue;
            }
        }
        const name = typeof named === 'string' ? named : (named as { object?: string } | null)?.object;
        if (name === object) void fetchMenu(named as string | Record<string, unknown>, true);
    }
}

function getMove(el: HTMLElement, page: InplacePage, t: (key: string) => string): Move | null {
    if (el.closest('[data-inplace-ui], [data-inplace-window]')) return null;

    const order = !!page.caps?.order;
    const allowed = (s: Settings | null) => (s && canInplaceSettings(page, s.kind) ? s : null);

    const field = el.closest<HTMLElement>('[data-inplace-field]');
    if (field) {
        const display = field.getAttribute('data-inplace-display') || '';
        const id = field.getAttribute('data-inplace-field') || '';
        const parent = field.parentElement;
        const siblings = inShownOrder(parent ? [...parent.children].filter((c): c is HTMLElement => c instanceof HTMLElement && c.getAttribute('data-inplace-display') === display) : [field]);
        const form = field.closest<HTMLElement>('[data-inplace-form]') || parent || field;
        const whole = allowed({ kind: 'form', target: { d: display }, label: t('Form settings') });
        return {
            kind: 'field',
            el: field,
            siblings,
            movable: order && siblings.length > 1,
            settings: allowed({ kind: 'field', target: { d: display, i: id }, label: t('Field settings') }),
            whole: whole ? { ...whole, el: form } : null,
        };
    }

    const item = el.closest<HTMLElement>('[data-inplace-item]');
    const menu = item?.closest<HTMLElement>('[data-inplace-menu]');
    if (item && menu) {
        const object = menu.getAttribute('data-inplace-menu') || '';
        const name = item.getAttribute('data-inplace-item') || '';
        // A menu in sections (Settings) moves an item among those of its section, as UNA keeps them under their parent.
        const all = menuItems(menu);
        const near = all.filter((other) => other.parentElement === item.parentElement);
        const siblings = inShownOrder(near.length > 1 ? near : all);
        const whole = allowed({ kind: 'menu', target: { n: object }, label: t('Menu settings') });
        return {
            kind: 'item',
            el: item,
            siblings,
            movable: order && siblings.length > 1 && siblings.includes(item),
            settings: allowed({ kind: 'menu_item', target: { n: object, i: name }, label: t('Menu item settings') }),
            whole: whole ? { ...whole, el: menu } : null,
        };
    }

    const block = el.closest<HTMLElement>('[data-inplace-block]');
    if (block) {
        const id = block.getAttribute('data-inplace-block') || '';
        const place = blockSiblings(page, id);
        const siblings = inShownOrder(place?.els ?? [block]);
        return {
            kind: 'block',
            el: block,
            siblings,
            movable: order && siblings.length > 1,
            settings: allowed({ kind: 'block', target: { i: id }, label: t('Block settings') }),
            whole: null,
        };
    }

    return null;
}

function keyOf(move: Move, el: HTMLElement) {
    if (move.kind === 'field') return el.getAttribute('data-inplace-field') || '';
    if (move.kind === 'item') return el.getAttribute('data-inplace-item') || '';
    return el.getAttribute('data-inplace-block') || '';
}

/** Whether the siblings run along a line (a menu bar) rather than down a column. */
function isRow(els: HTMLElement[]) {
    if (els.length < 2) return false;
    const a = (els[0] as HTMLElement).getBoundingClientRect();
    const b = (els[1] as HTMLElement).getBoundingClientRect();
    return Math.abs(a.top - b.top) < Math.min(a.height, b.height) / 2;
}

/** Where the dragged object goes among the others: its index among them, and the line that shows it. */
function dropPlace(move: Move, x: number, y: number): { index: number; line: Rect | null } {
    const others = move.siblings.filter((s) => s !== move.el);
    if (!others.length) return { index: 0, line: null };
    const row = isRow(move.siblings);
    let index = 0;
    for (const s of others) {
        const r = s.getBoundingClientRect();
        const before = row ? x > r.left + r.width / 2 : y > r.top + r.height / 2;
        if (before) index++;
    }

    const prev = others[index - 1]?.getBoundingClientRect();
    const next = others[index]?.getBoundingClientRect();
    let line: Rect;
    if (row) {
        const xPos = prev && next ? (prev.right + next.left) / 2 : prev ? prev.right + 2 : (next as DOMRect).left - 2;
        const ref = (prev || next) as DOMRect;
        line = { left: xPos - 1.5, right: xPos + 1.5, top: ref.top, bottom: ref.bottom };
    } else {
        const yPos = prev && next ? (prev.bottom + next.top) / 2 : prev ? prev.bottom + 3 : (next as DOMRect).top - 3;
        const ref = (prev || next) as DOMRect;
        line = { left: ref.left, right: ref.right, top: yPos - 1.5, bottom: yPos + 1.5 };
    }
    return { index, line };
}

export default function InplaceOverlay() {
    const { t } = useTranslation();
    const page = useInplacePage();

    const [text, setText] = useState<TextHover | null>(null);
    const [move, setMove] = useState<Move | null>(null);
    const [outline, setOutline] = useState<{ rect: Rect; box: boolean } | null>(null);
    const [drag, setDrag] = useState<Drag | null>(null);
    const [win, setWin] = useState<InplaceWindow | null>(null);
    const [error, setError] = useState('');

    const textRef = useRef<TextHover | null>(null);
    const moveRef = useRef<Move | null>(null);
    const dragRef = useRef<Drag | null>(null);
    const textTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
    const moveTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
    const pencilRef = useRef<HTMLDivElement | null>(null);
    const frame = useRef(0);
    const pageRef = useRef(page);
    const router = useRouter();
    // Orders saved since the page's data was loaded: kept on the screen until the data, loaded again, has them.
    const savedRef = useRef<SavedOrder[]>([]);
    const [savedCount, setSavedCount] = useState(0);
    useEffect(() => {
        if (!savedCount) return;
        let frame = 0;
        const check = () => {
            frame = 0;
            savedRef.current = savedRef.current.filter((saved) => !applySavedOrder(saved));
            if (!savedRef.current.length) setSavedCount(0);
        };
        // React draws the lists again (the new data, or other items in the same elements): the order is put back.
        const observer = new MutationObserver(() => {
            if (!frame) frame = requestAnimationFrame(check);
        });
        observer.observe(document.body, { childList: true, subtree: true, characterData: true });
        return () => {
            observer.disconnect();
            cancelAnimationFrame(frame);
        };
    }, [savedCount]);
    useEffect(() => {
        pageRef.current = page;
    }, [page]);

    // A move that wasn't saved says so for a while.
    useEffect(() => {
        if (!error) return;
        const id = setTimeout(() => setError(''), 4000);
        return () => clearTimeout(id);
    }, [error]);

    const keepText = () => {
        if (textTimer.current) clearTimeout(textTimer.current);
        textTimer.current = null;
    };
    const keepMove = () => {
        if (moveTimer.current) clearTimeout(moveTimer.current);
        moveTimer.current = null;
    };
    const hideTextSoon = useCallback(() => {
        if (textTimer.current) return;
        textTimer.current = setTimeout(() => {
            textTimer.current = null;
            textRef.current = null;
            setText(null);
            setOutline(null);
        }, HIDE_MS);
    }, []);
    const hideMoveSoon = useCallback(() => {
        if (moveTimer.current || dragRef.current) return;
        moveTimer.current = setTimeout(() => {
            moveTimer.current = null;
            moveRef.current = null;
            setMove(null);
        }, HIDE_MS);
    }, []);

    const onPoint = useCallback(
        (target: HTMLElement, x: number, y: number) => {
            const current = pageRef.current;
            if (!current || dragRef.current) return;

            // At a bar: it stays, and what it is for keeps its outline.
            if (target.closest('[data-inplace-ui]')) {
                keepText();
                keepMove();
                return;
            }

            const hover = getTextHover(target, x, y);
            const shown = textRef.current;
            // On the way from a text to its pencil: the pencil stays.
            const pencil = pencilRef.current?.getBoundingClientRect();
            if (shown && pencil && !hover) {
                const zone = {
                    left: Math.min(shown.rect.left, pencil.left) - 4,
                    top: Math.min(shown.rect.top, pencil.top) - 4,
                    right: Math.max(shown.rect.right, pencil.right) + 4,
                    bottom: Math.max(shown.rect.bottom, pencil.bottom) + 4,
                };
                if (isIn(zone, x, y, 0)) keepText();
                else hideTextSoon();
            } else if (!hover) hideTextSoon();
            else {
                keepText();
                if (!shown || shown.el !== hover.el || shown.target?.f !== hover.target?.f) {
                    textRef.current = hover;
                    setText(hover);
                    setOutline({ rect: hover.rect, box: !!hover.content });
                }
            }

            const next = getMove(target, current, t);
            if (!next || (!next.movable && !next.settings && !next.whole)) hideMoveSoon();
            else {
                keepMove();
                if (moveRef.current?.el !== next.el) {
                    moveRef.current = next;
                    setMove(next);
                }
            }
        },
        [hideMoveSoon, hideTextSoon, t]
    );

    useEffect(() => {
        if (!page) return;
        const handler = (event: PointerEvent) => {
            if (event.pointerType === 'touch') return;
            const target = event.target as HTMLElement | null;
            if (!target) return;
            const { clientX, clientY } = event;
            cancelAnimationFrame(frame.current);
            frame.current = requestAnimationFrame(() => onPoint(target, clientX, clientY));
        };
        const hide = () => {
            textRef.current = null;
            moveRef.current = null;
            setText(null);
            setMove(null);
            setOutline(null);
        };
        document.addEventListener('pointermove', handler, { passive: true });
        window.addEventListener('resize', hide);
        return () => {
            document.removeEventListener('pointermove', handler);
            window.removeEventListener('resize', hide);
            cancelAnimationFrame(frame.current);
            keepText();
            keepMove();
        };
    }, [page, onPoint]);

    const saveOrder = async (m: Move, keys: string[], undo: (() => void) | null) => {
        const current = pageRef.current;
        if (!current) return;
        setError('');
        let data: Record<string, any> | null = null;
        if (m.kind === 'field') data = { t: 'form', d: m.el.getAttribute('data-inplace-display') || '', items: keys.map(Number) };
        else if (m.kind === 'item') data = { t: 'menu', n: m.el.closest('[data-inplace-menu]')?.getAttribute('data-inplace-menu') || '', items: keys };
        else {
            const place = blockSiblings(current, keyOf(m, m.el));
            if (place) data = { t: 'block', cells: { [place.cell]: keys.map(Number) } };
        }
        if (!data) {
            undo?.();
            return;
        }
        const failed = await saveInplaceOrder(current.page, data);
        // As on UNA's site the object stays where it was dropped, and goes back when the order wasn't saved. Where
        // the move can't be shown in place, the page is loaded again.
        if (failed) {
            undo?.();
            if (undo && moveRef.current?.el === m.el) {
                moveRef.current = m;
                setMove(m);
            }
            setError(t("The order wasn't saved. Try again."));
        } else if (!undo) reloadInplacePage();
        else {
            const scope = data.t === 'form' ? String(data.d) : data.t === 'menu' ? String(data.n) : String(Object.keys(data.cells)[0] ?? '');
            savedRef.current = [...savedRef.current.filter((saved) => saved.kind !== m.kind || saved.scope !== scope), { kind: m.kind, scope, keys }];
            setSavedCount(savedRef.current.length);
            // The new order in the data too, so a list drawn again (More, a section's tabs, the page from the
            // browser's history) shows it, and a next move starts from it.
            if (m.kind === 'item') refreshMenus(scope);
            router.refresh();
        }
    };

    const moveTo = (m: Move, index: number) => {
        const next = m.siblings.filter((s) => s !== m.el);
        next.splice(index, 0, m.el);
        const keys = next.map((s) => keyOf(m, s));
        const before = m.siblings.map((s) => keyOf(m, s));
        if (keys.join('\n') === before.join('\n')) return;
        const undo = showOrder(m.siblings, next);
        if (undo) {
            const moved = { ...m, siblings: next };
            moveRef.current = moved;
            setMove(moved);
        }
        void saveOrder(m, keys, undo);
    };

    const onGripDown = (event: ReactPointerEvent<HTMLButtonElement>) => {
        const m = moveRef.current;
        if (!m || !m.movable || event.button !== 0) return;
        event.preventDefault();
        event.currentTarget.setPointerCapture(event.pointerId);
        const d = { move: m, line: null, index: m.siblings.indexOf(m.el) };
        dragRef.current = d;
        setDrag(d);
        m.el.style.opacity = '0.4';
        document.documentElement.classList.add('neo-inplace-dragging');
    };
    const onGripMove = (event: ReactPointerEvent<HTMLButtonElement>) => {
        const d = dragRef.current;
        if (!d) return;
        const place = dropPlace(d.move, event.clientX, event.clientY);
        const next = { ...d, ...place };
        dragRef.current = next;
        setDrag(next);
    };
    const endDrag = (drop: boolean) => {
        const d = dragRef.current;
        if (!d) return;
        dragRef.current = null;
        setDrag(null);
        d.move.el.style.opacity = '';
        document.documentElement.classList.remove('neo-inplace-dragging');
        if (drop && d.line) moveTo(d.move, d.index);
    };
    const onGripKey = (event: ReactKeyboardEvent<HTMLButtonElement>) => {
        const m = moveRef.current;
        if (!m || !m.movable) return;
        const row = isRow(m.siblings);
        const back = row ? ['ArrowLeft', 'ArrowUp'] : ['ArrowUp'];
        const forward = row ? ['ArrowRight', 'ArrowDown'] : ['ArrowDown'];
        const index = m.siblings.indexOf(m.el);
        const to = back.includes(event.key) ? index - 1 : forward.includes(event.key) ? index + 1 : -1;
        if (to < 0 || to >= m.siblings.length) return;
        event.preventDefault();
        moveTo(m, to);
    };

    const openText = () => {
        const hover = textRef.current;
        const current = pageRef.current;
        if (!hover || !current) return;
        if (hover.content) {
            document.dispatchEvent(new CustomEvent(INPLACE_CONTENT_EVENT, { detail: { id: hover.content } }));
            setText(null);
            setOutline(null);
            textRef.current = null;
            return;
        }
        if (hover.target) setWin(inplaceTextWindow(current.page, hover.target, t('Edit text')));
    };

    const openSettings = (part: 'object' | 'whole') => {
        const m = moveRef.current;
        const s = !m ? null : part === 'whole' ? m.whole : m.settings;
        const current = pageRef.current;
        if (s && current) setWin(inplaceSettingsWindow(current.page, s.kind, s.target, s.label));
    };

    // The outline goes round what a button of the object's bar is for while the pointer is on it.
    const outlineFor = (part: 'object' | 'whole' | null) => {
        const m = moveRef.current;
        const el = !m || !part ? null : part === 'whole' ? m.whole?.el ?? null : m.el;
        if (el) setOutline({ rect: boxRect(el), box: true });
        else if (textRef.current) setOutline({ rect: textRef.current.rect, box: !!textRef.current.content });
        else setOutline(null);
    };

    // Nothing over the page while the mode is off.
    if (!page || typeof document === 'undefined') return null;

    const sx = typeof window !== 'undefined' ? window.scrollX : 0;
    const sy = typeof window !== 'undefined' ? window.scrollY : 0;
    const width = document.documentElement.clientWidth;
    const rtl = document.documentElement.dir === 'rtl';

    // The pencil: after the text, in the middle of its first line; on the top end corner of a block's content.
    let pencil: { left: number; top: number } | null = null;
    if (text) {
        const r = text.rect;
        let left: number;
        let top: number;
        if (text.content) {
            left = (rtl ? r.left : r.right) - BAR / 2;
            top = r.top - BAR / 2;
        } else {
            left = rtl ? r.left - 6 - BAR : r.right + 6;
            top = r.top + Math.min(r.bottom - r.top, 40) / 2 - BAR / 2;
            if (left + BAR > width - 4 || left < 4) {
                left = rtl ? r.left : r.right - BAR;
                top = r.top - BAR - 4;
            }
        }
        pencil = { left: Math.max(4, Math.min(left, width - BAR - 4)) + sx, top: Math.max(4, top) + sy };
    }

    // The object's bar: on its start side, half over its edge; at a block's top corner, in a field's or item's middle.
    let bar: { left: number; top: number } | null = null;
    if (move) {
        const r = move.el.getBoundingClientRect();
        if (r.width && r.height) {
            const left = (rtl ? r.right : r.left) - BAR / 2;
            const top = move.kind === 'block' ? r.top - BAR / 2 : r.top + r.height / 2 - BAR / 2;
            bar = { left: Math.max(4, Math.min(left, width - BAR - 4)) + sx, top: Math.max(4, top) + sy };
        }
    }

    const buttons: { key: 'grip' | 'settings' | 'whole'; icon: string; label: string; onDown?: boolean; whole?: boolean }[] = [];
    if (move?.movable) buttons.push({ key: 'grip', icon: 'GripVertical', label: t('Move'), onDown: true });
    if (move?.settings) buttons.push({ key: 'settings', icon: 'Settings', label: move.settings.label });
    if (move?.whole) buttons.push({ key: 'whole', icon: move.kind === 'item' ? 'Menu' : 'ListChecks', label: move.whole.label, whole: true });

    const button = 'flex h-full w-6 shrink-0 items-center justify-center transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary';

    return createPortal(
        <>
            {outline && !win ? (
                <div
                    data-inplace-ui
                    aria-hidden
                    className={`pointer-events-none absolute z-[10001] border-2 border-primary ${outline.box ? 'rounded-lg' : 'rounded-md border-dashed'}`}
                    style={{
                        left: outline.rect.left - (outline.box ? 6 : 3) + sx,
                        top: outline.rect.top - (outline.box ? 6 : 3) + sy,
                        width: outline.rect.right - outline.rect.left + (outline.box ? 12 : 6),
                        height: outline.rect.bottom - outline.rect.top + (outline.box ? 12 : 6),
                    }}
                />
            ) : null}
            {pencil && !drag && !win ? (
                <div
                    ref={pencilRef}
                    data-inplace-ui
                    className="absolute z-[10002] flex h-7 items-center overflow-hidden rounded-full border-2 border-white bg-primary text-primary-foreground shadow-md dark:border-neutral-800"
                    style={{ left: pencil.left, top: pencil.top }}
                >
                    <button type="button" aria-label={text?.content ? t('Edit') : t('Edit text')} title={text?.content ? t('Edit') : t('Edit text')} className={`${button} hover:bg-white/20`} onClick={openText}>
                        <Icon icon="Pencil" size={14} />
                    </button>
                </div>
            ) : null}
            {bar && buttons.length && !win ? (
                <div
                    data-inplace-ui
                    role="toolbar"
                    className="group absolute z-[10003] flex h-7 items-center overflow-hidden rounded-full border-2 border-primary bg-card text-primary shadow-md"
                    style={{ left: bar.left, top: bar.top }}
                    onPointerLeave={() => outlineFor(null)}
                >
                    {buttons.map((b, index) => (
                        <button
                            key={b.key}
                            type="button"
                            aria-label={b.label}
                            title={b.label}
                            className={[
                                button,
                                'hover:bg-primary/10',
                                // Its first button only, until the pointer or the keyboard comes to it, and while it is dragged.
                                index > 0 ? (drag ? 'hidden' : 'hidden group-hover:flex group-focus-within:flex') : '',
                                b.whole && index > 0 ? 'border-s border-primary/35' : '',
                                b.onDown ? 'cursor-grab touch-none' : '',
                            ].filter(Boolean).join(' ')}
                            onPointerEnter={() => outlineFor(b.whole ? 'whole' : 'object')}
                            onFocus={() => outlineFor(b.whole ? 'whole' : 'object')}
                            onClick={b.key === 'grip' ? undefined : () => openSettings(b.key === 'whole' ? 'whole' : 'object')}
                            {...(b.onDown
                                ? {
                                      onPointerDown: onGripDown,
                                      onPointerMove: onGripMove,
                                      onPointerUp: () => endDrag(true),
                                      onPointerCancel: () => endDrag(false),
                                      onKeyDown: onGripKey,
                                  }
                                : null)}
                        >
                            <Icon icon={b.icon} size={14} />
                        </button>
                    ))}
                </div>
            ) : null}
            {drag?.line ? (
                <div
                    data-inplace-ui
                    aria-hidden
                    className="pointer-events-none absolute z-[10003] rounded-full bg-primary"
                    style={{ left: drag.line.left + sx, top: drag.line.top + sy, width: drag.line.right - drag.line.left, height: drag.line.bottom - drag.line.top }}
                />
            ) : null}
            {error ? (
                <div data-inplace-ui role="alert" className="fixed bottom-4 start-1/2 z-[10004] -translate-x-1/2 rounded-lg bg-destructive px-3 py-2 text-sm text-white shadow-md">
                    {error}
                </div>
            ) : null}
            {win ? <InplaceFormDialog window={win} onClose={() => setWin(null)} /> : null}
        </>,
        document.body
    );
}
