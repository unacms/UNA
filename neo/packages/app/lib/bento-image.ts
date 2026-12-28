/**
 * Image tiles of a bento grid. A tile keeps its file's id in `content`, as a number: UNA looks for that when it
 * tells who may see the picture. With the page UNA puts the picture (`{src, width, height}`) in place of the id,
 * so the id is kept in `content_data` too, which UNA gives back as it was saved. How the picture lies in its tile
 * (`BentoImageView`) is kept there as well.
 */
export type BentoImage = { id?: number | string; src?: string; width?: number; height?: number; zoom?: unknown; x?: unknown; y?: unknown };

/**
 * The part of a picture its tile shows. `zoom` 1 fills the tile; `x` and `y` are percent of what stays outside it,
 * as in CSS `object-position`, so a picture covers its tile in every size of the tile.
 */
export type BentoImageView = { zoom: number; x: number; y: number };

export const BENTO_MAX_ZOOM = 4;
export const BENTO_DEFAULT_VIEW: BentoImageView = { zoom: 1, x: 50, y: 50 };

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

function inRange(value: unknown, min: number, max: number, fallback: number): number {
    const number = typeof value === 'number' ? value : Number.parseFloat(String(value ?? ''));
    return Number.isFinite(number) ? Math.min(max, Math.max(min, Math.round(number * 100) / 100)) : fallback;
}

export function toBentoImageView(value: unknown): BentoImageView {
    const view = asImage(value);
    return {
        zoom: inRange(view?.zoom, 1, BENTO_MAX_ZOOM, BENTO_DEFAULT_VIEW.zoom),
        x: inRange(view?.x, 0, 100, BENTO_DEFAULT_VIEW.x),
        y: inRange(view?.y, 0, 100, BENTO_DEFAULT_VIEW.y),
    };
}

export function bentoImageView(tile: BentoTile): BentoImageView {
    return toBentoImageView(tile.content_data);
}

/**
 * The view after the picture is dragged by `dx`, `dy` pixels in a frame. A side with nothing outside the frame
 * doesn't move.
 */
export function moveBentoImage(
    view: BentoImageView,
    dx: number,
    dy: number,
    frame: { width: number; height: number },
    picture: { width: number; height: number },
): BentoImageView {
    if (!frame.width || !frame.height || !picture.width || !picture.height) return view;
    const scale = Math.max(frame.width / picture.width, frame.height / picture.height) * view.zoom;
    const move = (percent: number, delta: number, outside: number) => (outside > 0.5 ? percent - (delta / outside) * 100 : percent);
    return toBentoImageView({
        zoom: view.zoom,
        x: move(view.x, dx, picture.width * scale - frame.width),
        y: move(view.y, dy, picture.height * scale - frame.height),
    });
}

/** The grid as UNA stores it: image tiles with their file's id, without the picture's address. */
export function toSavedBento(data: BentoData): BentoData {
    const saved: BentoData = {};
    for (const [key, tiles] of Object.entries(data)) {
        saved[key] = tiles.map((tile) => {
            if (tile.type !== 'image') return tile;
            const id = bentoImageId(tile);
            // A tile saved before its id was kept: its address is all there is.
            return { ...tile, content: id, content_data: { ...bentoImageView(tile), ...(id ? { id } : { src: bentoImageSrc(tile) }) } };
        });
    }
    return saved;
}

/** Where a new tile, `width` columns wide and one row high, goes: the first free place, reading by rows. */
export function nextPlace(tiles: BentoTile[], cols: number, width = 1): { x: number; y: number } {
    const boxes = tiles.map((tile) => ({ x: Number(tile.x) || 0, y: Number(tile.y) || 0, w: Number(tile.w) || 1, h: Number(tile.h) || 1 }));
    const isTaken = (x: number, y: number) => boxes.some((box) => x + width > box.x && x < box.x + box.w && y >= box.y && y < box.y + box.h);
    const rows = boxes.reduce((max, box) => Math.max(max, box.y + box.h), 0);
    for (let y = 0; y < rows; y++) {
        for (let x = 0; x + width <= cols; x++) {
            if (!isTaken(x, y)) return { x, y };
        }
    }
    return { x: 0, y: rows };
}
