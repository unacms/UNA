'use client';
import { useState, useRef, useEffect, useLayoutEffect, type ReactNode } from 'react';
import { tooltipPosition } from 'app/lib/tooltip-position';
import { createPortal } from 'react-dom';
import { Text } from 'app/design/typography';
import { View } from 'app/design/view';
import { appSetting, cn } from 'app/lib/util';
import type { ViewInstance, ViewStyle } from 'react-native';

// react-native-web renders View as a DOM node, so the ref is both.
type WebViewRef = ViewInstance & HTMLDivElement;

type TooltipStyle = {
    position: 'fixed';
    top: number;
    left: number;
    visibility?: 'hidden';
};

type TooltipProps = {
    children?: ReactNode;
    content?: ReactNode;
    enabled?: boolean;
    side?: 'top' | 'bottom';
    /** Classes on the wrapper box (it is the outermost box, so layout classes go here). */
    className?: string;
};

const HIDDEN_STYLE: TooltipStyle = {
    position: 'fixed',
    top: 0,
    left: 0,
    visibility: 'hidden',
};

export default function Tooltip({ children, content, enabled = true, side = 'bottom', className }: TooltipProps) {
    const tooltipsEnabled = appSetting('layout', 'tooltips');
    const shouldRenderTooltip = !!enabled && !!tooltipsEnabled;

    const [visible, setVisible] = useState(false);
    const tooltipRef = useRef<WebViewRef>(null);
    const wrapperRef = useRef<WebViewRef>(null);
    const timeoutRef = useRef<ReturnType<typeof setTimeout> | null>(null);

    const hideTooltip = () => {
        if (timeoutRef.current) {
            clearTimeout(timeoutRef.current);
            timeoutRef.current = null;
        }
        setVisible(false);
    };

    // NeoButtonLink places the button inside the focusable anchor.
    useEffect(() => {
        const link = wrapperRef.current?.closest('a');
        if (!shouldRenderTooltip || !link) return;
        const focus = () => {
            if (link.matches(':focus-visible')) setVisible(true);
        };
        link.addEventListener('focus', focus);
        link.addEventListener('blur', hideTooltip);
        return () => {
            link.removeEventListener('focus', focus);
            link.removeEventListener('blur', hideTooltip);
        };
    }, [shouldRenderTooltip]);

    const eventHandlers = {
        onFocus: () => {
            if (wrapperRef.current?.querySelector(':focus-visible')) setVisible(true);
        },
        onBlur: hideTooltip,
        onMouseEnter: () => {
            if (!window.matchMedia('(hover: hover)').matches) return;
            if (timeoutRef.current) {
                clearTimeout(timeoutRef.current);
            }
            timeoutRef.current = setTimeout(() => {
                setVisible(true);
            }, 600);
        },
        onMouseLeave: hideTooltip,
        onPointerDown: hideTooltip,
        onClick: hideTooltip,
    };

    useEffect(() => {
        const dismiss = (event: KeyboardEvent) => {
            if (event.key === 'Escape') hideTooltip();
        };
        if (visible) document.addEventListener('keydown', dismiss);
        return () => {
            if (timeoutRef.current) clearTimeout(timeoutRef.current);
            document.removeEventListener('keydown', dismiss);
        };
    }, [visible]);

    useLayoutEffect(() => {
        if (!shouldRenderTooltip || !visible) return;

        const updatePosition = () => {
            if (!tooltipRef.current || !wrapperRef.current) return;
            const tooltipRect = tooltipRef.current.getBoundingClientRect();
            const wrapperRect = wrapperRef.current.getBoundingClientRect();
            const viewport = document.documentElement;
            const point = tooltipPosition(wrapperRect, tooltipRect, viewport.clientWidth, viewport.clientHeight, side);
            const style = tooltipRef.current.style;
            style.visibility = point ? 'visible' : 'hidden';
            if (point) {
                style.top = point.top + 'px';
                style.left = point.left + 'px';
            }
        };

        updatePosition();
        window.addEventListener('scroll', updatePosition, true);
        window.addEventListener('resize', updatePosition);
        return () => {
            window.removeEventListener('scroll', updatePosition, true);
            window.removeEventListener('resize', updatePosition);
        };
    }, [visible, shouldRenderTooltip, side, content]);

    if (!shouldRenderTooltip) {
        return children;
    }

    const tooltip = visible && typeof document !== 'undefined'
        ? createPortal(
            <View
                ref={tooltipRef}
                role="tooltip"
                pointerEvents="none"
                className="z-50 shadow-lg w-auto max-w-[calc(100vw-16px)] bg-popover rounded-full py-1.5 px-3"
                // RN types lack `position: 'fixed'`; react-native-web supports it.
                style={HIDDEN_STYLE as unknown as ViewStyle}
            >
                <Text className="text-card-foreground break-words text-sm">{content}</Text>
            </View>,
            document.body
        )
        : null;

    return (
        <View
            {...eventHandlers}
            className={cn('relative', className)}
            ref={wrapperRef}
        >
            {children}
            {tooltip}
        </View>
    );
}
