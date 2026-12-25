import { useCallback, useRef, useState } from 'react';
import { getDataForMenu, isWeb } from 'app/lib/util';

type ManageMenu = { object?: unknown; params?: unknown; items?: unknown };
type LoadedMenu = { items?: unknown[]; [key: string]: unknown } | false | null;

/** How long the pointer rests on the button before its menu loads: a list scrolling under it loads nothing. */
const HOVER_DELAY = 80;
/** A menu loaded on hover is shown for a press within this time; later the press loads it again. */
const HOVER_TTL = 30000;

/** Rows each menu had the last time it loaded: as many placeholders keep the popup's size when the rows arrive. */
const lastRowCounts = new Map<string, number>();
const DEFAULT_ROWS = 3;

type EarlyMenu = { key: string; at: number; promise: Promise<LoadedMenu>; data?: LoadedMenu };

/** What a menu is loaded by: one loaded on hover is not shown for a menu that has changed since. */
const menuKey = (menu: ManageMenu | null | undefined) => JSON.stringify([menu?.object, menu?.params]);

const placeholders = (object: unknown) =>
    Array.from({ length: lastRowCounts.get(String(object)) ?? DEFAULT_ROWS }, (_, index) => ({ id: `loader-${index}`, name: 'loader' }));

/**
 * The "…" menu of a post or a comment, loaded only when it is wanted: on the web once the pointer rests on its button,
 * else on the press. `open` shows the menu, with `loader` rows on the web until it arrives.
 */
export function useManageMenu(menu: ManageMenu | null | undefined) {
    const [menuData, setMenuData] = useState<LoadedMenu>(false);
    const early = useRef<EarlyMenu | null>(null);

    const load = useCallback(async (): Promise<LoadedMenu> => {
        const data: LoadedMenu = await getDataForMenu(menu);
        if (data && Array.isArray(data.items) && data.items.length) lastRowCounts.set(String(menu?.object), data.items.length);
        return data;
    }, [menu]);

    const freshEarly = () => {
        const entry = early.current;
        return entry?.key === menuKey(menu) && Date.now() - entry.at < HOVER_TTL ? entry : null;
    };

    const prefetch = () => {
        if (freshEarly()) return;
        // A failed request answers with no menu, or throws: the press then loads it again.
        const entry: EarlyMenu = { key: menuKey(menu), at: Date.now(), promise: load().catch(() => null) };
        early.current = entry;
        void entry.promise.then((data) => {
            entry.data = data;
            if (!data && early.current === entry) early.current = null;
        });
    };

    const open = async () => {
        const entry = freshEarly();
        early.current = null;
        if (entry?.data) {
            setMenuData(entry.data);
            return;
        }
        if (isWeb) setMenuData({ ...menu, items: placeholders(menu?.object) });
        try {
            setMenuData((await entry?.promise) || await load());
        } catch {
            // The button comes back for another try.
            setMenuData(false);
        }
    };

    const hoverProps = isWeb ? {
        onPointerEnter: (event: { pointerType?: string; currentTarget: Element }) => {
            if (event.pointerType !== 'mouse') return;
            const button = event.currentTarget;
            setTimeout(() => {
                if (button.matches(':hover')) prefetch();
            }, HOVER_DELAY);
        },
    } : undefined;

    return { menuData, setMenuData, open, hoverProps };
}
