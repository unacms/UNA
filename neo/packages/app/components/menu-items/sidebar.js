import { View, Row } from 'app/design/view'
import { Text } from 'app/design/typography'
import { MenuLabel } from 'app/ui/atoms/menu-label';
import { Icon } from 'app/ui/atoms/icon'
import Image from 'app/ui/atoms/image'
import { isEmoji } from 'app/lib/util';
import { components } from 'app/components/registry';

function isImageSource(value) {
    if (typeof value === 'object' && value !== null && 'uri' in value) return true
    return typeof value === 'string' && /^(https?:|file:|content:|data:)/i.test(value)
}

function getChipClassName(isActive, isImage, restClassName) {
    // A solid circle would hide an image: it gets a ring instead.
    if (isActive) return isImage ? 'ring-2 ring-primary' : 'bg-primary text-primary-foreground'
    return `bg-neutral-950/[0.06] dark:bg-neutral-50/[0.08] web:group-hover:bg-neutral-950/[0.12] web:dark:group-hover:bg-neutral-50/[0.15] group-active:bg-neutral-950/[0.18] dark:group-active:bg-neutral-50/[0.22] web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)] ${restClassName}`
}

/** `danger`: an item that does something that can't be undone (deleting the account), in the destructive colour. */
export default function MenuItemSidebar({ title, icon, isActive, addon, iconEnd, danger = false }) {
    const CounterIndicator = components['molecule']['counter_indicator']
    const restClassName = danger ? 'text-destructive' : 'text-secondary-foreground web:group-hover:text-foreground group-active:text-foreground'
    const iconClassName = isActive ? 'text-primary-foreground' : restClassName
    const isImage = isImageSource(icon)
    const chipClassName = getChipClassName(isActive, isImage, restClassName)
    const resolvedAddon = addon && typeof addon === 'object' && addon.variant === 'neutral' && isActive
        ? { ...addon, active: true }
        : addon
    return (
        <Row className="w-full min-w-0 items-center gap-2 min-h-8">

            {/* An item without an icon (UNA's module submenus and text-only categories ship none) gets no chip, not a placeholder. */}
            {!!icon && <View className={`h-8 w-8 shrink-0 items-center justify-center flex rounded-full ${chipClassName}`}>
                {isImage ? (
                    <Image src={icon?.uri ?? icon} className="h-8 w-8 rounded-full" view="cover" sizes="auto" />
                ) : isEmoji(icon) ? (
                    <Text>{icon}</Text>
                ) : (
                    <Icon icon={icon} size="20" className={iconClassName} />
                )}
            </View>}

            <MenuLabel className={`flex-1 min-w-0 text-sm font-medium web:transition-colors web:duration-150 web:ease-[cubic-bezier(0.22,1,0.36,1)] ${isActive && !danger ? 'text-accent-foreground' : restClassName}`}>{title}</MenuLabel>
            {!!iconEnd && <View className={`ms-auto h-8 w-8 shrink-0 items-center justify-center flex rounded-full ${isActive
                    ? 'text-accent-foreground'
                    : 'text-secondary-foreground'
                }`}>
                {isEmoji(iconEnd) ? <Text>{iconEnd}</Text> : <Icon icon={iconEnd} size="20" className={`${isActive ? 'text-accent-foreground' : 'text-secondary-foreground web:group-hover:text-foreground'}`} />}
            </View>}
            <CounterIndicator addon={resolvedAddon} isTitle={true} />
        </Row>
    )
}