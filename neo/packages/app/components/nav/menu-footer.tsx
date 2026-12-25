import { canRenderInitialFooter, footerLanguage, footerLanguageTrigger, footerThemeOptions, footerControl, footerLabel, footerSections, preferenceIcon } from 'app/lib/footer-menu';
import { View } from 'app/design/view'
import { Platform } from 'react-native'
import { appSetting, findIconFromRemote, cn, getMenuItemChildren, isExternalUrl, isMenuItemNavigable, menuItemsByName, menuItemsByNameNew } from 'app/lib/util'
import { useTranslation } from 'react-i18next';
import { useContext, useMemo, memo, type ReactNode } from 'react';
import { NeoButtonLink } from 'app/design/controls'
import { Text } from 'app/design/typography'
import { MenuLabel } from 'app/ui/atoms/menu-label';
import { Icon } from 'app/ui/atoms/icon'
import Image from 'app/ui/atoms/image'
import { useCurrentUserNoCounters } from 'app/context/user';
import { InitialMenusContext, useMenuData } from 'app/context/menu-data';
import { menuViewerKey } from 'app/lib/menu-remember';
import { useInplaceMarksOn } from 'app/context/inplace-edit';
import { inplaceItemMarks, inplaceMenuMarks } from 'app/components/elements/inplace-edit/inplace-marks';
import { useLayoutSettings } from 'app/context/layout-settings';
import DropdownMenu, { type DropdownMenuItemData } from 'app/ui/atoms/dropdown-menu';
import { localeIconName } from 'app/ui/atoms/tag-glyph-icons';
import { SOUND_LEVEL_ITEMS, useSoundsLevel } from 'app/lib/hooks/use-sounds-level';
import { CONTRAST_ITEMS, MOTION_ITEMS, DENSITY_ITEMS, useContrastChoice, useMotionChoice, useDensityChoice } from 'app/lib/hooks/use-a11y';
import Switch from 'app/ui/atoms/switcher';
import { useScreenPagePath } from 'app/lib/navigation/screen-page-path';
import { usePageFooterWidth } from 'app/ui/molecules/page/page-footer-width';
import { setInplaceEditMode, useInplaceEditMode } from 'app/context/inplace-edit';

/** A footer item as UNA sends it (BxBaseMenuFooter::_getMenuItemAPI), or as a caller passes it in `menu_items`. */
type FooterMenuItem = {
    id?: string | number;
    name?: string;
    title?: string;
    /** The accessible name of an item without a title (the Powered by badge). */
    title_attr?: string;
    link?: string;
    /** Icon name, or raw SVG (the badge). */
    icon?: string;
    image?: string;
    icon_only?: boolean | number | string;
    /** `text`: a line, not a link (the copyright notice). */
    display_type?: string;
    text?: string;
    /** The text on phones. */
    text_short?: string;
    /** `switch_language`: the site's languages (UNA sends the item while it has two or more). */
    languages?: string[];
    language_labels?: Record<string, string>;
    color_schemes?: { name: string; title: string; icon: string }[];
    /** The item's children (Navigation: items whose parent it is). With any, the item is a menu of them, not a link. */
    subitems?: FooterMenuItem[];
};

function footerImage(item: FooterMenuItem) {
    return item.image ? <Image alt="" src={item.image} className="h-4 w-4" view="contain" sizes="16px" /> : undefined;
}

/** The look every footer control takes (MenuFooterComponent). */
type FooterVisualProps = {
    switchStyle?: string;
    style: string;
    controlSize: string;
    className: string;
    textClassName: string;
    contentInsets?: { x: number };
    /** The look of the icon-only triggers (language, theme, sounds): buttons, while the links are text. */
    iconStyle: string;
    /** Classes of the icon-only triggers. */
    iconClassName: string;
    /** Their extended hit area, when it must not reach a neighbour's. */
    iconHitSlop?: { top: number; right: number; bottom: number; left: number };
};

/** The legacy `btnStyle` prop: a button look, or ButtonLink's variant and size. */
type FooterButtonStyle = {
    style?: string;
    controlSize?: string;
    variant?: string;
    size?: string;
    containerClassName?: string;
    textClassName?: string;
    className?: string;
};

type MenuFooterProps = {
    cntClasses?: string;
    btnStyle?: FooterButtonStyle;
    menu_items?: FooterMenuItem[];
    variant?: string;
    size?: string;
    itemClassName?: string;
};

