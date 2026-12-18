import { Text as NativeText, Platform, StyleSheet, type TextProps as RNTextProps } from 'react-native'
import type { ReactNode } from 'react'
import { decodeTextNode } from 'app/lib/util'
import { appSetting } from 'app/lib/util'
import { applyAccessibilityState } from './web-accessibility'
const isWeb = Platform.OS === 'web'
// Use DOM element on web so Tailwind classes apply without NativeWind babel
const Text_: any = isWeb ? 'span' : NativeText

/**
 * The system font size (iOS Dynamic Type, Android font scale) on native: `allow_font_scaling` off
 * ignores it; on, text follows it up to `max_font_scale` (null or 0: no cap).
 */
function fontScaleProps() {
    if (isWeb) return {}
    if (!appSetting('native', 'allow_font_scaling')) return { allowFontScaling: false }
    const maxScale = Number(appSetting('native', 'max_font_scale')) || 0
    return maxScale > 0 ? { maxFontSizeMultiplier: maxScale } : {}
}

const noScale = fontScaleProps()

/** Text inputs: only the `max_font_scale` cap (they keep scaling as before; null or 0: no change). */
export function inputFontScaleProps(): { maxFontSizeMultiplier?: number } {
    if (isWeb || !appSetting('native', 'allow_font_scaling')) return {}
    const maxScale = Number(appSetting('native', 'max_font_scale')) || 0
    return maxScale > 0 ? { maxFontSizeMultiplier: maxScale } : {}
}

/** Web-only DOM props callers pass through Text/headings (ignored on native). */
type WebTextExtras = {
    onClick?: (event: any) => void
    title?: string
    htmlFor?: string
    tabIndex?: number
    suppressHydrationWarning?: boolean
}

export type TextProps = RNTextProps & WebTextExtras & {
    className?: string
    /** Font utility class; defaults to `font-main` (`font-title` for headings). */
    fontFamily?: string
}

export type HeadingProps = TextProps & {
    /** Drop the top/bottom spacing when the heading is the first/last block (`'true'` from UNA). */
    isfirst?: boolean | 'true' | 'false'
    islast?: boolean | 'true' | 'false'
    children?: ReactNode
}

/**
 * React Native `TextProps` (react-native/Libraries/Text/Text.d.ts) that are not DOM attributes.
 * Web drops them, so React doesn't log "React does not recognize the `adjustsFontSizeToFit` prop
 * on a DOM element". `role`, `id`, `style` and the `aria-*` props are valid DOM and pass through.
 */
// Plain strings: the props differ between React Native versions and the web types.
const NATIVE_ONLY_TEXT_PROPS = new Set<string>([
    // Text
    'allowFontScaling',
    'disabled',
    'ellipsizeMode',
    'lineBreakMode',
    'maxFontSizeMultiplier',
    'minimumFontScale',
    'nativeID',
    'numberOfLines',
    'pointerEvents',
    'pressRetentionOffset',
    'testID',
    'onLayout',
    'onLongPress',
    'onPress',
    'onPressIn',
    'onPressOut',
    'onTextLayout',
    // Text, iOS
    'adjustsFontSizeToFit',
    'dynamicTypeRamp',
    'lineBreakStrategyIOS',
    'suppressHighlighting',
    // Text, Android
    'android_hyphenationFrequency',
    'dataDetectorType',
    'selectable',
    'selectionColor',
    'textBreakStrategy',
    // Accessibility
    'accessible',
    'accessibilityActions',
    'accessibilityElementsHidden',
    'accessibilityHint',
    'accessibilityIgnoresInvertColors',
    'accessibilityLabel',
    'accessibilityLabelledBy',
    'accessibilityLanguage',
    'accessibilityLargeContentTitle',
    'accessibilityLiveRegion',
    'accessibilityRespondsToUserInteraction',
    'accessibilityRole',
    'accessibilityShowsLargeContentViewer',
    'accessibilityState',
    'accessibilityValue',
    'accessibilityViewIsModal',
    'importantForAccessibility',
    'onAccessibilityAction',
    'screenReaderFocusable',
])

