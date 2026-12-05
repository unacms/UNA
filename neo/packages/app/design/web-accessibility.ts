/**
 * Maps React Native `accessibilityState` keys to their web ARIA counterparts
 * without overriding any explicit `aria-*` props already provided by the caller.
 */
export type WebAccessibilityState = {
    selected?: boolean;
    checked?: boolean | 'mixed';
    expanded?: boolean;
    disabled?: boolean;
    busy?: boolean;
};

const ACCESSIBILITY_STATE_TO_ARIA: ReadonlyArray<
    readonly [keyof WebAccessibilityState, string]
> = [
    ['selected', 'aria-selected'],
    ['checked', 'aria-checked'],
    ['expanded', 'aria-expanded'],
    ['disabled', 'aria-disabled'],
    ['busy', 'aria-busy'],
];

/**
 * Copies defined `accessibilityState` entries onto `domProps` as `aria-*` attributes,
 * preserving explicit `aria-*` props already on `domProps`.
 */
export function applyAccessibilityState(
    domProps: Record<string, unknown>,
    accessibilityState: WebAccessibilityState | null | undefined,
): Record<string, unknown> {
    if (!accessibilityState || typeof accessibilityState !== 'object') {
        return domProps;
    }

    for (const [stateKey, ariaKey] of ACCESSIBILITY_STATE_TO_ARIA) {
        const value = accessibilityState[stateKey];
        if (value !== undefined && domProps[ariaKey] == null) {
            domProps[ariaKey] = value;
        }
    }

    return domProps;
}

export type ExtractWebAccessibilityOptions = {
    alt?: string;
    childrenText?: string;
};

/**
 * Strips React Native accessibility props from a prop bag intended for a web DOM
 * element (such as `<a>`), mapping `accessibilityLabel`, `accessibilityRole`, and
 * `accessibilityState` to standard web attributes without overriding explicit ones.
 */
export function extractWebAccessibilityProps(
    props: Record<string, unknown>,
    options?: ExtractWebAccessibilityOptions,
): {
    domProps: Record<string, unknown>;
    accessibleLabel: string | undefined;
} {
    const {
        accessibilityRole,
        accessibilityLabel,
        accessibilityHint: _accessibilityHint,
        accessibilityElementsHidden: _accessibilityElementsHidden,
        accessibilityViewIsModal: _accessibilityViewIsModal,
        accessibilityLiveRegion: _accessibilityLiveRegion,
        accessibilityState,
        accessibilityValue: _accessibilityValue,
        accessibilityActions: _accessibilityActions,
        accessibilityDisabled: _accessibilityDisabled,
        importantForAccessibility: _importantForAccessibility,
        accessible: _accessible,
        'aria-label': ariaLabel,
        ...rest
    } = props;

    const domProps: Record<string, unknown> = { ...rest };

    if (typeof accessibilityRole === 'string' && accessibilityRole && domProps.role == null) {
        domProps.role = accessibilityRole;
    }

    if (accessibilityState && typeof accessibilityState === 'object') {
        applyAccessibilityState(domProps, accessibilityState as WebAccessibilityState);
    }

    const rawLabel =
        options?.alt ||
        (typeof ariaLabel === 'string' ? ariaLabel : undefined) ||
        (typeof accessibilityLabel === 'string' ? accessibilityLabel : undefined) ||
        options?.childrenText;

    return {
        domProps,
        accessibleLabel: rawLabel || undefined,
    };
}
