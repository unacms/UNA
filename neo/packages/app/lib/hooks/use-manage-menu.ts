import { useCallback, useRef, useState } from 'react';
import { getDataForMenu, isWeb } from 'app/lib/util';

type ManageMenu = { object?: unknown; params?: unknown; items?: unknown };
type LoadedMenu = { items?: unknown[]; [key: string]: unknown } | false | null | undefined;

/** How long the pointer rests on the button before its menu loads: a list scrolling under it loads nothing. */
const HOVER_DELAY = 80;
/** A menu loaded on hover is shown for a press within this time; later the press loads it again. */
const HOVER_TTL = 30000;

/** Rows each menu had the last time it loaded: as many placeholders keep the popup's size when the rows arrive. */
const lastRowCounts = new Map<string, number>();
const DEFAULT_ROWS = 3;

const placeholders = (object: unknown) =>
    Array.from({ length: lastRowCounts.get(String(object)) ?? DEFAULT_ROWS }, (_, index) => ({ id: `loader-${index}`, name: 'loader' }));

/**
 * The "…" menu of a post or a comment, loaded only when it is wanted: on the web once the pointer rests on its button,
 * else on the press. `open` shows the menu, with `loader` rows on the web until it arrives.
 */
export function useManageMenu(menu: ManageMenu | null | undefined) {
    const [menuData, setMenuData] = useState<LoadedMenu>(false);
    const early = useRef<{ at: number; promise: Promise<LoadedMenu>; data?: LoadedMenu } | null>(null);

    const load = useCallback(async (): Promise<LoadedMenu> => {
        const data: LoadedMenu = await getDataForMenu(menu);
        if (data && Array.isArray(data.items) && data.items.length) lastRowCounts.set(String(menu?.object), data.items.length);
        return data;
    }, [menu]);

    const freshEarly = () => (early.current && Date.now() - early.current.at < HOVER_TTL ? early.current : null);

    const prefetch = () => {
        if (freshEarly()) return;
        const entry: NonNullable<typeof early.current> = { at: Date.now(), promise: load() };
        early.current = entry;
        entry.promise.then(
            (data) => { entry.data = data; },
            // The press loads it again.
            () => { if (early.current === entry) early.current = null; }
        );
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
            setMenuData(await (entry?.promise ?? load()));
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
