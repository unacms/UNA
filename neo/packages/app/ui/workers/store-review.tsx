import { useEffect, useRef } from 'react';
import { AppState } from 'react-native';
import { useCurrentUser } from 'app/context/user';
import emitter, { EVENTS } from 'app/context/emitter';
import { trackReviewEvent, isStoreReviewEnabled, storeReviewSessionGapMs } from 'app/lib/store-review';

/**
 * Counts sessions and published posts for the native store rating prompt (`store_review` settings).
 * A session = app start, or a return to foreground after `session_gap_min` in background.
 * Opened notifications are counted in components/units/notifications.js.
 */
export default function StoreReviewWorker() {
    const { currentUser } = useCurrentUser();
    const isLogged = !!currentUser && Number(currentUser.id) > 0;
    const countedRef = useRef(false);

    useEffect(() => {
        if (!isLogged || !isStoreReviewEnabled()) return;

        if (!countedRef.current) {
            countedRef.current = true;
            void trackReviewEvent('session');
        }

        let backgroundAt = 0;
        const appStateSub = AppState.addEventListener('change', (next) => {
            if (next === 'background') {
                backgroundAt = Date.now();
            }
            else if (next === 'active' && backgroundAt && Date.now() - backgroundAt > storeReviewSessionGapMs()) {
                backgroundAt = 0;
                void trackReviewEvent('session');
            }
        });

        const feedSub = emitter.addListener(EVENTS.feed, (data: { action?: string } | undefined) => {
            if (data?.action == 'new_content') void trackReviewEvent('post');
        });

        return () => {
            appStateSub.remove();
            feedSub.remove();
        };
    }, [isLogged]);

    return null;
}
