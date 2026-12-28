import type { ReactNode } from 'react';
import { Text } from 'app/design/typography';
import { Row, View } from 'app/design/view';
import Image from 'app/ui/atoms/image';
import Link from 'app/ui/atoms/link';
import { EmbedImage } from 'app/ui/molecules/content/embed';
import { bentoImageSrc, bentoImageView, type BentoImageView, type BentoTile } from 'app/lib/bento-image';
import { linkedInPerson, type BentoLinkData } from 'app/lib/bento-link';
import { bentoTextClasses, bentoTextLook } from 'app/lib/bento-text';

type TileProps = Readonly<{ tile: BentoTile }>;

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

export function BentoImageTile({ tile }: TileProps) {
    return <BentoPicture src={bentoImageSrc(tile)} view={bentoImageView(tile)} />;
}

export function BentoTextTile({ tile }: TileProps) {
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

function PageCard({ data, title, wide, roomy }: Readonly<{ data: BentoLinkData; title: string; wide: boolean; roomy: boolean }>) {
    const text = (
        <View className={wide ? 'flex-1 justify-between gap-2' : 'gap-2'}>
            <View className="gap-1">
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

/** `pressable` is off while the grid is edited: a press there drags the tile. */
export function BentoLinkTile({ tile, pressable = true }: TileProps & Readonly<{ pressable?: boolean }>) {
    const url = String(tile.content ?? '');
    const data = (tile.content_data && typeof tile.content_data === 'object' ? tile.content_data : {}) as BentoLinkData;
    const wide = tile.w === 2 && tile.h === 1;
    const roomy = Number(tile.h) > 1 || Number(tile.w) > 1;
    const person = linkedInPerson(url, data);

    const card: ReactNode = person
        ? <PersonCard data={data} name={person.name} headline={person.headline} roomy={Number(tile.h) > 1} />
        : <PageCard data={data} title={data.title || url} wide={wide} roomy={roomy} />;

    if (!pressable || !/^https?:\/\//i.test(url)) return card;

    return <Link href={url} asExternal target="_blank" className="block h-full w-full">{card}</Link>;
}
