/**
 * Shared configuration and preset resolver for WebGL2 Liquid Glass surfaces on web.
 *
 * Native iOS uses Expo UI SwiftUI Liquid Glass directly; this module shapes the
 * web WebGL2 `GlassLayer` optics, including the optional iOS 27 Vertical Frosted
 * look (top/bottom specular highlights, straight-down shadow, no angled side rim)
 * and operator overrides from UNA Studio > Designer > Settings > Glass buttons.
 */

import type { LiquidGlassOptics } from 'app/ui/atoms/liquid-glass-bridge.types';

export type WebGlassPresetId = 'liquid' | 'ios27' | 'frosted' | 'crisp' | 'standard';

export type WebGlassSettings = {
    preset: WebGlassPresetId;
    blur: number;
    tint: number;
    highlight: number;
    border: number;
    refraction: number;
    shadow: number;
    shadow_softness: number;
};

export type ResolvedWebGlass = {
    preset: WebGlassPresetId;
    effect: 'liquid' | 'standard';
    blur: number;
    tint: number;
    verticalHighlight: number;
    optics: LiquidGlassOptics;
    barBlur: number;
    barTint: number;
    settings: WebGlassSettings;
};

export const WEB_GLASS_LIMITS = {
    blur: { min: 0, max: 8, step: 0.1 },
    tint: { min: 0.1, max: 0.95, step: 0.02 },
    highlight: { min: 0, max: 1, step: 0.05 },
    border: { min: 0, max: 0.5, step: 0.02 },
    refraction: { min: 0, max: 1.8, step: 0.05 },
    shadow: { min: 0, max: 1.5, step: 0.05 },
    shadow_softness: { min: 0.2, max: 1.5, step: 0.05 },
} as const;

export const WEB_GLASS_PRESETS: Record<WebGlassPresetId, WebGlassSettings> = {
    liquid: {
        preset: 'liquid',
        blur: 0,
        tint: 0.6,
        highlight: 1,
        border: 0,
        refraction: 1,
        shadow: 1,
        shadow_softness: 1,
    },
    ios27: {
        preset: 'ios27',
        blur: 3.5,
        tint: 0.72,
        highlight: 0.85,
        border: 0.16,
        refraction: 0.9,
        shadow: 0.85,
        shadow_softness: 0.7,
    },
    frosted: {
        preset: 'frosted',
        blur: 3.5,
        tint: 0.74,
        highlight: 0.35,
        border: 0.14,
        refraction: 1.0,
        shadow: 0.9,
        shadow_softness: 0.7,
    },
    crisp: {
        preset: 'crisp',
        blur: 0,
        tint: 0.5,
        highlight: 0.75,
        border: 0.28,
        refraction: 1.0,
        shadow: 0.7,
        shadow_softness: 0.45,
    },
    standard: {
        preset: 'standard',
        blur: 0,
        tint: 0.6,
        highlight: 1,
        border: 0,
        refraction: 1,
        shadow: 1,
        shadow_softness: 1,
    },
};

export const WEB_GLASS_DEFAULTS: WebGlassSettings = WEB_GLASS_PRESETS.standard;

function round2(value: number): number {
    return Math.round(value * 100) / 100;
}

function clamp(value: number, min: number, max: number): number {
    return Math.min(max, Math.max(min, value));
}

function readNum(raw: unknown, fallback: number, min: number, max: number): number {
    if (typeof raw === 'number' && Number.isFinite(raw)) {
        return round2(clamp(raw, min, max));
    }
    if (typeof raw === 'string' && raw.trim() !== '') {
        const parsed = Number(raw);
        if (Number.isFinite(parsed)) {
            return round2(clamp(parsed, min, max));
        }
    }
    return fallback;
}

export function isWebGlassPreset(value: unknown): value is WebGlassPresetId {
    return value === 'liquid' || value === 'ios27' || value === 'frosted' || value === 'crisp' || value === 'standard';
}

