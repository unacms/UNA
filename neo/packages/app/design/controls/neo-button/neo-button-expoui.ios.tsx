/**
 * SwiftUI NeoButton (`@expo/ui/swift-ui`). Glyphs are Lucide template assets
 * (`Lucide/<kebab>`) or SF Symbols per `iosIconSource`; icon-like custom
 * content (header logo) is hosted in the label via `RNHostView`.
 * Label is framed to `controlSizes` height because SwiftUI hugs ~34pt at
 * `.regular`. Host `matchContents` is mount-only — never toggle it live.
 */

import { StyleSheet, View } from 'react-native';
import { useResolveClassNames } from 'uniwind';
import { isValidElement, type ComponentProps, type ReactElement } from 'react';
import { Host, Button, HStack, Image, ProgressView, RNHostView, Text, ZStack, useNativeState } from '@expo/ui/swift-ui';
import {
    buttonStyle as buttonStyleModifier,
    controlSize as controlSizeModifier,
    buttonBorderShape as buttonBorderShapeModifier,
    tint as tintModifier,
    foregroundStyle,
    opacity as opacityModifier,
    accessibilityLabel as accessibilityLabelModifier,
    frame,
    font as fontModifier,
    symbolEffect,
    glassEffect,
    background,
    padding,
    resizable,
    shapes,
} from '@expo/ui/swift-ui/modifiers';
import { useThemeValue } from 'app/design/theme';
import { useIosStyleColors, useNativeTokenColor } from 'app/design/controls/neo-button/native-style-colors';
import { lucideAssetName } from 'app/lib/platform/lucide-assets';
import { toHexColor } from 'app/lib/platform/native-color';
import { useResolvedNeoButton, resolveScoped, parseNeoButtonAddon } from 'app/design/controls/neo-button/neo-button-resolver';
import { useFrozenHostSize, useNativeButtonPress, useRoundedRectangleRadius, wrapNativeButtonHost } from 'app/design/controls/neo-button/neo-button-expoui-host';
import { FeedbackHaptics, appSetting, findIconFromRemote } from 'app/lib/util';
import type { NeoButtonExpoUIConfig, NeoButtonExpoUIProps } from 'app/design/controls/neo-button/neo-button.types';
import { NATIVE_BUTTON_FONT_FAMILY, fontSizeFromClass, fontWeightFromClass } from 'app/design/controls/neo-button/native-font';
import { useNeoButtonColorScheme } from 'app/design/controls/neo-button/color-scheme-context';

type SwiftUIModifier = ReturnType<typeof frame>;
type FontParams = Parameters<typeof fontModifier>[0];
type SymbolEffectConfig = { effect: string; [key: string]: any };
type SFSymbol = NonNullable<ComponentProps<typeof Image>['systemName']>;

// SF Symbol names are lowercase dot-separated identifiers ('square.and.arrow.up').
const SF_SYMBOL_RE = /^[a-z0-9]+(\.[a-z0-9]+)*$/;

// NeoButton roles → SwiftUI ButtonRole. 'close' / 'confirm' have no SwiftUI
// counterpart and stay 'default'.
const SWIFTUI_ROLE: Record<string, 'cancel' | 'destructive'> = { cancel: 'cancel', destructive: 'destructive' };

// Style chrome around the label, per SwiftUI controlSize. Subtracted from
// theme height so the finished control lands on 28/36/44/52/64, not ~34pt.
const SWIFTUI_LABEL_VPAD: Record<string, number> = { mini: 3, small: 5, regular: 7, large: 15, extraLarge: 20 };

// Horizontal inset `.bordered` / `.borderedProminent` already put around the
// label, per SwiftUI controlSize (iOS 26/27 simulator, label edge to chrome
// edge). The theme `paddingX` (16 at regular) is topped up from here, so the
// label sits where the JS button puts it. extraLarge is not measured.
const SWIFTUI_BORDERED_HPAD: Record<string, number> = { mini: 10, small: 10, regular: 12, large: 20, extraLarge: 20 };

