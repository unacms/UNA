import { useRef, type ReactNode } from 'react'
import type { NeoButtonAddon } from './neo-button/neo-button.types'
import type { DesignPressableProps } from 'app/design/view.types'
import { Platform, type ViewInstance } from 'react-native'
import { useLayoutSettings } from 'app/context/layout-settings'
import { Pressable, Row, View } from 'app/design/view'
import { Text } from 'app/design/typography'
import { Icon } from 'app/ui/atoms/icon'
import { appSetting, cn, FeedbackHaptics } from 'app/lib/util'
import { cueAttributes } from 'app/lib/sound'
import { MIN_TARGET } from './neo-button/control-scale'
import { parseNeoButtonAddon, useResolvedNeoButton } from './neo-button/neo-button-resolver'
import { SelectionGroup, SelectionSlide } from './selection-slide'

function useSelectionScale() {
    const theme = appSetting('theme', 'selection')
    const { densityPref } = useLayoutSettings()
    const { height } = useResolvedNeoButton({ controlSize: theme.size })
    return { theme, height, scale: densityPref === 'compact' ? theme.compact : theme.regular }
}

/** An inset switch selects a value in one block. The source and view switches have independent groups. */
export function SegmentTrack({ children, label }: { children: ReactNode; label?: string }) {
    const { theme, height, scale } = useSelectionScale()
    return (
        <Row role="group" accessibilityLabel={label} className="relative self-start flex-none items-center"
            style={{ paddingLeft: theme.inset, paddingRight: theme.inset, gap: theme.gap }}>
            <View pointerEvents="none" className={cn('absolute inset-x-0', theme.track, scale.track)}
                style={{ height, top: (Math.max(MIN_TARGET, height) - height) / 2 }} />
            <SelectionGroup>{children}</SelectionGroup>
        </Row>
    )
}

/** Section links own the whole touch cell. The smaller pill inside is purely visual. */
export function SelectionItem({ section, label, icon, selected, onPress, href, disabled, addon, accessibilityLabel, dropdown, trailingIcon }: {
    section?: boolean
    /** The menu already owns the press and the accessibility role. */
    dropdown?: boolean
    trailingIcon?: string
    label?: string
    icon?: string
    selected: boolean
    onPress?: DesignPressableProps['onPress']
    href?: string
    disabled?: boolean
    addon?: NeoButtonAddon
    accessibilityLabel?: string
}) {
    const { theme, height, scale } = useSelectionScale()
    const badge = parseNeoButtonAddon(addon)
    const variant = section ? theme.section : theme.segment
    const ink = selected ? variant.selectedInk : variant.ink
    const link = Platform.OS === 'web' && !disabled ? href : undefined
    const state = Platform.OS === 'web'
        ? link ? { 'aria-current': selected ? 'page' as const : undefined } : { 'aria-pressed': !!selected, accessibilityRole: 'button' as const, accessibilityState: { disabled } }
        : { accessibilityRole: section ? 'tab' as const : 'button' as const, accessibilityState: { selected, disabled } }
    const size = section ? height : height - 2 * theme.inset
    const target = { minHeight: Math.max(MIN_TARGET, height), minWidth: section ? MIN_TARGET : undefined }
    const cell = useRef<ViewInstance>(null)
    const shape = section ? theme.pill : scale.plate
    const plate = (
        <View ref={cell} collapsable={false} className={theme.content}
            style={{
                minHeight: size,
                paddingLeft: label ? scale.padding : 0,
                paddingRight: label ? scale.padding : 0,
                minWidth: section ? MIN_TARGET : height - theme.gap,
            }}>
            {selected ? (
                <SelectionSlide cell={cell} className={cn(shape, variant.selected, 'web:z-[1]')} />
            ) : (
                <View pointerEvents="none" className={cn('absolute inset-0 web:transition-colors', shape, variant.rest)} />
            )}
            <Row className={theme.foreground}>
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
            className={cn(theme.target, disabled && theme.disabled)}
            style={target}
        >
            {plate}
        </Pressable>
    )
}
