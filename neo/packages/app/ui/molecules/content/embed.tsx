import { Text } from 'app/design/typography'
import { View, Row } from 'app/design/view'
import { NeoButton } from 'app/design/controls'
import Image from 'app/ui/atoms/image'
import Link from 'app/ui/atoms/link'
import { memo, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { getYouTubeVideoId } from 'app/lib/util'
import Youtube from 'app/ui/molecules/content/youtube'

/** A link's preview as UNA sends it (`system` embed provider). `image` and `logo` are addresses an app can load. */
export type EmbedData = {
    url: string
    title?: string
    description?: string
    image?: string
    logo?: string
    domain?: string
}

type EmbedProps = {
    data: EmbedData
    /** `small`: the compact card of a comment (Slack's link preview); anything else: the full card of a post. */
    size?: string
    /** Takes the card off and keeps the link (the comment's author); no button without it. */
    onRemove?: () => void
}

/** A picture of the card, or nothing while it has none or fails to load: no empty box in its place. */
export function EmbedImage({ src, className = '', imageClassName = '' }: { src?: string; className?: string; imageClassName?: string }) {
    // The address that failed: another one is tried again.
    const [failedSrc, setFailedSrc] = useState<string | undefined>(undefined)

    if (!src || failedSrc === src)
        return null

    return (
        <View className={`overflow-hidden bg-muted/50 ${className}`}>
            <Image view="cover" className={imageClassName} src={src} alt="" onError={() => setFailedSrc(src)} />
        </View>
    )
}

function EmbedDomain({ data, compact }: { data: EmbedData; compact: boolean }) {
    return (
        <Row className="gap-x-2 items-center">
            <EmbedImage className={compact ? 'h-4 w-4 rounded-sm' : 'h-6 w-6'} src={data.logo} />
            <Text className={compact ? 'text-secondary-foreground text-xs' : 'text-popover-foreground text-sm'} numberOfLines={1}>{data.domain}</Text>
        </Row>
    )
}

/** The comment author's button that takes a preview off: a small × over the preview's top end corner. */
function RemovePreviewButton({ onRemove, className = 'absolute top-0 end-0' }: { onRemove: () => void; className?: string }) {
    const { t } = useTranslation()

    return (
        <View className={className}>
            <NeoButton
                image="X"
                style="borderless"
                controlSize="mini"
                borderShape="circle"
                accessibilityLabel={t('Remove preview')}
                tooltip={t('Remove preview')}
                onPress={onRemove}
            />
        </View>
    )
}

/** Compact card: the domain, the title and two lines of text beside a small picture, with an accent rule on the left. */
function EmbedCompact({ data, onRemove }: { data: EmbedData; onRemove?: () => void }) {
    return (
        <View className="relative max-w-md">
            <Link target="_blank" href={data.url} asExternal>
                <Row className={`gap-3 border-s-4 border-border rounded-e-lg py-1 ps-3 ${onRemove ? 'pe-9' : 'pe-2'}`}>
                    <View className="flex-1 min-w-0 gap-0.5">
                        <EmbedDomain data={data} compact />
                        {!!data.title && (
                            <Text className="text-foreground text-sm font-semibold" numberOfLines={1}>{data.title}</Text>
                        )}
                        {!!data.description && (
                            <Text className="text-secondary-foreground text-sm" numberOfLines={2}>{data.description}</Text>
                        )}
                    </View>
                    <EmbedImage className="h-16 w-16 rounded-md flex-none self-center" imageClassName="rounded-md" src={data.image} />
                </Row>
            </Link>
            {!!onRemove && <RemovePreviewButton onRemove={onRemove} />}
        </View>
    )
}

const Embed = memo(function Embed({ data, size, onRemove }: EmbedProps) {
    const videoId = getYouTubeVideoId(data.url)
    if (videoId) {
        if (!onRemove)
            return <Youtube videoId={videoId} size={size} />

        // a player is a preview too: its author can take it off as any other card
        return (
            <View className={size === 'small' ? 'relative w-full max-w-xs' : 'relative w-full'}>
                <Youtube videoId={videoId} size={size} />
                <RemovePreviewButton onRemove={onRemove} className="absolute top-1 end-1 rounded-full bg-card/80" />
            </View>
        )
    }

    if (size === 'small')
        return <EmbedCompact data={data} onRemove={onRemove} />

    return (
        <Link target="_blank" href={data.url}>
            <Row className="rounded-xl bg-embed p-1 gap-3 items-center">
                <EmbedImage
                    className="aspect-square h-32 rounded-lg flex-none"
                    imageClassName="rounded-lg"
                    src={data.image || data.logo}
                />
                <View className={`flex-auto min-w-0 py-1 pe-3 ${data.image || data.logo ? '' : 'ps-2'}`}>
                    <Text className="text-popover-foreground text-base font-semibold tracking-tight" numberOfLines={1}>{data.title}</Text>
                    <Text className="text-secondary-foreground text-sm my-1" numberOfLines={2}>{data.description}</Text>
                    <EmbedDomain data={data} compact={false} />
                </View>
            </Row>
        </Link>
    )
})
export default Embed
