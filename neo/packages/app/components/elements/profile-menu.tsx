import { Row, View } from 'app/design/view'
import { appSetting, filterHiddenOn, menuItemsByName, menuItemsByNameNew } from 'app/lib/util'
import { useScreenTier } from 'app/context/measure'
import { useTranslation } from 'react-i18next';
import { useCurrentUser } from 'app/context/user'
import { BlockWrapper } from 'app/components/block-wrapper'
import { components } from 'app/components/registry'
import { setPref, usePref } from 'app/context/prefs'
import type { MenuItem } from 'app/lib/util/menu'
import { Text } from 'app/design/typography'
import { NeoButtonLink } from 'app/design/controls'
import Profile from 'app/ui/molecules/profile/profile'
import Badge from 'app/ui/molecules/profile/badge'
import { usePathname } from 'app/lib/hooks/router'
import { normalizeConductorLink } from 'app/lib/conductor-route-match'
import { MENU_HIGHLIGHT_CLASS, useMenuHighlight } from 'app/ui/atoms/menu-highlight'
import { blockMenuPullClass } from './menu'
import { useInplacePage } from 'app/context/inplace-edit'
import { inplaceItemMarks, inplaceMenuMarks } from './inplace-edit/inplace-marks'

/** The member the menu is for, as UNA's Profile stats block sends it (BxBaseServiceProfiles::serviceProfileStats). */
export type ProfileMenuProfile = {
    id?: number;
    display_name?: string;
    url?: string | false;
    url_avatar?: string;
    color?: string;
    online?: number;
    membership_name?: string;
    /** An icon's name, or an image's URL. */
    membership_icon?: string;
};

/** The member's own menu as UNA sends it (`BxBaseMenuProfileStats::getCodeAPI`). */
export type ProfileMenuData = {
    object?: string;
    /** The operator's edit mode can change the menu (BxBaseMenu::getCodeAPI). */
    inplace?: boolean;
    items?: MenuItem[];
    config?: unknown;
    /** How many items show before "Show more"; 0 or none: all. */
    more_after?: number | string;
    /** UNA's labels for the control; an older UNA sends none. */
    more_title?: string;
    less_title?: string;
    /** The member, drawn above the menu as the site's Profile stats block does; an older UNA sends none. */
    profile?: ProfileMenuProfile;
};

export type ProfileMenuProps = {
    data?: ProfileMenuData | null;
    blockWrapperProps?: Record<string, unknown>;
};

type Addon = string | { text?: string; variant?: string; hideZero?: boolean } | undefined;

/** UNA sends a block's own profile in `profile`; the home then draws no profile row of its own (page-layout/home.js). */
export function hasMenuProfile(data: ProfileMenuData | null | undefined): boolean {
    return Boolean(data?.profile?.id)
}

const isImageUrl = (icon: string) => /^(https?:)?\/\//.test(icon) || icon.startsWith('/')

/** The member's picture, name and membership above the menu, as the site's Profile stats block shows them. */
function ProfileMenuHeader({ profile }: Readonly<{ profile: ProfileMenuProfile }>) {
    const icon = profile.membership_icon || ''
    return (
        <NeoButtonLink
            href={profile.url || ''}
            alt={profile.display_name}
            style="borderless"
            // As tall as the menu's rows (44px): a 20px name over a 16px line fits, inset as the rows are.
            controlSize="regular"
            width="fill"
            align="start"
            contentInsets={{ left: 8, right: 12 }}
            className="group"
        >
            <Row className="w-full min-w-0 items-center">
                <View className="relative shrink-0">
                    <Profile
                        {...profile}
                        displayType="unit_wo_info"
                        displaySize="sm"
                        showLinks={false}
                    />
                    {/* The online dot on the picture's rim, as the site's block shows it and the chat lists draw it. */}
                    {profile.online ? (
                        <View className="absolute bottom-0 end-0 w-3 h-3 rounded-full bg-green border-2 border-card" accessibilityLabel="online" />
                    ) : null}
                </View>
                {/* The name as the rows' labels (14px semibold on a 20px line, 8px after the picture), the membership a
                    line of text under it: the badge's `inline` size has no chip padding, so both start at one edge. */}
                <View className="flex-auto min-w-0 px-2">
                    <Text numberOfLines={1} className="text-sm leading-5 font-semibold truncate text-secondary-foreground web:group-hover:text-foreground">
                        {profile.display_name}
                    </Text>
                    {profile.membership_name ? (
                        <Row className="min-w-0 max-w-full overflow-hidden">
                            <Badge
                                size="inline"
                                variant="muted"
                                truncate
                                data={{
                                    text: profile.membership_name,
                                    icon: icon && !isImageUrl(icon) ? icon : '',
                                    icon_url: icon && isImageUrl(icon) ? icon : '',
                                }}
                            >{null}</Badge>
                        </Row>
                    ) : null}
                </View>
            </Row>
        </NeoButtonLink>
    )
}

