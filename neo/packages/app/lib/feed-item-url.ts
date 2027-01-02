/** Browse-only Timeline items have no detail page. Preserve that absence for LinkOrModal. */
export function feedItemUrl(value: unknown): string | undefined {
    if (typeof value !== 'string') return undefined
    const url = value.trim()
    if (!url) return undefined
    return url.startsWith('/') || url.includes('://') ? url : '/' + url
}
