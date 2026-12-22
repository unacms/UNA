

export const settingsButtons = {
    button_sizes: {
        default_size: 'base',
        default_variant: 'default', 
        xs: {
            rounded: 'rounded-md',
            container: 'px-2 gap-1 h-7 min-w-7 ',
            container_icon_only: 'h-7 w-7 items-center justify-center',
            text: 'text-xs ',
            icon_size: 14,
            hitSlop: 8,
        },
        sm: {
            rounded: 'rounded-lg ',
            container: 'px-2.5 gap-1 h-9 min-w-9 ',
            container_icon_only: 'h-9 w-9',
            text: 'text-sm leading-5',
            icon_size: 16,
            hitSlop: 4,
        },
        base: {
            rounded: 'rounded-lg',
            container: 'px-3 gap-2 min-h-11 min-w-11',
            container_icon_only: 'min-h-11 min-w-11',
            title_container: ' leading-11 text-base',
            icon_size: 20,
            hitSlop: 0,
        },
        lg: {
            rounded: 'rounded-xl',
            container: 'px-4 gap-2 min-h-13 min-w-13',
            container_icon_only: 'min-h-13 min-w-13',
            title_container: ' leading-13 text-base',
            icon_size: 24,
            hitSlop: 0,
        },
        xl: {
            rounded: 'rounded-xl',
            container: 'px-4 gap-2 min-h-16 min-w-16',
            container_icon_only: 'min-h-16 min-w-16',
            title_container: ' leading-16 text-base',
            icon_size: 28,
            hitSlop: 0,
        },
    },
    button_styles: {
        motion:{
            springTransition: { type: 'spring', damping: 24, stiffness: 360 },
            highlightBackgroundlight: 'rgba(255,255,255,0.5)',
            highlightBackgrounddark: 'rgba(0,0,0,0.5)',
            scale: 0.95,
        },
        group:{
            container: ' border items-center border-border overflow-hidden ',
            separator: ' bg-border/60 w-px h-full',
        },
        primary:{
            container:{
                base:'backdrop-blur',
                default:' bg-primary  ',
                active:' bg-primary-hover ',
                pressed:' bg-primary  ',
                hovered:' bg-primary-hover ',
                focused:' bg-primary ',
                disabled:' bg-primary/50 ',

            },
            text:{
                base:'font-medium',
                default:'text-primary-foreground',
                hovered:'text-primary-foreground',
                focused:'text-primary-foreground',
                active:'text-primary-foreground',
                pressed:'text-primary-foreground',
                disabled:'text-primary-foreground/50',
            }
        },
        default:{
            container:{
                base:' border border-border/60 ',
                default:' bg-popover/60 shadow-btn-outline dark:shadow-btn-outline-deep  ',
                active:' bg-muted/50 shadow-sm ',
                pressed:' bg-muted/50 shadow-sm ',
                hovered:' bg-popover shadow-btn-outline dark:shadow-btn-outline-deep ',
                focused:' bg-popover shadow-btn-outline dark:shadow-btn-outline-deep ',
                disabled:' bg-popover shadow-btn-outline dark:shadow-btn-outline-deep opacity-50 ',

            },
            text:{
                base:'font-medium',
                default:'text-foreground',
                hovered:'text-foreground',
                focused:'text-foreground',
                active:'text-foreground',
                pressed:'text-foreground',
                disabled:'text-card-foreground/50',
            }
        },
        accent:{
            container:{
                base:' ',
                default:'bg-accent/60 ',
                active:'web:ring-2 web:ring-accent web:ring-offset-2 web:outline-none',
                pressed:'bg-accent/60',
                hovered:'bg-accent/90',
                focused:'',
                disabled:'',

            },
            text:{
                base:'font-medium ',
                default:'font-medium text-accent-foreground',
                hovered:'font-medium text-accent-foreground',
                focused:'font-medium text-accent-foreground',
                active:'font-medium text-accent-foreground',
                pressed:'font-medium text-accent-foreground',
                disabled:'font-medium text-accent-foreground/50',
            }
        },
        secondary:{
            container:{
                base:'',
                default:'bg-muted/50 ',
                active:' bg-muted ',
                pressed:' bg-muted ',
                hovered:' bg-muted ',
                focused:' bg-muted ',
                disabled:' bg-muted/50',

            },
            text:{
                base:'font-medium',
                default:'text-card-foreground',
                hovered:'text-foreground',
                focused:'text-foreground',
                active:'text-foreground',
                pressed:'text-foreground',
                disabled:'text-muted-foreground',
            },
        },
        danger:{
            container:{
                base:'bg-destructive',
                default:'',
                active:'bg-red-600/90 ',
                pressed:'bg-red-600/90 ',
                hovered:'bg-red-500 shadow',
                focused:'',
                disabled:'',

            },
            text:{
                base:'font-medium ',
                default:'text-destructive-foreground',
                hovered:'',
                focused:'',
                active:'',
                pressed:'',
                disabled:'',
            }
        },
        text:{
            container:{
                base:'',
                default:'',
                active:' bg-muted ',
                pressed:' bg-accent/60 ',
                hovered:' bg-muted/50 ',
                focused:' bg-muted/50 ',
                disabled:'opacity-50',

            },
            text:{
                base:'font-medium ',
                default:'text-secondary-foreground',
                hovered:'text-foreground',
                focused:'text-foreground',
                active:'text-foreground',
                pressed:'text-accent-foreground',
                disabled:'text-secondary-foreground',
            }
        },
        ghost:{
            container:{
                base:'',
                default:'',
                active:' ',
                pressed:'',
                hovered:'',
                focused:'',
                disabled:'',

            },
            text:{
                base:'font-medium',
                default:' text-secondary-foreground',
                hovered:'text-foreground',
                focused:'text-foreground',
                active:'text-foreground',
                pressed:'text-foreground',
                disabled:'text-muted-foreground',
            }
        },
        link:{
            container:{
                base:'',
                default:'',
                active:' ',
                pressed:'',
                hovered:'',
                focused:'',
                disabled:'',

            },
            text:{
                base:'font-medium',
                default:'text-secondary-foreground',
                hovered:'text-foreground underline',
                focused:'text-accent-foreground',
                active:'text-accent-foreground',
                pressed:'text-accent-foreground',
                disabled:'text-accent-foreground/50',
            }
        },
        
        outline:{
            container:{
                base:'border ',
                default:'border-border/60',
                active:'bg-muted/50 ',
                pressed:'bg-muted/50',
                hovered:'bg-muted/50',
                focused:'bg-muted/50',
                disabled:'opacity-50',

            },
            text:{
                base:'font-medium ',
                default:'text-secondary-foreground',
                hovered:'text-foreground',
                focused:'text-foreground',
                active:'text-foreground',
                pressed:'text-foreground',
                disabled:'text-secondary-foreground/50',
            }
        }
    },
     /*
     * NeoButton theme — single tree, SwiftUI-aligned API.
     *
     * Mirrors SwiftUI's Button axes:
     *   role          → Button(role:)        (default | cancel | close | confirm | destructive)
     *   style         → .buttonStyle()       (plain | bordered | borderedProminent
     *                                          | borderless | link | glass | glassProminent)
     *   controlSize   → .controlSize()       (mini | small | regular | large | xlarge)
     *   borderShape   → .buttonBorderShape() (capsule | rectangle | roundedRectangle | circle)
     *   tint          → .tint()              (CSS color)
     *
     * Any leaf can be a scope-keyed object resolved at runtime by
     * `useResolvedNeoButton`. Supported scope keys (most-specific wins):
     *   default · light/dark · web/ios/android/native · touch/mouse · sm/md/lg/xl/2xl
     * plus controlSize keys (mini/small/regular/large/xlarge) inside per-size slots
     * such as `borderShapes.roundedRectangle`.
     *
     * The legacy `neo_button_sizes` / `neo_button_styles` keys are gone — the
     * only consumer was `NeoButton` itself, which now reads `neo_button`.
     */
    neo_button: {
        defaults: {
            // Used when no `style` prop, no `<NeoButtonStyleProvider>` parent,
            // and no role.defaultStyle apply. See `resolveStyle()` in the
            // resolver for the full precedence chain.
            style: 'bordered',
            controlSize: 'regular',
            borderShape: 'roundedRectangle',
            role: 'default',
            imagePlacement: 'leading',
            align: 'center',
            width: 'auto',
            focusRing: { default: 'never', web: 'auto' },
            pressAnimation: true,
            // Same `FeedbackHaptics` types as tabs (`Select` / `Medium` / …).
            // `haptics={false}` on a button opts out.
            haptics: 'Medium',
            // How `glass` / `glassProminent` render on web:
            //   'liquid'    — WebGL2 refracting liquid glass (`bilalgursen/liquid-glass`
            //                 `GlassLayer`): optical refraction, specular rims, spring
            //                 hover/press swell and gel pull, with CSS fallback when
            //                 WebGL2 is unavailable.
            //   'standard'  — flat CSS surface: theme fill + `shadow-btn-glass*` tokens.
            //   'realistic' — legacy CSS layered glass (`.neo-glass*` in `global.css`).
            // Web only: Expo UI draws native SwiftUI Liquid Glass on iOS 26+.
            // Per button: `<NeoButton glassEffect="standard" />`.
            glassEffect: { default: 'standard', web: 'liquid' },
            // Behavioral flags. The resolver gates event handlers on these so
            // web-only hover code does not run on native, etc.
            behaviors: {
                hover:          { default: false, mouse: true },
                focusRing:      { default: false, web: true },
                pressAnimation: { default: true },
                longPress:      { default: true },
            },
        },

        // Scale: mini 28 / small 36 / regular 44 / large 52 / xlarge 64 (same heights as legacy xs/sm/base/lg/xl).
        // hitSlop is derived: max(0, ceil((44 − height) / 2)) → mini 8, small 4, regular+ 0 (resolver `hitSlopForHeight`).
        // Add an explicit `hitSlop` only to deviate; the resolver warns in dev if height + 2·hitSlop < 44.
        // The compact scale changes the footprint, keeping each tier's type, icon and shape.
        // The field heights in the web and native accessibility scopes use these same values.
        compactHeights: { mini: 24, small: 32, regular: 36, large: 44, xlarge: 52 },
        compactLineHeight: { regular: 'leading-6', large: 'leading-6', xlarge: 'leading-7' },
        controlSizes: {
            mini:    { height: 28, paddingX: 10,  font: 'text-xs ', icon: 16, labelGap: 4, contentInsets: { mediaLeading: { left: 2 } } },
            small:   { height: 36, paddingX: 12, font: 'text-sm ', icon: 20, labelGap: 6, contentInsets: { mediaLeading: { left: 4 } } },
            regular: {
                default: { height: 44, paddingX: 16, font: 'text-base leading-11', icon: 24, labelGap: 8, contentInsets: { mediaLeading: { left: 4 } } },
               // web:     { height: 44, paddingX: 12 },
               // mouse:   { height: 44, paddingX: 12, font: 'text-sm', icon: 20, hitSlop: 0, labelGap: 8, contentInsets: { mediaLeading: { left: 4 } } },
            },
            large:  { height: 52, paddingX: 24, font: 'text-base leading-13', icon: 24, labelGap: 10, contentInsets: { mediaLeading: { left: 6 } } },
            xlarge:  { height: 64, paddingX: 32, font: 'text-lg leading-16', icon: 28, labelGap: 12, contentInsets: { mediaLeading: { left: 8 } } },
        },

        // borderShape → rounding strategy. roundedRectangle scales with
        // controlSize; the others are fixed.
        //
        // `iconOnlyPadded` keeps the normal horizontal padding on an icon-only
        // button instead of collapsing it to `px-0`. Without it a capsule
        // icon-only button is indistinguishable from `circle`: `px-0` plus a
        // min-width equal to the height lands exactly on a square, which
        // `rounded-full` then renders as a circle. With it, the pill keeps the
        // proportions of a labelled button — the iOS Messages send-button look.
        // `circle` deliberately omits the flag: it must stay a true circle.
        borderShapes: {
            capsule:   { rounded: 'rounded-full', iconOnlyPadded: true },
            rectangle: { rounded: 'rounded-none' },
            // 6 / 10 / 12 / 12 / 16px (small is `rounded-control-sm`, theme.css); inputs match (12 at regular and large), cards and blocks
            // are 16. Native iOS and Android buttons read this too.
            roundedRectangle: {
                rounded: {
                    default: 'rounded-xl',
                    mini:    'rounded-md',
                    small:   'rounded-control-sm',
                    regular: 'rounded-xl',
                    large:   'rounded-xl',
                    xlarge:  'rounded-2xl',
                },
            },
            circle:    { rounded: 'rounded-full', aspectSquare: true },
        },

        // Button group (`NeoButtonGroup`, `ButtonsGroupMenu`). The group takes
        // the same `style` as a button and paints that style's resting surface
        // once: a fill, or a shadow ring for outline and glass, never a border,
        // so the group is exactly as tall as its buttons. Each button inside is
        // a segment: no surface of its own, only the state washes below, square
        // inner corners and the group's outer corners (same radius: there is
        // no padding between them). No `overflow-hidden`: it would clip the
        // segments' focus rings.
        group: {
            // When neither the group nor a parent `NeoButtonStyleProvider` sets one.
            defaultStyle: 'bordered',
            // Short centred divider between segments, by controlSize (static literals).
            separatorHeight: { mini: 'h-3', small: 'h-4', regular: 'h-5', large: 'h-6', xlarge: 'h-7' },
            styles: {
                plain: {
                    container: '',
                    separator: 'bg-foreground/10',
                    segment: { default: '', disabled: 'opacity-50' },
                },
                bordered: {
                    container: 'bg-button',
                    separator: 'bg-foreground/10',
                    segment: {
                        default: '',
                        hovered: 'bg-button-hover',
                        focused: 'bg-button-hover',
                        pressed: 'bg-button-hover',
                        active: 'bg-button-hover',
                        pressedToggle: 'bg-accent-200/60 dark:bg-accent-900/60',
                        voted: 'bg-accent/60',
                        disabled: 'opacity-50',
                    },
                },
                outline: {
                    container: 'shadow-btn-ring dark:shadow-btn-ring-deep',
                    separator: 'bg-foreground/10',
                    segment: {
                        default: '',
                        hovered: 'bg-muted/50',
                        focused: 'bg-muted/50',
                        pressed: 'bg-muted',
                        active: 'bg-muted/50',
                        pressedToggle: 'bg-accent',
                        voted: 'bg-accent/60',
                        disabled: 'opacity-50',
                    },
                },
                borderless: {
                    container: '',
                    separator: 'bg-foreground/10',
                    segment: {
                        default: '',
                        hovered: 'bg-button',
                        focused: 'bg-button',
                        pressed: 'bg-button-hover',
                        active: 'bg-muted/50',
                        pressedToggle: 'bg-button-hover',
                        voted: 'bg-accent/60',
                        disabled: 'opacity-50',
                    },
                },
                // Prominent fills (primary, or a role / `tint` colour): states
                // darken the fill, so they work on any tint.
                borderedProminent: {
                    container: 'bg-primary',
                    separator: 'bg-primary-foreground/30',
                    segment: {
                        default: '',
                        hovered: 'bg-black/10',
                        focused: 'bg-black/10',
                        pressed: 'bg-black/15',
                        active: 'bg-black/10',
                        pressedToggle: 'bg-black/20',
                        voted: 'bg-black/15',
                        disabled: 'opacity-50',
                    },
                },
                // iOS 26 draws real liquid glass behind the segments instead
                // (`liquidContainer` replaces `container` there).
                glass: {
                    container: 'web:glass-backdrop web:dark:glass-backdrop-dark bg-popover/80 web:bg-white/30 web:dark:bg-white/15 shadow-btn-glass dark:shadow-btn-glass-deep',
                    liquidContainer: '',
                    separator: 'bg-foreground/10',
                    segment: {
                        default: '',
                        hovered: 'bg-foreground/5',
                        focused: 'bg-foreground/5',
                        pressed: 'bg-foreground/10',
                        active: 'bg-foreground/5',
                        pressedToggle: { default: 'bg-accent', web: 'glass-tint dark:glass-tint-dark' },
                        voted: 'bg-accent/60',
                        disabled: 'opacity-50',
                    },
                },
                glassProminent: {
                    container: {
                        default: 'bg-primary shadow-btn-glass-prominent dark:shadow-btn-glass-prominent-deep',
                        web: 'glass-prominent shadow-glass-prominent dark:shadow-glass-prominent-deep',
                    },
                    separator: 'bg-primary-foreground/30',
                    segment: {
                        default: '',
                        hovered: 'bg-black/10',
                        focused: 'bg-black/10',
                        pressed: 'bg-black/15',
                        active: 'bg-black/10',
                        pressedToggle: 'bg-black/20',
                        voted: 'bg-black/15',
                        disabled: 'opacity-50',
                    },
                },
            },
        },

        // SwiftUI roles. `defaultStyle` is used when no `style` prop is
        // passed and no parent provider sets one (e.g. `role="confirm"` →
        // borderedProminent). `defaultImage` is used when no `image` is
        // passed (e.g. role="close" → 'X').
        roles: {
            default:     {},
            cancel:      { textClass: 'text-secondary-foreground' },
            close:       {
                textClass: 'text-secondary-foreground',
                defaultImage: 'X',
                // Bordered Close (modal headers) as the site's: a light fill that darkens on hover and press, quickly.
                container: {
                    bordered: {
                        base: 'web:duration-100',
                        default: 'bg-bubble',
                        hovered: 'bg-button-hover',
                        focused: 'bg-button-hover',
                        pressed: 'bg-foreground/15',
                        active: 'bg-foreground/15',
                    },
                },
            },
            confirm:     { defaultStyle: 'borderedProminent' },
            destructive: {
                tint: 'rgb(var(--destructive))',
                // Prominent fill as a class: native can't read `var()` in an inline colour.
                fillClass: 'bg-destructive',
                // Prominent styles paint the tint as the fill, so their label stays on the foreground.
                textClass: { default: 'text-destructive', borderedProminent: 'text-destructive-foreground', glassProminent: 'text-destructive-foreground' },
            },
        },

        // Per-style visual recipes. Same slot/state shape as before
        // (container/text + base/default/hovered/focused/pressed/active/
        // pressedToggle/disabled), now scoped under `styles[name]`.
        styles: {
            // SwiftUI .plain — label only; no fill, hover wash, or press tint.
            plain: {
                container: {
                    default: '',
                    hovered: '',
                    focused: '',
                    pressed: '',
                    active: '',
                    pressedToggle: '',
                    disabled: 'opacity-50',
                },
                text: {
                    base: 'font-medium',
                    default: 'text-card-foreground',
                    hovered: 'text-card-foreground',
                    focused: 'text-card-foreground',
                    pressed: 'text-card-foreground',
                    active: 'text-card-foreground',
                    pressedToggle: 'text-card-foreground',
                    disabled: 'text-muted-foreground',
                },
            },

            // SwiftUI .bordered — neutral fill, no shadow.
            // Definition is just the background colour — keeps the surface
            // perfectly flat (the inset/border-via-shadow stack is reserved
            // for the glass family).
            bordered: {
                container: {
                    base: '  ',
                    default: 'bg-button ',
                    hovered: 'bg-button-hover ',
                    focused: 'bg-button-hover ',
                    pressed: 'bg-button-hover ',
                    active: 'bg-button-hover ',
                    // Selected must differ from hover; matches the native expo_ui bordered toggle. A step stronger than --accent and
                    // translucent (accent-200 / 900 at 60%), as UNA's open and current buttons; menu rows keep --accent.
                    pressedToggle: 'bg-accent-200/60 dark:bg-accent-900/60',
                    // A cast like or reaction (selectedState="voted").
                    voted: 'bg-accent/60',
                    disabled: 'bg-button/50 ',
                },
                text: {
                    base: 'font-medium',
                    default: 'text-button-foreground',
                    // The label and icon darken on hover (lighten in dark), as UNA's buttons do.
                    hovered: 'text-button-foreground-hover',
                    focused: 'text-button-foreground-hover',
                    pressed: 'text-button-foreground-hover',
                    active: 'text-button-foreground-hover',
                    pressedToggle: 'text-accent-foreground',
                    voted: 'text-accent-foreground',
                    disabled: 'text-muted-foreground',
                },
            },

            // SwiftUI .borderedProminent — primary action, flat fill.
            // No shadow — the only signal is the primary background colour:
            // a step darker on hover, another on press, as UNA's primary button.
            borderedProminent: {
                container: {
                    default: 'bg-primary',
                    hovered: 'bg-primary-hover',
                    focused: 'bg-primary',
                    pressed: 'bg-primary-pressed',
                    active: 'bg-primary-hover',
                    pressedToggle: 'bg-primary-hover',
                    disabled: 'bg-primary opacity-50',
                },
                text: {
                    base: 'font-medium',
                    default: 'text-primary-foreground',
                    hovered: 'text-primary-foreground',
                    focused: 'text-primary-foreground',
                    pressed: 'text-primary-foreground',
                    active: 'text-primary-foreground',
                    pressedToggle: 'text-primary-foreground',
                    disabled: 'text-primary-foreground',
                },
            },

            // SwiftUI .borderless — text-like with hover wash on web.
            borderless: {
                container: {
                    default: '',
                    hovered: 'bg-button',
                    focused: 'bg-button',
                    pressed: 'bg-button-hover',
                    active: 'bg-muted/50 ',
                    pressedToggle: 'bg-accent-200/60 dark:bg-accent-900/60',
                    // A cast like or reaction (selectedState="voted" in objects/likes, reactions).
                    voted: 'bg-accent/60',
                    disabled: 'opacity-50',
                },
                text: {
                    base: 'font-medium',
                    default: 'text-card-foreground',
                    hovered: 'text-foreground',
                    focused: 'text-foreground',
                    pressed: 'text-accent-foreground',
                    active: 'text-foreground',
                    pressedToggle: 'text-accent-foreground',
                    voted: 'text-accent-foreground',
                    disabled: 'text-secondary-foreground',
                },
            },

            // No SwiftUI equivalent: no fill, a 1px ring drawn with a shadow
            // (it adds no size, unlike a border). Hover / press wash like borderless.
            outline: {
                container: {
                    base: 'shadow-btn-ring dark:shadow-btn-ring-deep',
                    default: '',
                    hovered: 'bg-muted/50',
                    focused: 'bg-muted/50',
                    pressed: 'bg-muted',
                    active: 'bg-muted/50',
                    pressedToggle: 'bg-accent',
                    voted: 'bg-accent/60',
                    disabled: 'opacity-50',
                },
                text: {
                    base: 'font-medium',
                    default: 'text-card-foreground',
                    hovered: 'text-foreground',
                    focused: 'text-foreground',
                    pressed: 'text-foreground',
                    active: 'text-foreground',
                    pressedToggle: 'text-accent-foreground',
                    voted: 'text-accent-foreground',
                    disabled: 'text-muted-foreground',
                },
            },

            // SwiftUI has no link style; we provide one that matches a web
            // text link (no fill, hover-underline on web).
            link: {
                container: { default: '', 
                            hovered: 'bg-button',
                            focused: 'bg-button',
                            pressed: 'bg-button-hover',
                            active: 'bg-muted/50',
                            pressedToggle: 'bg-button-hover',
                            disabled: 'opacity-50' },
                text: {
                    base: 'font-medium text-accent-foreground',
                    default: ' ',
                    hovered: ' ',
                    focused: ' ',
                    pressed: '',
                    active: '',
                    pressedToggle: 'underline',
                    disabled: 'opacity-50',
                },
            },

            // A quiet text link (the footer): no fill in any state, secondary text that turns
            // foreground on hover, focus and press. JS only (JS_ONLY_STYLES in the resolver), so
            // the text classes a caller adds (`text-sm`) apply on iOS and Android too.
            text: {
                container: {
                    default: '',
                    hovered: '',
                    focused: '',
                    pressed: '',
                    active: '',
                    pressedToggle: 'bg-accent-200/60 dark:bg-accent-900/60',
                    disabled: 'opacity-50',
                },
                text: {
                    base: 'font-normal web:transition-colors',
                    default: 'text-secondary-foreground',
                    hovered: 'text-foreground',
                    focused: 'text-foreground',
                    pressed: 'text-foreground',
                    active: 'text-foreground',
                    pressedToggle: 'text-accent-foreground',
                    disabled: 'text-muted-foreground',
                },
            },

            // SwiftUI .glass (iOS 26+). Web fallback uses backdrop-blur.
            // shadow-btn-glass draws the iOS glass edge: a hairline ring, darker
            // at the sides, with bright crescents along the top and bottom rims.
            // Web fills are translucent white, as on iOS, so the blurred backdrop
            // shows through; a press brightens the fill and keeps the edge.
            // `glass-backdrop` (global.css) keeps labels readable over photos.
            glass: {
                container: {
                    base: 'web:glass-backdrop web:dark:glass-backdrop-dark shadow-btn-glass dark:shadow-btn-glass-deep',
                    default: 'bg-popover/80 web:bg-white/30 web:dark:bg-white/15',
                    hovered: 'bg-muted/50 web:bg-white/40 web:dark:bg-white/19',
                    focused: 'bg-popover/80 web:bg-white/30 web:dark:bg-white/15',
                    pressed: 'bg-muted web:bg-white/55 web:dark:bg-white/23',
                    active: 'bg-muted/50 web:bg-white/40 web:dark:bg-white/19',
                    // Selected: tinted glass on web (accent fill over the blur, the glass edge in the tint;
                    // `glass-tint` in global.css). The native JS fallback keeps the flat accent.
                    pressedToggle: {
                        default: 'bg-accent shadow-btn-glass-pressed dark:shadow-btn-glass-pressed-deep',
                        web: 'glass-tint dark:glass-tint-dark shadow-btn-glass-tinted dark:shadow-btn-glass-tinted-deep',
                    },
                    disabled: 'bg-muted/50',
                },
                text: {
                    base: 'font-medium',
                    // Native glass draws its label black / white: the foreground, not card text.
                    default: 'text-foreground',
                    hovered: 'text-foreground',
                    focused: 'text-foreground',
                    pressed: 'text-foreground',
                    active: 'text-foreground',
                    pressedToggle: 'text-accent-foreground',
                    disabled: 'text-muted-foreground',
                },
                // `defaults.glassEffect: 'realistic'` — the CSS layers own
                // shadow, blur and highlights, so only a thin fill is left here.
                // Dark needs more fill: popover is close to the page there.
                realistic: {
                    container: {
                        base: '',
                        default: 'bg-popover/20 dark:bg-popover/50',
                        hovered: 'bg-popover/30 dark:bg-popover/60',
                        focused: 'bg-popover/20 dark:bg-popover/50',
                        pressed: 'bg-popover/40 dark:bg-popover/70',
                        active: 'bg-popover/30 dark:bg-popover/60',
                        pressedToggle: 'bg-accent/70',
                        disabled: 'bg-muted/30',
                    },
                },
            },

            // SwiftUI .glassProminent — primary action colour with glass lift.
            // Web draws the iOS button: the primary fill at 90% over a blurred
            // backdrop, a rim of lighter tint along the top and bottom, a
            // hairline of darker tint (`glass-prominent`, `shadow-glass-prominent`
            // in global.css; the colours follow the fill, so also a `tint`).
            // A press deepens the fill and the edge follows it. The native JS
            // fallback keeps the flat fill and the `shadow-btn-glass-prominent` tokens.
            glassProminent: {
                container: {
                    base: {
                        default: 'shadow-btn-glass-prominent dark:shadow-btn-glass-prominent-deep',
                        web: 'shadow-glass-prominent dark:shadow-glass-prominent-deep',
                    },
                    default: { default: 'bg-primary', web: 'glass-prominent' },
                    hovered: { default: 'bg-primary-hover', web: 'glass-prominent-hover' },
                    focused: { default: 'bg-primary-hover', web: 'glass-prominent-hover' },
                    pressed: {
                        default: 'bg-primary-hover shadow-btn-glass-prominent-pressed dark:shadow-btn-glass-prominent-pressed-deep',
                        web: 'glass-prominent-hover',
                    },
                    active: { default: 'bg-primary-hover', web: 'glass-prominent-hover' },
                    pressedToggle: {
                        default: 'bg-primary-hover shadow-btn-glass-prominent-pressed dark:shadow-btn-glass-prominent-pressed-deep',
                        web: 'glass-prominent-hover',
                    },
                    disabled: { default: 'bg-primary opacity-50', web: 'glass-prominent opacity-50' },
                },
                text: {
                    base: 'font-medium',
                    default: 'text-primary-foreground',
                    hovered: 'text-primary-foreground',
                    focused: 'text-primary-foreground',
                    pressed: 'text-primary-foreground',
                    active: 'text-primary-foreground',
                    pressedToggle: 'text-primary-foreground',
                    disabled: 'text-primary-foreground',
                },
                // Opaque: any see-through lets the page wash the tint out.
                realistic: {
                    container: {
                        base: '',
                        default: 'bg-primary',
                        hovered: 'bg-primary-hover',
                        focused: 'bg-primary',
                        pressed: 'bg-primary-hover',
                        active: 'bg-primary-hover',
                        pressedToggle: 'bg-primary-hover',
                        disabled: 'bg-primary opacity-50',
                    },
                },
            },

        },

        // Per-style transitions. Each style picks one of:
        //   { type: 'scale',   from, to, spring }   — CSS transform on web, MotionView on native
        //   { type: 'shadow' }                      — no wrapper; press class swap only
        //   { type: 'opacity', duration }           — CSS opacity on web, MotionView on native
        //   false / null                            — no transition at all
        // `default` is the fallback for any style that does not declare its own.
        transitions: {
            default: {
                press: {
                    type: 'scale',
                    from: 1,
                    to: { default: 1.1, mouse: 0.98, touch: 1.1 },
                    spring: { damping: 24, stiffness: 360 },
                },
                hover: { type: 'opacity', duration: 120 },
                appear: null,
            },
            glass:          { press: { type: 'scale', from: 1, to: { default: 1.1, mouse: 0.98, touch: 1.1 }, spring: { damping: 24, stiffness: 360 } }, hover: { type: 'opacity', duration: 200 } },
            glassProminent: { press: { type: 'scale', from: 1, to: { default: 1.1, mouse: 0.98, touch: 1.1 }, spring: { damping: 24, stiffness: 360 } }, hover: { type: 'opacity', duration: 200 } },
            plain:          { press: false,                                                            hover: false },
            link:           { press: false, hover: { type: 'opacity', duration: 120 } },
            text:           { press: false,                                                            hover: false },
            borderless:     { press: { type: 'scale', from: 1, to: 0.98, spring: { damping: 28, stiffness: 380 } }, hover: { type: 'opacity', duration: 120 } },
        },

        // Highlight overlay used for press feedback inside the container.
        // Matches the pre-rebuild MotionView highlight behaviour.
        motion: {
            highlightBackgroundlight: 'rgba(255,255,255,0.5)',
            highlightBackgrounddark:  'rgba(0,0,0,0.5)',
        },
    },
}