type FooterControlProps = { visualProps: FooterVisualProps };

/** UNA's Powered by badge: an item whose icon is its SVG. */
type FooterBadge = FooterMenuItem & { icon: string };

// Two sections, links and switchers, in one row that wraps: side by side while they fit (apart from
// lg), each on its own centred line when they don't. As tall as the site's footer (#bx-footer): the 1px
// separator, 16px, the 28px row, 16px; no minimum height, which put the row 3px above the middle.
export const MENU_FOOTER_CLASSES = 'flex w-full items-center border-t border-border/60 justify-center lg:justify-between flex-row flex-wrap gap-x-6 gap-y-4 p-4';
// max-w-full: View doesn't shrink, so a section wider than the footer wraps its items instead of spilling out.
// The 16px gaps hold the touch areas: a 28px `mini` item reaches 44px with its 8px hitSlop on each side,
// so neighbours (and wrapped lines) meet without overlapping.
const FOOTER_SECTION_CLASSES = 'max-w-full flex-row flex-wrap items-center justify-center gap-4';

/** UNA's footer item that the Accessibility button stands for (BxBaseMenuFooter::TOOLS). */
const FOOTER_A11Y_ITEM = 'accessibility';
/** UNA's footer item that the Edit mode switch stands for: UNA sends it to the operator who may edit in place. */
const FOOTER_EDIT_MODE_ITEM = 'edit_mode';
const FOOTER_EDIT_MODE_ITEMS = [
    { id: 'on', titleKey: 'edit_mode_on', icon: 'Pencil' },
    { id: 'off', titleKey: 'edit_mode_off', icon: 'PencilOff' },
];
// Accessibility uses the same icon presets as vertical dropdowns.
const FOOTER_A11Y_LIST_CLASSES = 'gap-[4px] w-[256px] max-w-full';
const FOOTER_A11Y_ROW_CLASSES = 'gap-[8px] ps-[8px] pe-[12px] rounded-xl web:hover:bg-neutral-950/[0.06] web:dark:hover:bg-neutral-50/[0.08] web:active:bg-neutral-950/[0.11] web:dark:active:bg-neutral-50/[0.14] active:bg-neutral-950/[0.11] dark:active:bg-neutral-50/[0.14] web:transition-colors web:duration-150 web:ease-out';
const footerMenuTheme = appSetting('theme', 'dropdown_menu');
const FOOTER_A11Y_TEXT_CLASSES = 'flex-1 min-w-0 text-sm font-medium text-secondary-foreground web:group-hover:text-foreground web:transition-colors web:duration-150 web:ease-out';
const FOOTER_LINKS_CLASSES = FOOTER_SECTION_CLASSES;
// The footer's look: quiet text links, 14px in a 28px control, secondary text that turns foreground on
// hover (NeoButton style `text`), like the site's footer (#bx-menu-footer in UNA's tailwind.css).
// A caller that passes `variant`, `size` or `btnStyle` keeps the button look it asks for.
const FOOTER_TEXT_STYLE = { style: 'text', controlSize: 'mini', textClassName: 'text-sm' };
// Settings use the historical misspelling; keep this key aligned with settings/layout.js.
const AVAILABLE_LANGS_SETTING_KEY = 'avaliable_langs';
const FOOTER_THEME_ITEMS = [
    { id: 'auto', titleKey: 'theme_footer_auto', labelKey: 'theme_level_auto', icon: 'Eclipse' },
    { id: 'light', titleKey: 'theme_footer_light', labelKey: 'theme_level_light', icon: 'Sun' },
    { id: 'dark', titleKey: 'theme_footer_dark', labelKey: 'theme_level_dark', icon: 'Moon' },
];

const linkVariantToNeoStyle: Record<string, string> = {
    default: 'plain',
    secondary: 'borderless',
    accent: 'link',
    primary: 'borderedProminent',
    ghost: 'borderless',
    link: 'link',
};

const linkSizeToNeoControlSize: Record<string, string> = {
    xs: 'mini',
    sm: 'small',
    md: 'regular',
    base: 'regular',
    lg: 'large',
};

const normalizeFooterHref = (href: unknown = '') => {
    const value = typeof href === 'string' ? href.trim() : '';
    if (!value) return '';
    if (
        value.startsWith('/') ||
        value.startsWith('#') ||
        value.startsWith('//') ||
        /^[a-zA-Z][a-zA-Z\d+\-.]*:/.test(value)
    ) {
        return value;
    }
    return `/${value}`;
};

