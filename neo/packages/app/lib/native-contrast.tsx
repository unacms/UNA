import { useEffect } from 'react';
import { Uniwind, useCSSVariable } from 'uniwind';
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
 * ring tokens are set here: control-border at 80% in light and in full in dark with more contrast, at 40% / 60% by
 * default, as theme.css. The ring's colour is written out as hex: Uniwind's runtime variables take colours, not var().
 */
export function NativeContrastSync() {
    const more = useMoreContrast();
    const controlBorder = useCSSVariable('--color-control-border');
    useEffect(() => {
        const light = hexWithAlpha(controlBorder, more ? 0.8 : 0.4);
        const dark = hexWithAlpha(controlBorder, more ? 1 : 0.6);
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