// Glyph point size comes from `neo_button.controlSizes.*.icon`, the value web
// and Android draw, so one setting sizes every platform. Web draws Lucide on
// its full 24-unit viewBox; the iOS template assets are trimmed to `1 1 22 22`
// (apps/expo/plugins/with-lucide-assets.js), so a 22/24 frame draws the same
// glyph at the same stroke width.
const LUCIDE_ASSET_SCALE = 22 / 24;
// SF Symbols: `Image size` is a font point size, and SF glyphs ink more of it
// than Lucide does of its viewBox. Measured on the iOS 26 simulator against
// web Lucide at the same `icon` value: plus 0.82, person.badge.plus 0.84,
// magnifyingglass 0.87, arrow.right 0.74 (SF arrows run wide).
const SF_SYMBOL_SCALE = 0.83;

const isNativeColor = (color: unknown): color is string =>
    typeof color === 'string' && color.length > 0 && !color.includes('var(');

function resolveIosStyleColors(
    style: string,
    explicitTint: unknown,
    selected: boolean,
    raw: any,
    fallbackTint: unknown,
): { tint: string | null; foreground: string | null } {
    // Unselected glass: no hex at all. SwiftUI `.glass` tints the *label*
    // when you set `.tint()`, so a resting `#27272a` / `#dbeafe` pins ink
    // and kills the invert over dark content behind the capsule.
    if (style === 'glass' && !selected && !isNativeColor(explicitTint)) {
        return { tint: null, foreground: null };
    }
    const fromTheme = isNativeColor(raw)
        ? { tint: raw }
        : (raw && typeof raw === 'object' ? raw : {});
    if (isNativeColor(explicitTint) && !(style === 'glass' && selected)) {
        return { tint: explicitTint, foreground: null };
    }
    return {
        tint: isNativeColor(fromTheme.tint) ? fromTheme.tint
            : (isNativeColor(fallbackTint) ? fallbackTint : null),
        foreground: isNativeColor(fromTheme.foreground) ? fromTheme.foreground : null,
    };
}

type IosStyleColors = { tint?: string; foreground?: string };

/** Counter badges match the JS `CounterIndicator`: `primary` is an alert count. */
const ADDON_PALETTE = { tint: 'bg-accent', foreground: 'text-accent-foreground' };
const ADDON_PRIMARY_PALETTE = { tint: 'bg-destructive', foreground: 'text-destructive-foreground' };
/**
 * Soft fill behind a badge on selected glass, whose wash already carries the
 * accent: the foreground token at low alpha (applied here, so no extra class).
 */
const ADDON_WASH = 'bg-foreground';
const ADDON_WASH_ALPHA = 0.1;

/**
 * Counter badge (`addon`) beside the label, colored from theme tokens. Its own
 * component so plain buttons resolve none of these colors. On selected glass
 * the text follows the label (`labelColor`) over a soft wash.
 */
function AddonBadge({ text, variant, palette, labelColor, onSelectedGlass }: {
    text: string;
    variant?: string;
    palette?: unknown;
    labelColor?: string | null;
    onSelectedGlass: boolean;
}) {
    const regular = useIosStyleColors(palette ?? ADDON_PALETTE) as IosStyleColors | undefined;
    const primary = useIosStyleColors(ADDON_PRIMARY_PALETTE) as IosStyleColors | undefined;
    const washBase = useNativeTokenColor(ADDON_WASH);
    const wash = washBase ? toHexColor(washBase, ADDON_WASH_ALPHA) ?? undefined : undefined;
    const isPrimary = variant === 'primary';
    const ink = isPrimary ? primary?.foreground : (labelColor || regular?.foreground);
    const fill = isPrimary ? primary?.tint : (onSelectedGlass ? wash : regular?.tint);
    return (
        <Text
            modifiers={[
                fontModifier({ size: 11, weight: 'semibold' }),
                ...(ink ? [foregroundStyle(ink)] : []),
                padding({ horizontal: 6, vertical: 1 }),
                ...(fill ? [background(fill, shapes.capsule())] : []),
            ]}
        >
            {text}
        </Text>
    );
}

function normalizeSymbolEffect(raw: any): SymbolEffectConfig | false | null {
    if (raw === false) return false;
    if (typeof raw === 'string') return { effect: raw };
    if (raw && typeof raw === 'object' && typeof raw.effect === 'string') return raw;
    return null;
}

function parseIosSymbol(mapped: any): { name: string; effect: SymbolEffectConfig | false | null; options: any } | null {
    if (typeof mapped === 'string') {
        return SF_SYMBOL_RE.test(mapped) ? { name: mapped, effect: null, options: null } : null;
    }
    if (mapped && typeof mapped === 'object' && typeof mapped.name === 'string' && SF_SYMBOL_RE.test(mapped.name)) {
        return {
            name: mapped.name,
            effect: mapped.effect === undefined ? null : normalizeSymbolEffect(mapped.effect),
            options: mapped.options || null,
        };
    }
    return null;
}

