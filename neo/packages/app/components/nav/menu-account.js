import { Row, Pressable, ScrollView, View } from 'app/design/view'
import { NeoButton } from 'app/design/controls'
import { useCurrentUser } from 'app/context/user'
import {
    appSetting,
    menuItemsByName,
    menuItemsByNameNew,
    getHeaderToolbarNeoButtonDefaults,
    decodeText,
} from 'app/lib/util'
import DropdownMenu from 'app/ui/atoms/dropdown-menu'
import { useTranslation } from 'react-i18next'
import Profile from 'app/ui/molecules/profile/profile'
import ProfileSwitcher from 'app/components/elements/profile-switcher'
import { Fragment, useState, useRef, useEffect } from 'react'
import { Text } from 'app/design/typography'
import { fetcher } from 'app/lib/fetcher'
import { Icon } from 'app/ui/atoms/icon'
import Tooltip from 'app/ui/atoms/tooltip'
import Redirect from 'app/ui/atoms/redirect'
import MenuFooter from 'app/components/nav/menu-footer'
import { useIsDesktop } from 'app/context/measure';
import { useMenuData } from 'app/context/menu-data';
import { menuViewerKey } from 'app/lib/menu-remember';
import { appStatic } from 'app/lib/app-static';
import { useScreenPagePath } from 'app/lib/navigation/screen-page-path';
import { isStoreReviewEnabled, openStoreReviewPage } from 'app/lib/store-review';

/**
 * "Rate the app" ({rate_app}): opens the store's review form. Native only and only when the
 * `store_review` store ids are set; otherwise a {rate_app} item from UNA's menu is dropped.
 * With `store_review.account_menu` it is added above Sign out when UNA's menu has none.
 */
function withRateAppItem(items) {
    if (!Array.isArray(items)) return items
    if (!isStoreReviewEnabled()) return items.filter((item) => item?.link !== '{rate_app}')
    if (!items.length || !appSetting('store_review', 'account_menu') || items.some((item) => item?.link === '{rate_app}'))
        return items
    const logoutIndex = items.findIndex((item) => typeof item?.link === 'string' && item.link.includes('logout'))
    const index = logoutIndex >= 0 ? logoutIndex : items.length
    return [...items.slice(0, index), { link: '{rate_app}', title: 'Rate the app', icon: 'Star' }, ...items.slice(index)]
}

