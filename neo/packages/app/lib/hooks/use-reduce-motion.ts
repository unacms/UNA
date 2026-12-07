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

/** The system's setting alone, synchronous on web and null on native until the lookup answers. */
function useSystemReduceMotion(): boolean | null {
    const [reduce, setReduce] = useState<boolean | null>(() => {
        if (typeof window !== 'undefined' && typeof window.matchMedia === 'function') {
            return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        }
        return typeof AccessibilityInfo.isReduceMotionEnabled === 'function' ? null : false;
    });
    useEffect(() => {
        if (typeof window !== 'undefined' && typeof window.matchMedia === 'function') {
            const mql = window.matchMedia('(prefers-reduced-motion: reduce)');
            const onChange = (event: MediaQueryListEvent) => setReduce(!!event.matches);
            mql.addEventListener?.('change', onChange);
            return () => mql.removeEventListener?.('change', onChange);
        }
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