function sanitizeWebTextProps(props: Record<string, any>) {
    if (!props || !isWeb) return props;
    const domProps: Record<string, any> = {};
    for (const key of Object.keys(props)) {
        if (!NATIVE_ONLY_TEXT_PROPS.has(key)) domProps[key] = props[key];
    }
    const { accessibilityRole, accessibilityLabel, accessibilityState, nativeID, onPress, disabled, testID, pointerEvents } = props;
    if (accessibilityRole && !domProps.role) domProps.role = accessibilityRole;
    if (accessibilityLabel && !domProps['aria-label']) domProps['aria-label'] = accessibilityLabel;
    applyAccessibilityState(domProps, accessibilityState);
    if (nativeID && !domProps.id) domProps.id = nativeID;
    // A disabled Text ignores presses on native too
    if (onPress && !disabled && !domProps.onClick) domProps.onClick = onPress;
    if (testID && domProps['data-testid'] == null) domProps['data-testid'] = testID;
    // RN styles can be arrays; a DOM element takes one object
    if (domProps.style || pointerEvents) {
        domProps.style = { ...StyleSheet.flatten(domProps.style), ...(pointerEvents ? { pointerEvents } : null) };
    }
    return domProps;
}

// Headings are headings to screen readers on native too (web renders h1-h6); a caller's role wins.
const NATIVE_HEADING = { accessibilityRole: 'header' } as const;

/**
 * Makes a `Text` a heading of `level` without the H1-H6 type scale, for a title styled by
 * its own classes (the profile name on a cover, a sidebar title): `<Text {...headingProps(1)}>`.
 * Web: `role="heading"` with `aria-level`; native: the header role (native has no levels).
 */
export function headingProps(level: 1 | 2 | 3 | 4 | 5 | 6): TextProps {
    return (isWeb ? { role: 'heading', 'aria-level': level } : NATIVE_HEADING) as TextProps;
}

const getSpacing = (top: string, bottom: string, isfirst: HeadingProps['isfirst'], islast: HeadingProps['islast']) => {
    if (isfirst === undefined && islast === undefined) {
        return `${top} ${bottom}`
    }
    const isFirst = isfirst === 'true' || isfirst === true
    const isLast = islast === 'true' || islast === true

    const t = isFirst ? 'mt-0 pt-0' : top
    const b = isLast ? 'mb-0 pb-0' : bottom
    return `${t} ${b}`
}


export const Text = ({
    children,
    className,
    fontFamily = '',
    numberOfLines = undefined,
    ...rest
}: TextProps) => {
    const baseClassName = className || '  '
    let finalClassName = `${baseClassName} ${fontFamily || 'font-main'}`.trim()
    const spreadProps = isWeb ? sanitizeWebTextProps(rest) : rest
    const content = decodeTextNode(children);

    if (numberOfLines && isWeb)
        finalClassName += ' line-clamp-' + numberOfLines;

    return (
        <Text_ {...noScale} {...spreadProps} {...(!isWeb ? { numberOfLines } : {})} className={finalClassName} >
            {content}
        </Text_>
    )
}

/**
 * Components can have defaultProps and styles
 */
export const H1 = ({ children, className, fontFamily = '', isfirst, islast, ...rest }: HeadingProps) => {
    const HeadingComponent: any = isWeb ? 'h1' : NativeText
    // `pt-2` belongs to the top spacing, so `isfirst` drops it with the margin.
    const spacing = getSpacing('pt-2 mt-2', 'mb-6', isfirst, islast)

    return (
        <HeadingComponent {...noScale} className={`text-4xl xl:text-5xl  tracking-tight leading-tight font-bold text-foreground ${spacing} ${className || ''} ${fontFamily || 'font-title'}`} {...(isWeb ? sanitizeWebTextProps(rest) : { ...NATIVE_HEADING, ...rest })}>
            {decodeTextNode(children)}
        </HeadingComponent>
    )
}

