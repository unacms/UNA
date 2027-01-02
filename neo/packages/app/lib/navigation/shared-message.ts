/** The share sheet supplies data, never a route, recipient, or editor markup. */
type Payload = { shareType: string; value: string; mimeType?: string }
export type SharedMedia = { uri: string; type: 'image' | 'video'; mimeType: string; fileName: string }
export type SharedMessage = { text: string; media: SharedMedia[] }

export function isShareIntent(path: string) {
    return /^[a-z][a-z0-9+.-]*:\/\/expo-sharing\/?$/i.test(path)
}

const extensions: Record<string, string> = {
    'image/jpeg': 'jpg', 'image/png': 'png', 'image/gif': 'gif', 'image/webp': 'webp',
    'image/heic': 'heic', 'image/heif': 'heif', 'image/avif': 'avif',
    'video/mp4': 'mp4', 'video/quicktime': 'mov', 'video/webm': 'webm', 'video/x-m4v': 'm4v',
}

function isLocalMedia(value: string, platform: string) {
    if (platform === 'android') return /^content:\/\/[^/]+\/.+/.test(value)
    return platform === 'ios' && /^file:\/\/\/.+\/Library\/Caches\/expo-sharing\/[\da-f-]+\/[^/]+$/i.test(value)
}

function normalizeMimeType(rawType?: string) {
    const type = rawType?.split(';')[0]?.trim().toLowerCase()
    return type === 'image/jpg' ? 'image/jpeg' : type
}

export function sharedMessage(payloads: Payload[], platform: string): SharedMessage | null {
    const text: string[] = []
    const media: SharedMedia[] = []
    for (const { shareType, value, mimeType: rawType } of payloads) {
        if (shareType === 'text' || shareType === 'url') {
            if (value.trim()) text.push(value)
            continue
        }
        // Android grants a content URI. iOS copies into the extension's app group.
        // Reject the entire share if any item is unsupported, including remote files.
        if (shareType !== 'image' && shareType !== 'video') return null
        const mimeType = normalizeMimeType(rawType)
        if (!mimeType?.startsWith(shareType + '/') || !extensions[mimeType] || media.length >= 10) return null
        if (!isLocalMedia(value, platform)) return null
        media.push({ uri: value, type: shareType, mimeType, fileName: 'shared-' + (media.length + 1) + '.' + extensions[mimeType] })
    }
    return text.length || media.length ? { text: text.join('\n'), media } : null
}

export function messageValue(text: string, rich: boolean) {
    if (!rich) return text
    return '<p>' + text.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')
        .replace(/\r\n?|\n/g, '<br>') + '</p>'
}
