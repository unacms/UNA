const THUMB_MIN = 32;

export type ScrollMetrics = Readonly<{ scrollTop: number; scrollHeight: number; viewport: number; track: number }>;

/** The thumb's height and place on the track (px), or null when the page doesn't scroll. */
export function thumbMetrics({ scrollTop, scrollHeight, viewport, track }: ScrollMetrics): { height: number; top: number } | null {
    const range = scrollHeight - viewport;
    if (range <= 1 || track <= 0) return null;
    const height = Math.min(track, Math.max(THUMB_MIN, (track * viewport) / scrollHeight));
    const progress = Math.min(1, Math.max(0, scrollTop / range));
    return { height, top: (track - height) * progress };
}

/** How far the page scrolls (px) when the thumb moves by `delta`. */
export function scrollForThumbMove(delta: number, metrics: ScrollMetrics): number {
    const thumb = thumbMetrics(metrics);
    const room = thumb ? metrics.track - thumb.height : 0;
    return room > 0 ? (delta * (metrics.scrollHeight - metrics.viewport)) / room : 0;
}
