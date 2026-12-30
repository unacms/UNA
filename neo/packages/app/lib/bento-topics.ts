import { bentoImageSrc, type BentoTile } from './bento-image';

/**
 * Topics and moods of a bento grid. They are not types of their own: a topic is a picture, link or text tile with
 * `topic` (and `caption`, `url`) beside its content, a mood is a text tile with `mood` (an emoji). UNA keeps those keys
 * as they are, and an app that doesn't know them still draws the picture, the link or the text.
 */
export type BentoTopic = { title: string; icon: string; color: string };

export const BENTO_TOPICS = {
    music: { title: 'Music', icon: 'Music', color: 'text-chart-6' },
    books: { title: 'Books', icon: 'BookOpen', color: 'text-chart-3' },
    movies: { title: 'Movies', icon: 'Clapperboard', color: 'text-chart-4' },
    art: { title: 'Artwork', icon: 'Palette', color: 'text-chart-4' },
    places: { title: 'Places', icon: 'MapPin', color: 'text-chart-2' },
    nature: { title: 'Nature', icon: 'Leaf', color: 'text-chart-5' },
    events: { title: 'Events', icon: 'PartyPopper', color: 'text-chart-3' },
    family: { title: 'Family life', icon: 'House', color: 'text-chart-1' },
    pets: { title: 'Pets', icon: 'PawPrint', color: 'text-chart-3' },
    fitness: { title: 'Fitness', icon: 'Dumbbell', color: 'text-chart-5' },
    business: { title: 'Business', icon: 'Briefcase', color: 'text-chart-1' },
    fun: { title: 'Fun', icon: 'Laugh', color: 'text-chart-6' },
} as const satisfies Record<string, BentoTopic>;

export type BentoTopicName = keyof typeof BENTO_TOPICS;

export const BENTO_MOODS = ['😀', '😊', '😍', '😎', '🤩', '🥳', '🤔', '😌', '😴', '😢', '🔥', '💪', '🚀', '☕', '🌈', '❤️'];

export function bentoTopic(tile: BentoTile): BentoTopic | null {
    const name = tile.topic;
    return typeof name === 'string' && Object.hasOwn(BENTO_TOPICS, name) ? BENTO_TOPICS[name as BentoTopicName] : null;
}

export function bentoMood(tile: BentoTile): string {
    return tile.type === 'text' && typeof tile.mood === 'string' ? tile.mood : '';
}

/** The text of a topic tile, or of any other tile that has one beside its content. */
export function bentoCaption(tile: BentoTile): string {
    return typeof tile.caption === 'string' ? tile.caption : '';
}

/** Where a press on the tile leads: only an address a browser may open. */
export function bentoTileUrl(tile: BentoTile): string {
    const url = tile.type === 'link' ? tile.content : tile.url;
    return typeof url === 'string' && /^https?:\/\//i.test(url) ? url : '';
}

type TopicInput = {
    topic: string;
    caption: string;
    url: string;
    /** File id of a newly uploaded picture, 0 without one. */
    pictureId: number;
    /** What UNA tells about the address, for a tile without a picture. */
    linkData?: unknown;
    /** The tile being edited. */
    previous?: BentoTile;
};

/** The content of a topic tile: a picture when it has one, else a link's card, else its words. Null when it is empty. */
export function topicTileContent({ topic, caption, url, pictureId, linkData, previous }: TopicInput): Partial<BentoTile> | null {
    const extra = { topic, caption, url };
    if (pictureId) return { ...extra, type: 'image', content: pictureId, content_data: { id: pictureId } };
    if (previous?.type === 'image' && bentoImageSrc(previous)) {
        return { ...extra, type: 'image', content: previous.content, content_data: previous.content_data };
    }
    if (url) return { ...extra, type: 'link', content: url, content_data: linkData ?? null };
    return caption ? { ...extra, type: 'text', content: caption, content_data: '' } : null;
}