const menuFooterSkeletonWidths = ['w-12', 'w-12', 'w-12', 'w-12', 'w-12'];

function MenuFooterSkeleton({ cntClasses, children }: Readonly<{ cntClasses: string; children?: ReactNode }>) {
    return (
        <View className={cntClasses}>
            <View className={FOOTER_LINKS_CLASSES}>
                {/* 20px + 2 × 4px: the 28px row of a `mini` link, so the footer keeps its height when the links arrive.
                    No side margin: the section's gap spaces the links too. */}
                {menuFooterSkeletonWidths.map((width, index) => (
                    <View
                        key={`menu-footer-skeleton-${index}`}
                        className={`h-5 my-1 ${width} rounded-full bg-muted animate-pulse`}
                    />
                ))}
            </View>
            {children ? <View className={FOOTER_SECTION_CLASSES}>{children}</View> : null}
        </View>
    );
}

// A line UNA sends as text, not a link (BxBaseMenuFooter::_getMenuItemAPI: the copyright notice, or a text item
// added in Navigation). The short form on phones, the full one from tablet width, in the links' size and colour; it
// sits in a 28px row like the links but doesn't react to the pointer.
function FooterTextItem({ item, visualProps }: Readonly<FooterControlProps & { item: FooterMenuItem }>) {
    const text = item.text || item.title;
    const short = item.text_short || text;
    const textClassName = cn('text-secondary-foreground', visualProps.textClassName);

    return (
        <View className="min-h-7 justify-center">
            {short === text ? (
                <Text className={textClassName}>{text}</Text>
            ) : (
                <>
                    <Text className={cn('sm:hidden', textClassName)}>{short}</Text>
                    <Text className={cn('hidden sm:flex', textClassName)}>{text}</Text>
                </>
            )}
        </View>
    );
}

function FooterThemeSwitcher({ item, visualProps }: Readonly<FooterControlProps & { item: FooterMenuItem }>) {
    const { t } = useTranslation();
    const { themeName, setThemeName } = useLayoutSettings();
    const currentThemeName = themeName || 'auto';

    const items = useMemo((): DropdownMenuItemData[] => {
        const options = footerThemeOptions(item.color_schemes);
        const choices = options.length ? options : FOOTER_THEME_ITEMS.map(theme => ({
            id: theme.id, title: t(theme.titleKey), icon: theme.icon,
        }));
        return choices.map((theme) => ({
            key: theme.id,
            id: theme.id,
            name: theme.id,
            title: theme.title,
            icon: theme.icon,
            selected: currentThemeName === theme.id,
        }));
    }, [item.color_schemes, currentThemeName, t]);
    const currentThemeItem = FOOTER_THEME_ITEMS.find((theme) => theme.id === currentThemeName) ?? FOOTER_THEME_ITEMS[0]!;
    const themeLabel = item.title || item.title_attr || t(currentThemeItem.labelKey);

    return (
        <DropdownMenu
            items={items}
            onSelect={(item) => setThemeName(item.id)}
            buttonProps={{
                image: footerImage(item) ?? preferenceIcon(findIconFromRemote(item.icon), 'Eclipse', currentThemeItem.icon),
                ...footerControl(item, themeLabel),
                style: visualProps.iconStyle,
                controlSize: visualProps.controlSize,
                className: visualProps.iconClassName,
                hitSlop: visualProps.iconHitSlop,
                textClassName: visualProps.textClassName,
            }}
        />
    );
}

function FooterSoundsLevel({ item, visualProps }: Readonly<FooterControlProps & { item: FooterMenuItem }>) {
    const { t } = useTranslation();
    const { level, setLevel } = useSoundsLevel();

    // The chosen level answers itself (`setLevel` plays it at the new level), so its option makes no sound of its own.
    const items: DropdownMenuItemData[] = SOUND_LEVEL_ITEMS.map((option) => ({
        key: option.id,
        id: option.id,
        name: option.id,
        title: t(option.titleKey),
        icon: option.icon,
        selected: level === option.id,
        sound: false,
    }));
    const current = SOUND_LEVEL_ITEMS.find((option) => option.id === level) ?? SOUND_LEVEL_ITEMS[0]!;
    const label = item.title || t(current.labelKey);

    return (
        <DropdownMenu
            items={items}
            onSelect={(item) => {
                const next = SOUND_LEVEL_ITEMS.find((option) => option.id === item.id);
                if (next) setLevel(next.id);
            }}
            buttonProps={{
                image: footerImage(item) ?? preferenceIcon(findIconFromRemote(item.icon), 'Volume2', current.icon),
                ...footerControl(item, label),
                style: visualProps.iconStyle,
                controlSize: visualProps.controlSize,
                className: visualProps.iconClassName,
                hitSlop: visualProps.iconHitSlop,
                textClassName: visualProps.textClassName,
            }}
        />
    );
}

