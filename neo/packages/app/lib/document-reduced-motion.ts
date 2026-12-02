/**
 * Less motion on the web: Reduce motion on (`data-motion="reduce"` on <html>), or the system asks for it and Reduce
 * motion isn't off here (`data-motion="full"`). Scripts ask this, not `matchMedia` alone. False without a document.
 */
export function documentPrefersReducedMotion(): boolean {
    if (typeof document === 'undefined') return false;
    const motion = document.documentElement.dataset.motion;
    if (motion === 'reduce' || motion === 'full') return motion === 'reduce';
    return typeof window !== 'undefined' && !!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
}
