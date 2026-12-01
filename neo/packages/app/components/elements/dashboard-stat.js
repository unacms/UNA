import { Icon } from 'app/ui/atoms/icon'
import Badge from 'app/ui/molecules/profile/badge'
import {
    Block,
    BlockHeader,
    BlockContent,
    BlockFooter,
    BlockTitle,
    BlockName,
    BlockActions,
} from 'app/ui/molecules/page/page-block'
import { useTranslation } from 'react-i18next'
import { View, Row } from 'app/design/view'
import { Text } from 'app/design/typography'
import { NeoButton, NeoButtonLink } from 'app/design/controls'
import { useCurrentUser } from 'app/context/user'
import Profile from 'app/ui/molecules/profile/profile'
import ProfileSwitcher from 'app/components/elements/profile-switcher'
import { appSetting, cn } from 'app/lib/util'
import DropdownMenu from 'app/ui/atoms/dropdown-menu'
import Link from 'app/ui/atoms/link'
import { useFetch } from 'app/lib/hooks/use-fetch'
import { useLayoutSettings } from 'app/context/layout-settings'
import { BlockWrapper } from 'app/components/block-wrapper'
import { SOUND_LEVEL_ITEMS, useSoundsLevel } from 'app/lib/hooks/use-sounds-level'
import { CONTRAST_ITEMS, MOTION_ITEMS } from 'app/lib/hooks/use-a11y'

const DASHBOARD_GRID =
    'grid w-full grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4'
const DASHBOARD_FALLBACK_ICONS = {
    friends: 'UsersRound',
    followers: 'UserPlus',
}
// The feed's card surface, so the dashboard's cards match the cards and blocks elsewhere.
const DASHBOARD_CARD = cn(appSetting('theme', 'cards')['u-card-base'], 'p-1 relative z-0 w-full min-w-0')
const menuSettings = appSetting('theme', 'dropdown_menu')
const STAT_ICON_SIZE = menuSettings.icon_size || 20

function GrowthChip({ value, icon }) {
    const n = Number(value) || 0
    if (!n) return null

    const positive = n > 0
    const surface = positive ? 'bg-emerald-600/20' : 'bg-rose-600/20'
    const fg = positive
        ? 'text-emerald-700 dark:text-emerald-300'
        : 'text-rose-700 dark:text-rose-300'
    const glyph = icon || (positive ? 'ArrowBigUp' : 'ArrowBigDown')

    return (
        <Row className={cn('shrink-0 items-center gap-0.5 rounded-full px-1.5 py-0.5', surface)}>
            {glyph ? <Icon icon={glyph} size={12} className={fg} /> : null}
            <Text className={cn('text-xs font-medium leading-none', fg)}>
                {positive ? '+' : ''}
                {n}
            </Text>
        </Row>
    )
}

export function DashboardStatTile({ href, icon, title, count, trailing }) {
    const hasCount = count != null && count !== ''

    return (
        <View className={DASHBOARD_CARD}>
            <Link href={href} className="block w-full min-w-0" alt={title}>
                <Row className={cn(menuSettings.item_ver, 'min-h-0 items-center py-2')}>
                    <View className="min-w-0 flex-auto gap-1">
                        {icon ? (
                            <View className={menuSettings.item_icon}>
                                <Icon
                                    icon={icon}
                                    size={STAT_ICON_SIZE}
                                    className="text-secondary-foreground web:group-hover:text-foreground"
                                />
                            </View>
                        ) : null}
                        <Text
                            numberOfLines={1}
                            className="text-sm font-semibold text-secondary-foreground web:group-hover:text-foreground"
                        >
                            {title}
                        </Text>
                    </View>
                    <View className="shrink-0 items-end justify-center gap-1 px-2">
                        {hasCount ? (
                            <Text className="text-3xl font-bold tabular-nums leading-none text-card-foreground web:group-hover:text-foreground">
                                {count}
                            </Text>
                        ) : null}
                        {trailing}
                    </View>
                </Row>
            </Link>
        </View>
    )
}

function DashboardAction({ href, icon, title }) {
    return (
        <View className="w-full min-w-0">
            <NeoButtonLink
                href={href}
                label={title}
                image={icon || undefined}
                style="bordered"
                controlSize="large"
                width="fill"
                align="start"
            />
        </View>
    )
}

/**
 * The block payload comes in two shapes: the account dashboard (`modules` + optional `manage`)
 * and the admin dashboard (system:get_admin_block, `manage` only). Each part renders when its data is present.
 */
