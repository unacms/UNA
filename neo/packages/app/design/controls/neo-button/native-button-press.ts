const PRESS_LOCK_MS = 400;
// A target can disappear without delivering the end of a touch.
const TOUCH_STALE_MS = 10_000;

/** Coordinate the RN wrapper and its native button for one mounted control. */
export function createNativePressGate(android: boolean) {
    let lockedUntil = 0;
    let hostBlockedUntil = 0;
    let actedOnStart = false;
    let consumeRelease = false;

    function end(now: number) {
        hostBlockedUntil = now + PRESS_LOCK_MS;
        actedOnStart = false;
        consumeRelease = false;
    }

    return {
        start(now: number) {
            // Pressability can grant the responder before onTouchStart arrives.
            actedOnStart = actedOnStart && now < lockedUntil;
            consumeRelease = false;
            hostBlockedUntil = now + TOUCH_STALE_MS;
        },
        end,
        cancel(now: number) {
            if (!android) {
                end(now);
                return;
            }
            // Compose takes over on touch-down. If onPressIn already acted,
            // consume its trailing click even after the tap lock expires.
            consumeRelease = actedOnStart;
            hostBlockedUntil = actedOnStart ? now + TOUCH_STALE_MS : 0;
            actedOnStart = false;
        },
        claim(source: 'pressIn' | 'wrapper' | 'host', now: number) {
            if (source === 'host' && now < hostBlockedUntil) {
                if (consumeRelease) end(now);
                return false;
            }
            if (now < lockedUntil) return false;
            lockedUntil = now + PRESS_LOCK_MS;
            actedOnStart = source === 'pressIn';
            return true;
        },
    };
}
