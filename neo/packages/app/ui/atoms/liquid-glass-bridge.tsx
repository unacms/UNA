import type { LiquidGlassLayerProps, LiquidGlassLensProps } from './liquid-glass-bridge.types';

/** Native no-op — iOS 26 uses SwiftUI `glassEffect` (`glass-surface.ios.tsx` / `neo-button-expoui.ios.tsx`). */
export function LiquidGlassLayer(_props: LiquidGlassLayerProps) {
    return null;
}

export function LiquidGlassLens(_props: LiquidGlassLensProps) {
    return null;
}

export function LiquidGlassStyles() {
    return null;
}
