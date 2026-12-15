import type { ReactNode } from 'react';
import { Platform, type GestureResponderEvent } from 'react-native';
import { useLayoutSettings } from 'app/context/layout-settings';
import { useTranslation } from 'react-i18next';
import { Pressable, View, Row } from 'app/design/view';
import { Text } from 'app/design/typography';
import { MenuLabel } from 'app/ui/atoms/menu-label';
import { Icon } from 'app/ui/atoms/icon';
import Image from 'app/ui/atoms/image';
import { isEmoji, appSetting, resolveMenuItemDescription, cn } from 'app/lib/util';
import Link from 'app/ui/atoms/link'
import { cueAttributes, type PressCue } from 'app/lib/sound';
import type { DropdownMenuItemSize } from 'app/ui/atoms/dropdown-menu';

const menuSettings = appSetting('theme', 'dropdown_menu');

/** A UNA menu item as a dropdown row draws it. */
export type DropdownRowItem = {
    id?: string | number;
    /** A string label, or a node (a custom control) that renders itself. */
    title?: ReactNode;
    /** Icon name, emoji, or raw SVG. */
    icon?: string;
    /** Image URL; wins over `icon`. */
    image?: string;
    icon_size?: number;
    class_item_icon?: string;
    addClassName?: string;
    animated?: boolean;
    link?: string;
    target?: string;
    /** `group_header` or `separator` structure sectioned menus; anything else is a row. */
    type?: string;
    /** true or false makes the row a radio option; true marks it current. */
    selected?: boolean;
    /** The current page's row of a navigation menu: the selected look and `aria-current`, not a radio option. */
    current?: boolean;
    /** Destructive action (Sign out, Delete): red text, soft red hover wash and icon chip. */
    destructive?: boolean;
    /** First group header of a sectioned menu. */
    first?: boolean;
    /** The cue the row plays when pressed (web); false for none. */
    sound?: PressCue;
    [key: string]: unknown;
};

type SelectHandler = (event: GestureResponderEvent, item: DropdownRowItem) => void;

/** Theme keys of `theme.dropdown_menu` (and their `_selected` twins) a variant uses instead of the defaults. */
export type DropdownRowClasses = {
    item?: string;
    item_text_key?: string;
    item_cnt_key?: string;
    item_row?: string;
};

type Presets = Record<string, any>;

export type DropdownMenuItemProps = {
    item: DropdownRowItem;
    index: number;
    /** Wraps the row in a Link. */
    link?: string;
    handleSelect?: SelectHandler;
    classes?: DropdownRowClasses;
    className?: string;
    counter?: ReactNode;
    handleCounter?: SelectHandler;
    mode?: string;
    /** Row size of a vertical list (`theme.dropdown_menu.item_sizes`); regular by default. */
    size?: DropdownMenuItemSize;
    /**
     * Set (true or false) for a disclosure row, a group that folds its rows in place: a chevron at the
     * end, turned while open, and `aria-expanded`. `handleSelect` toggles it.
     */
    expanded?: boolean;
    /** A row (or group title) inside an open group, inset by `theme.dropdown_menu.item_nested`. */
    nested?: boolean;
    /** Icons as a 24px glyph without a circle (`theme.dropdown_menu.item_plain_*`), as in the header's tabs. */
    plainIcons?: boolean;
};

/** Selected (a picked option) or the current page's row. */
const isOn = (item: DropdownRowItem): boolean => !!item.selected || !!item.current;

