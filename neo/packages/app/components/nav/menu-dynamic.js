import { View } from 'app/design/view';
import { useState, useEffect, useRef, useCallback } from "react";
import { Platform } from 'react-native'
import DropdownMenu from 'app/ui/atoms/dropdown-menu';
import { useOpenModalByUrl } from 'app/context/jotai/modal';
import { useCurrentUser } from 'app/context/user';
import { useIsDesktop } from 'app/context/measure';
import { useBottomSheetData } from 'app/context/bottomsheet';
import emitter, { EVENTS } from 'app/context/emitter';
import { visibleActionCount } from 'app/lib/action-fit';
import { cn } from 'app/lib/util'

const isWeb = Platform.OS == 'web'

function getFixedVisibleCount(persistent, allowZeroPersistant, isDesktop) {
    return Math.min(
        persistent,
        allowZeroPersistant ? 0 : (isDesktop ? persistent : 1)
    );
}

/**
 * `triggerClassName` / `triggerAccessibilityLabel` go to the overflow menu's
 * trigger (the Pressable around `ButtonEx`): its accessible name, and the
 * `u-neo-btn-link hit-area-*` host classes for a passive NeoButton inside.
 */
export default function DynamicMenu({ name, actionRowRef, isFixedCount, MenuItem, MenuItemEx, ButtonEx, allowZeroPersistant = false, items, menuClasses, menuExClasses, itemWrapperClassName, isButtonOutside, offsetWidth = 50, persistent = 0, triggerClassName, triggerAccessibilityLabel }) {
    const isDesktop = useIsDesktop();
    const { currentUser } = useCurrentUser();
    // Keep the inline copy measurable without leaving a second focusable
    // control offscreen when the action moves to the overflow menu.
    const guestWeb = isWeb && !currentUser;
    const overflowClass = guestWeb ? 'item-overlap w-max invisible pointer-events-none' : 'item-overlap';
    const { setBottomSheetData } = useBottomSheetData();
    const openModalByUrl = useOpenModalByUrl();
    
    const itemRefs = useRef([]);
    const itemRefsMore = useRef();
    const itemsRowRef = useRef(null);
    const menuRef = useRef(null);
    // `allowZeroPersistant` wins on every viewport so a "more" menu paired with a
    // sibling that renders the persistent buttons can collapse fully (0 inline).
    // Otherwise desktop shows the full persistent count inline and mobile caps at 1.
    const [visibleItemsCount, setVisibleItemsCount] = useState(
        isFixedCount ? getFixedVisibleCount(persistent, allowZeroPersistant, isDesktop) : items.length
    );
    useEffect(() => {
        if (isFixedCount) {
            setVisibleItemsCount(getFixedVisibleCount(persistent, allowZeroPersistant, isDesktop));
        }
    }, [isFixedCount, persistent, allowZeroPersistant, isDesktop]);

    const [width, setWidth] = useState(0);
    const isDynamicMenu = true;//windowWidth > LAYOUT_BREAKPOINTS.sm;

    useEffect(() => {
        if (isFixedCount || !itemRefs.current.length) return;
        // The inner menu shrinks whenever a button moves into More. Use the
        // full action row, which can wrap its counters without losing actions.
        const actionRow = guestWeb && persistent <= 0 ? actionRowRef?.current : null;
        const measure = () => {
            // The stats can wrap as actions move in and out of More. Read
            // both widths from the same layout, never a previous row size.
            const menuWidth = guestWeb ? menuRef.current?.offsetWidth ?? width : width;
            let visibleWidth = offsetWidth + (itemRefsMore?.current ? itemRefsMore?.current?.offsetWidth : 0);
            let visibleCount = 0;
            // The row's gap takes room between the items too: without it a row that only just
            // fits by its items' widths runs past its container by the gaps.
            const row = itemsRowRef.current;
            const gap = isWeb && row && typeof getComputedStyle === 'function'
                ? Number.parseFloat(getComputedStyle(row).columnGap) || 0
                : 0;
            if (actionRow?.clientWidth) {
                const widths = Array.from({ length: items.length }, (_, index) => {
                    const item = itemRefs.current[index];
                    return item && item.getClientRects().length ? item.offsetWidth : null;
                });
                setVisibleItemsCount(visibleActionCount(widths, actionRow.clientWidth, gap, visibleWidth));
                return;
            }
            let shown = 0;
            for (let i = 0; i < items.length; i++) {
                const itemWidth = itemRefs.current[i] ? itemRefs.current[i].offsetWidth : 80;
                if (!itemRefs?.current[i]?.className?.includes('hidden')) {
                    const need = itemWidth + (shown > 0 ? gap : 0);
                    if (visibleWidth + need > menuWidth) break;
                    visibleWidth += need;
                    shown++;
                    visibleCount++;
                }
                else {
                    visibleCount++;
                }
            }
            if (visibleCount > persistent && persistent > 0)
                visibleCount = persistent;

            if (visibleCount > 0) {
                setVisibleItemsCount(visibleCount);
            }
        };

        measure();
        // The row width can stay the same while the individual action chunks
        // load or their labels change. Measure the rendered buttons again.
        if (!guestWeb || typeof ResizeObserver === 'undefined') return;
        const observer = new ResizeObserver(measure);
        if (actionRow) observer.observe(actionRow);
        else if (menuRef.current) observer.observe(menuRef.current);
        for (const item of itemRefs.current) {
            if (item) observer.observe(item);
        }
        return () => observer.disconnect();
    }, [width, guestWeb, actionRowRef, isFixedCount, items.length, name, offsetWidth, persistent]);

    const handleLayout = useCallback((event) => {
        if (isFixedCount)
            return

        if (isDynamicMenu) {
            setWidth(event.nativeEvent.layout.width)
        }

        else
            setVisibleItemsCount(itemRefs.current.length)

    }, [isDynamicMenu]);

    // Overflow items render MenuItemEx as `title` (React node), so DropdownMenuItem
    // skips the outer handleSelect that normally closes the native bottomsheet.
    // Close it explicitly from the press paths that actually fire.
    const dismissOverflowMenu = useCallback(() => {
        emitter.emit(EVENTS.dynamicMenu, { action: 'hide' });
        if (!isWeb) {
            setBottomSheetData(false);
        }
    }, [setBottomSheetData]);

    const ExMenu = (visibleItemsCount < items.length) && (
        <DropdownMenu
            onSelect={(oItem) => {
                dismissOverflowMenu();
                if (oItem.noAction) {
                    openModalByUrl(oItem.link);
                }
            }}
            mode={isWeb ? "popup" : ""}
            variant='nopad'
            triggerClassName={triggerClassName}
            triggerAccessibilityLabel={triggerAccessibilityLabel}
            items={items.slice(visibleItemsCount).map((aItem, iKey) => ({
                id: 'menu-' + iKey,
                link: aItem.link,
                noAction: aItem.noAction,
                title: (
                    <MenuItemEx
                        key={name + 'menuex' + iKey}
                        item={{
                            ...aItem,
                            onPress: (event) => {
                                dismissOverflowMenu();
                                if (aItem.noAction) {
                                    openModalByUrl(aItem.link);
                                    return;
                                }
                                if (aItem.params?.onclick) {
                                    aItem.params.onclick(event, aItem);
                                }
                            },
                        }}
                        index={iKey + visibleItemsCount}
                    />
                ),
                indicator: aItem.addon,
            }))
            }
        >
            <ButtonEx visibleItemsCount={visibleItemsCount} />
        </DropdownMenu>
    )



    return (
        <>
            <View
               
                className="flex-row items-center gap-2"
                horizontal={true}
                ref={menuRef}
                onLayout={guestWeb && typeof ResizeObserver !== 'undefined' ? undefined : handleLayout}
            >
                <View ref={itemsRowRef} className={menuClasses} >
                    {

                        items.map((aItem, iKey) => {
                            return <View
                                key={name + 'menu' + iKey}
                                className={cn(
                                    itemWrapperClassName,
                                    aItem?.item?.settings?.class,
                                    iKey >= visibleItemsCount && overflowClass
                                )}
                                ref={el => (itemRefs?.current ? (itemRefs.current[iKey] = el) : (el = null))} >
                                <MenuItem item={{ ...aItem, onPress: () => openModalByUrl(aItem.link) }} visibleItemsCount={visibleItemsCount} />
                            </View>
                        })
                    }
                </View>
                {!isButtonOutside && ExMenu}
            </View>
            {isButtonOutside && ExMenu}
        </>
    );
}