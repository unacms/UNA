import { useEffect, useState, useSyncExternalStore } from 'react';
import { AccessibilityInfo, Platform } from 'react-native';
import { useLayoutSettings, type ContrastPref } from 'app/context/layout-settings';
import { useReduceMotion } from 'app/lib/hooks/use-reduce-motion';

const isWeb = Platform.OS === 'web';
const MORE_CONTRAST_QUERY = '(prefers-contrast: more)';

function subscribeMoreContrastQuery(onChange: () => void) {
    if (typeof window === 'undefined' || !window.matchMedia) return () => {};
    const list = window.matchMedia(MORE_CONTRAST_QUERY);
    list.addEventListener?.('change', onChange);
    return () => list.removeEventListener?.('change', onChange);
}

const moreContrastQuery = () => (typeof window !== 'undefined' && !!window.matchMedia?.(MORE_CONTRAST_QUERY).matches);

/**
 * The system's "more contrast" setting, kept current: `prefers-contrast: more` on web, Increase Contrast on iOS
 * (darker system colours) and High contrast text on Android. False until known and where there is none.
 */
export function useSystemMoreContrast(): boolean {
    const web = useSyncExternalStore(subscribeMoreContrastQuery, moreContrastQuery, () => false);
    const [native, setNative] = useState(false);
    useEffect(() => {
        if (isWeb) return;
        let alive = true;
        const ios = Platform.OS === 'ios';
        const lookup = ios ? AccessibilityInfo.isDarkerSystemColorsEnabled : AccessibilityInfo.isHighTextContrastEnabled;
        lookup?.call(AccessibilityInfo)
            .then((value: boolean) => { if (alive) setNative(!!value); })
            .catch(() => {});
        const subscription = AccessibilityInfo.addEventListener?.(
            ios ? 'darkerSystemColorsChanged' : 'highTextContrastChanged',
            (value: boolean) => setNative(!!value),
        );
        return () => {
            alive = false;
            subscription?.remove();
        };
    }, []);
    return isWeb ? web : native;
}

/** Whether to draw with more contrast: the Accessibility setting, else (`auto`) the system's. */
export function resolveMoreContrast(pref: ContrastPref, system: boolean): boolean {
    if (pref === 'more') return true;
    if (pref === 'standard') return false;
    return system;
}

/** More contrast for this viewer (text fields take the ring that keeps 3:1). */
export function useMoreContrast(): boolean {
    const { contrastPref } = useLayoutSettings();
    const system = useSystemMoreContrast();
    return resolveMoreContrast(contrastPref, system);
}

/**
 * Increase contrast and Reduce motion are each On or Off. Until the viewer picks one, the choice shown is what the
 * system asks for (`auto`); picking saves it, Off included, so it wins over the system's setting from then on.
 * `titleKey` names the option, `labelKey` the setting with it (the button's label).
 */
export type A11yItem<T> = { id: T; titleKey: string; labelKey: string; icon: string };

export const CONTRAST_ITEMS: ReadonlyArray<A11yItem<'more' | 'standard'>> = [
    { id: 'more', titleKey: 'a11y_option_on', labelKey: 'a11y_contrast_more', icon: 'Contrast' },
    { id: 'standard', titleKey: 'a11y_option_off', labelKey: 'a11y_contrast_standard', icon: 'Contrast' },
];

export const MOTION_ITEMS: ReadonlyArray<A11yItem<'reduce' | 'full'>> = [
    { id: 'reduce', titleKey: 'a11y_option_on', labelKey: 'a11y_motion_reduce', icon: 'Activity' },
    { id: 'full', titleKey: 'a11y_option_off', labelKey: 'a11y_motion_full', icon: 'Activity' },
];

export const DENSITY_ITEMS: ReadonlyArray<A11yItem<'compact' | 'default'>> = [
    { id: 'compact', titleKey: 'a11y_option_on', labelKey: 'a11y_density_compact', icon: 'Rows3' },
    { id: 'default', titleKey: 'a11y_option_off', labelKey: 'a11y_density_default', icon: 'Rows3' },
];

/** The Increase contrast option that applies now (the saved choice, else the system's) and the item for it. */
export function useContrastChoice() {
    const { setContrast } = useLayoutSettings();
    const id = useMoreContrast() ? 'more' : 'standard';
    return { item: CONTRAST_ITEMS.find((option) => option.id === id)!, set: setContrast };
}

/** The Reduce motion option that applies now, as useContrastChoice. */
export function useMotionChoice() {
    const { setMotion } = useLayoutSettings();
    const id = useReduceMotion() ? 'reduce' : 'full';
    return { item: MOTION_ITEMS.find((option) => option.id === id)!, set: setMotion };
}

/** The Compact UI density option that applies now (`compact` or `default`). */
export function useDensityChoice() {
    const { densityPref, setDensity } = useLayoutSettings();
    const id = densityPref === 'compact' ? 'compact' : 'default';
    return { item: DENSITY_ITEMS.find((option) => option.id === id)!, set: setDensity };
}