// The footer's Accessibility item, as on UNA's site (BxBaseFunctions::getAccessibilityMenu): an icon-only button that opens
// Increase contrast and Reduce motion, each a switch that shows what applies now (the viewer's choice, else the system's)
// and saves the opposite when turned. The same settings as the dashboard's and the drawer's Preferences (use-a11y.ts).
function FooterAccessibility({ item, visualProps }: Readonly<FooterControlProps & { item: FooterMenuItem }>) {
    const { t } = useTranslation();
    const contrast = useContrastChoice();
    const motion = useMotionChoice();
    const density = useDensityChoice();
    const compactRow = density.item.id === 'compact' ? footerMenuTheme.item_compact : undefined;
    // UNA names it (`title_attr`, the item's system title); an older UNA sends no name.
    const label = item.title || item.title_attr || t('a11y_menu');
    const rows = [
        {
            key: 'contrast',
            title: t('a11y_contrast'),
            icon: CONTRAST_ITEMS[0]!.icon,
            on: contrast.item.id === 'more',
            set: (on: boolean) => contrast.set(on ? 'more' : 'standard'),
        },
        {
            key: 'motion',
            title: t('a11y_motion'),
            icon: MOTION_ITEMS[0]!.icon,
            on: motion.item.id === 'reduce',
            set: (on: boolean) => motion.set(on ? 'reduce' : 'full'),
        },
        {
            key: 'density',
            title: t('a11y_density'),
            icon: DENSITY_ITEMS[0]!.icon,
            on: density.item.id === 'compact',
            set: (on: boolean) => density.set(on ? 'compact' : 'default'),
        },
    ];

    return (
        <DropdownMenu
            // Popup on native too: a native sheet draws only `items`, and the switches are in `header`.
            mode="popup"
            items={[]}
            header={
                <View className={FOOTER_A11Y_LIST_CLASSES}>
                    {rows.map((row) => (
                        <Switch
                            key={row.key}
                            className={cn(compactRow?.row ?? footerMenuTheme.item_sizes?.regular?.item, FOOTER_A11Y_ROW_CLASSES)}
                            value={row.on}
                            onValueChange={row.set}
                            size="small"
                            buttonStyle={visualProps.switchStyle}
                            label={row.title}
                        >
                            <View className={cn(footerMenuTheme.item_icon, compactRow?.circle)}>
                                <Icon icon={row.icon} size={compactRow?.icon_size ?? footerMenuTheme.icon_size} className={footerMenuTheme.item_icon_glyph} />
                            </View>
                            <MenuLabel className={FOOTER_A11Y_TEXT_CLASSES}>{row.title}</MenuLabel>
                        </Switch>
                    ))}
                </View>
            }
            buttonProps={{
                image: footerImage(item) || item.icon || 'CirclePersonArmsSpread',
                ...footerControl(item, label),
                style: visualProps.iconStyle,
                controlSize: visualProps.controlSize,
                className: visualProps.iconClassName,
                hitSlop: visualProps.iconHitSlop,
                textClassName: visualProps.textClassName,
            }}
        />
    );
}

