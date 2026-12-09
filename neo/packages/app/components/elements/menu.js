import { BlockWrapper } from 'app/components/block-wrapper'
import { View } from 'app/design/view'
import { components } from 'app/components/registry';
import { appSetting, decodeTextNode, getMenuHub, getMenuSectionListItems, getMenuView, stripTags } from 'app/lib/util';
import MenuGrid from './menu-grid';
import MenuCards from './menu-cards';
import MenuHorizontal from './menu-horizontal';
import { useState } from 'react';
import SettingsMenu from './settings-menu';
import { hasMenuSections } from 'app/lib/menu-sections';
import { buildMenuCurrentUrl, isMenuItemActive } from 'app/lib/conductor-route-match';
import { usePathname, useLocalSearchParams } from 'app/lib/hooks/router';
import { MENU_HIGHLIGHT_CLASS, useMenuHighlight } from 'app/ui/atoms/menu-highlight';
import { useInplacePage } from 'app/context/inplace-edit';
import { inplaceItemMarks, inplaceMenuMarks } from 'app/components/elements/inplace-edit/inplace-marks';

const conductorTheme = appSetting('theme', 'conductor');

const NO_TITLE_DESIGNBOXES = new Set([0, 10, 13, 3]);
const NO_PAD_DESIGNBOXES = new Set([0, 4, 1, 5, 3]);

/** Pull vertical block menus outward by -8px (-m-2, mt-0 when titled) so 12px rows sit 8px from the block edge. */
export function blockMenuPullClass(blockWrapperProps) {
    if (!blockWrapperProps || blockWrapperProps.contentOnly || blockWrapperProps.showPadding === false) {
        return '';
    }
    const block = blockWrapperProps.block;
    if (block?.designbox_id == null) {
        return '-m-2';
    }
    const id = Number(block.designbox_id);
    const hasPad = blockWrapperProps.showPadding ?? !NO_PAD_DESIGNBOXES.has(id);
    if (!hasPad) {
        return '';
    }
    const hasTitle = blockWrapperProps.showTitle ?? (
        !NO_TITLE_DESIGNBOXES.has(id) || Boolean(block?.menu?.items?.length)
    );
    return hasTitle ? '-mx-2 -mb-2 mt-0' : '-m-2';
}

