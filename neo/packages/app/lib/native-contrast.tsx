import { compactFieldHeights } from 'app/design/controls/neo-button/control-scale';
import { useEffect, useMemo, type ReactNode } from 'react';
import { ScopedVariables, Uniwind, useCSSVariable } from 'uniwind';
import { appSetting } from 'app/lib/util';
import { useLayoutSettings } from 'app/context/layout-settings';
import { useMoreContrast } from 'app/lib/hooks/use-a11y';

/** `#rrggbb` (or any colour Uniwind resolved to hex) with `alpha` as `#rrggbbaa`; '' when it isn't a hex colour. */
export function hexWithAlpha(color: unknown, alpha: number): string {
    const m = typeof color === 'string' ? /^#([0-9a-f]{6})([0-9a-f]{2})?$/i.exec(color.trim()) : null;
    if (!m) return '';
    const a = Math.round(Math.min(1, Math.max(0, alpha)) * 255).toString(16).padStart(2, '0');
    return `#${m[1]}${alpha >= 1 ? '' : a}`.toLowerCase();
}

/**
 * Native has no `data-contrast` or `prefers-contrast` selector (web swaps the tokens in global.web.css), so the field
 * ring tokens are set here: control-border at 80% in light and in full in dark with more contrast, at 20% by
 * default, as theme.css. The ring's colour is written out as hex: Uniwind's runtime variables take colours, not var().
 */
export function NativeContrastSync() {
    const more = useMoreContrast();
    const controlBorder = useCSSVariable('--color-control-border');
    useEffect(() => {
        const light = hexWithAlpha(controlBorder, more ? 0.8 : 0.2);
        const dark = hexWithAlpha(controlBorder, more ? 1 : 0.2);
        if (!light || !dark) return;
        const variables = {
            '--neo-shadow-input-outline': `inset 0 0 0 1px ${light}`,
            '--neo-shadow-input-outline-deep': `inset 0 0 0 1px ${dark}`,
        };
        for (const theme of Uniwind.themes) {
            Uniwind.updateCSSVariables(theme, variables);
        }
    }, [more, controlBorder]);
    return null;
}

/**
 * The tokens Increase contrast moves, as palette-schemes.css lists them, with the theme colours native reads their
 * `-more` values from (theme.css). The names are written out in full: Tailwind declares a theme colour only when a
 * scanned file names it. `link-*` follow the text tokens they point at.
 */
const MORE_TOKENS: ReadonlyArray<readonly [string, ...string[]]> = [
    ['--color-foreground-more', '--foreground'],
    ['--color-card-foreground-more', '--card-foreground'],
    ['--color-popover-foreground-more', '--popover-foreground'],
    ['--color-secondary-foreground-more', '--secondary-foreground', '--link-secondary'],
    ['--color-muted-foreground-more', '--muted-foreground', '--link-tertiary'],
    ['--color-label-foreground-more', '--label-foreground'],
    ['--color-button-foreground-more', '--button-foreground'],
    ['--color-button-foreground-hover-more', '--button-foreground-hover'],
    ['--color-segment-foreground-more', '--segment-foreground'],
    ['--color-accent-foreground-more', '--accent-foreground'],
    ['--color-primary-more', '--primary', '--link-primary'],
    ['--color-primary-hover-more', '--primary-hover'],
    ['--color-primary-pressed-more', '--primary-pressed'],
    ['--color-ring-more', '--ring'],
    ['--color-border-more', '--border'],
    ['--color-control-edge-more', '--control-edge'],
];
const MORE_SOURCES = MORE_TOKENS.map(([source]) => source);
const NO_VARIABLES: Record<string, string> = {};

/** `#rrggbb` as the palette's "r g b" (the form the semantic tokens hold); '' when it isn't one. */
export function hexToTriplet(color: unknown): string {
    const m = typeof color === 'string' ? /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})(?:[0-9a-f]{2})?$/i.exec(color.trim()) : null;
    return m ? `${Number.parseInt(m[1]!, 16)} ${Number.parseInt(m[2]!, 16)} ${Number.parseInt(m[3]!, 16)}` : '';
}

/**
 * Native accessibility preferences share one scope. Text, accent and edge tokens take their `-more` values for the current
 * theme (palette-schemes.css), as global.css swaps them on web. A scope, not Uniwind.updateCSSVariables: turned off,
 * both preferences restore the theme's own tokens (a fork's included). Wraps the tabs (apps/expo/app/(tabs)/_layout.js).
 */
export function NativeContrastScope({ children }: Readonly<{ children: ReactNode }>) {
    const more = useMoreContrast();
    // Share the existing scope so switching density preserves form state and the contrast overrides.
    const { densityPref } = useLayoutSettings();
    const compactLarge = useCSSVariable('--neo-block-padding-large-compact');
    const values = useCSSVariable(MORE_SOURCES);
    const key = values.join('|');
    const variables = useMemo(() => {
        const large = densityPref === 'compact' ? compactLarge : undefined;
        if (!more && densityPref !== 'compact') return NO_VARIABLES;
        const result: Record<string, string | number> = {};
        if (large != null) result['--neo-block-padding-large'] = large;
        if (densityPref === 'compact')
            Object.assign(result, compactFieldHeights(appSetting('theme', 'neo_button', 'compactHeights')));
        if (!more) return result;
        MORE_TOKENS.forEach(([, ...targets], i) => {
            const triplet = hexToTriplet(values[i]);
            if (triplet) for (const target of targets) result[target] = triplet;
        });
        return result;
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [more, key, densityPref, compactLarge]);
    // Always the same element, only its variables change: swapping it for a fragment would remount the app below it
    // (open forms, the tabs' history) whenever the setting or the system's changes.
    return <ScopedVariables variables={variables}>{children}</ScopedVariables>;
}