// The footer's Edit mode item, as on UNA's site (BxBaseMenuFooter::getInplaceEditMenu): an icon-only button that opens
// On and Off, in the accent colour while the mode is on. The blocks the page marks `inplace_edit` show their Edit button then.
function FooterEditMode({ item, visualProps }: Readonly<FooterControlProps & { item: FooterMenuItem }>) {
    const { t } = useTranslation();
    const on = !!useInplaceEditMode();
    const items: DropdownMenuItemData[] = FOOTER_EDIT_MODE_ITEMS.map((option) => ({
        key: option.id,
        id: option.id,
        name: option.id,
        title: t(option.titleKey),
        icon: option.icon,
        selected: (option.id === 'on') === on,
    }));
    const label = item.title || t(on ? 'edit_mode_on' : 'edit_mode_off') || item.title_attr || '';

    return (
        <DropdownMenu
            items={items}
            onSelect={(option) => setInplaceEditMode(option.id === 'on')}
            buttonProps={{
                image: footerImage(item) || item.icon || 'Pencil',
                ...footerControl(item, label),
                style: visualProps.iconStyle,
                controlSize: visualProps.controlSize,
                className: cn(visualProps.iconClassName, on && 'text-primary'),
                textClassName: cn(visualProps.textClassName, on && 'text-primary'),
                hitSlop: visualProps.iconHitSlop,
            }}
        />
    );
}

// UNA's Powered by badge: the item's own SVG, the UNA logo (Navigation keeps it editable), 24px tall as on
// the site, in the links' colour (`currentColor`), foreground on hover. Its name ("Powered by UNA", in the
// site's language) is its tooltip and accessible name.
const BADGE_HEIGHT = 24;
const isSvgBadge = (item: FooterMenuItem): item is FooterBadge => typeof item.icon === 'string' && item.icon.startsWith('<svg') && !item.title;
const badgeWidth = (svg: string) => {
    const [, width, height] = /viewBox="\s*[\d.-]+\s+[\d.-]+\s+([\d.]+)\s+([\d.]+)\s*"/i.exec(svg) ?? [];
    return width && height && +height ? Math.round((BADGE_HEIGHT * +width) / +height) : BADGE_HEIGHT;
};

function FooterBadgeItem({ item, href, visualProps }: Readonly<FooterControlProps & { item: FooterBadge; href: string }>) {
    return (
        <NeoButtonLink
            href={href}
            target="_blank"
            accessibilityLabel={item.title_attr || undefined}
            tooltip={item.title_attr || undefined}
            tooltipSide="top"
            style={visualProps.style}
            controlSize={visualProps.controlSize}
            contentInsets={visualProps.contentInsets}
            className={cn('group', visualProps.className)}
        >
            <Icon
                icon={item.icon}
                width={badgeWidth(item.icon)}
                height={BADGE_HEIGHT}
                className="text-secondary-foreground web:transition-colors group-hover:text-foreground"
            />
        </NeoButtonLink>
    );
}

function FooterLanguageSwitcher({ item, langs, visualProps }: Readonly<FooterControlProps & { item: FooterMenuItem; langs: string[] }>) {
    const { t, i18n } = useTranslation();
    const { lang, langCode, autoLangCode, setLang, hydrated } = useLayoutSettings();
    // The chosen option ('auto' for System), and the language actually in use (langCode), which the
    // trigger shows. The System option always names the device's language (autoLangCode), even while
    // another language is chosen, because that is what choosing it switches to.
    const { currentLang, activeLang } = footerLanguage(langs, lang, langCode, hydrated, i18n.language);

    const items = useMemo((): DropdownMenuItemData[] => (
        langs.map((language) => ({
            key: language,
            id: language,
            name: language,
            title: language === 'auto' && autoLangCode
                ? `${t('lang_auto')} (${autoLangCode.toUpperCase()})`
                : t('lang_' + language),
            // The language's own glyph (EN, RU, ...); System and languages xymbols has no glyph for keep the generic icon.
            icon: localeIconName(language) || 'Languages',
            selected: currentLang === language,
        }))
    ), [autoLangCode, currentLang, langs, t]);

    if (langs.length <= 1 || !currentLang) return null;

    const caption = item.language_labels?.[activeLang];
    const { showImage, ...trigger } = footerLanguageTrigger(item, activeLang, caption, t('lang_' + activeLang));

    return (
        <DropdownMenu
            items={items}
            onSelect={(item) => setLang(item.id)}
            buttonProps={{
                image: showImage ? footerImage(item) || item.icon || localeIconName(activeLang) || 'Languages' : undefined,
                ...trigger,
                tooltipSide: 'top',
                style: visualProps.iconStyle,
                controlSize: visualProps.controlSize,
                // A locale code can be wider than an icon. Let the label set the width without enlarging the row.
                className: cn(visualProps.iconClassName, !showImage && 'min-w-control-mini web:max-w-none px-1'),
                hitSlop: visualProps.iconHitSlop,
                textClassName: visualProps.textClassName,
            }}
        />
    );
}

