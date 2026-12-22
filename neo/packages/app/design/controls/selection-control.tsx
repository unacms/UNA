import type { ReactNode } from 'react'
import type { NeoButtonAddon } from './neo-button/neo-button.types'
import type { DesignPressableProps } from 'app/design/view.types'
import { Platform } from 'react-native'
import { useLayoutSettings } from 'app/context/layout-settings'
import { Pressable, Row, View } from 'app/design/view'
import { Text } from 'app/design/typography'
import { Icon } from 'app/ui/atoms/icon'
import { appSetting, cn, FeedbackHaptics } from 'app/lib/util'
import { cueAttributes } from 'app/lib/sound'
import { MIN_TARGET } from './neo-button/control-scale'
import { parseNeoButtonAddon, useResolvedNeoButton } from './neo-button/neo-button-resolver'
import { SelectionGroup, SelectionFace } from './selection-slide'

function useSelectionScale() {
    const theme = appSetting('theme', 'selection')
    const { densityPref } = useLayoutSettings()
    const { height } = useResolvedNeoButton({ controlSize: theme.size })
    return { theme, height, scale: densityPref === 'compact' ? theme.compact : theme.regular }
}

/** An inset switch selects a value in one block. The source and view switches have independent groups. */
export function SegmentTrack({ children, label, stretch }: { children: ReactNode; label?: string; stretch?: boolean }) {
    const { theme, height, scale } = useSelectionScale()
    return (
        <Row role="group" accessibilityLabel={label} className={cn('relative flex-none items-center', stretch ? 'w-full' : 'self-start')}
            style={{ paddingLeft: theme.inset, paddingRight: theme.inset, gap: theme.gap }}>
            <View pointerEvents="none" className={cn('absolute inset-x-0', theme.track, scale.track)}
                style={{ height, top: (Math.max(MIN_TARGET, height) - height) / 2 }} />
            <SelectionGroup>{children}</SelectionGroup>
        </Row>
    )
}

/** Section links own the whole touch cell. The smaller pill inside is purely visual. */
export function SelectionItem({ section, stretch, label, icon, selected, open, onPress, href, disabled, addon, accessibilityLabel, dropdown, trailingIcon }: {
    section?: boolean
    stretch?: boolean
    /** The menu already owns the press and the accessibility role. */
    dropdown?: boolean
    trailingIcon?: string
    label?: string
    icon?: string
    selected: boolean
    open?: boolean
    onPress?: DesignPressableProps['onPress']
    href?: string
    disabled?: boolean
    addon?: NeoButtonAddon
    accessibilityLabel?: string
}) {
    const { theme, height, scale } = useSelectionScale()
    const badge = parseNeoButtonAddon(addon)
    const variant = section ? theme.section : theme.segment
    const highlighted = selected || open
    const ink = highlighted ? variant.selectedInk : variant.ink
    const link = Platform.OS === 'web' && !disabled ? href : undefined
    const state = Platform.OS === 'web'
        ? link ? { 'aria-current': selected ? 'page' as const : undefined } : { 'aria-pressed': !!selected, accessibilityRole: 'button' as const, accessibilityState: { disabled } }
        : { accessibilityRole: section ? 'tab' as const : 'button' as const, accessibilityState: { selected, disabled } }
    const size = section ? height : height - 2 * theme.inset
    const target = { minHeight: Math.max(MIN_TARGET, height), minWidth: section ? MIN_TARGET : undefined }
    const shape = section ? theme.pill : scale.plate
    const padding = label ? (stretch ? theme.inset : scale.padding) : 0
    const plate = (
        <View className={cn(theme.content, stretch && 'w-full')}
            style={{
                minHeight: size,
                paddingLeft: padding,
                paddingRight: padding,
                minWidth: section ? MIN_TARGET : height - theme.gap,
            }}>
            <SelectionFace selected={selected} className={cn(shape, highlighted ? variant.selected : variant.rest)} />
            <Row className={cn(theme.foreground, stretch && 'max-w-full')}>
                {icon ? <Icon icon={icon} size={theme.icon} className={ink} /> : null}
                {label ? <Text numberOfLines={1} className={cn(theme.label, scale.type, ink, trailingIcon && theme.dropdownLabel)}>{label}</Text> : null}
                {badge ? (
                    <Text className={cn(theme.count, badge.variant === 'primary' ? theme.primaryCount : theme.normalCount)}>
                        {badge.text}
                    </Text>
                ) : null}
                {trailingIcon ? <Icon icon={trailingIcon} size={theme.icon} className={ink} /> : null}
            </Row>
        </View>
    )
    if (dropdown) return <View className={theme.target} style={target}>{plate}</View>
    return (
        <Pressable
            {...state}
            {...(!disabled ? cueAttributes('select') : null)}
            href={link}
            disabled={disabled}
            accessibilityLabel={accessibilityLabel || (badge ? undefined : label)}
            onPress={onPress && !disabled ? event => {
                FeedbackHaptics('Medium')
                onPress(event)
            } : undefined}
            className={cn(theme.target, stretch && 'flex-1 min-w-0', disabled && theme.disabled)}
            style={target}
        >
            {plate}
        </Pressable>
    )
}
