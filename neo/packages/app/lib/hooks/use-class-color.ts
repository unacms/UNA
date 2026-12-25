import { useEffect, useState } from 'react';
import { useResolveClassNames } from 'uniwind';
import { useThemeName } from 'app/design/theme';
import { isWeb } from 'app/lib/util';

/**
 * A colour value for the slider from a colour class (`bg-border`). Native uses Uniwind's
 * resolved style. On web that style keeps the light value after a switch to dark, and React
 * Native Web drops `var()` colours, so the colour is read from a hidden probe instead, again
 * whenever the theme changes.
 */
export function useClassColor(className?: string) {
    const resolved = useResolveClassNames(className || '');
    const themeName = useThemeName();
    const [webColor, setWebColor] = useState<string>();

    useEffect(() => {
        if (!isWeb || !className) return;
        // Next frame: the theme's class or attribute on the document is set by then.
        const frame = requestAnimationFrame(() => {
            const probe = document.createElement('div');
            probe.className = className;
            probe.style.display = 'none';
            document.body.appendChild(probe);
            setWebColor(getComputedStyle(probe).backgroundColor);
            probe.remove();
        });
        return () => cancelAnimationFrame(frame);
    }, [className, themeName]);

    return webColor ?? resolved?.backgroundColor;
}
