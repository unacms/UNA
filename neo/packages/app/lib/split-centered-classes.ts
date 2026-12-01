import type { InsetTier } from './page-inset';

export const SPLIT_CENTERED_DEFAULTS = {
    padding: 'p-4 sm:p-6 lg:p-12',
    gap: 'gap-6 lg:gap-12',
    columnGap: 'gap-6',
} as const;

export type SplitCenteredPageClasses = {
    contentWidth?: string;
    padding?: string;
    paddingTiers?: boolean | InsetTier[];
    gap?: string;
};

export type SplitCenteredConfigOverrides = {
    padding?: unknown;
    gap?: unknown;
};

export type SplitCenteredLayoutClasses = {
    contentWidth: string;
    padding: string;
    paddingTiers: boolean | InsetTier[];
    gap: string;
    columnGap: string;
};

/**
 * Resolve padding, inset tiers, and gap for `PageLayoutSplitCentered`.
 * Keeps the centered layout's defaults when the page config leaves `padding` / `gap` unset,
 * while letting explicit page settings (including `false` or `[]`) override them.
 */
export function resolveSplitCenteredLayoutClasses(options: {
    pageConfig?: SplitCenteredConfigOverrides | null;
    layoutPaddingTiers?: unknown;
    pageClasses?: SplitCenteredPageClasses;
    fallbackContentWidth: string;
    computePadding?: (tiers: unknown) => string;
    computeGap?: (tiers: unknown) => string;
    getSidePaddingTiers: (classes: string) => boolean | InsetTier[];
}): SplitCenteredLayoutClasses {
    const {
        pageConfig,
        layoutPaddingTiers,
        pageClasses,
        fallbackContentWidth,
        computePadding,
        computeGap,
        getSidePaddingTiers,
    } = options;

    const explicitPadding = pageConfig?.padding !== undefined ? pageConfig.padding : layoutPaddingTiers;
    const hasExplicitPadding = explicitPadding !== undefined;
    const hasExplicitGap = pageConfig?.gap !== undefined;

    let padding: string;
    let paddingTiers: boolean | InsetTier[];
    if (hasExplicitPadding) {
        if (explicitPadding === false) {
            padding = '';
            paddingTiers = false;
        } else {
            padding = pageClasses?.padding ?? (computePadding ? computePadding(explicitPadding) : '');
            paddingTiers = pageClasses?.paddingTiers ?? getSidePaddingTiers(padding);
        }
    } else {
        padding = SPLIT_CENTERED_DEFAULTS.padding;
        paddingTiers = getSidePaddingTiers(padding);
    }

    let gap: string;
    if (!hasExplicitGap) {
        gap = SPLIT_CENTERED_DEFAULTS.gap;
    } else if (pageConfig?.gap === false) {
        gap = '';
    } else if (pageClasses?.gap !== undefined) {
        gap = pageClasses.gap;
    } else {
        gap = computeGap ? computeGap(pageConfig?.gap) : '';
    }

    const columnGap = hasExplicitGap ? gap : SPLIT_CENTERED_DEFAULTS.columnGap;
    const contentWidth = pageClasses?.contentWidth || fallbackContentWidth;

    return { contentWidth, padding, paddingTiers, gap, columnGap };
}