const getIcon = (oItem: DropdownRowItem, iconSize: number, imageClass = 'h-8 w-8 rounded-full', plain = false) => {
    const image = oItem?.image
    if (typeof image === 'string' && image && /^(https?:|file:|content:|data:)/i.test(image)) {
        return (
            <Image
                src={image}
                className={imageClass}
                view="cover"
                sizes="auto"
            />
        )
    }
    if (!oItem?.icon) return null;

    const selected = isOn(oItem);
    // In the item's icon circle the glyph takes the label's colour; the selected one is the circle's foreground.
    // A plain glyph (no circle) takes the label's colour too, and the current row's accent-foreground.
    let glyphClass = menuSettings.item_icon || plain ? menuSettings.item_icon_glyph : null;
    if (oItem.destructive)
        glyphClass = menuSettings.item_icon_destructive_glyph ?? 'text-destructive';
    else if (selected)
        glyphClass = plain
            ? (menuSettings.item_plain_current_glyph ?? 'text-accent-foreground')
            : (menuSettings.item_icon_selected ?? 'text-accent-foreground');
    const className = [oItem?.class_item_icon, oItem?.addClassName, glyphClass]
        .filter(Boolean)
        .join(' ');

    if (isEmoji(oItem.icon)) {
        return <Text className={className}>{oItem.icon}</Text>;
    } else {
        const useAnimated = oItem.animated === true;
        return (
            <Icon
                className={className}
                icon={oItem.icon}
                size={oItem?.icon_size || iconSize}
                animated={useAnimated}
            />
        );
    }
};

/**
 * Classes for a vertical row of `size` (`theme.dropdown_menu.item_sizes`): the size-free base plus that size.
 * Regular, or a size the theme doesn't have, keeps the plain presets (`item_ver`, `item_icon`, `item_text`, ...).
 */
const sizedPresets = (size?: DropdownMenuItemSize): Presets | null => {
    const sz = size && size !== 'regular' ? menuSettings.item_sizes?.[size] : null;
    if (!sz)
        return null;
    return {
        item_ver: `${menuSettings.item_ver_base} ${sz.item}`,
        item_icon: `${menuSettings.item_icon_base} ${sz.icon}`,
        item_icon_active: `${menuSettings.item_icon_active_base} ${sz.icon}`,
        item_icon_destructive: `${menuSettings.item_icon_destructive_base} ${sz.icon}`,
        item_text: `${menuSettings.item_text_base} ${sz.text}`,
        item_text_selected: `${menuSettings.item_text_selected_base} ${sz.text}`,
        item_text_destructive: `${menuSettings.item_text_destructive_base} ${sz.text}`,
        item_image: `rounded-full ${sz.icon}`,
        icon_size: sz.icon_size,
    };
};

function GroupHeader({ item, nested }: Readonly<{ item: DropdownRowItem; nested?: boolean }>) {
    const headerClass = item.first
        ? (menuSettings.item_group_header_first ?? menuSettings.item_group_header)
        : menuSettings.item_group_header;
    return (
        <View className={cn(headerClass || 'px-2 pt-3 pb-1', nested && menuSettings.item_nested)}>
            <Text
                role="heading"
                aria-level={2}
                className={menuSettings.item_group_header_text || 'text-xs font-semibold uppercase tracking-wide text-muted-foreground'}
            >
                {item.title}
            </Text>
        </View>
    );
}

/**
 * Press handler, plus the radio role when the item is a pickable option (`selected` true or false), or the
 * button role and expanded state of a disclosure row (`expanded` true or false).
 */
const getPressProps = (item: DropdownRowItem, handleSelect?: SelectHandler, expanded?: boolean) => {
    if (typeof handleSelect !== 'function')
        return {};
    const props = { onPress: (event: GestureResponderEvent) => handleSelect(event, item) };
    if (typeof expanded === 'boolean') {
        return {
            ...props,
            accessibilityRole: 'button' as const,
            accessibilityState: { expanded },
            'aria-expanded': expanded,
        };
    }
    if (item.selected !== true && item.selected !== false)
        return props;
    return {
        ...props,
        accessibilityRole: 'radio' as const,
        accessibilityState: { selected: !!item.selected, checked: !!item.selected },
        'aria-checked': !!item.selected,
    };
};