/** The look of the footer's controls: the legacy `btnStyle`, `variant` and `size` props, else quiet text links. */
function footerVisualProps(btnStyle: FooterButtonStyle | undefined, variant?: string, size?: string, itemClassName?: string): FooterVisualProps {
    const legacy: FooterButtonStyle = btnStyle || {};
    const legacyVariant = variant ?? legacy.variant;
    const legacySize = size ?? legacy.size;
    const style = legacy.style ?? (legacyVariant ? linkVariantToNeoStyle[legacyVariant] ?? 'link' : FOOTER_TEXT_STYLE.style);
    const isText = style === FOOTER_TEXT_STYLE.style;
    return {
        style,
        controlSize: legacy.controlSize ?? (legacySize ? linkSizeToNeoControlSize[legacySize] ?? 'small' : FOOTER_TEXT_STYLE.controlSize),
        className: legacy.containerClassName ?? '',
        textClassName: itemClassName ?? legacy.textClassName ?? legacy.className ?? (isText ? FOOTER_TEXT_STYLE.textClassName : ''),
        // Text links sit flush; the section's gap spaces them.
        contentInsets: isText ? { x: 0 } : undefined,
        // The icon-only triggers are borderless buttons: no fill at rest, the button fill on hover, focus and press,
        // as the site's (#bx-menu-footer, tailwind.css). 28px squares (`mini`) around a 16px icon, so the row stays
        // 28px tall. Their 4px sides overlap the gaps, so the squares are 8px apart and their hit areas reach 4px to
        // the sides (36px wide) and 8px up and down, meeting a neighbour's without overlapping.
        iconStyle: isText ? 'borderless' : style,
        iconClassName: cn(legacy.containerClassName ?? '', isText ? '-mx-1' : ''),
        iconHitSlop: isText ? { top: 8, right: 4, bottom: 8, left: 4 } : undefined,
    };
}

// The links a parent item opens: its children, and theirs, that have a link. UNA and the menu helpers have
// already dropped the ones this viewer or this screen doesn't get (menuItemsFilter, filterHiddenOn).
function footerSubmenuItems(item: FooterMenuItem, t: (key: string) => string): DropdownMenuItemData[] {
    return (getMenuItemChildren(item) as FooterMenuItem[]).flatMap((child, index): DropdownMenuItemData[] => {
        const nested = footerSubmenuItems(child, t);
        if (nested.length) return nested;
        if (child.display_type === 'text' || !isMenuItemNavigable(child)) return [];
        const link = normalizeFooterHref(child.link);
        // Another website opens in the browser, as the footer's own links to one do (the native sheet reads `target`).
        const target = isExternalUrl(link) ? '_blank' : undefined;
        return [{ id: child.id ?? child.name ?? `${index}-${link}`, name: child.name, title: t(child.title ?? ''), icon: child.icon, image: child.image, link, target }];
    });
}

// A parent item: a trigger that looks like the footer's links, with a chevron, and its children in a menu that
// opens upward (the footer ends the page). Native opens them in a bottom sheet, as the footer's switchers do.
function FooterSubmenu({ item, title, items, isCurrent, visualProps }: Readonly<FooterControlProps & { item: FooterMenuItem; title: string; items: DropdownMenuItemData[]; isCurrent: boolean }>) {
    const isText = visualProps.style === FOOTER_TEXT_STYLE.style;
    return (
        <DropdownMenu
            items={items}
            showOnTop
            buttonProps={{
                label: footerLabel(item) ? title : undefined,
                image: footerImage(item) || item.icon || 'ChevronUp',
                imagePlacement: item.icon || item.image ? 'leading' : 'trailing',
                accessibilityLabel: title,
                tooltip: footerLabel(item) ? undefined : title,
                tooltipSide: 'top',
                style: visualProps.style,
                controlSize: visualProps.controlSize,
                contentInsets: isText ? { x: 6 } : visualProps.contentInsets,
                className: cn(visualProps.className, isText && '-mx-1.5 rounded-md'),
                textClassName: isCurrent ? `${visualProps.textClassName} text-foreground` : visualProps.textClassName,
            }}
        />
    );
}