export default function DashboardStatComponent(props) {
    const { t } = useTranslation()
    const { currentUser } = useCurrentUser()
    // Only the account stat block has a live endpoint; refresh its snapshot (cached, so returning is instant).
    const hasModules = !!props.data?.modules
    const { data: sResponse } = useFetch(
        hasModules ? '/api.php?r=system/get_stat_block/TemplDashboardServices' : null,
    )
    const data = (hasModules && sResponse?.data?.[0]?.data) || props.data

    const menu = appSetting('dashboard', 'menu')
    const list = appSetting('dashboard', 'modules_list')
    // An account without a profile has no content to count: its tiles would all say 0, above "Create your profile".
    const hasProfile = currentUser?.module !== 'system'
    const modules = hasModules && hasProfile
        ? menu || (data?.modules || []).filter((item) => list.includes(item.key))
        : []
    const manageItems = data?.manage?.items || []
    const showWiki = !!appSetting('wiki', 'enable') && hasProfile

    if (!currentUser) return null

    return (
        <BlockWrapper {...props.blockWrapperProps}>
            <Block className="u-max-width-block">
                <BlockContent className="!gap-3">
                    {hasModules ? <DashboardStatHeader /> : null}
                    {hasModules ? <DashboardStatModules modules={modules} showWiki={showWiki} /> : null}
                    <DashboardStatMenu items={manageItems} showSettings={hasModules} />
                </BlockContent>
                {hasModules ? (
                    <BlockFooter>
                        <NeoButtonLink
                            href="/logout"
                            label={t('Sign out')}
                            style="bordered"
                            controlSize="large"
                            image="LogOut"
                            width="fill"
                        />
                    </BlockFooter>
                ) : null}
            </Block>
        </BlockWrapper>
    )
}

export function DashboardStatHeader({ switcher = true }) {
    const { t } = useTranslation()
    const { currentUser } = useCurrentUser()

    // A card like the stat tiles below it, with their 12px inset (the card's p-1 plus p-2).
    return (
        <View className={DASHBOARD_CARD}>
            <BlockHeader className="items-center p-2">
                <View className="flex-none">
                    <Profile
                        {...currentUser}
                        url_avatar={currentUser.avatar}
                        color={currentUser.color}
                        displayType="unit_wo_info"
                        displaySize="xl"
                    />
                </View>
                <BlockName className="gap-1">
                    <BlockTitle>
                        <Text className="text-card-foreground text-xl font-semibold">{currentUser.display_name}</Text>
                    </BlockTitle>
                    {/* A View, not BlockDescription: that is a Text, and on native a badge inside it is clipped to its line height. */}
                    <View className="flex-row">
                        <Badge
                            variant="secondary"
                            size="xs"
                            data={{
                                text: currentUser.membership_name,
                                icon: currentUser.membership_icon,
                                icon_url: currentUser.membership_icon_url
                            }}
                        />
                    </View>
                </BlockName>
                {switcher ? <BlockActions>
                    <ProfileSwitcher hideTitle={true} className="u-neo-btn-link" accessibilityLabel={t('Switch profile')}>
                        <NeoButton
                            style="bordered"
                            borderShape="circle"
                            image="ChevronDown"
                            interactive
                        />
                    </ProfileSwitcher>
                </BlockActions> : null}
            </BlockHeader>
        </View>
    )
}

