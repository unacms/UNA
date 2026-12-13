import test from 'node:test';
import assert from 'node:assert/strict';
import {
    DEFAULT_RESOLVED_WEB_GLASS,
    WEB_GLASS_DEFAULTS,
    mergeGlassOptics,
    normalizeWebGlassSettings,
    resolveWebGlassConfig,
} from './web-glass-config.ts';

test('unconfigured sites use standard CSS without WebGL', () => {
    const resolved = resolveWebGlassConfig(null);
    assert.equal(resolved.effect, 'standard');
    assert.deepEqual(resolved, DEFAULT_RESOLVED_WEB_GLASS);
    assert.deepEqual(resolveWebGlassConfig(WEB_GLASS_DEFAULTS), DEFAULT_RESOLVED_WEB_GLASS);
});

test('explicit Liquid Glass uses stock optics with pointer-following rim', () => {
    const resolved = resolveWebGlassConfig({ preset: 'liquid' });
    assert.equal(resolved.preset, 'liquid');
    assert.equal(resolved.effect, 'liquid');
    assert.equal(resolved.blur, 0);
    assert.equal(resolved.tint, 0.6);
    assert.equal(resolved.verticalHighlight, 0);
    assert.equal(resolved.optics.cursorLight, true);
    assert.equal(resolved.optics.rim, 1);
    assert.equal(resolved.optics.refraction, 1);
    assert.equal(resolved.optics.shadow, 1);
    assert.equal(resolved.optics.shadowSoftness, 1);
    assert.equal(resolved.barBlur, 3);
    assert.equal(resolved.barTint, 0.72);
});

test('ios27 preset uses strictly vertical frosted lighting', () => {
    const resolved = resolveWebGlassConfig({ preset: 'ios27' });
    assert.equal(resolved.preset, 'ios27');
    assert.equal(resolved.effect, 'liquid');
    assert.equal(resolved.blur, 3.5);
    assert.equal(resolved.tint, 0.72);
    assert.equal(resolved.verticalHighlight, 0.85);
    assert.equal(resolved.optics.rim, 0);
    assert.equal(resolved.optics.inner, 0);
    assert.equal(resolved.optics.cursorLight, false);
    assert.equal(resolved.optics.shadowFlush, true);
});

test('unknown preset falls back to standard and clamps out-of-range numeric values', () => {
    const normalized = normalizeWebGlassSettings({
        preset: 'unknown' as any,
        blur: 99,
        tint: -5,
        highlight: 2.5,
        border: -0.2,
        refraction: 5,
        shadow: 10,
        shadow_softness: 0.01,
    });
    assert.equal(normalized.preset, 'standard');
    assert.equal(normalized.blur, 8);
    assert.equal(normalized.tint, 0.1);
    assert.equal(normalized.highlight, 1);
    assert.equal(normalized.border, 0);
    assert.equal(normalized.refraction, 1.8);
    assert.equal(normalized.shadow, 1.5);
    assert.equal(normalized.shadow_softness, 0.2);
});

test('standard preset disables WebGL2 liquid effect', () => {
    const resolved = resolveWebGlassConfig({ preset: 'standard' });
    assert.equal(resolved.preset, 'standard');
    assert.equal(resolved.effect, 'standard');
});

test('frosted and crisp presets retain directional rim optics and honor slider overrides', () => {
    const frosted = resolveWebGlassConfig({ preset: 'frosted', blur: 4.2, shadow: 1.1 });
    assert.equal(frosted.effect, 'liquid');
    assert.equal(frosted.blur, 4.2);
    assert.equal(frosted.optics.rim, 0.75);
    assert.equal(frosted.optics.shadow, 1.1);

    const crisp = resolveWebGlassConfig({ preset: 'crisp', tint: 0.44 });
    assert.equal(crisp.effect, 'liquid');
    assert.equal(crisp.blur, 0);
    assert.equal(crisp.tint, 0.44);
    assert.equal(crisp.optics.bevel, 0.52);
});

test('mergeGlassOptics merges nested dark overrides without mutating inputs', () => {
    const base = resolveWebGlassConfig({ preset: 'ios27' }).optics;
    const merged = mergeGlassOptics(base, { shadow: 0.4, dark: { borderAlpha: 0.25 } });
    assert.equal(merged?.shadow, 0.4);
    assert.equal(merged?.dark?.borderAlpha, 0.25);
    assert.equal(merged?.dark?.tintColor, base.dark?.tintColor);
    assert.equal(base.shadow, 0.85);
});