// The links, submenus and text lines. The page you're on stays in the foreground colour and says so to screen readers.
function FooterLinks({ links, visualProps, menuMarks }: Readonly<FooterControlProps & { links: FooterMenuItem[]; menuMarks?: Record<string, string | undefined> }>) {
    const { t } = useTranslation();
    const pagePath = useScreenPagePath();

    if (!links.length) return null;

    // The operator's edit mode marks UNA's footer menu and its links for its overlay, as UNA's site.
    const isInplace = !!menuMarks?.['data-inplace-menu'];
    const marked = (item: FooterMenuItem, key: string | number, node: ReactNode) => {
        const marks = isInplace ? inplaceItemMarks(item as Parameters<typeof inplaceItemMarks>[0]) : {};
        return marks['data-inplace-item'] ? <View key={key} className="flex-none" {...marks}>{node}</View> : node;
    };

    return (
        <View className={FOOTER_LINKS_CLASSES} {...menuMarks}>
            {links.map((item, index) => {
                // Before the text check: UNA sends a parent without a link of its own as text.
                const subitems = footerSubmenuItems(item, t);
                if (subitems.length) {
                    return marked(item, item.name || index,
                        <FooterSubmenu
                            key={item.name || index}
                            item={item}
                            title={t(item.title ?? '')}
                            items={subitems}
                            isCurrent={subitems.some((subitem) => subitem.link === pagePath)}
                            visualProps={visualProps}
                        />
                    );
                }

                if (item.display_type === 'text')
                    return marked(item, item.name || index, <FooterTextItem key={item.name || index} item={item} visualProps={visualProps} />);

                const href = normalizeFooterHref(item.link);
                const isCurrent = !!href && href === pagePath;
                return marked(item, item.name || item.link || index,
                    <NeoButtonLink
                        href={href}
                        key={item.link || index}
                        image={footerImage(item) || item.icon || undefined}
                        label={footerLabel(item) ? t(item.title ?? '') : undefined}
                        accessibilityLabel={item.title || item.title_attr || undefined}
                        tooltip={(item.icon || item.image) && !footerLabel(item) ? item.title || item.title_attr : undefined}
                        tooltipSide="top"
                        style={visualProps.style}
                        controlSize={visualProps.controlSize}
                        contentInsets={visualProps.contentInsets}
                        className={visualProps.className}
                        textClassName={isCurrent ? `${visualProps.textClassName} text-foreground` : visualProps.textClassName}
                        aria-current={isCurrent ? 'page' : undefined}
                    />
                );
            })}
        </View>
    );
}

function FooterTools({ tools, languages, visualProps }: Readonly<FooterControlProps & { tools: FooterMenuItem[]; languages: string[] }>) {
    if (!tools.length) return null;
    return (
        <View className={FOOTER_SECTION_CLASSES}>
            {tools.map((item, index) => {
                const key = item.id ?? item.name ?? index;
                switch (item.name) {
                    case 'switch_language':
                        return <FooterLanguageSwitcher key={key} item={item} langs={languages} visualProps={visualProps} />;
                    case 'color_scheme':
                        return <FooterThemeSwitcher key={key} item={item} visualProps={visualProps} />;
                    case 'sounds':
                        return <FooterSoundsLevel key={key} item={item} visualProps={visualProps} />;
                    case FOOTER_EDIT_MODE_ITEM:
                        return <FooterEditMode key={key} item={item} visualProps={visualProps} />;
                    case FOOTER_A11Y_ITEM:
                        return <FooterAccessibility key={key} item={item} visualProps={visualProps} />;
                    default:
                        return isSvgBadge(item) ? <FooterBadgeItem key={key} item={item} href={normalizeFooterHref(item.link)} visualProps={visualProps} /> : null;
                }
            })}
        </View>
    );
}

