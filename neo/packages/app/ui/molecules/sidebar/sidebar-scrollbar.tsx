'use client';
import { useEffect, useRef } from 'react';
import { thumbMetrics } from './app-scrollbar-metrics';

const SCROLLING_MS = 800;

/**
 * Web, the Application layout: the scrollbar of the sidebar's items, which is the element before it. The same bar as in
 * UNA's menus and Studio (bx_scrollbar_overlay): thin, over the content, shown while the pointer is over the sidebar or
 * the items scroll. It only shows the position; the items scroll by wheel, touch and keyboard.
 */
export default function SidebarScrollbar() {
    const trackRef = useRef<HTMLDivElement>(null);
    const thumbRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const track = trackRef.current;
        const thumb = thumbRef.current;
        const body = track?.previousElementSibling;
        if (!track || !thumb || !body) return;

        let frame = 0;
        let timer: ReturnType<typeof setTimeout> | undefined;
        const update = () => {
            frame = 0;
            const metrics = thumbMetrics({
                scrollTop: body.scrollTop,
                scrollHeight: body.scrollHeight,
                viewport: body.clientHeight,
                track: track.clientHeight,
            });
            track.toggleAttribute('data-scrollable', !!metrics);
            if (!metrics) return;
            thumb.style.height = `${metrics.height}px`;
            thumb.style.transform = `translateY(${metrics.top}px)`;
        };
        const schedule = () => {
            if (!frame) frame = requestAnimationFrame(update);
        };
        const onScroll = () => {
            schedule();
            track.dataset.scrolling = '';
            clearTimeout(timer);
            timer = setTimeout(() => delete track.dataset.scrolling, SCROLLING_MS);
        };

        update();
        body.addEventListener('scroll', onScroll, { passive: true });
        const resize = new ResizeObserver(schedule);
        resize.observe(body);
        // the menus load, and their groups open and close
        const mutation = new MutationObserver(() => {
            resize.disconnect();
            [body, ...body.children].forEach((element) => resize.observe(element));
        });
        mutation.observe(body, { childList: true });
        Array.from(body.children).forEach((element) => resize.observe(element));

        return () => {
            cancelAnimationFrame(frame);
            clearTimeout(timer);
            body.removeEventListener('scroll', onScroll);
            resize.disconnect();
            mutation.disconnect();
        };
    }, []);

    return (
        <div ref={trackRef} className="neo-app-sidebar-scrollbar" aria-hidden="true">
            <div ref={thumbRef} className="neo-app-sidebar-scrollbar-thumb" />
        </div>
    );
}
