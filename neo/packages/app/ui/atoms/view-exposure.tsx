import { useEffect, useRef } from 'react';
import { AppState, Dimensions } from 'react-native';
import { View } from 'app/design/view';
import { createDwell, isSeen, isViewRecord, viewRecorder } from 'app/lib/view-recorder';
import { installViewRecorder } from 'app/lib/view-recorder-app';
import { useIsFocused } from 'app/lib/hooks/router';
import type { ViewExposureProps } from './view-exposure.types';

/** How often a card that has not counted yet checks where it is on screen. */
const CHECK_MS = 400;

/**
 * Records a view of the object once half of its card (or half of the screen, for a tall card) has been on screen
 * for a second (`lib/view-recorder`). Native has no intersection observer and the feed is no virtualized list, so
 * a card measures itself in the window while it waits, and stops once it counted or unmounts.
 */
export default function ViewExposure({ record, children }: ViewExposureProps) {
    // The host view: it measures itself in the window.
    const ref = useRef<any>(null);
    const usable = isViewRecord(record);
    const id = usable ? record.system + ':' + record.object_id : '';
    // A screen under another one (a hidden tab, a pushed page) is laid out where it would show: it sees nothing.
    const focused = useIsFocused();

    useEffect(() => {
        if (!usable || !focused || viewRecorder.has(record)) return;
        installViewRecorder();

        let stopped = false;
        const dwell = createDwell(() => {
            stopped = true;
            viewRecorder.record(record);
        });
        const check = () => {
            if (stopped) return;
            if (AppState.currentState !== 'active') {
                dwell.update(false);
                return;
            }
            ref.current?.measureInWindow((_x: number, y: number, _width: number, height: number) => {
                if (!stopped) dwell.update(isSeen(y, height, Dimensions.get('window').height));
            });
        };
        check();
        const timer = setInterval(() => {
            if (stopped) clearInterval(timer);
            else check();
        }, CHECK_MS);

        return () => {
            stopped = true;
            clearInterval(timer);
            dwell.cancel();
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps -- the object, not the record's identity
    }, [id, focused]);

    return <View ref={ref} collapsable={false}>{children}</View>;
}
