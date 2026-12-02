import { useEffect, useState } from 'react';
import { AccessibilityInfo } from 'react-native';
import { useLayoutSettings } from 'app/context/layout-settings';

/**
 * Reduce motion: the app's Accessibility setting when it is on or off, else the system's (iOS Reduce Motion, Android
 * "Remove animations"), kept current.
 * Starts as false and switches once the lookup answers; a failed lookup counts as off.
 * Web code reads `prefers-reduced-motion` in CSS instead.
 */
export function useReduceMotion(): boolean {
    return useReduceMotionSetting() ?? false;
}

/**
 * The same setting, but null until the lookup answers: for motion that must not start before
 * it is known (one that plays once on mount). No lookup on this platform counts as off.
 */
export function useReduceMotionSetting(): boolean | null {
    const { motionPref } = useLayoutSettings();
    const system = useSystemReduceMotion();
    if (motionPref === 'reduce') return true;
    if (motionPref === 'full') return false;
    return system;
}

/** The system's setting alone, null until the lookup answers. */
function useSystemReduceMotion(): boolean | null {
    // No lookup on this platform: known (off) from the start.
    const [reduce, setReduce] = useState<boolean | null>(() => (typeof AccessibilityInfo.isReduceMotionEnabled === 'function' ? null : false));
    useEffect(() => {
        let alive = true;
        AccessibilityInfo.isReduceMotionEnabled?.()
            .then((value) => { if (alive) setReduce(!!value); })
            .catch(() => { if (alive) setReduce(false); });
        const subscription = AccessibilityInfo.addEventListener?.('reduceMotionChanged', (value: boolean) => setReduce(!!value));
        return () => {
            alive = false;
            subscription?.remove();
        };
    }, []);
    return reduce;
}
