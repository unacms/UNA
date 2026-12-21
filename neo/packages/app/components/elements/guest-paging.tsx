import { View } from 'app/design/view'
import { isWeb } from 'app/lib/util'
import { NeoButtonLink } from 'app/design/controls'

type PageLink = { label: string; url: string }
type PageLinks = Partial<Record<'prev' | 'next', PageLink>>

/** The original page remains reachable even when scrolling appends more items. */
export default function GuestPaging({ links }: { links?: PageLinks }) {
    if (!isWeb || !links) return null
    const buttons = (['prev', 'next'] as const).flatMap(direction => {
        const link = links[direction]
        if (!link?.label || typeof link.url !== 'string' || !/^\/[a-z0-9_-]/i.test(link.url)) return []
        return [<NeoButtonLink key={direction} href={link.url} label={link.label} controlSize="small" style="bordered" />]
    })
    if (!buttons.length) return null
    return <View className="flex-row flex-wrap items-center justify-center gap-2 py-2">{buttons}</View>
}
