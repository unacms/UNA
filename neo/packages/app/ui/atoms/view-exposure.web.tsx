import { useEffect, useRef } from 'react';
import { VISIBLE_RATIO, createDwell, isViewRecord, viewRecorder } from 'app/lib/view-recorder';
import { installViewRecorder } from 'app/lib/view-recorder-app';
import type { ViewExposureProps } from './view-exposure.types';

type Watcher = { node: Element; check: () => void; hide: () => void };

/** Cards partly on screen: an observer's thresholds miss "half the window" on a tall card, so scrolling checks them. */
const onScreen = new Map<Element, Watcher>();
const watchers = new Map<Element, Watcher>();
let observer: IntersectionObserver | null = null;
let listening = false;
let frame = 0;

/**
 * How much of a card shows: its box clipped by the window and by every ancestor that clips (a scrolling side column).
 * Half of that, or half of the window for a tall card, counts.
 */
function isCardSeen(node: Element): boolean {
    const rect = node.getBoundingClientRect();
    let top = Math.max(rect.top, 0);
    let bottom = Math.min(rect.bottom, window.innerHeight);
    for (let parent = node.parentElement; parent && parent !== document.body && bottom > top; parent = parent.parentElement) {
        const overflow = getComputedStyle(parent).overflowY;
        if (overflow === 'visible') continue;
        const box = parent.getBoundingClientRect();
        top = Math.max(top, box.top);
        bottom = Math.min(bottom, box.bottom);
    }
    const visible = bottom - top;
    if (!(rect.height > 0) || visible <= 0) return false;
    return visible / rect.height >= VISIBLE_RATIO || visible >= window.innerHeight * VISIBLE_RATIO;
}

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
        if (entry.isIntersecting) {
            onScreen.set(entry.target, watcher);
            watcher.check();
        } else {
            onScreen.delete(entry.target);
            watcher.hide();
        }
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
                dwell.update(document.visibilityState !== 'hidden' && onScreen.has(node) && isCardSeen(node));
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
