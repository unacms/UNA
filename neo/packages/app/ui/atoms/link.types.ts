// Props shared by link.tsx (native) and link.web.tsx.
import type { ReactNode } from 'react';
import type { WebAccessibilityState } from 'app/design/web-accessibility';

export type LinkProps = {
    href?: string;
    target?: string;
    /** Treat as external even when the URL looks internal. */
    asExternal?: boolean;
    /** Native: tab segment (e.g. `/tab0`) to navigate in, instead of inferring it. */
    tabPath?: string;
    /** Theme `link_styles` key. */
    variant?: string;
    /** Theme `link_sizes` key. */
    size?: string;
    /** `plain` drops the theme text styling. */
    mode?: string;
    className?: string;
    /** Extra touch/click area around the link. */
    hitarea?: boolean;
    hitSlop?: number | { top?: number; bottom?: number; left?: number; right?: number };
    'aria-label'?: string;
    'aria-current'?: boolean | 'page' | 'step' | 'location' | 'date' | 'time' | 'true' | 'false';
    /** Accessible label (becomes `aria-label` on web and `accessibilityLabel` on native). */
    alt?: string;
    /** React Native accessible label; folded into `aria-label` on web so it never leaks onto `<a>`. */
    accessibilityLabel?: string;
    accessibilityRole?: string;
    accessibilityState?: WebAccessibilityState;
    accessibilityHint?: string;
    /** Native: haptic feedback preset on press. */
    haptics?: string;
    /** Web: disable Next prefetch. */
    noprefetch?: boolean;
    /** Legacy, ignored. */
    emulate?: unknown;
    children?: ReactNode;
    onPress?: (event?: any) => void;
    onPressIn?: (event?: any) => void;
    /** Web: runs on click before navigation; `event.preventDefault()` cancels it. */
    onClick?: (event?: any) => void;
    onPointerDown?: (event?: any) => void;
    [key: string]: unknown;
};
