// Public props of NeoButton, shared by neo-button.tsx and the Expo UI renderers
// (neo-button-expoui.{ios,android}.tsx + the web / fallback stubs).
import type { ComponentType, ReactElement, ReactNode, Ref } from 'react'
import type { PressCue } from 'app/lib/sound'
import type { LiquidGlassOptics } from 'app/ui/atoms/liquid-glass-bridge.types'

export type NeoButtonStyle =
    | 'plain'
    | 'bordered'
    | 'borderedProminent'
    | 'borderless'
    | 'outline'
    | 'link'
    | 'text'
    | 'glass'
    | 'glassProminent'

export type NeoControlSize = 'mini' | 'small' | 'regular' | 'large' | 'xlarge'

export type NeoBorderShape = 'capsule' | 'rectangle' | 'roundedRectangle' | 'circle'

/** Counter / badge on the button: plain text, or an object with options. */
export type NeoButtonAddon =
    | string
    | number
    | false
    | null
    | undefined
    | {
          text?: string | number | null | false
          variant?: string
          hideZero?: boolean
          position?: 'bottom' | string
      }

export type NeoButtonClassNames = {
    root?: string
    container?: string
    surface?: string
    ring?: string
    text?: string
    image?: string
}

export type NeoButtonInsets = {
    left?: number
    right?: number
    start?: number
    end?: number
    x?: number
}

export type NeoButtonProps = {
    // SwiftUI core (`buttonStyle` avoids RN `Link` clobbering `style` on native)
    role?: string
    /** Button style name; non-strings (RN layout `style` from `asChild`) are ignored. */
    style?: NeoButtonStyle | string | object
    /** Same as `style`; NeoButtonLink passes its `style` through here as is. */
    buttonStyle?: NeoButtonStyle | string | object
    controlSize?: NeoControlSize | string
    borderShape?: NeoBorderShape | string
    tint?: string | null

    // Content
    label?: ReactNode
    /**
     * Accessible name while `loading` ("Saving…"). The drawn content stays as
     * it is under the spinner, so the button keeps its size. Native glass
     * buttons (Expo UI, no spinner) show it as their text instead.
     */
    loadingLabel?: string
    title?: ReactNode
    /** Icon name, emoji, or a ready element. */
    image?: string | ReactElement | null | false
    systemImage?: string
    imagePlacement?: 'leading' | 'trailing' | string

    // Behaviour
    disabled?: boolean
    loading?: boolean
    selected?: boolean
    /**
     * Web: draw the hover state while true, as if the pointer were on the button. For a button
     * whose popover covers it (the reactions bar): the pointer leaves it but the user is still on it.
     */
    hovered?: boolean
    selectedState?: string
    addon?: NeoButtonAddon
    interactive?: boolean
    /** `FeedbackHaptics` type; `false` / `''` opts out. */
    haptics?: string | false
    /**
     * Web press sound (a Cuelume cue, `app/lib/sound`); `false` for none. By
     * default a button with haptics taps (subtle unless prominent), a menu
     * trigger opens / closes, `close` / `cancel` roles close. Native buttons
     * answer with haptics only.
     */
    sound?: PressCue
    /** Fires on release; a scroll that starts on the button cancels it. */
    onPress?: (event?: any) => void
    /**
     * Fires on touch-down, before a scroll can cancel. Opt-in for a press that
     * must act before the keyboard or layout moves (form submit on native).
     */
    onPressIn?: (event?: any) => void
    onPressOut?: (event?: any) => void
    onLongPress?: (event?: any) => void

    // Layout
    width?: 'auto' | 'fill' | string
    align?: 'start' | 'center' | 'end' | 'between' | string
    /** Inset object, or a key into the size's `contentInsets` map. */
    contentInsets?: NeoButtonInsets | string
    showTitleFromSize?: string

    // Accessibility / web
    accessibilityLabel?: string
    alt?: string
    tooltip?: ReactNode
    tooltipSide?: 'top' | 'bottom'
    /** `false` drops the extended hit area (web `hit-area-*`, native hitSlop). */
    hitarea?: boolean
    /** Overrides the size's derived hit area; per-side insets work on web too. */
    hitSlop?: number | { top?: number; right?: number; bottom?: number; left?: number }
    focusRing?: string
    /**
     * ARIA role override applied after the button's own `role="button"` (only
     * on a pressable button). NeoButtonLink passes `'link'` on native. Not the
     * SwiftUI `role` above.
     */
    accessibilityRole?: string
    /**
     * Native: `false` always renders the JS surface instead of the Expo UI
     * (SwiftUI / Compose) button. Use it when the button's `ref` is measured,
     * for children on iOS, when `accessibilityLabel` differs from the visible
     * label. Default `true` (Expo UI when eligible).
     */
    expoUI?: boolean

    // Animation override
    transition?: any
    pressAnimation?: boolean
    glassEffect?: string
    /** Web Liquid Glass fine-tuning (documented `GlassOptics`). */
    glassOptics?: LiquidGlassOptics
    /** Web Liquid Glass clear backdrop frost in px. */
    glassBlur?: number
    /** Web Liquid Glass clear tint opacity 0–1. */
    glassTint?: number
    /** Web Liquid Glass vertical top/bottom specular rim intensity 0–1. */
    glassVerticalHighlight?: number

    // Style escape hatches
    className?: string
    textClassName?: string
    classNames?: NeoButtonClassNames

    /** Custom HStack-equivalent label content. */
    children?: ReactNode

    forwardedRef?: Ref<any>

    // Link-related: forwarded by NeoButtonLink, ignored by the button itself.
    href?: string
    target?: string
    asExternal?: boolean
    emulate?: any
    variant?: string
    size?: string
    mode?: string
    noprefetch?: boolean
    /** NeoButtonLink: the link's place in a set, `page` for the page you're on (set on the web `<a>`). */
    'aria-current'?: boolean | 'page' | 'step' | 'location' | 'date' | 'time' | 'true' | 'false'

    /** Anything else (e.g. data-* attrs) is forwarded to the surface. */
    [key: string]: unknown
}

/** `appSetting('theme', 'expo_ui', 'button')` — the Expo UI button config. */
export type NeoButtonExpoUIConfig = Record<string, any>

export type NeoButtonExpoUIProps = NeoButtonProps & {
    nativeConfig: NeoButtonExpoUIConfig
}

/** Expo UI renderer, or `null` where the platform has none (web, fallback). */
export type NeoButtonExpoUIComponent = ComponentType<NeoButtonExpoUIProps> | null

/** Native icon for a NeoButton image (SF Symbol name / Compose image source), or `null` when it has no mapping. */
export type GetNativeIcon = (rawImage: unknown, config?: NeoButtonExpoUIConfig) => unknown
