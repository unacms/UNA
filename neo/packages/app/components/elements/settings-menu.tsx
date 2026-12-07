import { useTranslation } from 'react-i18next'
import { View, Pressable } from 'app/design/view'
import { Text } from 'app/design/typography'
import { Icon } from 'app/ui/atoms/icon'
import Link from 'app/ui/atoms/link'
import { useCurrentUser } from 'app/context/user'
import { useScreenTier } from 'app/context/measure'
import { usePathname } from 'app/lib/hooks/router'
import { appSetting, cn } from 'app/lib/util'
import { normalizeConductorLink } from 'app/lib/conductor-route-match'
import { buildMenuSections, type MenuSection, type MenuSectionItem } from 'app/lib/menu-sections'
import { DashboardSettingsMenu } from 'app/components/elements/dashboard-stat'
import { MENU_HIGHLIGHT_CLASS, useMenuHighlight } from 'app/ui/atoms/menu-highlight'

type SettingsMenuItem = MenuSectionItem & {
    id?: string | number
    icon?: string
    hidden_on?: string[] | false
}

const CARD = cn(appSetting('theme', 'cards')['u-card-base'], 'w-full p-2 gap-1')

function itemHref(item: SettingsMenuItem): string {
    const path = String(item?.url || item?.link || '')
    // A parent that only opens its children has no link (UNA sends `javascript:void(0)`).
    if (path.startsWith('javascript:')) return ''
    if (!path || /^https?:/.test(path) || path.startsWith('/')) return path
    return `/${path}`
}

function SettingsRow({ item, danger, isActive }: Readonly<{ item: SettingsMenuItem; danger: boolean; isActive: boolean }>) {
    const title = item?.title || item?.name || ''
    const icon = item?.icon || ''
    const rowTone = isActive && !danger
        ? 'bg-accent-200/60 dark:bg-accent-900/60'
        : danger
            ? 'web:hover:bg-destructive/10 active:bg-destructive/15'
            : 'web:hover:bg-neutral-950/[0.06] web:dark:hover:bg-neutral-50/[0.08] active:bg-neutral-950/[0.11] dark:active:bg-neutral-50/[0.14]'
    const textTone = isActive && !danger
        ? 'text-accent-foreground'
        : danger
            ? 'text-destructive'
            : 'text-secondary-foreground web:group-hover:text-foreground group-active:text-foreground'
    const iconChipTone = isActive && !danger
        ? 'bg-primary text-primary-foreground'
        : danger
            ? 'bg-destructive/10 web:group-hover:bg-destructive/20 group-active:bg-destructive/25 text-destructive'
            : 'bg-neutral-950/[0.06] dark:bg-neutral-50/[0.08] web:group-hover:bg-neutral-950/[0.12] web:dark:group-hover:bg-neutral-50/[0.15] group-active:bg-neutral-950/[0.18] dark:group-active:bg-neutral-50/[0.22] text-secondary-foreground web:group-hover:text-foreground group-active:text-foreground'
    const iconGlyphTone = isActive && !danger
        ? 'text-primary-foreground'
        : danger
            ? 'text-destructive'
            : 'text-secondary-foreground web:group-hover:text-foreground group-active:text-foreground'

    const linkClass = cn(
        'group block w-full rounded-xl',
        isActive && !danger && 'neo-menu-current',
        danger && 'neo-menu-destructive',
    )

    return (
        <Link href={itemHref(item)} mode="plain" haptics="Light" alt={title} className={linkClass}>
            {/* A Pressable, not a Row: on native the link hands its press to its child. */}
            <Pressable
                className={cn(
                    'min-h-11 w-full flex-row items-center gap-2 rounded-xl web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)]',
                    icon ? 'ps-2 pe-3' : 'px-3',
                    rowTone,
                )}
            >
                {icon ? (
                    <View className={cn('h-8 w-8 shrink-0 items-center justify-center rounded-full web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)]', iconChipTone)}>
                        <Icon icon={icon} size={20} className={iconGlyphTone} />
                    </View>
                ) : null}
                <Text className={cn('min-w-0 flex-1 text-sm leading-5 font-medium web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)]', textTone)} numberOfLines={1}>{title}</Text>
                {danger ? null : <Icon icon="ChevronRight" size={18} className={cn('shrink-0', isActive ? 'text-accent-foreground' : 'text-muted-foreground')} />}
            </Pressable>
        </Link>
    )
}

type SettingsSectionData = MenuSection<SettingsMenuItem>

function SettingsSection({ section, currentComparable }: Readonly<{ section: SettingsSectionData; currentComparable: string }>) {
    const highlightRef = useMenuHighlight()

    return (
        <View className="w-full gap-2">
            {section.title ? (
                <Text className="px-4 text-sm font-semibold text-muted-foreground" numberOfLines={1}>
                    {section.title}
                </Text>
            ) : null}
            <View ref={highlightRef} className={cn(CARD, MENU_HIGHLIGHT_CLASS)}>
                {section.entries.map((item, index) => {
                    const itemComparable = normalizeConductorLink(itemHref(item))
                    const isActive = Boolean(itemComparable && currentComparable && itemComparable === currentComparable)
                    return (
                        <SettingsRow
                            key={String(item.id || item.name || index)}
                            item={item}
                            danger={section.danger}
                            isActive={isActive}
                        />
                    )
                })}
            </View>
        </View>
    )
}

/**
 * The settings list (UNA's `sys_account_settings` menu on the `settings` page): one card per section
 * (`lib/menu-sections.ts`). UNA makes the sections with items without a link: "Account", then the current
 * profile's, titled with its name, so switching profiles visibly changes the second card. The items outside them
 * follow, and deleting the account last on its own. `items` come with their section parents lifted out
 * (`getMenuSectionListItems`). The desktop sidebar shows the same sections (`SidebarNavSections` in the conductor's
 * web-ui.js).
 */
export default function SettingsMenu({ items, hub = '' }: Readonly<{ items: SettingsMenuItem[]; hub?: string }>) {
    const { t } = useTranslation()
    const { currentUser } = useCurrentUser()
    const tier = useScreenTier()
    const pathname = usePathname()
    const currentComparable = normalizeConductorLink(pathname)

    // Not the list's own page (the menu's `hub`, an item of the menu in an older UNA), nor what UNA hides at this
    // size, nor a parent that only holds its subitems.
    const shown = (items || []).filter((item) =>
        !!itemHref(item)
        && !(!!hub && itemHref(item).replace(/^\/+/, '') === hub)
        && !(Array.isArray(item.hidden_on) && item.hidden_on.includes(tier)))

    // An older UNA's groups have no titles of their own.
    const sections = buildMenuSections(shown, (item) => item, {
        account: t('Account'),
        profile: currentUser ? currentUser.display_name : '',
    })

    return (
        // Rows read as a list, not a table: a phone-like width on wide screens too. Below desktop the
        // section's tab pane has no inset of its own, so the list keeps the page's 16px on every side,
        // and it is the page itself there (the section's list), centred on a tablet.
        <View className="mx-auto w-full max-w-2xl gap-6 p-4 lg:mx-0 lg:p-0">
            {sections.filter((section) => !section.danger).map((section) => <SettingsSection key={section.key} section={section} currentComparable={currentComparable} />)}
            {/* The app's own preferences (language, theme, feed, sounds), which the dashboard had as tiles; deleting the account stays last. */}
            <DashboardSettingsMenu settingsLink={false} title={t('Preferences')} />
            {sections.filter((section) => section.danger).map((section) => <SettingsSection key={section.key} section={section} currentComparable={currentComparable} />)}
        </View>
    )
}
