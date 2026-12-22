import Menu from 'app/components/menu'
import { toControlSize } from 'app/design/controls/neo-button/control-scale'
import { useResolvedNeoButton } from 'app/design/controls/neo-button/neo-button-resolver'
import { cn, withConfigDisplayType } from 'app/lib/util'
import { useState } from 'react'
import DropdownPopup from 'app/ui/atoms/dropdown-popup'
import { useIsDesktop } from 'app/context/measure';

// UNA's persons actions menu can return both the adaptive friends connection
// (`profile-friends` — renders "Add friend", then "Friends"/"Unfriend" once
// connected) and a redundant explicit `profile-friend-add` ("Add friend"). For a
// non-friend they render identically, producing a duplicate button. We keep the
// adaptive connection and drop the redundant one. Add pairs here if more surface.
const REDUNDANT_ACTION_WHEN_PRESENT = {
    'profile-friend-add': 'profile-friends',
};

function dropRedundantActions(items, alsoPresentNames = []) {
    const list = Array.isArray(items) ? items : [];
    const present = new Set([...alsoPresentNames, ...list.map((aItem) => aItem.name)]);
    return list.filter((aItem) => {
        const requiredSibling = REDUNDANT_ACTION_WHEN_PRESENT[aItem.name];
        return !(requiredSibling && present.has(requiredSibling));
    });
}

// Partition cover action items into the standalone buttons shown OUTSIDE the "…" menu
// and the OVERFLOW that collapses inside it.
//
// Source of truth is the per-item `persistent` flag (Option A): any item flagged
// `persistent` renders outside, everything else collapses. When the backend sets no
// per-item flags, fall back to the menu-level `persistent` count so the first N items
// still surface outside (keeps the cover usable until the backend marks items).
// Redundant actions (see above) are dropped from each partition.
function splitPersistentItems(items, persistentCount) {
    const list = Array.isArray(items) ? items : [];
    const hasFlags = list.some((aItem) => aItem.persistent);
    const outsideRaw = hasFlags
        ? list.filter((aItem) => aItem.persistent)
        : list.slice(0, Math.max(0, Number(persistentCount) || 0));
    const overflowRaw = hasFlags
        ? list.filter((aItem) => !aItem.persistent)
        : list.slice(Math.max(0, Number(persistentCount) || 0));
    const outside = dropRedundantActions(outsideRaw);
    const overflow = dropRedundantActions(overflowRaw, outside.map((aItem) => aItem.name));
    return { outside, overflow };
}

// How the cover's action buttons look and how big they are. UNA decides (Studio > Navigation > the actions
// menu > "Button style" / "Button size"; `Menu` reads them from the menu's API). These are only the defaults
// for a menu UNA leaves on Automatic: glass where the actions sit over the cover picture (phone and tablet),
// bordered on the desktop's plain bar. A `size` the call site passes is fixed (the hover card's small buttons).
function coverButtonParams(isDesktop, size) {
    return {
        button_style_default: isDesktop ? 'bordered' : 'glass',
        ...(size ? { button_size: size } : { button_size_default: 'regular' }),
    }
}

export function CoverMenuSmall(props) {
    const [ntfsOpen, setNtfsOpen] = useState(false)
    return (
        <DropdownPopup
            open={ntfsOpen}
            onOpenChange={(bOpen) => {
                setNtfsOpen(bOpen)
            }}
            minPopupWidth={320}
            buttonProps={{
                image: 'Ellipsis',
                style: 'plain',
                controlSize: 'regular',
                borderShape: 'circle',
            }}
        >

            <Menu
                key="menu"
                {...props}
                displayType="button"
                params={{
                    showVertical: true,
                    button_style: 'plain',
                    button_size: 'small',
                    button_border_shape: 'capsule',
                    button_content_insets: { x: 0 },
                    button_full_width: false,
                }}
            />

        </DropdownPopup>
    )
}

/**
 * Views are a stat, not an action: the cover has no stats row yet, and on phones its actions sit beside the title,
 * where a count runs into it. The content page's own stats row shows them.
 */
function withoutStats(items) {
    return (items || []).filter((aItem) => aItem?.data?.type !== 'views');
}

