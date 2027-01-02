'use client';
import { useEffect, useRef } from 'react';
import { scrollForThumbMove, thumbMetrics, type ScrollMetrics } from './app-scrollbar-metrics';

/**
 * Web, the Application layout on wide screens: the window's scrollbar, drawn inside the content's block. The window is
 * still what scrolls (lists, sticky bars and the browser's own scroll restoration rely on it); its native scrollbar,
 * at the window's edge outside the block, is hidden (design/styles/global.web.css, "Application sidebar"). Pointer
 * only and hidden from assistive technology, as a native scrollbar is: the keyboard scrolls the page itself.
 */
export default function AppScrollbar() {
    const trackRef = useRef<HTMLDivElement>(null);
    const thumbRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const track = trackRef.current;
        const thumb = thumbRef.current;
        if (!track || !thumb) return;

        const root = document.documentElement;
        let frame = 0;
        let drag: { id: number; y: number; scrollTop: number } | null = null;

        const read = (): ScrollMetrics => ({
            scrollTop: window.scrollY,
            scrollHeight: root.scrollHeight,
            viewport: root.clientHeight,
            track: track.clientHeight,
        });
        const update = () => {
            frame = 0;
            // shown first: a hidden track has no height to measure
            track.toggleAttribute('data-scrollable', root.scrollHeight - root.clientHeight > 1);
            const metrics = thumbMetrics(read());
            if (!metrics) return;
            thumb.style.height = `${metrics.height}px`;
            thumb.style.transform = `translateY(${metrics.top}px)`;
        };
        const schedule = () => {
            if (!frame) frame = requestAnimationFrame(update);
        };

        const onDown = (event: PointerEvent) => {
            if (event.button !== 0) return;
            event.preventDefault(); // no text selection, and the focus stays where it is
            if (!thumb.contains(event.target as Node)) {
                // a press on the track: a page towards the pointer, as native scrollbars do
                const direction = event.clientY < thumb.getBoundingClientRect().top ? -1 : 1;
                window.scrollBy({ top: direction * root.clientHeight * 0.9 });
                return;
            }
            drag = { id: event.pointerId, y: event.clientY, scrollTop: window.scrollY };
            track.setPointerCapture(event.pointerId);
            track.toggleAttribute('data-dragging', true);
        };
        const onMove = (event: PointerEvent) => {
            if (drag?.id !== event.pointerId) return;
            window.scrollTo({ top: drag.scrollTop + scrollForThumbMove(event.clientY - drag.y, read()), behavior: 'instant' });
        };
        const onEnd = (event: PointerEvent) => {
            if (drag?.id !== event.pointerId) return;
            drag = null;
            track.removeAttribute('data-dragging');
        };

        update();
        window.addEventListener('scroll', schedule, { passive: true });
        window.addEventListener('resize', schedule);
        const observer = new ResizeObserver(schedule); // the page grows as its lists load
        observer.observe(document.body);
        track.addEventListener('pointerdown', onDown);
        track.addEventListener('pointermove', onMove);
        track.addEventListener('pointerup', onEnd);
        track.addEventListener('pointercancel', onEnd);

        return () => {
            cancelAnimationFrame(frame);
            window.removeEventListener('scroll', schedule);
            window.removeEventListener('resize', schedule);
            observer.disconnect();
            track.removeEventListener('pointerdown', onDown);
            track.removeEventListener('pointermove', onMove);
            track.removeEventListener('pointerup', onEnd);
            track.removeEventListener('pointercancel', onEnd);
        };
    }, []);

    return (
        <div ref={trackRef} className="neo-app-scrollbar" aria-hidden="true">
            <div ref={thumbRef} className="neo-app-scrollbar-thumb" />
        </div>
    );
}
