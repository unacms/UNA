import { useEffect, useRef } from 'react';
import { createDwell, isViewRecord, viewRecorder } from 'app/lib/view-recorder';
import { installViewRecorder } from 'app/lib/view-recorder-app';
import type { ViewExposureProps } from './view-exposure.types';

type Watcher = (entry: IntersectionObserverEntry) => void;

const watchers = new Map<Element, Watcher>();
let observer: IntersectionObserver | null = null;

function getObserver(): IntersectionObserver | null {
    if (observer || typeof IntersectionObserver === 'undefined') return observer;
    observer = new IntersectionObserver(
        (entries) => entries.forEach((entry) => watchers.get(entry.target)?.(entry)),
        { threshold: [0, 0.25, 0.5, 0.75, 1] }
    );
    return observer;
}

/**
 * Records a view of the object once half of its card (or half of the window, for a tall card) has been on screen
 * for a second (`lib/view-recorder`). One IntersectionObserver watches every card.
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

        const dwell = createDwell(() => {
            viewRecorder.record(record);
            io.unobserve(node);
            watchers.delete(node);
        });
        watchers.set(node, (entry) => {
            const rect = entry.boundingClientRect;
            const seen = entry.isIntersecting && (entry.intersectionRatio >= 0.5 || entry.intersectionRect.height >= window.innerHeight * 0.5);
            dwell.update(seen && rect.height > 0);
        });
        io.observe(node);

        return () => {
            dwell.cancel();
            io.unobserve(node);
            watchers.delete(node);
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps -- the object, not the record's identity
    }, [id]);

    // A box of its own: an element with `display: contents` never intersects.
    return <div ref={ref}>{children}</div>;
}