/** Label classes: the variant's text preset (`classes.item_text_key`), its `_selected` or `_destructive` twin. */
const getTextClass = (presets: Presets, item: DropdownRowItem, classes?: DropdownRowClasses, plain?: boolean): string => {
    const itemTextKey = classes?.item_text_key || (plain && presets.item_plain_text ? 'item_plain_text' : 'item_text');
    if (item.destructive && presets[`${itemTextKey}_destructive`])
        return presets[`${itemTextKey}_destructive`];
    const selectedClass = isOn(item) ? presets[`${itemTextKey}_selected`] : null;
    return selectedClass ?? presets[itemTextKey] ?? presets.item_text;
};

/** Web: rows with an animated icon play it while the pointer is over the row. */
/** A string title with its description under it (`resolveMenuItemDescription`). */
function ItemLabel({ item, textClass, size, classes }: Readonly<Pick<DropdownMenuItemProps, 'item' | 'size' | 'classes'> & { textClass: string }>) {
    const { t } = useTranslation();
    const description = resolveMenuItemDescription(item);
    // A fixed tab row keeps its single-line preset. Larger fonts need their own leading.
    const fixed = classes?.item_cnt_key === 'item_cnt_tabs_overflow';
    return (
        <View className={menuSettings.item_text_cnt ?? 'min-w-0 flex-1 flex flex-col self-center justify-center overflow-hidden'}>
            {fixed || (size && size !== 'regular') ? (
                <Text numberOfLines={fixed ? 1 : 2} className={textClass}>{item.title}</Text>
            ) : (
                <MenuLabel className={textClass}>{item.title}</MenuLabel>
            )}
            {!!description && (
                <Text className={menuSettings.item_description ?? 'text-xs font-normal leading-tight text-pretty text-muted-foreground px-2'}>{t(description)}</Text>
            )}
        </View>
    );
}

/**
 * The cue a row plays when pressed (web; native menus are bottom sheets and stay quiet). `item.sound` changes it;
 * false for an option whose choice answers itself (the Sounds level). A disclosure row opens or closes its group.
 */
const getPressCue = (item: DropdownRowItem, expanded?: boolean): PressCue => {
    if (item.sound != null) return item.sound;
    if (typeof expanded !== 'boolean') return 'select';
    return expanded ? 'close' : 'open';
};

/** The selected row's fill: the accent, or with plain icons the header's current tab. */
const getOnClass = (item: DropdownRowItem, plain?: boolean): string | false => {
    if (!isOn(item)) return false;
    return plain ? (menuSettings.item_plain_current ?? 'bg-accent') : (menuSettings.item_selected ?? 'bg-accent');
};

/** The row's own classes: the variant's preset, the selected or destructive look, the inset of a row inside an open group. */
const getRowClass = (presets: Presets, item: DropdownRowItem, classes?: DropdownRowClasses, className?: string, nested?: boolean, plain?: boolean): string =>
    cn(
        'group',
        className,
        presets[classes?.item || 'item_ver'],
        item.destructive ? (presets.item_destructive ?? 'neo-menu-destructive web:hover:bg-destructive/10 text-destructive') : getOnClass(item, plain),
        plain && menuSettings.item_plain_row,
        nested && menuSettings.item_nested
    );

/** The icon circle's classes: the solid one for the selected item, soft red for destructive. */
const getIconWrapClass = (presets: Presets, item: DropdownRowItem, plain?: boolean): string => {
    if (plain) return presets.item_plain_icon;
    if (item.destructive) return presets.item_icon_destructive ?? presets.item_icon;
    return isOn(item) ? (presets.item_icon_active ?? presets.item_icon) : presets.item_icon;
};

/** Whether a row draws plain icons (the theme has them and the menu asks), and the icon's size. */
const getIconSetup = (presets: Presets, plainIcons?: boolean): { plain: boolean; iconSize: number; showIconBox: boolean } => {
    const plain = !!plainIcons && !!presets.item_plain_icon;
    return {
        plain,
        iconSize: (plain ? presets.item_plain_icon_size : presets.icon_size) || 16,
        showIconBox: plain || !!menuSettings.item_icon,
    };
};

