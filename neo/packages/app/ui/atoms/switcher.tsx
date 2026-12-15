'use client';

import { useCallback, useEffect, useMemo, useRef, type ReactNode } from 'react';
import { useLayoutSettings } from 'app/context/layout-settings';
import { useWebGlassConfig } from 'app/context/web-glass-settings';
import { useReduceMotion } from 'app/lib/hooks/use-reduce-motion';
import { switchGeometry, switchGlass } from 'app/lib/switch-geometry';
import { GlassSurface } from 'app/ui/atoms/glass-surface';
import { useAnimatedValue } from 'app/lib/hooks/use-animated-value';
import { Animated, I18nManager, Platform } from 'react-native'
import { appSetting, cn, FeedbackHaptics, hasLiquidGlass } from 'app/lib/util'
import { Pressable, View } from 'app/design/view'
import { nativeDriver } from 'app/lib/platform/animation'
import { cueAttributes, playPressCue } from 'app/lib/sound'

const switcherTheme = appSetting('theme', 'switcher');

export type ControlSize = 'small' | 'regular' | 'large';
type LegacyControlSize = 'sm' | 'base' | 'lg' | 'default';

/** Legacy aliases → small | regular | large */
const SWITCH_SIZE_ALIASES: Record<LegacyControlSize, ControlSize> = {
    sm: 'small',
    base: 'regular',
    lg: 'large',
    default: 'regular',
};

export function resolveControlSize(size?: ControlSize | LegacyControlSize | string | null): string {
    if (!size) return 'regular';
    return SWITCH_SIZE_ALIASES[size as LegacyControlSize] ?? size;
}

type SwitchProps = {
    value?: boolean;
    disabled?: boolean;
    onValueChange?: (value: boolean) => void;
    size?: ControlSize | LegacyControlSize;
    /** When false, skips haptics + native click sound. */
    feedback?: boolean;
    /** Like menu buttons, automatic follows Designer, explicit plain/regular opts out. */
    buttonStyle?: string;
    /** A single switch owns both its row contents and its trailing track. */
    children?: ReactNode;
    className?: string;
    /**
     * Accessible name: screen readers announce a switch by it (WCAG 4.1.2). Pass the
     * visible caption next to the switch.
     */
    label?: string;
};

export default function Switch({
    value,
    disabled,
    onValueChange,
    size = 'regular',
    feedback = true,
    label,
    buttonStyle,
    children,
    className,
}: SwitchProps) {
    const resolvedSize = resolveControlSize(size);
    const { densityPref } = useLayoutSettings();
    const reduced = useReduceMotion();
    const glass = useWebGlassConfig();
    const glassStyle = switchGlass(buttonStyle, glass.effect);
    const nativeGlass = glassStyle && hasLiquidGlass;
    const webGlass = glassStyle && Platform.OS === 'web' && glass.effect === 'liquid';
    // The thumb stays light even over an active or dark track.
    const optics = useMemo(() => webGlass ? { ...glass.optics, tintColor: '#ffffff' } : undefined, [webGlass, glass.optics]);
    const track = switchGeometry(resolvedSize, densityPref === 'compact');
    const travel = I18nManager.isRTL && Platform.OS !== 'web' ? -track.travel : track.travel;
    const nextValue = !value;
    const toX = value ? travel : 0;
    const translateX = useAnimatedValue(toX);
    const previous = useRef({ value, travel });

    useEffect(() => {
        const animate = !reduced && previous.current.value !== value && previous.current.travel === travel;
        previous.current = { value, travel };
        if (!animate) {
            translateX.setValue(toX);
            return;
        }
        const motion = Animated.timing(translateX, { toValue: toX, duration: 180, useNativeDriver: nativeDriver });
        motion.start();
        return () => motion.stop();
    }, [value, travel, toX, translateX, reduced]);

    const handlePress = useCallback(() => {
        if (disabled) return;
        if (feedback) {
            // Web plays the toggle through `cueAttributes` below (direction from aria-checked).
            playPressCue({ cue: 'toggle', direction: nextValue ? 'forward' : 'back' });
            FeedbackHaptics('Select');
        }
        onValueChange?.(nextValue);
    }, [disabled, feedback, onValueChange, nextValue]);

    return (
        <Pressable
            accessibilityRole="switch"
            accessibilityLabel={label || undefined}
            accessibilityState={{ checked: !!value, disabled: !!disabled }}
            aria-checked={!!value}
            aria-disabled={!!disabled}
            disabled={disabled}
            {...(feedback && !disabled ? cueAttributes('toggle') : {})}
            onPress={handlePress}
            className={cn(
                'flex-row items-center web:focus-visible:outline-2 web:focus-visible:outline-offset-2 web:focus-visible:outline-primary',
                children ? 'group' : 'min-h-[24px] shrink-0 rounded-full',
                disabled && switcherTheme['u-controls-switcher-track-disabled'],
                className,
            )}
        >
            {children}
            <View
                pointerEvents="none"
                {...(webGlass ? { onTransitionEnd: (event: React.TransitionEvent<HTMLElement>) => {
                    // Remeasure the final colour after the track finishes fading.
                    if (event.propertyName === 'background-color') {
                        event.currentTarget.querySelector('[data-glass-host]')?.dispatchEvent(new Event('glass-measure'));
                    }
                } } : {})}
                className={cn(
                    'neo-switch-track text-foreground', switcherTheme['u-controls-switcher-track'],
                    value ? switcherTheme['u-controls-switcher-track-active-col'] : switcherTheme['u-controls-switcher-track-col'],
                    reduced && 'web:transition-none',
                )}
                style={{ width: track.width, height: track.height, paddingLeft: track.inset, paddingRight: track.inset }}
            >
                {/* The wrapper mirrors the travel in RTL, leaving the row in reading order. */}
                <View className="web:rtl:-scale-x-100">
                    <Animated.View style={{ transform: [{ translateX }] }}>
                        <View
                            {...(webGlass ? { 'data-glass-host': '', 'data-state': value ? 'on' : 'off' } : {})}
                            className={cn('neo-switch-thumb', switcherTheme['u-controls-switcher-thumb'], nativeGlass ? 'bg-transparent' : glassStyle && 'bg-white/80 web:backdrop-blur-sm web:shadow-btn-glass')}
                            style={{ width: track.thumb, height: track.thumbHeight }}
                        >
                            {nativeGlass || webGlass ? (
                                <GlassSurface rounded="rounded-full" blur={glass.blur} tint={glass.tint}
                                    optics={optics} verticalHighlight={glass.verticalHighlight} disabled={disabled} />
                            ) : null}
                        </View>
                    </Animated.View>
                </View>
            </View>
        </Pressable>
    );
}
