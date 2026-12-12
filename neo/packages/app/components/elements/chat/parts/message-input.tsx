import type { ReactNode } from 'react';
import { Platform, type ViewStyle } from 'react-native';
import { View, Row } from 'app/design/view';
import { useIsDesktop } from 'app/context/measure';
import { hasLiquidGlass } from 'app/lib/util';
import { GlassSurface } from 'app/ui/atoms/glass-surface';
import { useWebGlassConfig } from 'app/context/web-glass-settings';

const isWeb = Platform.OS === 'web';

type MessageInputProps = {
    /** Text or attachments present. */
    expanded: boolean;
    avatar?: ReactNode;
    /** Right-hand buttons. */
    actions?: ReactNode;
    /** Rendered inside the surface, before the input (hidden form fields). */
    header?: ReactNode;
    /** Rendered inside the surface, after it (attachment previews). */
    footer?: ReactNode;
    /** The input. */
    children: ReactNode;
};

/**
 * The message composer's surface, shared by the messenger form and the agent
 * chat: a translucent pill (Liquid Glass on iOS 26) with the avatar bottom-left
 * and the actions bottom-right. Empty, it is one rounded-full line and the
 * input leaves room for the avatar (if any); once it has content it becomes rounded-2xl
 * and the actions drop under the text.
 */
/**
 * Web: a press on the surface around the input (its padding is taller than the
 * one-line editor) would otherwise focus the page's container. Send it to the input.
 */
export function focusInputOnMouseDown(e: { target: unknown; currentTarget: unknown; preventDefault: () => void }) {
    const target = e.target as HTMLElement | null;
    const surface = e.currentTarget as HTMLElement | null;
    if (!target?.closest || !surface?.querySelector) return;
    if (target.closest('[contenteditable="true"], textarea, input, a, button, [role="button"], [role="radio"]')) return;
    const input = surface.querySelector<HTMLElement>('[contenteditable="true"], textarea');
    if (!input) return;
    e.preventDefault();
    input.focus();
}

export function MessageInput({ expanded, avatar, actions, header, footer, children }: MessageInputProps) {
    const isDesktop = useIsDesktop();
    const webGlass = useWebGlassConfig();
    const growFromBottom = !isDesktop;
    const rounded = expanded ? 'rounded-2xl' : 'rounded-full';
    // iOS 26: native SwiftUI Liquid Glass; Web: WebGL2 frosted Liquid Glass (`GlassSurface` + CSS fallback).
    const useWebLiquidGlass = isWeb && webGlass.effect === 'liquid';
    const useGlassSurface = hasLiquidGlass || useWebLiquidGlass;
    const surface = hasLiquidGlass ? '' : 'bg-popover/80 backdrop-blur-lg shadow-btn-glass dark:shadow-btn-glass-deep';

    return (
        <View
            className={`w-full flex-auto web:cursor-text ${surface} ${rounded}`}
            {...(isWeb ? { ...(useWebLiquidGlass ? { 'data-glass-host': '' } : null), onMouseDown: focusInputOnMouseDown } : null)}
        >
            {useGlassSurface ? (
                <GlassSurface
                    rounded={rounded}
                    blur={webGlass.blur}
                    tint={webGlass.tint}
                    optics={webGlass.optics}
                    verticalHighlight={webGlass.verticalHighlight}
                    swell={false}
                    pull={false}
                />
            ) : null}
            {header}
            <Row className={`w-full gap-1 flex-auto ${growFromBottom ? 'items-end' : 'items-start'} `}>
                <View className="flex-auto ">
                    <View className=" items-stretch ">
                        <View
                            className={`p-2.5 min-h-12 flex-auto items-center justify-center ${expanded ? 'mb-10' : avatar ? 'ms-10' : ''}`}
                            style={isWeb
                                ? ({ transition: 'height 0.1s cubic-bezier(0.25, 0.1, 0.25, 1), padding-bottom 0.1s cubic-bezier(0.25, 0.1, 0.25, 1)' } as unknown as ViewStyle /* web-only `transition` */)
                                : undefined}
                        >
                            {children}
                        </View>
                        {avatar ? (
                            <View className="absolute flex  left-2 bottom-2 items-center justify-center">
                                {avatar}
                            </View>
                        ) : null}
                        <View className="flex-row absolute bottom-2 right-2 ">
                            <Row className={'items-center justify-center gap-2'}>
                                {actions}
                            </Row>
                        </View>
                    </View>
                </View>
            </Row>
            {footer}
        </View>
    );
}