type IosGlyph =
    | { kind: 'sf'; name: string; effect: SymbolEffectConfig | false | null; options: any }
    | { kind: 'asset'; name: string };

/**
 * `expo_ui.iosIconSource: 'lucide'` prefers the generated `Lucide/<kebab>`
 * template asset, `'sf'` the `iosSymbols` SF Symbol; each falls back to the
 * other. SF names (`systemImage`) never match a Lucide asset, so they stay SF.
 */
function resolveIosGlyph(rawImage: unknown, config?: NeoButtonExpoUIConfig): IosGlyph | null {
    if (typeof rawImage !== 'string' || rawImage === '') return null;
    const lucideName = findIconFromRemote(rawImage);
    const symbol = parseIosSymbol(config?.iosSymbols?.[lucideName] || lucideName);
    const sf: IosGlyph | null = symbol ? { kind: 'sf', ...symbol } : null;
    const assetName = lucideAssetName(lucideName);
    const asset: IosGlyph | null = assetName ? { kind: 'asset', name: assetName } : null;
    return appSetting('theme', 'expo_ui', 'iosIconSource') === 'sf' ? (sf ?? asset) : (asset ?? sf);
}

export function getNativeIcon(rawImage: unknown, config?: NeoButtonExpoUIConfig): string | null {
    return resolveIosGlyph(rawImage, config)?.name ?? null;
}

/** Icon-like custom content (logo, avatar) renders inside the SwiftUI label via RNHostView. */
export const hostsCustomContent = true;

const HOSTED_CONTENT_STYLE = StyleSheet.create({
    box: { alignItems: 'center', justifyContent: 'center' },
}).box;

/** Hosted content in the Host size cache's key: the element's type and its plain props. */
function hostedContentKey(element: ReactElement | null): string {
    if (!element) return '';
    const type = element.type as string | { displayName?: string; name?: string };
    const name = typeof type === 'string' ? type : (type?.displayName || type?.name || 'custom');
    const props = Object.entries((element.props ?? {}) as Record<string, unknown>)
        .filter(([, value]) => value == null || ['string', 'number', 'boolean'].includes(typeof value))
        .map(([key, value]) => `${key}=${String(value)}`)
        .join(',');
    return `${name}(${props})`;
}