export const H1C = ({ children, className, fontFamily = '', isfirst, islast, ...rest }: HeadingProps) => {
    const HeadingComponent: any = isWeb ? 'h1' : NativeText
    const spacing = getSpacing('pt-0', 'pb-4', isfirst, islast)

    return (
        <HeadingComponent {...noScale} className={`text-2xl sm:text-3xl font-bold tracking-tight text-foreground ${spacing} ${className || ''} ${fontFamily || 'font-title'}`} {...(isWeb ? sanitizeWebTextProps(rest) : { ...NATIVE_HEADING, ...rest })}>
            {decodeTextNode(children)}
        </HeadingComponent>
    )
}

export const H2 = ({ children, className, fontFamily = '', isfirst, islast, ...rest }: HeadingProps) => {
    const HeadingComponent: any = isWeb ? 'h2' : NativeText
    const spacing = getSpacing('pt-6', 'pb-4', isfirst, islast)

    return (
        <HeadingComponent {...noScale} className={`text-2xl font-semibold tracking-tight text-foreground ${spacing} ${className || ''} ${fontFamily || 'font-title'}`} {...(isWeb ? sanitizeWebTextProps(rest) : { ...NATIVE_HEADING, ...rest })}>
            {decodeTextNode(children)}
        </HeadingComponent>
    )
}

export const H3 = ({ children, className, fontFamily = '', isfirst, islast, ...rest }: HeadingProps) => {
    const HeadingComponent: any = isWeb ? 'h3' : NativeText
    const spacing = getSpacing('pt-4', 'pb-2', isfirst, islast)

    return (
        <HeadingComponent {...noScale} className={`text-lg lg:text-xl font-bold tracking-tight text-foreground ${spacing} ${className || ''} ${fontFamily || 'font-title'}`} {...(isWeb ? sanitizeWebTextProps(rest) : { ...NATIVE_HEADING, ...rest })}>
            {decodeTextNode(children)}
        </HeadingComponent>
    )
}

export const H4 = ({ children, className, fontFamily = '', isfirst, islast, ...rest }: HeadingProps) => {
    const HeadingComponent: any = isWeb ? 'h4' : NativeText
    const spacing = isfirst !== undefined ? getSpacing('pt-2', 'pb-1', isfirst, islast) : ''

    return (
        <HeadingComponent {...noScale} className={`text-base lg:text-lg font-semibold tracking-tight text-foreground ${spacing} ${className || ''} ${fontFamily || 'font-title'}`} {...(isWeb ? sanitizeWebTextProps(rest) : { ...NATIVE_HEADING, ...rest })}>
            {decodeTextNode(children)}
        </HeadingComponent>
    )
}

export const H5 = ({ children, className, fontFamily = '', isfirst, islast, ...rest }: HeadingProps) => {
    const HeadingComponent: any = isWeb ? 'h5' : NativeText
    const spacing = isfirst !== undefined ? getSpacing('pt-2', 'pb-1', isfirst, islast) : ''

    return (
        <HeadingComponent {...noScale} className={`text-lg sm:text-xl font-semibold tracking-tight text-foreground ${spacing} ${className || ''} ${fontFamily || 'font-title'}`} {...(isWeb ? sanitizeWebTextProps(rest) : { ...NATIVE_HEADING, ...rest })}>
            {decodeTextNode(children)}
        </HeadingComponent>
    )
}

export const H6 = ({ children, className, fontFamily = '', isfirst, islast, ...rest }: HeadingProps) => {
    const HeadingComponent: any = isWeb ? 'h6' : NativeText
    const spacing = isfirst !== undefined ? getSpacing('pt-2', 'pb-1', isfirst, islast) : ''

    return (
        <HeadingComponent {...noScale} className={` text-base sm:text-lg font-semibold tracking-tight text-foreground ${spacing} ${className || ''} ${fontFamily || 'font-title'}`} {...(isWeb ? sanitizeWebTextProps(rest) : { ...NATIVE_HEADING, ...rest })}>
            {decodeTextNode(children)}
        </HeadingComponent>
    )
}
