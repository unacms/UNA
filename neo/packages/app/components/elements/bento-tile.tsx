import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { Text } from 'app/design/typography';
import { Row, View } from 'app/design/view';
import Image from 'app/ui/atoms/image';
import { Icon } from 'app/ui/atoms/icon';
import Link from 'app/ui/atoms/link';
import { EmbedImage } from 'app/ui/molecules/content/embed';
import Youtube from 'app/ui/molecules/content/youtube';
import { YOUTUBE_THUMB_FILL } from 'app/ui/molecules/content/youtube.types';
import VideoThumb from 'app/ui/atoms/video-thumb';
import { cn, getYouTubeThumbUrl, getYouTubeVideoId, isWeb } from 'app/lib/util';
import { bentoImageSrc, bentoImageView, type BentoImageView, type BentoTile } from 'app/lib/bento-image';
import { linkedInPerson, type BentoLinkData } from 'app/lib/bento-link';
import { bentoTextClasses, bentoTextLook } from 'app/lib/bento-text';
import { bentoCaption, bentoMood, bentoTileUrl, bentoTopic, type BentoTopic } from 'app/lib/bento-topics';

type TileProps = Readonly<{
    tile: BentoTile;
    /** Off while the grid is edited: a press there drags the tile. */
    pressable?: boolean;
}>;

/** The name of the tile's topic, over a picture or a video. */
function TopicBadge({ topic }: Readonly<{ topic: BentoTopic }>) {
    const { t } = useTranslation();

    return (
        <Row pointerEvents="none" className="absolute start-3 top-3 items-center gap-1.5 rounded-full bg-black/60 px-2.5 py-1">
            <Icon icon={topic.icon} size={14} color="white" />
            <Text className="text-xs font-medium text-white">{t(topic.title)}</Text>
        </Row>
    );
}

function TileCaption({ text }: Readonly<{ text: string }>) {
    return (
        <View pointerEvents="none" className="absolute inset-x-0 bottom-0 bg-black/60 px-4 py-3">
            <Text className="text-base font-semibold text-white" numberOfLines={2}>{text}</Text>
        </View>
    );
}

/** A visitor's press on the tile opens its address. In the apps a tile is as tall as its content, or `fill`s its frame. */
function TileLink({ tile, pressable, fill = false, children }: TileProps & Readonly<{ fill?: boolean; children: ReactNode }>) {
    const url = bentoTileUrl(tile);
    if (!pressable || !url) return children;

    return (
        <Link href={url} asExternal target="_blank" className={cn('w-full web:block web:h-full', fill && 'native:h-full')} alt={bentoCaption(tile) || undefined}>
            {children}
        </Link>
    );
}

/** A picture that covers its frame, moved and enlarged as its view says. */
export function BentoPicture({ src, view }: Readonly<{ src: string; view: BentoImageView }>) {
    const position = `${view.x}% ${view.y}%`;

    return (
        <View className="h-full w-full overflow-hidden">
            <View className="h-full w-full" style={{ transform: `scale(${view.zoom})`, transformOrigin: position }}>
                <Image view="cover" className="u-cover" alt="" src={src} contentPosition={{ left: `${view.x}%`, top: `${view.y}%` }} />
            </View>
        </View>
    );
}

export function BentoImageTile({ tile, pressable = true }: TileProps) {
    const topic = bentoTopic(tile);
    const caption = bentoCaption(tile);

    return (
        <TileLink tile={tile} pressable={pressable} fill>
            <View className="h-full w-full">
                <BentoPicture src={bentoImageSrc(tile)} view={bentoImageView(tile)} />
                {!!topic && <TopicBadge topic={topic} />}
                {!!caption && <TileCaption text={caption} />}
            </View>
        </TileLink>
    );
}

/** A YouTube video fills its tile: the player on a press, only its picture while the grid is edited. */
function VideoTile({ tile, videoId, pressable }: TileProps & Readonly<{ videoId: string }>) {
    const topic = bentoTopic(tile);

    return (
        <View className="w-full overflow-hidden web:h-full native:aspect-video">
            {pressable
                ? <Youtube videoId={videoId} fill={isWeb} />
                : <VideoThumb poster={getYouTubeThumbUrl(videoId)} hoverPreview={false} posterClassName={YOUTUBE_THUMB_FILL} />}
            {!!topic && <TopicBadge topic={topic} />}
        </View>
    );
}

function MoodTile({ mood, text }: Readonly<{ mood: string; text: string }>) {
    const { t } = useTranslation();

    return (
        <View className="w-full items-center justify-center gap-3 bg-accent p-4 web:h-full">
            <Text className="text-sm font-medium text-accent-foreground">{t('My mood is')}</Text>
            <Text className="text-6xl">{mood}</Text>
            {!!text && <Text className="text-center text-lg font-semibold text-accent-foreground" numberOfLines={3}>{text}</Text>}
        </View>
    );
}