export function NeoButtonExpoUI(props: NeoButtonExpoUIProps) {
    // A surface with its own brightness (header on a coloured band): see color-scheme-context.
    const colorScheme = useNeoButtonColorScheme();
    const {
        role, style, buttonStyle, controlSize, borderShape, tint,
        label, title, loadingLabel, image, systemImage, imagePlacement,
        disabled = false, loading = false, selected = false, addon,
        haptics, onPress, onPressIn,
        width, align,
        accessibilityLabel, alt, accessibilityRole,
        hitarea, hitSlop,
        className, classNames,
        children, contentInsets,
        nativeConfig,
    } = props;

    const resolved = useResolvedNeoButton({
        role, style, buttonStyle, controlSize, borderShape, tint,
        image: image ?? systemImage, systemImage,
        imagePlacement, align, width, disabled, haptics,
    });
    const mapping = resolved.nativeMapping;
    const cornerRadius = useRoundedRectangleRadius(resolved.borderShape, resolved.rounded);
    const fill = resolved.width === 'fill';

    // `className` styles the Host (the surface); `classNames.root` goes on the
    // outer wrapper so self-* / flex-* / margins reach the parent's layout.
    // Sizing decisions read both.
    const hostClassStyle = useResolveClassNames(className || '');
    const rootClassStyle = useResolveClassNames(classNames?.root || '');
    const flatHost = StyleSheet.flatten([hostClassStyle, rootClassStyle]) || {};

    // Busy keeps the label laid out (hidden under the spinner) so the width holds; `loadingLabel`
    // only names the busy button for VoiceOver, as on the JS button.
    const effectiveLabel = label ?? title ?? '';
    const busyName = loading && loadingLabel != null && loadingLabel !== '' ? String(loadingLabel) : undefined;
    // Prominent styles are tinted `bg-primary`, so their label and spinner are `text-primary-foreground`.
    const prominentForeground = useNativeTokenColor('text-primary-foreground');

    const glyph = resolveIosGlyph(systemImage ?? image, nativeConfig);
    const sfSymbol = glyph?.kind === 'sf' ? glyph.name : undefined;
    const assetName = glyph?.kind === 'asset' ? glyph.name : undefined;
    // Icon-like custom content (header logo, avatar): children, or an element `image`.
    const customContent = glyph
        ? null
        : (isValidElement(children) ? children : (isValidElement(image) ? image : null));
    const isIconOnly = !!glyph && !effectiveLabel;
    const isCustomOnly = !!customContent && !effectiveLabel;
    const pinToSquare = isIconOnly && resolved.aspectSquare;
    // A circle around custom content (header avatar) is square too, like the JS
    // button's fixed `aspectSquare` box: no `paddingX` beside it.
    const pinCustomToSquare = isCustomOnly && resolved.aspectSquare;
    // Own width for every icon-only control. Capsule keeps JS paddingX so
    // bordered chrome is not clipped to the plus glyph (composer Plus).
    const rnOwnsWidth = isIconOnly || pinCustomToSquare || fill
        || flatHost.width != null || flatHost.flexGrow != null
        || flatHost.flex != null || flatHost.flexBasis != null;
    // Always pin Host height to controlSizes so icon-only and labelled
    // buttons share one baseline (matchContents hugs SwiftUI chrome).
    const rnOwnsHeight = true;
    const defaultSymbolEffect = normalizeSymbolEffect(
        resolveScoped(nativeConfig?.iosSymbolEffect, resolved.env),
    );
    const sfEffect = glyph?.kind === 'sf' ? glyph.effect : null;
    const iconEffect = sfEffect === false ? null : (sfEffect || defaultSymbolEffect);
    const symbolTrigger = useNativeState(0);
    const nativeLabel = String(
        effectiveLabel
        || accessibilityLabel
        || alt
        || (sfSymbol ? sfSymbol.split('.')[0] : '')
        || (assetName ? assetName.slice(assetName.indexOf('/') + 1) : ''),
    );
    const nativeControlSize =
        nativeConfig?.iosControlSize?.[resolved.controlSize] ?? mapping.controlSize;

    // `expo_ui.button.iosIconSize` (a number, or scoped per controlSize) pins
    // the iOS point size; unset, it follows `resolved.iconSize` like web.
    const iosIconSizeOverride = resolveScoped(nativeConfig?.iosIconSize, resolved.env);
    const nativeIconSize = typeof iosIconSizeOverride === 'number'
        ? iosIconSizeOverride
        : resolved.iconSize * (sfSymbol ? SF_SYMBOL_SCALE : LUCIDE_ASSET_SCALE);

    const vPad = SWIFTUI_LABEL_VPAD[nativeControlSize] ?? SWIFTUI_LABEL_VPAD.regular!;
    const isSelectedGlass = resolved.style === 'glass' && !!selected;
    const targetHeight = (rnOwnsHeight
        && [flatHost.height, flatHost.minHeight].find((v) => typeof v === 'number'))
        || resolved.height;
    const iconHostWidth = pinCustomToSquare
        ? targetHeight
        : !isIconOnly
        ? null
        : (pinToSquare
            ? targetHeight
            : Math.max(targetHeight, (resolved.paddingX ?? 0) * 2 + (resolved.iconSize ?? 0)));
    // JS NeoButton stretches when classNames.root has w-full/flex. Host with
    // width="auto" used alignSelf:flex-start and collapsed to 0.
    const fillWrapper = fill || (rnOwnsWidth && iconHostWidth == null);
    const labelFrameHeight = Math.max(resolved.iconSize, targetHeight - vPad * 2);

    // FrameModifier drops min/max when `height` is set — use minHeight/maxHeight
    // so fill can also set maxWidth: Infinity on the label (not the Button).
    const fillAlignment =
        resolved.align === 'start' ? 'leading'
        : resolved.align === 'end' ? 'trailing'
        : 'center';
    const labelModifiers: SwiftUIModifier[] = [];
    if (isIconOnly) {
        labelModifiers.push(frame({
            width: borderShape === 'circle'
                ? labelFrameHeight
                : Math.max(Math.round(resolved.iconSize * 1.5), labelFrameHeight),
            height: labelFrameHeight,
        }));
    } else {
        const labelFrame: Parameters<typeof frame>[0] = {
            minHeight: labelFrameHeight,
            maxHeight: labelFrameHeight,
        };
        if (rnOwnsWidth) {
            labelFrame.maxWidth = Infinity;
            labelFrame.alignment = fillAlignment;
        }
        labelModifiers.push(frame(labelFrame));
    }
    // Glass uses `.plain` + `glassEffect` in both states so selected
    // does not remount or swap chrome. Pad once — same capsule either way.
    const isGlass = resolved.style === 'glass';
    // `contentInsets.x` sizes the capsule around custom content (logo: 32pt
    // mark + 2×6 = a 44pt circle at `regular`), like the JS path.
    const customInsetX = customContent && contentInsets && typeof contentInsets === 'object'
        && typeof contentInsets.x === 'number' ? contentInsets.x : null;
    if (isGlass) {
        labelModifiers.push(padding({
            horizontal: customInsetX ?? (pinCustomToSquare ? 0 : (resolved.paddingX ?? 12)),
            vertical: vPad,
        }));
    }

    // Bordered chrome: top SwiftUI's own label inset up to the theme
    // `paddingX` (or the button's `contentInsets`), like the JS button.
    const hasBorderedChrome = mapping.buttonStyle === 'bordered' || mapping.buttonStyle === 'borderedProminent';
    if (!isGlass && hasBorderedChrome && effectiveLabel && !isIconOnly && !isCustomOnly) {
        const insets = typeof contentInsets === 'string'
            ? resolved.contentInsets?.[contentInsets]
            : (contentInsets && typeof contentInsets === 'object' ? contentInsets : null);
        const nativeInset = SWIFTUI_BORDERED_HPAD[nativeControlSize] ?? SWIFTUI_BORDERED_HPAD.regular!;
        const leading = Math.max(0, (insets?.left ?? resolved.paddingX ?? nativeInset) - nativeInset);
        const trailing = Math.max(0, (insets?.right ?? resolved.paddingX ?? nativeInset) - nativeInset);
        if (leading || trailing) labelModifiers.push(padding({ leading, trailing }));
    }

    const tintMap = nativeConfig?.iosTint;
    const fallbackTint = useThemeValue(tintMap?.default ?? tintMap, tintMap?.dark);
    const styleColorMap = nativeConfig?.iosColors?.[resolved.style];
    const stylePalette = (selected ? styleColorMap?.selected : null) || styleColorMap;
    const styleRaw = useIosStyleColors(stylePalette);
    const styleColors = resolved.role === 'destructive'
        ? { tint: null, foreground: null }
        : resolveIosStyleColors(resolved.style, mapping.tint, !!selected, styleRaw, fallbackTint);
    const tintValue = styleColors.tint;
    const foregroundValue = styleColors.foreground;
    // `.tint()` on `.glass` paints the label. Tinted liquid glass is
    // `.plain` + `glassEffect`. Keep that recipe for resting *and*
    // selected so Host/matchContents never remount on tab switch.
    const nativeButtonStyle = isGlass ? 'plain' : mapping.buttonStyle;
    const addonMeta = parseNeoButtonAddon(addon);

    // Size comes from `controlSizes.*.font` (`text-sm` …). Weight comes from
    // style text classes (`font-medium` on glass). Family is the app font
    // (Inter …), like the JS button; SF Pro when the app font is 'system'.
    // `iosFont` overrides all three.
    // Previously a null `iosFont` skipped the modifier entirely, so SwiftUI
    // ignored theme type and subtabs looked unstyled.
    const iosFont = resolveScoped(nativeConfig?.iosFont, resolved.env);
    const textState = selected ? 'pressedToggle' : 'default';
    const textCls = typeof resolved.textCls === 'function' ? resolved.textCls(textState) : '';
    const fontParams: FontParams = {};
    if (iosFont && typeof iosFont === 'object') {
        if (typeof iosFont.family === 'string' && iosFont.family) {
            fontParams.family = iosFont.family;
        }
        if (iosFont.weight) fontParams.weight = iosFont.weight;
        if (iosFont.design) fontParams.design = iosFont.design;
        if (iosFont.textStyle) fontParams.textStyle = iosFont.textStyle;
        if (typeof iosFont.size === 'number') fontParams.size = iosFont.size;
    }
    if (!fontParams.family && NATIVE_BUTTON_FONT_FAMILY) {
        fontParams.family = NATIVE_BUTTON_FONT_FAMILY;
    }
    if (fontParams.size == null) {
        fontParams.size = fontSizeFromClass(resolved.fontCls, nativeControlSize);
    }
    if (!fontParams.weight) {
        fontParams.weight = fontWeightFromClass(`${resolved.fontCls || ''} ${textCls || ''}`) || 'medium';
    }

    const textModifiers = [fontModifier(fontParams)];
    if (foregroundValue) textModifiers.push(foregroundStyle(foregroundValue));

    const frozen = useFrozenHostSize({
        // Do not key on selected / tint — that remounts Host and the
        // capsule flashes at 0 before matchContents measures.
        contentKey: [
            nativeLabel, sfSymbol || assetName || hostedContentKey(customContent), nativeControlSize, targetHeight,
            mapping.buttonStyle, borderShape || '', 'host-fit-v6',
            typeof contentInsets === 'object' ? JSON.stringify(contentInsets) : String(contentInsets ?? ''),
            String(resolved.paddingX ?? ''), String(resolved.labelGap ?? ''),
            fontParams.family || '', fontParams.weight || '', String(fontParams.size ?? ''), String(nativeIconSize),
            addonMeta?.text || '',
        ].join('|'),
        rnOwnsWidth,
        rnOwnsHeight,
    });

    const modifiers: SwiftUIModifier[] = [
        buttonStyleModifier(nativeButtonStyle as Parameters<typeof buttonStyleModifier>[0]),
        controlSizeModifier(nativeControlSize),
    ];

    // A rounded rectangle takes the theme's radius for its size, like the JS button.
    if (borderShape === 'rectangle') {
        modifiers.push(buttonBorderShapeModifier('roundedRectangle', 0));
    } else if (cornerRadius != null) {
        modifiers.push(buttonBorderShapeModifier('roundedRectangle', cornerRadius));
    } else if (borderShape) {
        modifiers.push(buttonBorderShapeModifier(mapping.buttonBorderShape as Parameters<typeof buttonBorderShapeModifier>[0]));
    }

    if (isGlass) {
        modifiers.push(glassEffect({
            glass: {
                variant: 'regular',
                interactive: true,
                ...(isSelectedGlass && tintValue ? { tint: tintValue } : {}),
            },
            shape: borderShape === 'circle' ? 'circle' : 'capsule',
        }));
    } else if (tintValue) {
        modifiers.push(tintModifier(tintValue));
    }
    if (foregroundValue) labelModifiers.push(foregroundStyle(foregroundValue));
    if (busyName) modifiers.push(accessibilityLabelModifier(busyName));
    else if ((isIconOnly || isCustomOnly) && nativeLabel) modifiers.push(accessibilityLabelModifier(nativeLabel));
    // Do not use SwiftUI `disabled` — it changes intrinsic layout when the
    // control toggles. Fade + block presses on the RN wrapper instead.
    if (iconHostWidth != null) {
        modifiers.push(frame({ width: iconHostWidth, height: targetHeight }));
    } else if (rnOwnsWidth) {
        modifiers.push(frame({
            minHeight: targetHeight,
            maxHeight: targetHeight,
            maxWidth: Infinity,
            alignment: fillAlignment,
        }));
    } else {
        modifiers.push(frame({ height: targetHeight, alignment: 'center' }));
    }

    // The wrapper fires `onPress` on release, so a scroll that starts on the
    // button cancels it. `onPressIn` is the touch-down opt-in: on its own (or
    // as the same handler as `onPress`) it is the action, fired once on
    // touch-down; a different `onPressIn` runs alongside, like the JS button.
    // The Host's own press only counts without a touch (VoiceOver).
    const pressInOnly = !!onPressIn && (!onPress || onPressIn === onPress);
    const action = onPress || onPressIn;
    const firePress = action && !disabled && !loading
        ? () => {
              if (sfSymbol && iconEffect) symbolTrigger.set(symbolTrigger.get() + 1);
              if (resolved.haptics) FeedbackHaptics(resolved.haptics);
              action();
          }
        : undefined;
    const { press, hostPress, touchHandlers } = useNativeButtonPress(firePress, pressInOnly);

    const imageModifiers = (sfSymbol && iconEffect)
        ? [symbolEffect(iconEffect as Parameters<typeof symbolEffect>[0], {
            value: symbolTrigger,
            options: (glyph?.kind === 'sf' && glyph.options) || { repeat: 'nonRepeating' },
        })]
        : undefined;

    // One glyph node for leading/trailing placement. Lucide assets are template
    // images: SwiftUI tints them like SF Symbols (glass label vibrancy, selected
    // `foregroundValue`) and the system caches the rasterized vector.
    const glyphView = sfSymbol ? (
        <Image systemName={sfSymbol as SFSymbol} size={nativeIconSize} color={foregroundValue || undefined} modifiers={imageModifiers} />
    ) : assetName ? (
        <Image
            assetName={assetName}
            color={foregroundValue || undefined}
            modifiers={[resizable(), frame({ width: nativeIconSize, height: nativeIconSize })]}
        />
    ) : customContent ? (
        <RNHostView matchContents>
            <View collapsable={false} pointerEvents="none" style={HOSTED_CONTENT_STYLE}>
                {customContent}
            </View>
        </RNHostView>
    ) : null;

    const addonView = addonMeta ? (
        <AddonBadge
            text={addonMeta.text}
            variant={addonMeta.variant}
            palette={nativeConfig?.iosColors?.glass?.selected}
            labelColor={foregroundValue}
            onSelectedGlass={isSelectedGlass}
        />
    ) : null;

    const labelContent = (
        <>
            {resolved.imagePlacement !== 'trailing' ? glyphView : null}
            {!isIconOnly && !isCustomOnly ? (
                <Text modifiers={textModifiers.length ? textModifiers : undefined}>
                    {nativeLabel}
                </Text>
            ) : null}
            {resolved.imagePlacement === 'trailing' ? glyphView : null}
            {addonView}
        </>
    );
    // A button that passes `loading` at all keeps the ZStack in both states, so turning busy
    // on and off never remounts its label. The spinner takes the label's colour.
    const busyCapable = props.loading !== undefined;
    const spinnerColor = (foregroundValue
        || (mapping.buttonStyle === 'borderedProminent' || resolved.style === 'glassProminent' ? prominentForeground : undefined)) as string | undefined;

    const host = (
        <Host
            colorScheme={colorScheme ?? undefined}
            matchContents={{
                horizontal: !rnOwnsWidth && !frozen.pinnedWidth,
                vertical: !rnOwnsHeight && !frozen.pinnedHeight,
            }}
            onLayoutContent={frozen.onLayoutContent}
            // `container` still applies keyboard safe area — Host box grows
            // and the visible control sits above it. `all` = Yoga size == chrome.
            ignoreSafeArea="all"
            // @ts-expect-error Not in HostProps, but Host spreads the rest onto its native view.
            collapsable={false}
            style={[
                hostClassStyle,
                {
                    height: targetHeight,
                    opacity: (disabled || loading) ? 0.6 : 1,
                },
                iconHostWidth != null ? { width: iconHostWidth } : null,
                fillWrapper ? { width: '100%' } : null,
                frozen.style,
            ]}
        >
            <Button
                role={SWIFTUI_ROLE[resolved.role]}
                onPress={hostPress}
                modifiers={modifiers}
            >
                {busyCapable ? (
                    // Busy keeps the size: the label stays laid out but invisible, the spinner centred over it.
                    <ZStack>
                        <HStack spacing={resolved.labelGap} modifiers={loading ? [...labelModifiers, opacityModifier(0)] : labelModifiers}>
                            {labelContent}
                        </HStack>
                        {loading ? (
                            <ProgressView modifiers={spinnerColor ? [tintModifier(spinnerColor)] : undefined} />
                        ) : null}
                    </ZStack>
                ) : (
                    <HStack spacing={resolved.labelGap} modifiers={labelModifiers}>
                        {labelContent}
                    </HStack>
                )}
            </Button>
        </Host>
    );

    return wrapNativeButtonHost(host, {
        hitSlop: hitarea === false ? 0 : (hitSlop ?? resolved.hitSlop),
        fill: fillWrapper,
        height: targetHeight,
        width: iconHostWidth,
        // Keyed on the handler, not `disabled`, so toggling disabled never swaps the wrapper (Host remount).
        onPress: onPress && !pressInOnly ? press : undefined,
        onPressIn: pressInOnly ? press : onPressIn,
        touchHandlers,
        disabled: disabled || loading,
        rootStyle: rootClassStyle,
        accessibilityRole,
        accessibilityLabel: accessibilityRole ? nativeLabel : undefined,
    });
}
