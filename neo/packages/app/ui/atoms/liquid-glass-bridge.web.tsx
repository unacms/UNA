'use client';

import type { CSSProperties } from 'react';
import { GlassLayer, GlassStyles } from './liquid-glass/glass-layer';
import { GlassLens } from './liquid-glass/glass-lens';
import type { LiquidGlassLayerProps, LiquidGlassLensProps } from './liquid-glass-bridge.types';

/** Web WebGL2 liquid-glass layer (verbatim `bilalgursen/liquid-glass`) with optional iOS 27 vertical top/bottom specular highlight. */
export function LiquidGlassLayer({ verticalHighlight = 0, ...layerProps }: LiquidGlassLayerProps) {
    const showVerticalRim = !layerProps.disabled && verticalHighlight > 0;
    return (
        <>
            <GlassLayer {...layerProps} />
            {showVerticalRim ? (
                <span
                    aria-hidden
                    data-glass-material={layerProps.material ?? 'clear'}
                    className="neo-glass-vertical-rim"
                    style={{ '--neo-glass-vh': verticalHighlight } as CSSProperties}
                />
            ) : null}
        </>
    );
}

/** Web WebGL2 travelling liquid-glass lens for segmented tabs / toolbars. */
export function LiquidGlassLens(props: LiquidGlassLensProps) {
    return <GlassLens {...props} />;
}

export function LiquidGlassStyles() {
    return <GlassStyles />;
}
