import { useCallback, useEffect, useMemo, useRef } from 'react';
import { useAnimatedValue } from 'app/lib/hooks/use-animated-value';
import { AccessibilityInfo, Animated } from 'react-native';
import { nativeDriver } from 'app/lib/platform/animation';
import type { PulseOnceOptions } from './use-pulse-once.types';
import { useLayoutSettingsStore } from 'app/context/layout-settings';

/**
 * Reduce motion: the app's Accessibility setting when it is On, else the system's; a failed or missing lookup counts
 * as off. Kept out of the hook: React Compiler can't compile a conditional inside try/catch.
 */
async function prefersReducedMotion(): Promise<boolean> {
    const motion = useLayoutSettingsStore.getState().layoutSettings?.motion;
    if (motion === 'reduce' || motion === 'full') return motion === 'reduce';
    try {
        return AccessibilityInfo.isReduceMotionEnabled ? await AccessibilityInfo.isReduceMotionEnabled() : false;
    } catch {
        return false;
    }
}

/**
 * Parameters:
 * - pulseDurationMs: duration of ONE pulse (down-up), default 3000ms
 * - pulses: how many times to pulse (integer >= 1), default 1
 * - minOpacity: the "depth" of the pulse (0..1), default 0.5
 * - autoStart: automatically start animation on mount, default true
 * - respectReducedMotion: respect system "reduce motion" accessibility setting, default true
 * - onEnd: callback after all pulses are finished
 */
export function usePulseOne({
    pulseDurationMs = 3000,
    pulses = 1,
    minOpacity = 0.5,
    autoStart = true,
    respectReducedMotion = true,
    onEnd,
}: PulseOnceOptions = {}) {
    const opacity = useAnimatedValue(1);
    const runningRef = useRef<Animated.CompositeAnimation | null>(null); // currently running animation, for cleanup on unmount

    // One pulse: 1 -> minOpacity -> 1
    const onePulse = useMemo(() => {
        const down = Math.max(1, Math.floor(pulseDurationMs / 2));
        const up = Math.max(1, pulseDurationMs - down);
        return Animated.sequence([
            Animated.timing(opacity, { toValue: minOpacity, duration: down, useNativeDriver: nativeDriver }),
            Animated.timing(opacity, { toValue: 1, duration: up, useNativeDriver: nativeDriver }),
        ]);
    }, [opacity, pulseDurationMs, minOpacity]);

    const buildAnimation = useCallback(() => {
        if (pulses <= 1) return onePulse;
        // Run onePulse N times
        return Animated.loop(onePulse, { iterations: pulses });
    }, [onePulse, pulses]);

    const start = useCallback(async () => {
        // If 0 pulses, simply finish immediately
        if (!pulses || pulses < 1) {
            opacity.setValue(1);
            onEnd && onEnd();
            return;
        }

        if (respectReducedMotion && (await prefersReducedMotion())) {
            opacity.setValue(1);
            onEnd && onEnd();
            return;
        }

        const anim = buildAnimation();
        runningRef.current = anim;
        anim.start(({ finished }) => {
            if (finished && onEnd) onEnd();
        });
    }, [pulses, opacity, respectReducedMotion, buildAnimation, onEnd]);

    useEffect(() => {
        if (autoStart) start();
        return () => {
            // Stop animation when unmounting
            if (runningRef.current?.stop) runningRef.current.stop();
            opacity.stopAnimation();
        };
    }, [autoStart, start, opacity]);

    const reset = useCallback(() => {
        if (runningRef.current?.stop) runningRef.current.stop();
        opacity.setValue(1);
    }, [opacity]);

    return { animatedStyle: { opacity }, start, reset };
}