function TopicTextTile({ topic, text }: Readonly<{ topic: BentoTopic; text: string }>) {
    const { t } = useTranslation();

    return (
        <View className="w-full justify-between gap-4 p-4 web:h-full">
            <View className="gap-2">
                <Icon icon={topic.icon} size={40} className={topic.color} />
                <Text className="text-sm font-medium text-secondary-foreground">{t(topic.title)}</Text>
            </View>
            <Text className="text-xl font-semibold tracking-tight text-card-foreground" numberOfLines={5}>{text}</Text>
        </View>
    );
}

export function BentoTextTile({ tile }: TileProps) {
    const mood = bentoMood(tile);
    if (mood) return <MoodTile mood={mood} text={String(tile.content ?? '')} />;

    const topic = bentoTopic(tile);
    if (topic) return <TopicTextTile topic={topic} text={bentoCaption(tile) || String(tile.content ?? '')} />;

    const classes = bentoTextClasses(bentoTextLook(tile.content_data));

    return (
        <View className={`w-full web:h-full ${classes.tile}`}>
            <Text className={classes.text}>{String(tile.content ?? '')}</Text>
        </View>
    );
}

function LinkFooter({ data }: Readonly<{ data: BentoLinkData }>) {
    return (
        <Row className="items-center gap-2">
            <EmbedImage className="h-5 w-5 rounded" src={data.logo} />
            <Text className="flex-1 text-sm text-secondary-foreground" numberOfLines={1}>{data.domain}</Text>
        </Row>
    );
}

/** A person's LinkedIn page: the photo, the name and the headline, as on a business card. */
function PersonCard({ data, name, headline, roomy }: Readonly<{ data: BentoLinkData; name: string; headline: string; roomy: boolean }>) {
    return (
        <View className="web:h-full justify-between gap-3 p-4">
            <View className="gap-3">
                <EmbedImage className="h-20 w-20 rounded-full" imageClassName="rounded-full" src={data.image || data.logo} />
                <View className="gap-1">
                    <Text className="text-lg font-semibold tracking-tight text-card-foreground" numberOfLines={1}>{name}</Text>
                    {!!headline && <Text className="text-sm text-secondary-foreground" numberOfLines={2}>{headline}</Text>}
                    {roomy && !!data.description && (
                        <Text className="mt-1 text-sm text-secondary-foreground" numberOfLines={3}>{data.description}</Text>
                    )}
                </View>
            </View>
            <LinkFooter data={data} />
        </View>
    );
}

function PageCard({ data, title, topic, wide, roomy }: Readonly<{ data: BentoLinkData; title: string; topic: BentoTopic | null; wide: boolean; roomy: boolean }>) {
    const { t } = useTranslation();
    const text = (
        <View className={wide ? 'flex-1 justify-between gap-2' : 'gap-2'}>
            <View className="gap-1">
                {!!topic && (
                    <Row className="items-center gap-1.5">
                        <Icon icon={topic.icon} size={16} className={topic.color} />
                        <Text className="text-xs font-medium text-secondary-foreground">{t(topic.title)}</Text>
                    </Row>
                )}
                <Text className="text-base font-semibold tracking-tight text-card-foreground" numberOfLines={2}>{title}</Text>
                {roomy && !!data.description && (
                    <Text className="text-sm text-secondary-foreground" numberOfLines={wide ? 4 : 3}>{data.description}</Text>
                )}
            </View>
            <LinkFooter data={data} />
        </View>
    );

    if (wide) {
        return (
            <Row className="web:h-full items-stretch gap-4 p-4">
                {text}
                <EmbedImage className="flex-1 rounded-lg native:aspect-video" imageClassName="rounded-lg" src={data.image} />
            </Row>
        );
    }

    return (
        <View className="web:h-full gap-3 p-4">
            {text}
            <EmbedImage className="w-full rounded-lg native:aspect-video web:flex-1 web:min-h-0" imageClassName="rounded-lg" src={data.image} />
        </View>
    );
}

export function BentoLinkTile({ tile, pressable = true }: TileProps) {
    const url = String(tile.content ?? '');
    const videoId = getYouTubeVideoId(url);
    if (videoId) return <VideoTile tile={tile} videoId={videoId} pressable={pressable} />;

    const data = (tile.content_data && typeof tile.content_data === 'object' ? tile.content_data : {}) as BentoLinkData;
    const wide = tile.w === 2 && tile.h === 1;
    const roomy = Number(tile.h) > 1 || Number(tile.w) > 1;
    const person = linkedInPerson(url, data);

    return (
        <TileLink tile={tile} pressable={pressable}>
            {person
                ? <PersonCard data={data} name={person.name} headline={person.headline} roomy={Number(tile.h) > 1} />
                : <PageCard data={data} title={bentoCaption(tile) || data.title || url} topic={bentoTopic(tile)} wide={wide} roomy={roomy} />}
        </TileLink>
    );
}