/**
 * Normalize an untrusted payload from UNA's page API (`data.glass`) or local UI
 * into clamped `WebGlassSettings`. Missing fields fall back to the chosen preset.
 */
export function normalizeWebGlassSettings(raw?: Partial<Record<string, unknown>> | null): WebGlassSettings {
    const preset: WebGlassPresetId = raw && isWebGlassPreset(raw.preset) ? raw.preset : WEB_GLASS_DEFAULTS.preset;
    const base = WEB_GLASS_PRESETS[preset];
    if (!raw || typeof raw !== 'object') {
        return { ...base };
    }
    return {
        preset,
        blur: readNum(raw.blur, base.blur, WEB_GLASS_LIMITS.blur.min, WEB_GLASS_LIMITS.blur.max),
        tint: readNum(raw.tint, base.tint, WEB_GLASS_LIMITS.tint.min, WEB_GLASS_LIMITS.tint.max),
        highlight: readNum(raw.highlight, base.highlight, WEB_GLASS_LIMITS.highlight.min, WEB_GLASS_LIMITS.highlight.max),
        border: readNum(raw.border, base.border, WEB_GLASS_LIMITS.border.min, WEB_GLASS_LIMITS.border.max),
        refraction: readNum(raw.refraction, base.refraction, WEB_GLASS_LIMITS.refraction.min, WEB_GLASS_LIMITS.refraction.max),
        shadow: readNum(raw.shadow, base.shadow, WEB_GLASS_LIMITS.shadow.min, WEB_GLASS_LIMITS.shadow.max),
        shadow_softness: readNum(
            raw.shadow_softness,
            base.shadow_softness,
            WEB_GLASS_LIMITS.shadow_softness.min,
            WEB_GLASS_LIMITS.shadow_softness.max,
        ),
    };
}

/**
 * Resolve `WebGlassSettings` into concrete `LiquidGlassOptics`, frost blur,
 * surface tint, and vertical specular highlight intensity for WebGL2 `GlassLayer`.
 */
