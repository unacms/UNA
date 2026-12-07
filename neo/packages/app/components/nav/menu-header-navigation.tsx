import { useState } from 'react'
import DropdownMenu, { type DropdownMenuItemData } from 'app/ui/atoms/dropdown-menu'
import { NeoButton, NeoButtonLink } from 'app/design/controls'
import { Row, View } from 'app/design/view'
import { appSetting, cn, getHeaderToolbarNeoButtonDefaults } from 'app/lib/util'
import { useCurrentUser } from 'app/context/user'
import { useTranslation } from 'react-i18next'
import { useIsDesktop } from 'app/context/measure';
import { useOpenModalByUrl, useOpenModalWithContent } from 'app/context/jotai/modal'
import { useOpenSearchWindow } from 'app/context/jotai/search-window'
import { AUTH_BUTTONS, useMenuNavigationEntries } from 'app/components/nav/menu-header-navigation-entries'
import type { MenuHeaderNavigationProps } from 'app/components/nav/menu-header-navigation.types'

// Log In and Sign Up share the row equally, whatever their label widths.
const AUTH_BUTTON_CLASSES = { root: 'basis-0' }

/** The row of the page at `url` / `uri`, marked `current` (drawn as the header's current tab, as in More). */
const markCurrent = (item: DropdownMenuItemData, url?: string, uri?: string): DropdownMenuItemData => {
    const link = typeof item.link === 'string' ? item.link : ''
    const current = !!link && ((url !== undefined && link === '/' + url) || (link === '/' && uri === 'home'))
    return current ? { ...item, current: true } : item
}

/** The popup's width (`menu_items.menu_navigation_width`); none for a popup sized to its rows. */
const getPopupWidth = (): number | undefined => {
    const width = Number(appSetting('menu_items', 'menu_navigation_width'))
    return Number.isFinite(width) && width > 0 ? width : undefined
}

/**
 * Header-toolbar menu (`menu_navigation`, else UNA's site menu): icon trigger opens the same style of popup
 * menu as navbar “more” (DropdownMenu + menu_items dropdown rows, with More's plain 24px icons and its current
 * row), as UNA's main menu dropdown below `lg` (Artificer sidebar_site.html). A group is a row with a
 * chevron that folds its subitems in place, one group at a time; all start closed unless the
 * menu is a single group. The popup has one width (`menu_items.menu_navigation_width`), so
 * opening a group doesn't resize it. Items marked as buttons (the site menu's Log In and
 * Sign Up for guests on phones) come first, as the buttons they are outside the menu, above
 * a divider. With `auth`, a menu without such items gives guests below `sm` Log In and
 * Sign Up there.
 * Web and Android; iOS has a native menu (menu-header-navigation.ios.tsx).
 */
export default function MenuHeaderNavigation(props: Readonly<MenuHeaderNavigationProps>) {
    const { currentUser } = useCurrentUser()
    const { t } = useTranslation()
    const isDesktop = useIsDesktop()
    const [open, setOpen] = useState(false)
    const openModalByUrl = useOpenModalByUrl()
    const openModalWithContent = useOpenModalWithContent()
    const openSearchWindow = useOpenSearchWindow()
    const { entries, buttons, pending } = useMenuNavigationEntries()
    const describe = (item: DropdownMenuItemData & { info?: string; description?: string }): DropdownMenuItemData =>
        item.description || item.info ? { ...item, description: t(item.description || item.info || '') } : item
    // A group is a row like the others that folds its rows in place (DropdownMenu `rows`): its nested
    // groups (Products > Software) keep their section titles, so the levels stay apart.
    const items: DropdownMenuItemData[] = entries.map(({ key, item, rows }) =>
        rows.length
            ? { ...markCurrent(describe(item), props.url, props.uri), id: item.id ?? `group-${key}`, rows: rows.map((row) => markCurrent(describe(row), props.url, props.uri)) }
            : markCurrent(describe(item), props.url, props.uri)
    )

    // The `auth` fallback follows the toolbar, which has its own Log In and Sign Up from `sm`.
    const authFallback = !buttons.length && !!props.auth && !currentUser
    const shownButtons = authFallback ? AUTH_BUTTONS : buttons
    const showSearch = !!props.showSearch

    // While the site menu loads, keep the button so the header doesn't shift.
    if (!items.length && !shownButtons.length && !showSearch && !pending) {
        return null
    }

    const {
        neoButton: _neoButton,
        auth: _auth,
        showSearch: _showSearch,
        url: _url,
        uri: _uri,
        rounded = false,
        startDecorator = 'Menu',
        alt = 'Menu',
        tooltip,
        // Legacy Button props from header_toolbar — must not reach DropdownPopup
        // or isLegacyButtonProps() picks Button (startDecorator) over NeoButton (image).
        variant: _variant,
        size: _size,
        ...neoButtonProps
    } = props

    const close = () => setOpen(false)
    const openSearch = () => {
        close()
        openSearchWindow({})
    }

    const headerContent = shownButtons.length || showSearch ? (
        <View>
            {shownButtons.length ? (
                <Row
                    className={cn(
                        'gap-2 px-2 pt-1.5 pb-3 border-border/60',
                        (items.length || showSearch) && 'mb-1.5 border-b',
                        authFallback && 'sm:hidden'
                    )}
                >
                    {shownButtons.map(({ key, item, primary }) => {
                        const title = authFallback ? t(item.title) : item.title
                        const look = {
                            label: title,
                            style: primary ? 'borderedProminent' : 'bordered',
                            borderShape: 'capsule',
                            width: 'fill',
                            classNames: AUTH_BUTTON_CLASSES,
                        } as const
                        // As DropdownMenu runs its rows: a `modal` item opens its content (or link) in a
                        // modal, a `_blank` / `blank` one opens in a new tab, any other its page.
                        if (item.target === 'modal') {
                            const openModal = () => {
                                close()
                                if (item.content) openModalWithContent({ title, content: item.content })
                                else openModalByUrl(item.link)
                            }
                            return <NeoButton key={key} {...look} onPress={openModal} />
                        }
                        const blank = item.target === '_blank' || item.target === 'blank'
                        return (
                            <NeoButtonLink
                                key={key}
                                {...look}
                                href={item.link}
                                target={blank ? '_blank' : undefined}
                                asExternal={blank}
                                onPress={close}
                            />
                        )
                    })}
                </Row>
            ) : null}
            {showSearch ? (
                <View className={cn('px-1 pb-1.5 border-border/60', items.length && 'mb-1.5 border-b')}>
                    <NeoButton
                        label={t('Search')}
                        image="Search"
                        style="borderless"
                        controlSize="regular"
                        width="fill"
                        align="start"
                        onPress={openSearch}
                    />
                </View>
            ) : null}
        </View>
    ) : null

    return (
        <DropdownMenu
            mode="popup"
            align="auto"
            items={items}
            popupWidth={getPopupWidth()}
            plainIcons
            open={open}
            onOpenChange={setOpen}
            header={headerContent}
            buttonProps={{
                ...getHeaderToolbarNeoButtonDefaults(isDesktop),
                ...neoButtonProps,
                image: neoButtonProps.image ?? startDecorator,
                borderShape:
                    neoButtonProps.borderShape ??
                    (rounded ? 'circle' : 'roundedRectangle'),
                accessibilityLabel: neoButtonProps.accessibilityLabel ?? alt,
                tooltip: tooltip ?? neoButtonProps.tooltip ?? alt,
            }}
        />
    )
}