/** A link the app can open: none for a script the site runs (`javascript:...`), as the drawer's rows (rowHref). */
function itemLink(link: unknown): string {
    return typeof link === 'string' && link && !/^javascript:/i.test(link) ? link : ''
}

/** The item's count in the site's quiet capsule; none when it is empty or zero, as on the site. */
function itemAddon(addon: unknown): Addon {
    if (addon && typeof addon === 'object')
        return addon as Addon
    const text = addon === null || addon === undefined ? '' : String(addon)
    return text && text !== '0' ? { text, variant: 'neutral' } : undefined
}

/**
 * The member's own menu (UNA's `sys_profile_stats`) in the home's left column, as the site draws it: each item with
 * its count, and the items after the menu's `more_after` folded under "Show more" (the drawer lists them all).
 */
export default function ElementProfileMenu({ data, blockWrapperProps }: Readonly<ProfileMenuProps>) {
    const { t } = useTranslation();
    const pathname = usePathname();
    const currentComparable = normalizeConductorLink(pathname);
    const highlightRef = useMenuHighlight();
    const MenuItemSidebarWithWrapper = (components as Record<string, Record<string, any>>)['menu-item']!['sidebar_with_wrapper'];
    const { currentUser } = useCurrentUser();
    // `false` for a guest, `null` until known.
    const viewer = currentUser || undefined;
    const tier = useScreenTier();
    // Folded until the member shows more; the choice stays on the device for that profile, as the site keeps it for
    // the session (menu.php set_collapsed).
    const foldKey = `${data?.object || 'sys_profile_stats'}:${viewer?.id ?? ''}`;
    const menusExpanded = usePref('menusExpanded') || [];
    const expanded = menusExpanded.includes(foldKey);
    const toggle = () => setPref('menusExpanded', expanded
        ? menusExpanded.filter((item) => item !== foldKey)
        : [...menusExpanded, foldKey]);
    // `menu_sidebar` setting pins the links; unset, the block's menu from UNA.
    const staticItems = appSetting('menu_items', 'menu_sidebar');
    const isStatic = Array.isArray(staticItems) && staticItems.length > 0;
    const menuItems: MenuItem[] = (isStatic
        ? menuItemsByName('', staticItems, currentUser)
        : filterHiddenOn(menuItemsByNameNew('menu_post', data, currentUser), tier)
    ).filter((item: MenuItem) => isStatic || itemLink(item.link));

    const moreAfter = isStatic || !data?.more_title ? 0 : Number(data?.more_after) || 0;
    const folds = moreAfter > 0 && menuItems.length > moreAfter;
    const shown = folds && !expanded ? menuItems.slice(0, moreAfter) : menuItems;
    // UNA's own words for the control (an older UNA sends none: the list then shows every item).
    const toggleTitle = expanded ? data?.less_title : data?.more_title;

    const pullClassName = blockMenuPullClass(blockWrapperProps) || '-m-2';
    // The operator's edit mode marks the menu and its items for its overlay, as UNA's site.
    const menuMarks = useInplacePage() && !isStatic ? inplaceMenuMarks(data) : {};
    const isInplace = !!menuMarks['data-inplace-menu'];

    return (
        <BlockWrapper {...blockWrapperProps}>
            <View ref={highlightRef} className={`${MENU_HIGHLIGHT_CLASS} profile-menu gap-1 ${pullClassName}`.trim()} {...menuMarks}>
                {data?.profile && hasMenuProfile(data) ? <ProfileMenuHeader profile={data.profile} /> : null}
                {shown.map((item, index) => {
                    const href = isStatic ? item.link : itemLink(item.link);
                    const resolvedHref = typeof href === 'string' && href.includes('{profile}')
                        ? href.replace('{profile}', viewer?.url || '')
                        : href;
                    const itemComparable = normalizeConductorLink(resolvedHref);
                    const isActive = Boolean(itemComparable && currentComparable && itemComparable === currentComparable);
                    const row = (
                        <MenuItemSidebarWithWrapper
                            key={`menu-${item.id ?? item.name ?? index}`}
                            icon={item.icon}
                            link={href}
                            title={t(item.title)}
                            addon={itemAddon(item.addon)}
                            isActive={isActive}
                            index={index}
                            userUrl={viewer?.url}
                        />
                    );
                    return isInplace ? (
                        <View key={`menu-${item.id ?? item.name ?? index}`} className="w-full" {...inplaceItemMarks(item as Parameters<typeof inplaceItemMarks>[0])}>
                            {row}
                        </View>
                    ) : row;
                })}
                {folds && (
                    <MenuItemSidebarWithWrapper
                        icon={expanded ? 'ChevronUp' : 'ChevronDown'}
                        title={toggleTitle}
                        expanded={expanded}
                        onPress={toggle}
                        className="profile-menu-more"
                    />
                )}
            </View>
        </BlockWrapper>
    )
}