function MenuFooterComponent({
    cntClasses = MENU_FOOTER_CLASSES,
    btnStyle,
    menu_items,
    variant,
    size,
    itemClassName,
}: Readonly<MenuFooterProps>) {

    const currentUser = useCurrentUserNoCounters();
    const { hydrated } = useLayoutSettings();
    // `menu_footer` setting pins the links; unset, they come from UNA's footer menu.
    const staticFooter = appSetting('menu_items', 'menu_footer');
    const useStaticFooter = Array.isArray(staticFooter) && staticFooter.length > 0;
    const usesRemoteFooter = !menu_items && !useStaticFooter;
    const { available: soundsAvailable } = useSoundsLevel();
    const initialMenus = useContext(InitialMenusContext);
    const object = usesRemoteFooter ? appSetting('menu_items', 'objects', 'footer') : null;
    const ready = hydrated || (Platform.OS === 'web' && !currentUser && typeof object === 'string'
        && canRenderInitialFooter(initialMenus?.[object]?.items));
    const { menuData, isFetched, isLoading } = useMenuData(ready ? object : null, { rememberFor: menuViewerKey(currentUser) });

    const remoteItems = useMemo((): FooterMenuItem[] => (
        usesRemoteFooter ? menuItemsByNameNew('', menuData, currentUser) : []
    ), [usesRemoteFooter, menuData, currentUser]);
    // With UNA's footer, UNA decides: its `switch_language` item comes while the site has two or
    // more languages, and the switcher offers only those (and System). Without it, the setting.
    const siteLanguages = usesRemoteFooter ? remoteItems.find((item) => item.name === 'switch_language')?.languages : undefined;
    const configuredLangs = appSetting('layout', AVAILABLE_LANGS_SETTING_KEY);
    const languages = useMemo((): string[] => {
        const configured: string[] = Array.isArray(configuredLangs) ? configuredLangs : [];
        if (!usesRemoteFooter) return configured;
        if (!Array.isArray(siteLanguages)) return [];
        return configured.filter((language) => language === 'auto' || siteLanguages.includes(language));
    }, [configuredLangs, usesRemoteFooter, siteLanguages]);
    const marksOn = useInplaceMarksOn();
    const menuMarks = marksOn && usesRemoteFooter && !menu_items ? inplaceMenuMarks(menuData) : undefined;

    const switchStyle = usesRemoteFooter ? menuData?.button_style : btnStyle?.style;
    const visualProps = useMemo(
        () => ({ ...footerVisualProps(btnStyle, variant, size, itemClassName), switchStyle }),
        [btnStyle, variant, size, itemClassName, switchStyle]
    );

    // A member's copy from the last visit shows while UNA answers (lib/menu-remember.ts).
    if (usesRemoteFooter && (!ready || (!menuData && (isLoading || !isFetched))))
        return <MenuFooterSkeleton cntClasses={cntClasses} />;

    // A caller or a fork can still supply a standalone footer without the server menu.
    const items: FooterMenuItem[] = usesRemoteFooter ? remoteItems : [
        ...(menu_items ?? menuItemsByName('', staticFooter, currentUser)),
    ];
    if (!usesRemoteFooter && hydrated) {
        const add = (name: string) => {
            if (!items.some(item => item.name === name)) items.push({ name });
        };
        add('switch_language');
        if (appSetting('dashboard', 'switch_theme')) add('color_scheme');
        add('sounds');
    }
    const { links, tools } = footerSections(items, languages, soundsAvailable, usesRemoteFooter);
    if (!links.length && !tools.length) return null;

    // No `contentinfo` role: every layout draws the page footer inside `<main>`, and the
    // account menu draws this footer too; a contentinfo landmark inside another landmark
    // is announced in the wrong place (axe landmark-contentinfo-is-top-level).
    return (
        <View className={cntClasses}>
            <FooterLinks links={links} visualProps={visualProps} menuMarks={menuMarks} />
            <FooterTools tools={tools} languages={languages} visualProps={visualProps} />
        </View>
    );
}

const MenuFooter = memo(MenuFooterComponent);

/**
 * The site footer at the end of a page. Native apps show none by default (the tab bar holds the
 * pages, and infinite lists would push it away; the member menu has the footer's links); a fork
 * turns it on with `layout.native_page_footer`.
 *
 * Its width is UNA's (Studio > Designer > Settings, per page layout and audience; `usePageFooterWidth`): as wide as
 * the page's content, its separator included, or as the window. `layout.footer` holds the classes for each.
 */
export function PageFooter() {
    const width = usePageFooterWidth();
    if (Platform.OS !== 'web' && !appSetting('layout', 'native_page_footer')) return null;
    const box = appSetting('layout', 'footer', 'content_width')?.[width] ?? '';
    const row = appSetting('layout', 'footer', 'content')?.[width] ?? '';
    return (
        <View className={cn('w-full', box)}>
            <MenuFooter cntClasses={cn(MENU_FOOTER_CLASSES, row)} />
        </View>
    );
}

export default MenuFooter;
