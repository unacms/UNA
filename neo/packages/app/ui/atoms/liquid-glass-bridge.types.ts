export type LiquidGlassMaterial = 'clear' | 'tinted';

/** Exact mirror of `GlassOptics` in `bilalgursen/liquid-glass/glass-layer.tsx`. */
export type LiquidGlassOptics = {
    tintColor?: string;
    borderColor?: string;
    borderAlpha?: number;
    borderWidth?: number;
    outlineColor?: string;
    outlineAlpha?: number;
    outlineWidth?: number;
    frostMix?: number;
    frostEdge?: number;
    saturation?: number;
    clearBlur?: number;
    clearBlurEdge?: number;
    refraction?: number;
    bendMode?: 'edge' | 'radial' | 'bezel';
    bendDepth?: number;
    bendCurve?: number;
    dispersion?: number;
    magnify?: number;
    zoom?: number;
    rimShine?: number;
    light?: number;
    rim?: number;
    rimWidth?: number;
    bevel?: number;
    fresnel?: number;
    inner?: number;
    reflection?: number;
    caustic?: number;
    mirror?: number;
    cursorLight?: boolean;
    shadow?: number;
    shadowSoftness?: number;
    shadowOffset?: number;
    shadowFlush?: boolean;
    dark?: {
        tint?: number;
        tintColor?: string;
        borderColor?: string;
        borderAlpha?: number;
        outlineColor?: string;
        outlineAlpha?: number;
    };
};

export type LiquidGlassLayerProps = {
    material?: LiquidGlassMaterial;
    tint?: number;
    blur?: number;
    backdrop?: string;
    live?: boolean;
    slack?: number | { x?: number; y?: number; fixedWidth?: boolean };
    except?: string;
    trigger?: string;
    disabled?: boolean;
    swell?: boolean;
    pulse?: unknown;
    pulseHold?: number;
    pull?: boolean;
    restHeight?: number;
    optics?: LiquidGlassOptics;
    /** Vertical top/bottom iOS 27 specular rim intensity (0–1). 0 disables the overlay. */
    verticalHighlight?: number;
};

export type LiquidGlassLensProps = {
    value: string | number | null;
    orientation?: 'horizontal' | 'vertical';
    disabled?: boolean;
};
