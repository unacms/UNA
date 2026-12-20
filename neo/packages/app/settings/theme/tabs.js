

export const settingsTabs = {
    // Same scale as UNA's block switches and section links. Only the plate shrinks in compact mode.
    selection: {
        size: 'small',
        inset: 4,
        gap: 2,
        icon: 16,
        regular: { padding: 12, track: 'rounded-control-sm', plate: 'rounded-md', type: 'text-sm leading-5' },
        compact: { padding: 10, track: 'rounded-[9px]', plate: 'rounded-[5px]', type: 'text-[13px] leading-[18px]' },
        track: 'bg-neutral-950/5 dark:bg-neutral-50/5',
        target: 'group/choice web:z-auto shrink-0 items-center justify-center web:cursor-pointer web:focus-visible:outline-2 web:focus-visible:outline-ring web:focus-visible:-outline-offset-2!',
        disabled: 'opacity-50 web:cursor-default',
        content: 'relative items-center justify-center web:z-auto',
        foreground: 'gap-1 items-center justify-center web:z-[2]',
        label: 'font-medium whitespace-nowrap web:transition-colors',
        dropdownLabel: 'max-w-40',
        nestedRow: 'items-center gap-[6px] shrink-0',
        pill: 'rounded-full border',
        section: {
            selected: 'bg-accent-100 dark:bg-accent-900/60 border-accent-500/20',
            selectedInk: 'text-accent-700 dark:text-accent-300',
            rest: 'bg-white dark:bg-neutral-900 border-foreground/10 web:group-hover/choice:bg-neutral-100 web:dark:group-hover/choice:bg-neutral-800',
            ink: 'text-secondary-foreground web:group-hover/choice:text-foreground',
        },
        segment: {
            selected: 'bg-white dark:bg-neutral-700 shadow-sm',
            selectedInk: 'text-foreground',
            rest: 'web:group-hover/choice:bg-bubble',
            ink: 'text-secondary-foreground web:group-hover/choice:text-foreground',
        },
        count: 'rounded-full px-1.5 text-xs leading-4 font-semibold tabular-nums',
        normalCount: 'bg-accent text-accent-foreground',
        primaryCount: 'bg-destructive text-destructive-foreground',
    },

    tabs: {
        // Container
        'u-controls-tabs-container': 'w-full flex-col ',

        // Atoms: scrollable tab list (single header row)
        'u-controls-tabs-header':
            'relative flex flex-1 flex-row flex-nowrap overflow-x-auto bg-background overflow-y-hidden web:scrollbar-none ',

        // Shared structural class for scrollbar hiding (molecules variant rows include this)
        'u-controls-tabs-header-row':
            'relative flex flex-1 flex-row flex-nowrap overflow-x-auto bg-transparent overflow-y-hidden web:scrollbar-none',

        // Header item base (shared)
        'u-controls-tabs-header-item':
            'inline-flex flex-auto justify-center items-center whitespace-nowrap font-medium truncate web:cursor-pointer web:disabled:pointer-events-none web:disabled:opacity-50 ',

        // Atoms TabsTrigger: static active surface (no animated pill)
        'u-controls-tabs-header-item-active':
            ' bg-popover web:shadow-sm web:duration-300 ',

        'u-controls-tabs-header-item-inactive':
            ' group web:hover:bg-muted web:duration-500',

        // Header item text
        'u-controls-tabs-header-item-text':
            'native:text-secondary-foreground font-medium ',
        'u-controls-tabs-header-item-text-active':
            'text-foreground font-medium ',

        // Tab content
        'u-controls-tabs-tab-content': 'w-full',
        'u-controls-tabs-tab-content-animated':
            'web:animate-[tabContentFadeIn_0.2s_ease-out]',

        // Animated selection layer (molecules) — duration/easing from tabs-selection-constants (native + web)
        'u-controls-tabs-selection-layer':
            'absolute pointer-events-none',
    },

    /**
     * Tab bar styles, picked with `<Tabs variant="…">`. Each entry:
     *   indicator         'pill' (sliding surface behind the active tab) or 'line' (underline).
     *                     Missing: 'pill' when `pill` is set, else 'line' when `line` is set.
     *   track             surface behind the whole row (absolute, fills the bar)
     *   row               the tab list row
     *   trigger_active / trigger_inactive   each tab (hover washes go on inactive)
     *   pill / line       the selection indicator
     *   text / text_active   optional label classes; replace `u-controls-tabs-header-item-text*` when set
     */
    tabs_variants: {
        // Flat segmented control: a translucent muted rail (it takes on tinted
        // backgrounds) with NeoButton `bordered` pill colours. The pill is lighter
        // than the rail in both schemes (white in light, button-hover in dark,
        // where the 60% rail sits darker than solid muted).
        default: {
            indicator: 'pill',
            track:
                'absolute inset-0 z-0 bg-muted/60 pointer-events-none',
            row: '',
            trigger_active: '',
            trigger_inactive:
                ' group text-secondary-foreground web:hover:text-foreground web:hover:bg-button-hover/60 web:duration-200 ',
            pill: 'bg-popover dark:bg-button-hover shadow-sm',
            line: '',
        },
        // Glass segmented control: NeoButton `glass` (`theme.neo_button.styles.glass`).
        // Track = the glass button at rest, pill = a lighter lens with the pressed shadow.
        glass: {
            indicator: 'pill',
            track:
                'absolute inset-0 z-0 web:glass-backdrop web:dark:glass-backdrop-dark bg-popover/80 web:bg-white/30 web:dark:bg-white/15 shadow-btn-glass dark:shadow-btn-glass-deep pointer-events-none',
            row: '',
            trigger_active: '',
            trigger_inactive:
                ' group web:hover:bg-muted/50 web:duration-200 ',
            pill: 'bg-popover shadow-btn-glass-pressed dark:bg-foreground/15 dark:shadow-btn-glass-pressed-deep',
            line: '',
            text: 'font-medium text-card-foreground',
            text_active: 'font-medium text-foreground',
        },
        secondary: {
            indicator: 'line',
            track:
                'absolute inset-0 z-0 bg-transparent pointer-events-none',
            row: '',
            trigger_active: ' ',
            trigger_inactive:
                ' group text-secondary-foreground web:hover:text-foreground web:hover:bg-muted/50 web:duration-200',
            pill: '',
            line: 'bg-ring',
        },
    },

    // Sizes: layout + corner radii (track / row / pill). Use `rounded` prop on Tabs for rounded-full.
    tabs_sizes: {
        default_size: 'md',
        sm: {
            header: ' p-1 gap-1 ',
            /** px — matches horizontal list padding; scroll-into-view uses this so tabs don’t sit flush on the viewport edge */
            scroll_inset: 4,
            gap_px: 4,
            track: 'rounded-xl',
            row: 'rounded-xl',
            item: ' h-9 px-2 text-sm web:focus-visible:outline-2  ',
            pill: 'rounded-lg overflow-hidden',
            indicator_pad: ' px-2 ',
            indicator_inner: 'rounded-full h-0.5 mt-1 ',
            text: ' text-sm whitespace-nowrap  ',
            text_active: ' text-sm whitespace-nowrap  ',
        },
        md: {
            header: ' p-1.5 gap-1',
            scroll_inset: 6,
            gap_px: 4,
            track: 'rounded-xl',
            row: 'rounded-xl',
            item: ' h-10 px-3 text-base web:focus-visible:outline-2 ',
            pill: 'rounded-lg overflow-hidden',
            indicator_pad: ' px-3   ',
            indicator_inner: 'rounded-full h-[3px] mt-1.5 ',
            text: ' text-base ',
            text_active: ' text-base ',
        },
        lg: {
            header: ' p-2 gap-1 ',
            scroll_inset: 8,
            gap_px: 4,
            track: 'rounded-2xl',
            row: 'rounded-2xl',
            item: ' h-12 px-4 text-lg  web:focus-visible:outline-2',
            pill: 'rounded-xl overflow-hidden',
            indicator_pad: ' px-4 ',
            indicator_inner: 'rounded-full h-1 mt-2',
            text: ' text-lg ',
            text_active: ' text-lg ',
        },
    },

}
