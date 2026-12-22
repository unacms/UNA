import Link from 'next/link'
import { Pressable } from 'app/design/view'
import { extractWebAccessibilityProps } from 'app/design/web-accessibility'
import { useRouter } from 'app/lib/hooks/router'
import { useCallback, type CSSProperties } from 'react';
import { appSetting, cn, sanitazeUrl, isExternalUrl, decodeTextNode } from 'app/lib/util'
import emitter, { EVENTS } from 'app/context/emitter';
import { unaFileDownloadHref } from 'app/lib/navigation/una-app-path';
import { opensInThisTab } from 'app/lib/navigation/same-tab-click';
import type { LinkProps } from './link.types';

// Variants and sizes from theme
const ThemeLinkSizes = appSetting('theme', 'link_sizes');
const ThemeLinkStyles = appSetting('theme', 'link_styles');

/** The new hash when `href` is the current page with another hash, '' otherwise. */
function samePageHash(href: string | undefined): string {
    if (!href || typeof window === 'undefined') return '';
    try {
        const url = new URL(href, window.location.href);
        const current = window.location;
        if (url.origin !== current.origin || url.pathname !== current.pathname || url.search !== current.search) return '';
        return url.hash && url.hash !== current.hash ? url.hash : '';
    } catch {
        return '';
    }
}

export default function ElementLink({
    href: hrefProp,
    emulate,
    target,
    tabPath: _tabPath,
    variant = 'default',
    size,
    mode,
    children,
    className = '',
    hitarea = true,
    hitSlop: _hitSlop,
    haptics: _haptics,
    asExternal,
    noprefetch,
    onClick,
    onPress,
    onPressIn,
    onPointerDown,
    alt,
    ...rest
}: LinkProps) {

    const router = useRouter();
    const href = sanitazeUrl(hrefProp);
    const isExternal = isExternalUrl(href) || asExternal === true;
    const resolvedTarget = target ?? (isExternal ? '_blank' : undefined);
    const rel = resolvedTarget === '_blank' ? 'noopener noreferrer' : undefined;

    // Convert alt and RN accessibility props to web ARIA attributes so none leak onto <a>
    const { domProps, accessibleLabel: rawAccessibleLabel } = extractWebAccessibilityProps(rest, {
        alt,
        childrenText: typeof children === 'string' ? children : undefined,
    });
    const accessibleLabel = decodeTextNode(rawAccessibleLabel);

    const handlePress = useCallback((event?: { preventDefault?: () => void }) => {
        emitter.emit(EVENTS.link, { action: 'pressed', href });
        if (onPress) onPress(event);
        if (href) {
            try {
                router.push(href);
            } catch (error) {
                const message = error instanceof Error ? error.message : '';
                if (typeof window !== 'undefined' && message.includes('before initialization')) {
                    window.location.assign(href);
                } else {
                    throw error;
                }
            }
            event?.preventDefault?.();
        }
    }, [href, router, onPress]);

    // The click event goes to `onClick` so a handler can `preventDefault()`
    // (Next's Link then skips its own navigation).
    const handleLinkClick = useCallback((event?: any) => {
        // A control inside the link took the click (a card's Follow button, the menu it opens): Next's Link
        // skips its navigation, and it is no press of the link either, so the menus and dialogs that close
        // when a link is pressed stay open.
        if (event?.defaultPrevented) {
            onClick?.(event);
            return;
        }

        // A link opened in another tab leaves this page where it is.
        const sameTab = opensInThisTab(event, resolvedTarget);
        emitter.emit(EVENTS.link, { action: 'pressed', href: sameTab ? href : undefined });
        onClick?.(event);

        // Next changes only the hash with pushState, which nobody hears; set it
        // on the location instead so the page gets `hashchange` (e.g. #cid= from
        // a notification on the page it points to).
        const hash = event && !event.defaultPrevented && !resolvedTarget && sameTab
            ? samePageHash(href) : '';
        if (hash) {
            event.preventDefault();
            window.location.hash = hash;
        }
    }, [onClick, href, resolvedTarget]);

    const sizeClass = (() => {
        if (!size) return '';
        const hitareaClass = hitarea === false ? '' : `u-link-hitarea u-link-hitarea-${size}`;
        const textSizeClass = ThemeLinkSizes[size]?.text || '';
        // Variant-specific size classes (e.g. real padding for 'primary' inline-button style)
        const variantSizeClass = ThemeLinkSizes[size]?.[variant] || '';
        return cn(hitareaClass, textSizeClass, variantSizeClass);
    })();

    const composedClassName = cn(ThemeLinkStyles[variant], sizeClass, className);

    // Early return for non-emulated links with empty href
    if (!href && emulate !== true) {
        return children;
    }

    const downloadHref = unaFileDownloadHref(href);
    if (downloadHref) {
        return (
            <a {...domProps} href={downloadHref} download className={mode === 'plain' ? className : composedClassName}
                onClick={handleLinkClick} onPointerDown={onPointerDown} aria-label={accessibleLabel}>
                {children}
            </a>
        );
    }

    if (emulate === true){
        return (
            <Pressable
                // It opens a page, so it is a link to assistive technology too, not a button.
                role={href ? 'link' : undefined}
                {...domProps}
                className={mode === 'plain' ? className : composedClassName}
                onPress={handlePress}
                onPressIn={onPressIn}
                onPointerDown={onPointerDown}
                aria-label={accessibleLabel}
            >
                {children}
            </Pressable>
        );
    }

    const isPrefetch = false;//noprefetch || href == '/logout' || href == 'logout' || appSetting('config', 'noprefetch') ? false : true;

    if (mode === 'plain') {
        return <Link
                target={resolvedTarget}
                rel={rel}
                href={href}
                className={className}
                tabIndex={domProps.tabIndex as number | undefined}
                aria-hidden={domProps['aria-hidden'] as boolean | undefined}
                // Inline style (NeoButtonLink: `--neo-hit-*` hit-area insets).
                style={domProps.style as CSSProperties | undefined}
                prefetch={isPrefetch}
                onClick={handleLinkClick}
                onPointerDown={onPointerDown}
                aria-label={accessibleLabel}
                aria-current={domProps['aria-current'] as LinkProps['aria-current']}
            >
                {children}
            </Link>
    }

    return (
        <Link
            target={resolvedTarget}
            rel={rel}
            href={href}
            {...domProps}
            className={composedClassName}
            prefetch={isPrefetch}
            onClick={handleLinkClick}
            onPointerDown={onPointerDown}
            aria-label={accessibleLabel}
        >
            {children}
        </Link>
    );
}
