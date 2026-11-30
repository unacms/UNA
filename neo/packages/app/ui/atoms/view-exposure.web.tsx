import { useEffect, useRef } from 'react';
import { createDwell, isSeen, isViewRecord, viewRecorder } from 'app/lib/view-recorder';
import { installViewRecorder } from 'app/lib/view-recorder-app';
import type { ViewExposureProps } from './view-exposure.types';

type Watcher = { node: Element; check: () => void; hide: () => void };

/** Cards partly on screen: an observer's thresholds miss "half the window" on a tall card, so scrolling checks them. */
const onScreen = new Map<Element, Watcher>();
const watchers = new Map<Element, Watcher>();
let observer: IntersectionObserver | null = null;
let listening = false;
let frame = 0;

function checkOnScreen() {
    frame = 0;
    onScreen.forEach((watcher) => watcher.check());
}

function listen() {
    if (listening) return;
    listening = true;
    window.addEventListener('scroll', () => {
        if (!frame) frame = requestAnimationFrame(checkOnScreen);
    }, { passive: true, capture: true });
    window.addEventListener('resize', () => {
        if (!frame) frame = requestAnimationFrame(checkOnScreen);
    }, { passive: true });
    // A hidden tab sees nothing: the seconds start again when it shows.
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') onScreen.forEach((watcher) => watcher.hide());
        else checkOnScreen();
    });
}

function getObserver(): IntersectionObserver | null {
    if (observer || typeof IntersectionObserver === 'undefined') return observer;
    observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
        const watcher = watchers.get(entry.target);
        if (!watcher) return;
        if (entry.isIntersecting) onScreen.set(entry.target, watcher);
        else {
            onScreen.delete(entry.target);
            watcher.hide();
        }
        watcher.check();
    }));
    return observer;
}

/**
 * Records a view of the object once half of its card (or half of the window, for a tall card) has been on screen
 * for a second while the tab shows (`lib/view-recorder`). One IntersectionObserver says which cards are on screen;
 * those are checked again as the page scrolls.
 */
export default function ViewExposure({ record, children }: ViewExposureProps) {
    const ref = useRef<HTMLDivElement>(null);
    const usable = isViewRecord(record);
    const id = usable ? record.system + ':' + record.object_id : '';

    useEffect(() => {
        const node = ref.current;
        if (!usable || !node || viewRecorder.has(record)) return;
        installViewRecorder();

        const io = getObserver();
        if (!io) {
            viewRecorder.record(record);
            return;
        }
        listen();

        const stop = () => {
            io.unobserve(node);
            watchers.delete(node);
            onScreen.delete(node);
        };
        const dwell = createDwell(() => {
            stop();
            viewRecorder.record(record);
        });
        const watcher: Watcher = {
            node,
            check: () => {
                if (document.visibilityState === 'hidden') return dwell.update(false);
                const rect = node.getBoundingClientRect();
                dwell.update(isSeen(rect.top, rect.height, window.innerHeight));
            },
            hide: () => dwell.update(false),
        };
        watchers.set(node, watcher);
        io.observe(node);

        return () => {
            dwell.cancel();
            stop();
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps -- the object, not the record's identity
    }, [id]);

    // A box of its own: an element with `display: contents` never intersects.
    return <div ref={ref}>{children}</div>;
}