function DashboardStatModules({ modules, showWiki }) {
    const { t } = useTranslation()
    const { currentUser } = useCurrentUser()
    if (!modules.length && !showWiki) return null

    return (
        <View className={DASHBOARD_GRID}>
            {modules.map((item, index) => {
                if (!item) return null

                const isGrowth = item.type === 'growth'
                let href = isGrowth
                    ? item.url
                    : (item.url || '').replace(
                        '{profile_url_postfix}',
                        currentUser?.url?.replace('/view-persons-profile/', '') || '',
                    )
                if (href && !href.startsWith('/')) href = '/' + href

                const count = isGrowth ? item.current : item.count
                const actionValue = item.action ? item[item.action] : null
                const unreadMessages = currentUser?.counters?.bx_messenger_new_messages
                const unreadNotifs = currentUser?.notifications
                const icon = item.icon || DASHBOARD_FALLBACK_ICONS[item.key]

                const trailing = []
                if (Number(actionValue)) {
                    trailing.push(
                        <GrowthChip
                            key="growth"
                            value={actionValue}
                            icon={item.action_icon}
                        />,
                    )
                }
                if (item.type === 'messenger' && unreadMessages > 0) {
                    trailing.push(
                        <View
                            key="messages"
                            className="min-w-5 items-center justify-center rounded-full bg-destructive px-1.5 py-0.5"
                        >
                            <Text className="text-xs font-medium text-destructive-foreground">
                                {unreadMessages}
                            </Text>
                        </View>,
                    )
                }
                if (item.type === 'notifications' && unreadNotifs > 0) {
                    trailing.push(
                        <View
                            key="notifs"
                            className="min-w-5 items-center justify-center rounded-full bg-destructive px-1.5 py-0.5"
                        >
                            <Text className="text-xs font-medium text-destructive-foreground">
                                {unreadNotifs}
                            </Text>
                        </View>,
                    )
                }

                return (
                    <DashboardStatTile
                        key={item.key || index}
                        href={href}
                        icon={icon}
                        title={item.title}
                        count={count}
                        trailing={trailing.length ? trailing : null}
                    />
                )
            })}
            {/* Documentation is a destination like the modules, so it gets a tile too. */}
            {showWiki ? (
                <DashboardStatTile
                    key="wiki"
                    href="/wiki/overview"
                    icon="BookOpenText"
                    title={t('Documentation')}
                />
            ) : null}
        </View>
    )
}

function DashboardStatMenu({ items, showSettings }) {
    return (
        <>
            {items.length > 0 ? <DashboardManageMenu items={items} /> : null}
            {showSettings ? <DashboardSettingsMenu /> : null}
        </>
    )
}

function DashboardManageMenu({ items }) {
    const { t } = useTranslation()

    return (
        <View className={DASHBOARD_GRID}>
            {items.map((item, index) => {
                let href = item.link || ''
                if (href && !href.startsWith('/')) href = '/' + href
                // UNA icons may carry a FontAwesome style prefix ("far comments").
                const icon = (item.icon || '').replace(/^(far|fas|fab)\s+/, '')
                return (
                    <DashboardAction
                        key={item.name || item.link || index}
                        href={href}
                        icon={icon}
                        title={t(item.title)}
                    />
                )
            })}
        </View>
    )
}

/**
 * The app's own preferences as buttons: Settings (`dashboard.settings_url`), language, theme, feed cards and sounds,
 * each while the app offers a choice. The Settings section shows them without the Settings link (`settingsLink`),
 * under a title.
 */
/** The Accessibility settings (per device): Increase contrast and Reduce motion, System by default. */
function DashboardA11yButtons() {
    const { contrastPref, setContrast, motionPref, setMotion } = useLayoutSettings()
    const { t } = useTranslation()
    const contrast = CONTRAST_ITEMS.find((option) => option.id === contrastPref) ?? CONTRAST_ITEMS[0]
    const motion = MOTION_ITEMS.find((option) => option.id === motionPref) ?? MOTION_ITEMS[0]
    return [
        [CONTRAST_ITEMS, contrast, contrastPref, setContrast],
        [MOTION_ITEMS, motion, motionPref, setMotion],
    ].map(([items, current, value, set]) => (
        <View key={current.labelKey} className="w-full min-w-0">
            <DropdownMenu
                triggerClassName="w-full"
                items={items.map((option) => ({
                    key: option.id,
                    id: option.id,
                    name: option.id,
                    title: t(option.titleKey),
                    selected: value === option.id,
                }))}
                onSelect={(oItem) => set(oItem.id)}
            >
                <NeoButton
                    label={t(current.labelKey)}
                    style="bordered"
                    controlSize="large"
                    image={current.icon}
                    width="fill"
                    align="start"
                    interactive
                />
            </DropdownMenu>
        </View>
    ))
}

