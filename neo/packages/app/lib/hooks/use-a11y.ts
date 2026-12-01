import { useEffect, useState, useSyncExternalStore } from 'react';
import { AccessibilityInfo, Platform } from 'react-native';
import { useLayoutSettings, type ContrastPref, type MotionPref } from 'app/context/layout-settings';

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

/** Increase contrast options: `titleKey` names the option, `labelKey` the setting with it (the button's label). */
export const CONTRAST_ITEMS: ReadonlyArray<{ id: ContrastPref; titleKey: string; labelKey: string; icon: string }> = [
    { id: 'auto', titleKey: 'a11y_option_system', labelKey: 'a11y_contrast_auto', icon: 'Contrast' },
    { id: 'more', titleKey: 'a11y_option_on', labelKey: 'a11y_contrast_more', icon: 'Contrast' },
    { id: 'standard', titleKey: 'a11y_option_off', labelKey: 'a11y_contrast_standard', icon: 'Contrast' },
];

/** Reduce motion options, as CONTRAST_ITEMS. */
export const MOTION_ITEMS: ReadonlyArray<{ id: MotionPref; titleKey: string; labelKey: string; icon: string }> = [
    { id: 'auto', titleKey: 'a11y_option_system', labelKey: 'a11y_motion_auto', icon: 'Activity' },
    { id: 'reduce', titleKey: 'a11y_option_on', labelKey: 'a11y_motion_reduce', icon: 'Activity' },
];
