
export const settingsInputs = {
    dropdown: {
        // A floating surface: the popover edge and drop (the same as UNA's popups) with 20px corners (`rounded-popover`).
        cnt: ' rounded-popover overflow-hidden bg-popover shadow-popover dark:shadow-popover-deep z-50  ',
        // 8px around the rows, whose 12px corners (rounded-xl) sit concentric in the shell's 20px ones. It pads the
        // scrolling content, not the shell, so rows scroll to the popup's edge (fading there, `.neo-scroll-fade`) and
        // focus rings have room inside the scroller instead of being cut off at the padding.
        inset: ' p-2 ',
    },
    checkbox_set: {
        // Same fill, outline and radius as an input; rows inside are inset 4px with rounded-lg corners.
        container: 'rounded-xl shadow-input-outline dark:shadow-input-outline-deep bg-card p-1',
    },
    
    doublerange: {
        // A readout under the track, not input boxes: the values change only by dragging.
        container: 'w-full items-center justify-between px-2',
        value_container: 'items-baseline gap-1.5',
        text_value: 'text-sm font-medium tabular-nums text-card-foreground',
        text_info: 'text-sm text-muted-foreground',
        track_height: 4,
        thumb_size: 16,
        // Colours of the track outside the range, the range and the thumbs, as colour classes
        // (resolved per theme). `outbound_color` / `inbound_color` / `thumb_tint_color`
        // ({ light, dark }) still override them.
        track_class: 'bg-border',
        range_class: 'bg-primary',
        thumb_class: 'bg-primary',
    },
    inputs: {
        // Default radius lives in `size.*`. `full` forces a pill; `default` is for
        // shells/wrappers that need radius without size padding (matches regular).
        rounded:{
            default: 'rounded-xl',
            full: 'rounded-full',
        },
        // Size that inputs, selects and switch rows use when a field doesn't pass one.
        default_size: 'large',
        // Shared control heights + default radius — text inputs, selects, matching surfaces.
        // Padding is 1px under the 12/16px text inset (and 6/8px top) because the 1px border of `base`
        // makes it up: text starts where the wells' content and the adaptive label do.
        size:{
            small: 'px-2.75 py-1.25 leading-4 min-h-9 rounded-control-sm',
            regular: 'px-2.75 py-1.75 leading-5 min-h-11 rounded-xl',
            // 52px, the height of a large NeoButton.
            large: 'px-3.75 py-1.75 leading-6 min-h-13 rounded-xl',
        },
        // Height-only tokens for chip wells / wrappers that bring their own padding.
        surface_size:{
            small: 'min-h-9',
            regular: 'min-h-11',
            large: 'min-h-13',
        },
        // Position of the 20px icons inside inputs (start/end decorators, the select chevron):
        // as far from the side as from the top and bottom.
        decorator_inset:{
            small: { start: 'left-2', end: 'right-2' },
            regular: { start: 'left-3', end: 'right-3' },
            large: { start: 'left-4', end: 'right-4' },
        },
        // Inset and gap of a chip well (labels, selector, visibility, members) per input size.
        // Its chips are small (36px) buttons, inset evenly on every side: 4px fills a regular
        // 44px well, 8px a large 52px one.
        well:{
            small: 'p-1 gap-1',
            regular: 'p-1 gap-1',
            large: 'p-2 gap-1.5',
        },
        // The field's edge is a 1px ring drawn inside it with a box-shadow, never a border: iOS draws borders
        // around continuous (smooth) corners with plain arcs, so a bordered field lost its smooth corners. The
        // ring is in `ring`, picked by the field's state (Input in design/controls/inputs.tsx and .web.tsx), so
        // the text never moves. On web a 1px transparent border stays for forced colours (Windows High
        // Contrast), which drops box-shadows; native has none, so a field there is 1px roomier inside. Its fill
        // stops inside that border (bg-clip-padding), so a focused field shows the surface behind it as a 1px
        // gap between its edge and the halo, as UNA's site fields do, and no lighter band in dark mode.
        // The halo is an outline (below): a box-shadow is painted under a transparent border and filled the gap.
        // It replaces the global 2px `:focus-visible` outline, so its classes are important (that rule is not in a
        // layer); in forced colours the outline stays, in the system colour.
        base:
        'text-card-foreground placeholder:text-muted-foreground bg-card web:border web:border-transparent web:bg-clip-padding text-base placeholder-muted-foreground web:transition-[box-shadow] web:duration-150 web:file:text-foreground web:selection:bg-primary selection:text-primary-foreground web:overflow-hidden',
        // The ring per state. `rest` is `shadow-input-outline`: control-border at 20% (faint), and with more contrast
        // at 80% in light and in full in dark, the least that keeps 3:1 (WCAG 1.4.11) on the field (theme.css).
        // Focus on web (`:focus-within`, so a wrapper drawn with `base` takes it too): an accent ring (`ring`, so Designer's accent applies) over it and a soft 3px `ring`/25 halo
        // outside, an outline 1px away, which takes no room. Native has no focus selector: `Input` uses `focused` while the field
        // has focus (no halo; the ring alone, as iOS and Android fields do). `invalid` (`aria-invalid`) is the
        // destructive colour, with its halo on web. A read only / disabled field (`locked`) has no ring at rest; a read only one can still be focused (to select and copy), so on web it shows the focus ring and halo then, as UNA's fields do and as UI SDK's read only input.
        ring: {
            rest: 'shadow-input-outline dark:shadow-input-outline-deep web:focus-within:inset-ring-1 web:focus-within:inset-ring-ring web:focus-within:outline-3! web:focus-within:outline-solid! web:focus-within:outline-offset-0! web:focus-within:outline-ring/25!',
            focused: 'shadow-input-focus dark:shadow-input-focus-deep',
            invalid: 'shadow-input-invalid web:focus-within:outline-3! web:focus-within:outline-solid! web:focus-within:outline-offset-0! web:focus-within:outline-destructive/25!',
        },
        // A box that holds bare inputs (the date picker's time box): the same ring, and the same focus
        // ring and halo while any input inside has focus.
        surface: 'bg-card web:border web:border-transparent web:bg-clip-padding shadow-input-outline dark:shadow-input-outline-deep web:transition-[box-shadow] web:duration-150 web:focus-within:inset-ring-1 web:focus-within:inset-ring-ring web:focus-within:outline-3! web:focus-within:outline-solid! web:focus-within:outline-offset-0! web:focus-within:outline-ring/25!',
        // A read only / disabled input: no focus, and it shows it, with no ring (`ring` isn't added).
        locked: 'bg-muted text-muted-foreground web:cursor-not-allowed web:focus-visible:inset-ring-1 web:focus-visible:inset-ring-ring web:focus-visible:outline-3! web:focus-visible:outline-solid! web:focus-visible:outline-offset-0! web:focus-visible:outline-ring/25!',
        // Height/padding come from `size` (same as Input) so select stays in sync.
        select: ' web:appearance-none pr-9.75 bg-card web:border web:border-transparent web:bg-clip-padding shadow-input-outline dark:shadow-input-outline-deep web:transition-[box-shadow] web:duration-150 web:focus:inset-ring-1 web:focus:inset-ring-ring web:focus:outline-3! web:focus:outline-solid! web:focus:outline-offset-0! web:focus:outline-ring/25! flex-auto text-base leading-6 overflow-hidden placeholder:text-muted-foreground text-card-foreground ',

        // Adaptive / floating eyebrow labels (`forms.adaptive_labels`)
        // Chip owns height; web `[&_label]` kills the inherited line-height strut
        // on FieldCaption's <label class="block"> so the span can flex-center.
        // Do not put h-* on the text — web Text is a <span>, height is ignored.
        adaptive_label:
            'ml-3 self-start web:[&_label]:flex web:[&_label]:items-center web:[&_label]:leading-none',
        adaptive_label_floated:
            'bg-accent px-1.5 h-5 rounded-md justify-center web:[&_label]:h-full',
        adaptive_label_text_resting: 'text-base leading-none text-muted-foreground',
        adaptive_label_text_floated: 'text-xs leading-none text-accent-foreground',
        adaptive_label_resting_offset: 0,
        adaptive_label_floated_offset: -1.5,
        adaptive_label_duration: 100,
        // Input sizes whose floated label stays inside the box, near the top edge
        // (others float it onto the top border). The input then sets its text
        // below the label, and the resting label lines up with the text.
        adaptive_label_inside_sizes: ['large'],
        adaptive_label_inside: 'ml-4',
        // Used instead of `adaptive_label_floated`: no chip, the label just
        // shrinks and keeps its resting colour, lined up with the value.
        adaptive_label_floated_inside: 'h-4 justify-center web:[&_label]:h-full',
        adaptive_label_text_floated_inside: 'text-xs leading-none text-muted-foreground',
        adaptive_label_floated_inside_offset: 6,
        // iOS draws the label text 1.5pt higher in its box than the web does (Inter, leading-none);
        // this moves it down in both states, so the resting label is centred as on web.
        adaptive_label_ios_text_offset: 1.5,
        // 1px border + pt-5.25 + leading-6 + pb-0.75 + 1px border = 50px, inside min-h-13 (52px): the text
        // sits 23px down, under the floated label.
        adaptive_input_inside: 'pt-5.25 pb-0.75',
    },
    switcher: {
        // Container (height/padding via size.*)
        'u-controls-switcher-container':
            'items-center flex-row-reverse justify-between gap-x-2 min-w-12  flex-auto  shadow-input-outline dark:shadow-input-outline-deep bg-card ',
        // The caption keeps the input's text inset; the toggle sits as far from the right edge
        // as from the top and bottom (28px toggle: 8px in a regular 44px row, 12px in a large 52px one).
        size: {
            small: 'min-h-10 px-2 rounded-lg',
            regular: 'min-h-11 ps-3 pe-2 rounded-xl',
            large: 'min-h-13 ps-4 pe-3 rounded-xl',
        },
        // Toggle size per row size: a large row keeps the regular 28px toggle (a 32px one reads oversized).
        toggle_size: {
            small: 'small',
            regular: 'regular',
            large: 'regular',
        },

        // Text
        'u-controls-switcher-text': 'text-card-foreground text-base flex-1 ',

        // Track
        'u-controls-switcher-track':
            'flex-row items-center rounded-full shrink-0 web:transition-colors web:duration-200',
        'u-controls-switcher-track-regular': 'h-7 w-14 px-1 ',
        'u-controls-switcher-track-small': 'h-4 w-8 px-0.5 ',
        'u-controls-switcher-track-large': 'h-8 w-16 px-1',
        'u-controls-switcher-track-disabled': 'opacity-50',

        // Thumb (position/scale animated in `ui/atoms/switcher.tsx` — no CSS transform transition)
        'u-controls-switcher-thumb':
            'rounded-full bg-white/90 shadow-sm',
        'u-controls-switcher-thumb-regular': 'h-5 w-7 ',
        'u-controls-switcher-thumb-small': 'h-3 w-4  ',
        'u-controls-switcher-thumb-large': 'h-6 w-8 ',

        // Thumb travel distance in px (rem=16). Used by Animated spring in switcher atom.
        thumb_travel: {
            small: 12,
            regular: 20,
            large: 24,
        },

        // Legacy active translate classes (unused by animated switcher; kept for forks)
        'u-controls-switcher-thumb-active-regular': 'translate-x-5',
        'u-controls-switcher-thumb-active-small': 'translate-x-3',
        'u-controls-switcher-thumb-active-large': 'translate-x-6',

        // Track Colors
        'u-controls-switcher-track-col':
            ' bg-border  ',
        'u-controls-switcher-track-active-col': 'bg-primary ',
    },
    checkbox: {
        // Container
        'u-controls-checkbox-container':
            'items-center px-3 py-2 rounded-lg w-full gap-2 min-h-11',

        // Hover & Active backgrounds (optional — Web-only): the fills of a chip
        // (bordered small NeoButton) at rest and hovered.
        'u-controls-checkbox-container-bg':
            'web:hover:bg-button web:active:bg-button-hover',

        // Text labels
        'u-controls-checkbox-text':
            'text-secondary-foreground text-sm leading-5 font-medium text-wrap',
        'u-controls-checkbox-text2':
            'text-muted-foreground text-sm leading-5',

        // Icon (e.g. if checkbox is custom-rendered)
        'u-controls-checkbox-icon':
            'text-foreground my-auto h-6 w-6',

        // variant="menu": rows sized like dropdown menu items (theme.menu item_ver / item_icon):
        // a 36px icon or avatar, the same corners and a 44px row.
        'u-controls-checkbox-container-menu':
            'items-center px-2 py-1 rounded-xl w-full gap-2 min-h-11',
        'u-controls-checkbox-icon-menu':
            'text-foreground my-auto h-9 w-9',

        // Checkbox square indicator
        'u-controls-checkbox-indicator':
            'shrink-0 h-5 w-5 rounded-md shadow-btn-outline dark:shadow-btn-outline-deep  bg-card justify-center items-center',
        // The box's outline: control-edge keeps 3:1 against the input fill, cards, the page and muted fills
        // in both schemes (WCAG 1.4.11), so an unchecked box is still visible.
        'u-controls-checkbox-indicator-border':
            'border border-control-edge',

        // Radiobutton circular indicator
        'u-controls-radiobutton-indicator':
            'h-5 w-5 m-1 rounded-full border-2 border-control-edge bg-transparent justify-center items-center ',

        // Active mark inside checkbox (filled square) — no margin; parent centers it
        'u-controls-checkbox-indicator-active':
            'h-3 w-3 bg-primary rounded',

        // Active mark inside radiobutton (filled circle)
        'u-controls-radiobutton-indicator-active':
            'h-2.5 w-2.5 rounded-full bg-primary m-1 items-center justify-center',
    },

}
