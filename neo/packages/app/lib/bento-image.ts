/**
 * Image tiles of a bento grid. A tile keeps its file's id in `content`, as a number: UNA looks for that when it
 * tells who may see the picture. With the page UNA puts the picture (`{src, width, height}`) in place of the id,
 * so the id is kept in `content_data` too, which UNA gives back as it was saved.
 */
export type BentoImage = { id?: number | string; src?: string; width?: number; height?: number };

export type BentoTile = {
    i: string;
    type?: string;
    content?: unknown;
    content_data?: unknown;
    [key: string]: unknown;
};

export type BentoData = Record<string, BentoTile[]>;

function asImage(value: unknown): BentoImage | null {
    return value && typeof value === 'object' ? (value as BentoImage) : null;
}

/** The id in a files field's value; the last one when it holds several ("3,4"). 0 when there is none. */
export function lastFileId(value: unknown): number {
    if (typeof value !== 'string' && typeof value !== 'number') return 0;
    const id = Number.parseInt(String(value).split(',').pop() ?? '', 10);
    return id > 0 ? id : 0;
}

export function bentoImageId(tile: BentoTile): number {
    return lastFileId(asImage(tile.content_data)?.id) || lastFileId(tile.content);
}

export function bentoImageSrc(tile: BentoTile): string {
    return asImage(tile.content)?.src || asImage(tile.content_data)?.src || '';
}

/** The grid as UNA stores it: image tiles with their file's id, without the picture's address. */
export function toSavedBento(data: BentoData): BentoData {
    const saved: BentoData = {};
    for (const [key, tiles] of Object.entries(data)) {
        saved[key] = tiles.map((tile) => {
            if (tile.type !== 'image') return tile;
            const id = bentoImageId(tile);
            // A tile saved before its id was kept: its address is all there is.
            return { ...tile, content: id, content_data: id ? { id } : { src: bentoImageSrc(tile) } };
        });
    }
    return saved;
}
