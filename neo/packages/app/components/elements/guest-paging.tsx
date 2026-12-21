import { View, Platform } from 'react-native'
import { NeoButtonLink } from 'app/design/controls'

type PageLink = { label: string; url: string }
type PageLinks = Partial<Record<'prev' | 'next', PageLink>>

/** The original page remains reachable even when scrolling appends more items. */
export default function GuestPaging({ links }: { links?: PageLinks }) {
    if (Platform.OS !== 'web' || !links) return null
    const buttons = (['prev', 'next'] as const).flatMap(direction => {
        const link = links[direction]
        if (!link?.label || typeof link.url !== 'string' || !/^\/[^/\\]/.test(link.url)) return []
        return [<NeoButtonLink key={direction} href={link.url} label={link.label} controlSize="small" style="bordered" />]
    })
    if (!buttons.length) return null
    return <View className="flex-row flex-wrap items-center justify-center gap-2 py-2">{buttons}</View>
}
