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
