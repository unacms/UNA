import { useState, useRef, type RefObject } from 'react';
import { Platform } from 'react-native';
import { NeoButton, NeoButtonLink } from 'app/design/controls';
import DropdownMenu, { type DropdownMenuItemData } from 'app/ui/atoms/dropdown-menu';
import Redirect, { type RedirectHandle } from 'app/ui/atoms/redirect';
import { getDataForMenu } from 'app/lib/util';
import { getActionButtonIcon } from './actions';
import { useGrid } from './context';
import type { GridRowAction, GridRowId, RowActionsOverflowProps, RowGridButtonProps } from './row-grid-button.types';

/** Row actions UNA should not render as icon buttons. */
const EXCLUDED_ROW_ACTIONS = new Set(['clear_reports', 'set_acl_level']);

/** The actions a row shows as buttons: those it doesn't drop. */
export function getRowActions(actions: (GridRowAction | null | undefined)[] | null | undefined): GridRowAction[] {
    return (actions || []).filter((itemAction): itemAction is GridRowAction => !!itemAction && !EXCLUDED_ROW_ACTIONS.has(itemAction.name));
}

type GridStoreActions = {
    openRowAction: (action: GridRowAction) => Promise<void> | void;
    runRowCallback: (action: GridRowAction, id: GridRowId, redirectRef: RefObject<RedirectHandle | null>) => Promise<void> | void;
    runMenuCallback: (item: DropdownMenuItemData, id: GridRowId, setHide: (hide: boolean) => void) => Promise<void> | void;
};

/** Canonical 32×32 circular ghost row action trigger (matching Wave 1 discussion rows). */
const GHOST_ICON_BUTTON_PROPS = {
    style: 'borderless',
    controlSize: 'mini',
    borderShape: 'circle',
    classNames: { surface: 'w-8 h-8 min-w-8 rounded-full' },
} as const;

/** The grid store (context.js) is untyped: these are the handlers the row controls call. */
function useRowHandlers(): GridStoreActions {
    const openRowAction = useGrid((state: GridStoreActions) => state.openRowAction);
    const runRowCallback = useGrid((state: GridStoreActions) => state.runRowCallback);
    const runMenuCallback = useGrid((state: GridStoreActions) => state.runMenuCallback);

    return { openRowAction, runRowCallback, runMenuCallback };
}

function actionIcon(action: GridRowAction): string | undefined {
    return (getActionButtonIcon(action.name, action.icon) as string | null | undefined) || undefined;
}

/**
 * The row's actions that don't fit (see `ROW_ACTIONS_VISIBLE` in cell.js) in one "…" menu:
 * links open, modals and objects open their form, callbacks run, as their buttons do.
 */
export function RowActionsOverflow({ id, actions }: RowActionsOverflowProps) {
    const redirectRef = useRef<RedirectHandle | null>(null);
    const { openRowAction, runRowCallback } = useRowHandlers();

    const items: DropdownMenuItemData[] = actions.map((itemAction) => ({
        name: itemAction.name,
        title: itemAction.title,
        icon: actionIcon(itemAction),
        destructive: itemAction.name.includes('delete') || itemAction.name.includes('remove'),
    }));

    const onSelect = (oItem: DropdownMenuItemData) => {
        const itemAction = actions.find((action) => action.name === oItem?.name);
        if (!itemAction) return;

        if (itemAction.type === 'link')
            redirectRef.current?.redirect(itemAction.url ?? '');
        else if (itemAction.type === 'modal' || itemAction.type === 'object')
            void openRowAction(itemAction);
        else if (itemAction.type === 'callback')
            void runRowCallback(itemAction, id, redirectRef);
    };

    return (
        <>
            <Redirect ref={redirectRef} />
            <DropdownMenu mode="popup" align="end" items={items} onSelect={onSelect}>
                <NeoButton
                    {...GHOST_ICON_BUTTON_PROPS}
                    image="Ellipsis"
                    accessibilityLabel="Actions"
                    interactive
                />
            </DropdownMenu>
        </>
    );
}

/**
 * One control in a grid row's actions cell (link / modal / menu / callback / object).
 * Everything it needs comes from the grid store, so rows pass ids only.
 */
export default function RowGridButton({ id, itemAction }: RowGridButtonProps) {
    const [hide, setHide] = useState(false);
    const [menuData, setMenuData] = useState<(GridRowAction & { items: DropdownMenuItemData[] }) | false>(false);
    const redirectRef = useRef<RedirectHandle | null>(null);
    const { openRowAction, runRowCallback, runMenuCallback } = useRowHandlers();

    const icon = actionIcon(itemAction);

    if (EXCLUDED_ROW_ACTIONS.has(itemAction.name) || hide) {
        return <></>;
    }

    const commonProps = icon
        ? {
            ...GHOST_ICON_BUTTON_PROPS,
            label: undefined,
            image: icon,
            accessibilityLabel: itemAction.title,
        }
        : {
            style: 'borderless' as const,
            controlSize: 'mini' as const,
            label: itemAction.title,
            image: undefined,
            accessibilityLabel: itemAction.title,
        };

    if (itemAction.type === 'link') {
        return (
            <NeoButtonLink href={itemAction.url} {...commonProps} />
        );
    }

    if (itemAction.type === 'modal' || itemAction.type === 'object') {
        return (
            <NeoButton
                {...commonProps}
                onPress={() => {
                    void openRowAction(itemAction);
                }}
            />
        );
    }

    if (itemAction.type === 'menu') {
        return (
            <>
                {!menuData ? <NeoButton
                    {...GHOST_ICON_BUTTON_PROPS}
                    image="Ellipsis"
                    accessibilityLabel={itemAction.title || 'Actions'}
                    onPress={() => {
                        if (Platform.OS === 'web')
                            setMenuData({
                                ...itemAction,
                                items: [{ name: 'loader' }],
                            })
                        void getDataForMenu(itemAction, setMenuData)
                    }}
                /> : <DropdownMenu
                    mode="popup"
                    align="end"
                    items={menuData.items}
                    defaultOpen={true}
                    onSelect={(oItem) => void runMenuCallback(oItem, id, setHide)}
                >
                    <NeoButton
                        {...GHOST_ICON_BUTTON_PROPS}
                        image="Ellipsis"
                        accessibilityLabel={itemAction.title || 'Actions'}
                        interactive
                    />
                </DropdownMenu>}
            </>
        );
    }

    if (itemAction.type === 'callback') {
        return (
            <>
                <Redirect ref={redirectRef} />
                <NeoButton
                    {...commonProps}
                    onPress={() => void runRowCallback(itemAction, id, redirectRef)}
                />
            </>
        );
    }

    return null;
}