// `itemsClassName`: classes for the list of links in place of the -8px block pull, e.g. the Conductor's left
// panel lines them up with its own links (`-mx-1`: a fixed `w-full` would cancel the right margin).
export default function ElementMenu({ data, blockWrapperProps, url, itemsClassName = '' }) {
    const MenuItemSidebarWithWrapper = components['menu-item']['sidebar_with_wrapper'];
    const highlightRef = useMenuHighlight();
    // The operator's edit mode marks the menu and its items for its overlay (inplace-overlay.web.tsx), as UNA's site.
    const isInplace = !!useInplacePage() && !!data?.content?.inplace;
    const pathname = usePathname();
    const searchParams = useLocalSearchParams();
    const currentPath = buildMenuCurrentUrl(url, pathname, searchParams);
    const depthClassNameMap = {
        0: '',
        1: conductorTheme.menu_categ_indent,
        2: 'pl-12',
        3: 'pl-16',
    };
    const getDepthClassName = (depth) => depthClassNameMap[depth] || '';
    const getItemId = (item, indexPath) => String(item?.id || item?.name || item?.url || item?.link || indexPath);
    const hasItemPath = (item) => {
        const path = String(item?.url || item?.link || '');
        return Boolean(path && path !== 'javascript:void(0)');
    };
    const hasActiveDescendant = (item) => {
        if (Boolean(item?.selected || item?.active)) return true;
        const itemPath = String(item?.url || item?.link || '');
        if (itemPath && itemPath !== 'javascript:void(0)') {
            if (isMenuItemActive(itemPath, currentPath)) return true;
        }
        const children = item?.subitems || [];
        return children.some((child) => hasActiveDescendant(child));
    };
    const topLevelItems = data?.content?.items || [];
    const buildInitialExpandedMap = (items = [], parentIndexPath = '') => {
        const map = {};
        items.forEach((item, index) => {
            const indexPath = parentIndexPath ? `${parentIndexPath}-${index}` : String(index);
            const itemId = getItemId(item, indexPath);
            const children = item?.subitems || [];
            if (!children.length) return;
            if (hasActiveDescendant(item)) {
                map[itemId] = true;
            }
            Object.assign(map, buildInitialExpandedMap(children, indexPath));
        });
        return map;
    };
    const [expandedMap, setExpandedMap] = useState(() => buildInitialExpandedMap(topLevelItems));

    const toggleExpanded = (id) => {
        setExpandedMap((prev) => ({ ...prev, [id]: !prev[id] }));
    };

    const renderItems = (items = [], depth = 0, parentIndexPath = '') =>
        items.map((item, index) => {
            const indexPath = parentIndexPath ? `${parentIndexPath}-${index}` : String(index);
            const itemId = getItemId(item, indexPath);
            const itemPath = (() => {
                const p = String(item?.url || item?.link || '').trim();
                if (!p || p === 'javascript:void(0)') return '';
                if (/^https?:/.test(p) || p.startsWith('/')) return p;
                return `/${p}`;
              })();
            const isActive = Boolean(item?.selected || item?.active) || isMenuItemActive(itemPath, currentPath);
            const children = item?.subitems || [];
            const hasChildren = children.length > 0;
            const isExpanded = Boolean(expandedMap[itemId]);
            const title = item?.title || item?.name;
            const icon = item?.icon || '';
            const canNavigate = hasItemPath(item);
            const rawAddon = item?.addon != null && String(item.addon).trim() !== ''
                ? item.addon
                : (item?.num != null && String(item.num).trim() !== '' ? String(item.num) : undefined);
            const addon = rawAddon != null && typeof rawAddon === 'object'
                ? rawAddon
                : (rawAddon != null && String(rawAddon).trim() !== '0'
                    ? { text: String(rawAddon).trim(), variant: 'neutral', hideZero: true }
                    : undefined);

            return (
                <View key={`lmenu-${itemId}`} className="w-full gap-1" {...(depth === 0 ? itemMarks(item) : {})}>
                    {/* Indent on a wrapper: on the button it loses to the inline contentInsets padding. */}
                    <View className={getDepthClassName(depth)}>
                    <MenuItemSidebarWithWrapper
                        link={canNavigate ? itemPath : undefined}
                        title={title}
                        icon={icon}
                        iconEnd={!canNavigate && hasChildren ? (isExpanded ? 'ChevronDown' : 'ChevronRight') : undefined}
                        isActive={isActive}
                        addon={addon}
                        onPress={!canNavigate && hasChildren ? () => toggleExpanded(itemId) : undefined}
                    />
                    </View>
                    {hasChildren && isExpanded ? (
                        <View className="gap-1">
                            {renderItems(children, depth + 1, indexPath)}
                        </View>
                    ) : null}
                </View>
            );
        });

    // A menu without items: no block, as on UNA's site (UNA sends none now; an older UNA sent it empty).
    if (!topLevelItems.length) return null

    const menuMarks = isInplace ? inplaceMenuMarks(data?.content) : {};
    const itemMarks = (item) => (isInplace ? inplaceItemMarks(item, (text) => decodeTextNode(stripTags(text))) : {});

    // A section's own list (the Settings page's `sys_account_settings`) in the sections its items without a link make
    // (`lib/menu-sections.ts`; an older UNA: the items' groups).
    const sectionItems = getMenuSectionListItems(data?.content, topLevelItems);
    if (hasMenuSections(sectionItems)) {
        return (
            <BlockWrapper {...blockWrapperProps}>
                <SettingsMenu items={sectionItems} hub={getMenuHub(data?.content)} />
            </BlockWrapper>
        );
    }

    // A menu UNA draws as a grid (its config says `"view": "grid"`, the home menu): tiles, as UNA's site draws it.
    if (getMenuView(data?.content) === 'grid') {
        return (
            <BlockWrapper {...blockWrapperProps}>
                <View className="w-full" {...menuMarks}><MenuGrid items={topLevelItems} itemMarks={isInplace ? itemMarks : undefined} /></View>
            </BlockWrapper>
        );
    }

    // A menu UNA draws as cards (`"view": "cards"`, the profile types of "Create your profile"), and any flat menu
    // whose items all carry a description: cards, as UNA's site draws them.
    const isChoiceList = topLevelItems.length > 0 && topLevelItems.every(
        (item) => typeof item?.info === 'string' && item.info.trim() && !(item?.subitems || []).length
    );
    if (getMenuView(data?.content) === 'cards' || isChoiceList) {
        return (
            <BlockWrapper {...blockWrapperProps}>
                <View className="w-full" {...menuMarks}><MenuCards items={topLevelItems} itemMarks={isInplace ? itemMarks : undefined} /></View>
            </BlockWrapper>
        );
    }

    // A menu UNA draws as a horizontal pill bar (`"view": "horizontal"`, e.g. Discussions categories on small screens).
    if (getMenuView(data?.content) === 'horizontal') {
        return (
            <BlockWrapper {...blockWrapperProps}>
                <View className="w-full" {...menuMarks}><MenuHorizontal items={topLevelItems} currentUrl={currentPath} itemMarks={isInplace ? itemMarks : undefined} /></View>
            </BlockWrapper>
        );
    }

    const pullClassName = itemsClassName || blockMenuPullClass(blockWrapperProps);

    return (
        <BlockWrapper {...blockWrapperProps}>
            <View ref={highlightRef} className={`${MENU_HIGHLIGHT_CLASS} gap-1 ${pullClassName}`.trim()} {...menuMarks}>
                {renderItems(topLevelItems)}
            </View>
        </BlockWrapper>
    );
}