/** A disclosure row's chevron: down while closed, turned up while open. */
function DisclosureChevron({ expanded, size }: Readonly<{ expanded: boolean; size: number }>) {
    return (
        <View className={cn(menuSettings.item_disclosure, expanded && menuSettings.item_disclosure_open)}>
            <Icon icon="ChevronDown" size={size} className={menuSettings.item_icon_glyph} />
        </View>
    );
}

export default function DropdownMenuItem({ item, index, link, handleSelect, classes, className, counter, handleCounter, size, expanded, nested, plainIcons }: Readonly<DropdownMenuItemProps>) {
    const { densityPref } = useLayoutSettings();
    const key = item.id ?? index;
    const presets: Presets = { ...menuSettings, ...sizedPresets(size) };
    const { plain, iconSize, showIconBox } = getIconSetup(presets, plainIcons);

    // A node title renders itself; its onPress is already handled inside MenuItemEx, so no outer Pressable.
    if (typeof item.title !== 'string')
        return <>{item.title}</>;

    if (item.type === 'separator') {
        return <View key={key}>{item.title}</View>;
    }

    if (item.type === 'group_header')
        return <GroupHeader key={key} item={item} nested={nested} />;

    const disclosure = typeof expanded === 'boolean';

    // Only the default circle follows density. Plain glyphs, sized menus and explicit glyph sizes keep their settings.
    const compact = densityPref === 'compact' && !plain && showIconBox && (!size || size === 'regular')
        ? menuSettings.item_compact : undefined;
    if (compact?.row) presets.item_ver = cn(presets.item_ver, compact.row);
    const imageClass = compact ? cn(presets.item_image, compact.circle) : presets.item_image;
    const icon = getIcon(item, compact?.icon_size ?? iconSize, imageClass, plain);
    const iconWrapClass = cn(getIconWrapClass(presets, item, plain), compact?.circle);

    const itemCntClass = menuSettings[classes?.item_cnt_key ?? 'item_cnt'] ?? menuSettings.item_cnt;
    const rowClassName = classes?.item_row ?? 'justify-between items-start';

    // A link row is the child of `<Link asChild>` (below). Web wraps it in an anchor; on
    // native the Link hands its onPress to the child, so the row has to be pressable.
    const Wrapper = handleSelect || (link && Platform.OS !== 'web') ? Pressable : View;
    const pressProps = getPressProps(item, handleSelect, expanded);
    const Content = (
        <Wrapper
            className={getRowClass(presets, item, classes, className, nested, plain)}
            key={key}
            {...pressProps}
            {...(handleSelect || link ? cueAttributes(getPressCue(item, expanded)) : {})}
            {...(item.marks as Record<string, string | undefined> | undefined)}
        >
            <Row className={`${rowClassName} w-full min-w-0`}>
                {/* A disclosure's label shares the row with its chevron (views don't shrink by default), and sits at
                    the chevron's middle: the chevron is taller than a label without an icon, which the row's
                    `items-start` would leave above the labels of the rows around it. */}
                <View className={cn(itemCntClass, disclosure && 'flex-1 self-center')}>
                {!!icon && showIconBox && <View className={iconWrapClass}>{icon}</View>}
                {!!item.title && <ItemLabel item={item} size={size} classes={classes} textClass={getTextClass(presets, item, classes, plain)} />}
                </View>
                {!!counter && typeof handleCounter === 'function' && (
                    <Pressable className='mr-1' onPress={(event: GestureResponderEvent) => handleCounter(event, item)}>
                        <Text className={presets.item_text}>{counter}</Text>
                    </Pressable>
                )}
                {disclosure && <DisclosureChevron expanded={expanded} size={iconSize} />}
            </Row>
        </Wrapper>
    );

    return (
        link ? (
            <Link
                href={link}
                mode="plain"
                className="block"
                target={item.target === 'blank' ? '_blank' : item.target}
                asExternal={item.target === '_blank' || item.target === 'blank'}
                aria-current={isOn(item) ? 'page' : undefined}
            >
                {Content}
            </Link>
        ) : (
            Content
        )
    );
}