export default function MenuAccount({ buttonProps, children }) {
    const redirectdRef = useRef()
    const { currentUser, setCurrentUser } = useCurrentUser()
    // MenuFooter handles its own static settings and the shared Navigation menu.
    const staticAccount = appSetting('menu_items', 'menu_account');
    const useStaticAccount = Array.isArray(staticAccount) && staticAccount.length > 0;
    const { menuData: accountMenuData } = useMenuData(
        useStaticAccount ? null : appSetting('menu_items', 'objects', 'account'),
        { rememberFor: menuViewerKey(currentUser) }
    );
    
    const [data, setData] = useState(false)
    const profileFetchRef = useRef(null)
    const isDesktop = useIsDesktop();
    const pagePath = useScreenPagePath();

    const { t } = useTranslation()

    const menu_account_items = withRateAppItem(useStaticAccount
        ? menuItemsByName('', staticAccount, currentUser)
        : menuItemsByNameNew('menu_post', accountMenuData, currentUser))

    // Profiles are listed only where the menu has a `{switch_profile}` row.
    const hasProfileSwitcher = menu_account_items.some((item) => item.link === '{switch_profile}')

    // Load them on the first open, or when the row arrives while the menu is open
    // (UNA's menu can still be loading when the menu opens).
    const [menuOpen, setMenuOpen] = useState(false)
    useEffect(() => {
        if (!menuOpen || data || !hasProfileSwitcher || profileFetchRef.current) return

        profileFetchRef.current = fetcher(
            '/api.php?r=system/account_profile_switcher/TemplServiceProfiles'
        )
            .then((sResponse) => {
                if (sResponse?.data?.[0]?.data) {
                    setData(sResponse.data[0].data)
                }
            })
            .catch(() => {
                // Timeout/network — account menu still works without profile list
            })
            .finally(() => {
                profileFetchRef.current = null
            })
    }, [menuOpen, data, hasProfileSwitcher])

    let profile = null
    if (currentUser) {
        let dUser = Object.assign({}, currentUser)
        dUser.url_avatar = dUser.avatar
        dUser.url = ''
        profile = (
            <Profile {...dUser} displayType="unit_wo_info" displaySize="md" />
        )
    }

    // The button shows the viewer's avatar, so it is named after them, as on UNA's site.
    const accountName = currentUser?.display_name ? decodeText(String(currentUser.display_name)) : t('Dashboard')
    const defaultButtonProps = {
        ...getHeaderToolbarNeoButtonDefaults(isDesktop),
        tooltip: accountName,
        borderShape: 'circle',
        accessibilityLabel: accountName,
        children: profile,
    }

    buttonProps = { ...defaultButtonProps, ...(buttonProps || {}) }

    if ((menu_account_items.length == 0 && accountMenuData) || !profile) return <></>

    const isButton = !children

    // All of them: the list scrolls past about five rows (`{other_profiles}` below).
    const otherProfiles = data?.profiles || []

    const resolveLink = (link) => link?.includes('://')
        ? link
        : link?.startsWith('/')
            ? link
            : '/' + link
    const normalizePath = (link) => {
        if (typeof link !== 'string' || !link || link.startsWith('{') || link.startsWith('javascript:')) return ''
        const clean = link.split(/[?#]/)[0]
        if (!clean) return ''
        return clean.startsWith('/') ? clean : '/' + clean
    }
    const isDestructiveItem = (item, resolvedLink) =>
        item.name === 'logout' || normalizePath(resolvedLink) === '/logout'

    // The menu is long: Log Out goes up next to Manage profiles, so it is in sight without scrolling.
    const logoutItem = hasProfileSwitcher
        ? menu_account_items.find((item) => isDestructiveItem(item, resolveLink(item.link)))
        : undefined

    const updatedMenu = menu_account_items.flatMap((item) => {
        if (item === logoutItem) return []
        return item.link === '{switch_profile}'
            ? [
                { ...currentUser, link: '{switch_profile}' },
                ...(otherProfiles.length > 0 ? [{ link: '{separator}' }, { link: '{other_profiles}' }] : []),
                { link: '{switch_profile_selector}' },
                { link: '{separator}' },
            ]
            : [item]
    })

    // The viewer's own profile row (UNA's `profile` item, or a `{profile}` link resolved to the viewer's url)
    // shows the viewer's avatar instead of its icon; a row's image wins over its icon.
    const ownUrl = String(currentUser?.url || '').replace(/^\/+/, '')
    const ownPath = normalizePath(currentUser?.url)
    const isOwnProfileItem = (item) =>
        item.name === 'profile' || (!!ownUrl && String(item.link || '').replace(/^\/+/, '') === ownUrl)
    const isCurrentItem = (item, resolvedLink) => {
        if (!pagePath) return false
        if (isOwnProfileItem(item)) return !!ownPath && pagePath === ownPath
        if (item.name === 'account-settings') return pagePath === '/settings' || pagePath.startsWith('/account-settings')
        const targetPath = normalizePath(resolvedLink)
        return !!targetPath && pagePath === targetPath
    }

    const handleSwitch = async (id) => {
        setMenuOpen(false)
        if (id != currentUser.id) {
            const result = await fetcher(
                '/api.php?r=system/switch_profile/TemplServiceAccount&params[]=' +
                id
            )
            setCurrentUser(result.data)
            redirectdRef.current.redirect('/')
        } else {
            redirectdRef.current.redirect(currentUser.url)
        }
    }

    const handleLogout = () => {
        setMenuOpen(false)
        redirectdRef.current?.redirect(resolveLink(logoutItem.link))
    }

    // A profile's row: the viewer's own (current) one, or another to switch to.
    const renderProfileRow = (item) => {
        const isOtherProfile = currentUser.id != item.id
        const isCurrentOwnProfile = !isOtherProfile && !!ownPath && pagePath === ownPath
        const switchLabel = isOtherProfile ? t('Switch to {{name}}', { name: item.display_name }) : undefined
        const profileRow = (
            <Pressable
                className="w-full web:focus-visible:outline-none web:focus-visible:ring-2 web:focus-visible:ring-ring rounded-xl"
                aria-current={isCurrentOwnProfile ? 'page' : undefined}
                accessibilityLabel={switchLabel}
                onPress={() => handleSwitch(item.id)}
            >
                <Row
                    className={`items-center justify-between gap-2 w-full min-h-11 ps-2 pe-3 py-1.5 rounded-xl group web:transition-colors web:duration-150 web:ease-out ${
                        isCurrentOwnProfile
                            ? 'neo-menu-current bg-accent-200/60 dark:bg-accent-900/60'
                            : 'web:hover:bg-neutral-950/[0.06] web:dark:hover:bg-neutral-50/[0.08] web:active:bg-neutral-950/[0.11] web:dark:active:bg-neutral-50/[0.14] active:bg-neutral-950/[0.11] dark:active:bg-neutral-50/[0.14]'
                    }`}
                >
                    <Row className="items-center gap-2 flex-auto min-w-0">
                        <Profile
                            {...item}
                            url_avatar={item.avatar}
                            displayType="unit_wo_info"
                            displaySize="sm"
                        />
                        <Text
                            numberOfLines={1}
                            className={`flex-1 min-w-0 text-sm leading-5 font-medium truncate web:transition-colors web:duration-150 web:ease-out ${
                                isCurrentOwnProfile
                                    ? 'text-accent-foreground'
                                    : 'text-secondary-foreground web:group-hover:text-foreground'
                            }`}
                        >
                            {item.display_name}
                        </Text>
                    </Row>
                    {isOtherProfile && (
                        <Icon
                            icon="RefreshCcwDot"
                            size={17}
                            className="neo-map-switch-icon shrink-0 w-[17px] h-[17px] text-muted-foreground web:group-hover:text-foreground"
                        />
                    )}
                </Row>
            </Pressable>
        )
        return isOtherProfile ? (
            <Tooltip content={switchLabel} side="top" className="w-full">
                {profileRow}
            </Tooltip>
        ) : profileRow
    }



    return (
        <>
            <Redirect ref={redirectdRef} />
            <DropdownMenu
                align="auto"
                popupWidth={288}
                open={menuOpen}
                onOpenChange={setMenuOpen}
                items={updatedMenu.map((item, index) => {
                    let sTitle = t(item.title)
                    let sType = ''
                    if (item.link == '{switch_profile}') {
                        sTitle = renderProfileRow(item)
                    }
                    // The other profiles, all of them: past about five rows they scroll. Padded inside the
                    // scroller so the rows' focus rings aren't clipped; the rows have their own hover.
                    if (item.link == '{other_profiles}') {
                        sTitle = (
                            <ScrollView
                                nestedScrollEnabled
                                className="neo-menu-no-highlight neo-scroll-fade -m-1 max-h-60"
                                contentContainerClassName="p-1 gap-1"
                            >
                                {otherProfiles.map((profile) => (
                                    <Fragment key={profile.id}>{renderProfileRow(profile)}</Fragment>
                                ))}
                            </ScrollView>
                        )
                        sType = 'separator'
                    }
                    if (item.link == '{separator}') {
                        sTitle = (
                            <Row className="neo-menu-no-highlight items-center flex-auto my-0 border-t border-border/60"></Row>
                        )
                        sType = 'separator'
                    }
                    if (item.link == '{switch_profile_selector}') {
                        sTitle = (
                            <Row className="neo-menu-no-highlight w-full items-center flex-auto gap-2 py-0.5">
                                <ProfileSwitcher className="flex-auto min-w-0 u-neo-btn-link hit-area-4" hideTitle={true} accessibilityLabel={t('Manage profiles')}>
                                    <NeoButton
                                        controlSize="small"
                                        width="fill"
                                        image="CircleUserRound"
                                        label={t('Manage profiles')}
                                        interactive
                                    />
                                </ProfileSwitcher>
                                {logoutItem ? (
                                    // Shares the row with Manage profiles: a fill-width button needs a shrinking wrapper.
                                    <View className="flex-auto min-w-0">
                                        <NeoButton
                                            controlSize="small"
                                            width="fill"
                                            role="destructive"
                                            image={logoutItem.icon || 'LogOut'}
                                            label={t(logoutItem.title)}
                                            onPress={handleLogout}
                                        />
                                    </View>
                                ) : null}
                            </Row>
                        )
                        sType = 'separator'
                    }
                    if (item.link == '{rate_app}') {
                        return {
                            id: 'menu-' + index,
                            title: t(item.title || 'Rate the app'),
                            icon: item.icon || 'Star',
                            className: item.className,
                            onPress: () => { openStoreReviewPage().catch(() => { }) },
                        }
                    }
                    const resolvedLink = resolveLink(item.link)
                    const destructive = !sType && typeof sTitle === 'string' && isDestructiveItem(item, resolvedLink)
                    const current = !sType && !destructive && typeof sTitle === 'string' && isCurrentItem(item, resolvedLink)
                    return {
                        id: 'menu-' + index,
                        link: resolvedLink,
                        title: sTitle,
                        type: sType,
                        target: item.target,
                        content: item.content,
                        icon: item.icon,
                        image: !sType && typeof sTitle === 'string' && currentUser?.avatar && isOwnProfileItem(item)
                            ? currentUser.avatar
                            : undefined,
                        current,
                        destructive,
                        className: item.className,
                        description: item.description,
                    }
                })}
                footer={
                    <MenuFooter
                        cntClasses="flex w-full items-center border-t border-border/60 justify-center flex-row flex-wrap gap-x-1 pt-2 pb-1 px-1 mt-1"
                        itemClassName="text-xs text-nowrap"
                        size="xs"
                    />
                }
                buttonProps={isButton ? buttonProps : undefined}
                resolveContent={(contentKey) => appStatic(contentKey)}
            >
                {!isButton && children}
            </DropdownMenu>
        </>
    )
}