export function resolveWebGlassConfig(raw?: Partial<Record<string, unknown>> | null): ResolvedWebGlass {
    const settings = normalizeWebGlassSettings(raw);
    const { preset, blur, tint, highlight, border, refraction, shadow, shadow_softness } = settings;

    const darkTint = round2(clamp(tint - 0.08, 0.14, 0.92));
    const darkBorderAlpha = round2(clamp(border * 0.65, 0, 0.4));
    const outlineAlpha = round2(clamp(border * 0.72, 0.04, 0.28));
    const darkOutlineAlpha = round2(clamp(outlineAlpha * 3.6, 0.25, 0.58));

    let optics: LiquidGlassOptics;
    let verticalHighlight: number;

    if (preset === 'ios27') {
        // Strictly vertical lighting (`rim: 0`, `inner: 0`, `cursorLight: false`)
        // paired with top/bottom CSS specular crescent over frosted glass.
        optics = {
            rim: 0,
            inner: 0,
            cursorLight: false,
            bevel: 0.65,
            bendDepth: 0.7,
            bendCurve: 2.2,
            refraction,
            reflection: round2(0.32 * highlight),
            caustic: round2(0.28 * highlight),
            mirror: 0.25,
            saturation: 1.85,
            borderColor: '#ffffff',
            borderAlpha: border,
            borderWidth: 0.8,
            outlineColor: '#000000',
            outlineAlpha,
            outlineWidth: 0.85,
            shadow,
            shadowSoftness: shadow_softness,
            shadowOffset: 0.8,
            shadowFlush: true,
            dark: {
                tint: darkTint,
                tintColor: '#242428',
                borderColor: '#ffffff',
                borderAlpha: darkBorderAlpha,
                outlineColor: '#000000',
                outlineAlpha: darkOutlineAlpha,
            },
        };
        verticalHighlight = highlight;
    } else if (preset === 'frosted') {
        optics = {
            rim: 0.75,
            inner: 0.25,
            reflection: round2(0.25 * (0.5 + highlight)),
            caustic: round2(0.25 * (0.5 + highlight)),
            mirror: 0.25,
            saturation: 2,
            refraction,
            borderColor: '#ffffff',
            borderAlpha: border,
            borderWidth: 0.85,
            outlineColor: '#000000',
            outlineAlpha,
            outlineWidth: 0.85,
            shadow,
            shadowSoftness: shadow_softness,
            shadowOffset: 0.75,
            shadowFlush: true,
            dark: {
                tint: darkTint,
                tintColor: '#242428',
                borderColor: '#ffffff',
                borderAlpha: darkBorderAlpha,
                outlineColor: '#000000',
                outlineAlpha: darkOutlineAlpha,
            },
        };
        verticalHighlight = round2(highlight * 0.45);
    } else if (preset === 'crisp') {
        optics = {
            clearBlur: 0.08,
            clearBlurEdge: 0.85,
            bevel: 0.52,
            rimWidth: 0.58,
            rim: 0.55,
            fresnel: 0.65,
            inner: 0.22,
            reflection: round2(0.38 * highlight),
            caustic: round2(0.24 * highlight),
            bendCurve: 2.8,
            bendDepth: 0.68,
            dispersion: 0.05,
            refraction,
            borderColor: '#ffffff',
            borderAlpha: border,
            borderWidth: 0.85,
            outlineColor: '#000000',
            outlineAlpha: round2(clamp(border * 0.45, 0.04, 0.2)),
            outlineWidth: 0.75,
            shadow,
            shadowSoftness: shadow_softness,
            shadowOffset: 0.55,
            shadowFlush: true,
            dark: {
                tint: round2(clamp(tint + 0.02, 0.14, 0.92)),
                tintColor: '#202024',
                borderColor: '#ffffff',
                borderAlpha: darkBorderAlpha,
                outlineColor: '#000000',
                outlineAlpha: darkOutlineAlpha,
            },
        };
        verticalHighlight = round2(highlight * 0.65);
    } else {
        // Default: `liquid` (stock bilalgursen/liquid-glass Library Default A with
        // pointer-following specular rim `cursorLight: true`). Also base for `standard`.
        const hasBorder = border > 0;
        optics = {
            cursorLight: true,
            rim: highlight,
            reflection: highlight,
            caustic: highlight,
            refraction,
            shadow,
            shadowSoftness: shadow_softness,
            ...(hasBorder
                ? {
                      borderColor: '#ffffff',
                      borderAlpha: border,
                      borderWidth: 0.85,
                      outlineColor: '#000000',
                      outlineAlpha,
                      outlineWidth: 0.85,
                      dark: {
                          borderColor: '#ffffff',
                          borderAlpha: darkBorderAlpha,
                          outlineColor: '#000000',
                          outlineAlpha: darkOutlineAlpha,
                      },
                  }
                : null),
        };
        verticalHighlight = 0;
    }

    const barBlur = preset === 'liquid' && blur === 0 ? 3 : round2(clamp(blur + 0.8, 0, 8));
    const barTint = preset === 'liquid' ? round2(clamp(tint + 0.12, 0.1, 0.95)) : round2(clamp(tint + 0.06, 0.1, 0.95));

    return {
        preset,
        effect: preset === 'standard' ? 'standard' : 'liquid',
        blur,
        tint,
        verticalHighlight,
        optics,
        barBlur,
        barTint,
        settings,
    };
}

export function mergeGlassOptics(
    base?: LiquidGlassOptics,
    override?: LiquidGlassOptics,
): LiquidGlassOptics | undefined {
    if (!override) return base;
    if (!base) return override;
    return {
        ...base,
        ...override,
        ...(base.dark || override.dark
            ? { dark: { ...base.dark, ...override.dark } }
            : null),
    };
}

export const DEFAULT_RESOLVED_WEB_GLASS: ResolvedWebGlass = resolveWebGlassConfig(WEB_GLASS_DEFAULTS);