export function CoverMenu(props) {
    const isDesktop = useIsDesktop();
    const isSplitMenu = props.isSplitMenu;

    let propsCopy = { ...props, items: withoutStats(props.items) } // Create a copy of the array

    if (isSplitMenu) {
        propsCopy.items = splitPersistentItems(propsCopy.items, props.persistent).outside
    } else {
        propsCopy.items = propsCopy.items.filter((aItem) => {
            if (aItem.name != props.uri) {
                return true // Exclude this item from the new array
            } else {
                return false // Include this item in the new array
            }
        })
    }

    
    propsCopy.items = propsCopy.items.map((aItem) => {
        if (
            aItem.name.includes('delete-') || 
            aItem.name.includes('edit-') || 
            aItem.name?.includes('join-') ||
            aItem.name?.includes('-pricing') ||
            aItem.name?.includes('-sessions') ||
            aItem.name?.includes('-questionnaire')
        ) {
            return { ...aItem, noAction: true };
        }
        return aItem;
    });

    const buttonParams = coverButtonParams(isDesktop, props.size)

    return (
        <Menu
            {...propsCopy}
            displayType="button"
            autoSize={!isSplitMenu}
            alignItems="start"
            containerClasses={props.containerClasses}
            params={{
                showVertical:props?.params?.showVertical ?? false,
                show_action: true,
                show_counter: true,
                show_combined: true,
                ...buttonParams,
                button_border_shape: 'capsule',
                button_full_width: props?.params?.button_full_width ?? false,
                // Prefer items-center over my-auto — on native Yoga, my-auto in a
                // horizontal Row with items-center collapses the menu to height 0.
                className: 'flex-wrap gap-2 items-center',
                isFixedCount: true,
            }}
        />
    )
}

export function CoverMenuMore(props) {
    const isDesktop = useIsDesktop();
    const isSplitMenu = props.isSplitMenu;

    let propsCopy = { ...props, items: withoutStats(props.items) } // Create a copy of the array

    if (isSplitMenu) {
        propsCopy.items = splitPersistentItems(propsCopy.items, props.persistent).overflow
    } else {
        propsCopy.items = propsCopy.items.filter((aItem) => {
            if (aItem.name != props.uri) {
                return true // Exclude this item from the new array
            } else {
                return false // Include this item in the new array
            }
        })
    }

    
    propsCopy.items = propsCopy.items.map((aItem) => {
        // An item whose UNA config names its display type is not a plain link.
        if (!withConfigDisplayType(aItem).display_type && aItem.link) {
            return { ...aItem, noAction: true };
        }
        return aItem;
    });

    const buttonParams = coverButtonParams(isDesktop)

    return (
        <Menu
            {...propsCopy}
            displayType="button"
            autoSize={props.autoSize ?? true}
            containerClasses={props.containerClasses}
            // In split mode the sibling CoverMenu renders the persistent buttons, so the
            // "more" menu is pure overflow: collapse every (non-persistent) item into "…",
            // 0 inline, consistently on desktop and mobile.
            allowZeroPersistant={isSplitMenu ? true : props.allowZeroPersistant}
            params={{
                showVertical:props?.params?.showVertical ?? false,
                show_action: true,
                show_counter: true,
                show_combined: true,
                ...buttonParams,
                button_border_shape: 'circle',
                button_full_width: props?.params?.button_full_width ?? false,
                className: '  gap-2  ',
                isFixedCount: true,
            }}
        />
    )
}

export function CoverMenuMeta({
    button_size,
    list_display_size,
    list_max_count,
    list_className,
    hide_avatars,
    compact,
    ...props
}) {
    const hideAvatars = hide_avatars === true
    const size = button_size || (compact ? 'mini' : 'regular')
    const { fontCls } = useResolvedNeoButton({ controlSize: toControlSize(size), buttonStyle: 'plain' })
    return (
        <Menu
            {...props}
            displayType="mixed"
            params={{
                button_style: 'plain',
                button_size: size,
                button_border_shape: 'capsule',
                button_content_insets: { x: 0 },
                button_className: compact ? 'h-5 min-h-5 min-w-0' : undefined,
                button_classNames: compact ? { text: 'leading-5' } : undefined,
                list_display_size: list_display_size || 'xs',
                list_max_count: hideAvatars ? 0 : (list_max_count ?? 3),
                list_className: hideAvatars ? 'hidden' : (list_className || ''),
                menu_item_separator: 'dot',
                menu_item_separator_class: compact
                    ? 'h-0.5 w-0.5 rounded-full bg-muted-foreground/60'
                    : 'h-1 w-1 rounded-full bg-muted-foreground/60',
                classNameItem: {
                    label: cn('font-medium text-foreground', fontCls, compact && 'leading-5'),
                },
                className: compact
                    ? ' gap-2 min-h-5 items-center flex-wrap max-w-full' : ' gap-3 items-center flex-wrap max-w-full',
                justify_items: 'start'
            }}
        />
    )
}
