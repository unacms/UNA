'use client';

import { LiquidGlassLayer } from './liquid-glass-bridge';
import type { GlassSurfaceProps } from './glass-surface.types';

/** Web Liquid Glass surface backed by `bilalgursen/liquid-glass` WebGL2 `GlassLayer`. */
export function GlassSurface({
    material = 'clear',
    tint,
    blur = 0,
    swell = false,
    pull = false,
    disabled = false,
    optics,
    verticalHighlight,
}: GlassSurfaceProps) {
    return (
        <LiquidGlassLayer
            material={material}
            tint={tint}
            blur={blur}
            swell={swell}
            pull={pull}
            disabled={disabled}
            optics={optics}
            verticalHighlight={verticalHighlight}
        />
    );
}
