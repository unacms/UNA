/** A viewer may open the display image already supplied to it. Never fall
 * back to an original upload, video poster or parent item's action URL. */
export function viewerLink(
    item: { type: string; src?: unknown } | undefined,
    normalize: (src: string) => string,
): string | null {
    if (item?.type !== 'image' || typeof item.src !== 'string') return null;
    const src = item.src;
    if (!src || src.trim() !== src || /[\r\n\t\\]/.test(src)) return null;
    // Accept UNA site paths and absolute images. No scheme-relative links,
    // inline previews, or URLs that hand off to other apps.
    if (!/^(?:\/(?!\/)|https?:\/\/[^/])/i.test(src)) return null;
    try {
        // An image proxy can hide credentials in an encoded query parameter.
        if (!src.startsWith('/')) {
            const source = new URL(src);
            if (source.username || source.password) return null;
        }
        const url = new URL(normalize(src));
        if ((url.protocol !== 'http:' && url.protocol !== 'https:') || url.username || url.password) return null;
        return url.href;
    } catch {
        return null;
    }
}
