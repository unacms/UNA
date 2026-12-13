import type { LiquidGlassMaterial, LiquidGlassOptics } from './liquid-glass-bridge.types';

export type GlassSurfaceProps = {
    /** The corner class the surface follows: `rounded-full` is a capsule, any other a rounded rectangle with that radius. */
    rounded?: string;
    /** Web Liquid Glass material (`'clear'` bends the page behind; `'tinted'` samples the host's CSS background). */
    material?: LiquidGlassMaterial;
    /** Clear glass tint amount (0–1). */
    tint?: number;
    /** Frosted glass blur in CSS px. */
    blur?: number;
    /** Swell on hover and press (true for button groups, false for static surfaces like bars/composers). */
    swell?: boolean;
    /** Pull after pointer when held and dragged. */
    pull?: boolean;
    /** Disable WebGL2 glass and keep the host's CSS fallback. */
    disabled?: boolean;
    /** Fine-tuning passed through to `GlassLayer`. */
    optics?: LiquidGlassOptics;
    /** Vertical top/bottom iOS 27 specular rim intensity (0–1). */
    verticalHighlight?: number;
};