export function DashboardSettingsMenu({ settingsLink = true, title = '' }) {
    const { updateLayoutSettings, feedUnit } = useLayoutSettings()
    const { t } = useTranslation()
    const langs = appSetting('layout', 'avaliable_langs')
    const showLangs = langs.length > 1
    const showTheme = !!appSetting('dashboard', 'switch_theme')
    const showFeedUnits = appSetting('layout', 'avaliable_feed_units').length > 1
    const { available: showSounds, level: soundLevel, setLevel: setSoundLevel } = useSoundsLevel()
    const currentSoundLevel = SOUND_LEVEL_ITEMS.find((option) => option.id === soundLevel) ?? SOUND_LEVEL_ITEMS[0]
    // The account settings pages (email, password, notifications ...): elsewhere only the desktop member menu links them.
    const settingsUrl = settingsLink ? appSetting('dashboard', 'settings_url') : ''
    if (!(settingsUrl || showLangs || showTheme || showFeedUnits || showSounds)) return null

    const grid = (
        <View className={DASHBOARD_GRID}>
            {settingsUrl ? (
                <View className="w-full min-w-0">
                    <NeoButtonLink
                        href={settingsUrl}
                        label={t('Settings')}
                        style="bordered"
                        controlSize="large"
                        image="Settings"
                        width="fill"
                        align="start"
                    />
                </View>
            ) : null}
            {showLangs ? <DashboardLanguageButton /> : null}
            {showTheme ? <DashboardThemeButton /> : null}
            {showFeedUnits ? (
                <View className="w-full min-w-0">
                    <DropdownMenu
                        triggerClassName="w-full"
                        items={appSetting('layout', 'avaliable_feed_units').map((unit) => ({
                            id: unit,
                            key: unit,
                            name: unit,
                            title: t('feed_unit_' + unit),
                            selected: feedUnit === unit,
                        }))}
                        onSelect={(oItem) => {
                            updateLayoutSettings({ feed_unit: oItem.id })
                        }}
                    >
                        <NeoButton
                            label={t('feed_unit_' + feedUnit)}
                            style="bordered"
                            controlSize="large"
                            image="Rows2"
                            width="fill"
                            align="start"
                            interactive
                        />
                    </DropdownMenu>
                </View>
            ) : null}
            <DashboardA11yButtons />
            {showSounds ? (
                <View className="w-full min-w-0">
                    <DropdownMenu
                        triggerClassName="w-full"
                        // The chosen level answers itself, at the new level: its option makes no sound of its own.
                        items={SOUND_LEVEL_ITEMS.map((option) => ({
                            key: option.id,
                            id: option.id,
                            name: option.id,
                            title: t(option.titleKey),
                            selected: soundLevel === option.id,
                            sound: false,
                        }))}
                        onSelect={(oItem) => {
                            setSoundLevel(oItem.id)
                        }}
                    >
                        <NeoButton
                            label={t(currentSoundLevel.labelKey)}
                            style="bordered"
                            controlSize="large"
                            image={currentSoundLevel.icon}
                            width="fill"
                            align="start"
                            interactive
                        />
                    </DropdownMenu>
                </View>
            ) : null}
        </View>
    )

    if (!title) return grid

    return (
        <View className="w-full gap-2">
            <Text className="px-4 text-sm font-semibold text-muted-foreground" numberOfLines={1}>
                {title}
            </Text>
            {grid}
        </View>
    )
}
/** The language switcher, a bordered button naming the language in use; its menu lists the app's languages. */
export function DashboardLanguageButton({ label = '' }) {
    const { lang, setLang } = useLayoutSettings()
    const { t } = useTranslation()
    const langs = appSetting('layout', 'avaliable_langs')

    return (
        <View className="w-full min-w-0">
            <DropdownMenu
                triggerClassName="w-full"
                items={langs.map((sLang) => ({
                    id: sLang,
                    key: sLang,
                    name: sLang,
                    title: t('lang_' + sLang),
                    selected: sLang === lang,
                }))}
                onSelect={(oItem) => {
                    setLang(oItem.id)
                }}
            >
                <NeoButton
                    label={label || t('lang_' + lang)}
                    style="bordered"
                    controlSize="large"
                    image="Languages"
                    width="fill"
                    align="start"
                    interactive
                />
            </DropdownMenu>
        </View>
    )
}

/** The theme switcher: Dark, Light or the device's own. */
export function DashboardThemeButton() {
    const { themeName, setThemeName } = useLayoutSettings()
    const { t } = useTranslation()

    return (
        <View className="w-full min-w-0">
            <DropdownMenu
                triggerClassName="w-full"
                items={['dark', 'light', 'auto'].map((theme) => ({
                    key: theme,
                    id: theme,
                    name: theme,
                    title: t('theme_' + theme),
                    selected: theme === themeName,
                }))}
                onSelect={(oItem) => {
                    setThemeName(oItem.id)
                }}
            >
                <NeoButton
                    label={t('theme_' + themeName)}
                    style="bordered"
                    controlSize="large"
                    image="Moon"
                    width="fill"
                    align="start"
                    interactive
                />
            </DropdownMenu>
        </View>
    )
}
