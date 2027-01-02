/** A position is the number of common blocks preceding a deferred block in its cell.
 * The measured response supplies its own order for blocks sharing a position. */
type Block = { id: number | string };
type Cells = Record<string, Block[]>;
type Positions = Record<string, Record<string, number>>;

export function insertDeferredBlocks(common: Cells, measured: Cells, positions: Positions): Cells {
    const result = { ...common };
    for (const [cell, slots] of Object.entries(positions)) {
        const additions = measured[cell];
        if (!Array.isArray(additions)) continue;
        const original = common[cell] ?? [];
        const merged: Block[] = [];
        let next = 0;
        for (const block of additions) {
            const position = slots[block.id];
            if (position === undefined) continue;
            if (position > next) {
                merged.push(...original.slice(next, position));
                next = position;
            }
            merged.push(block);
        }
        result[cell] = merged.concat(original.slice(next));
    }
    return result;
}

/** Keep the document's path, block filters and query together for both halves.
 * The screen hint is transport metadata, never part of the page parameters. */
export function documentRequest(path: string, query: Record<string, string | string[] | undefined>) {
    const { blocks, cookieString, path: ignoredPath, _rsc, neo_full, ...params } = query;
    let request = '/api.php?r=system/get_page_by_request/TemplServicePages&params[]=' + encodeURIComponent(path);
    const hasParams = Object.keys(params).length > 0;
    if (blocks || hasParams) request += '&params[]=' + encodeURIComponent(String(blocks || ''));
    if (hasParams) request += '&params[]=' + encodeURIComponent(JSON.stringify(params));
    return request;
}

type ProfilePage = { deferred_blocks?: object; elements?: object; timestamp?: number };
type ProfileConductor = { ts?: unknown; data?: ProfilePage; isCoverDisabled?: boolean };

/** A cover refresh keeps the original document. A full profile refresh replaces it
 * and must not receive late blocks from the previous request. */
export function profileDocument<T extends ProfilePage>(local: T, document: ProfilePage) {
    if (!document.deferred_blocks || local.deferred_blocks !== document.deferred_blocks
        || local.elements === document.elements) return local;
    return { ...local, elements: document.elements };
}

export function sameProfileConductor(prev: ProfileConductor, next: ProfileConductor) {
    return prev.ts === next.ts && prev.data?.timestamp === next.data?.timestamp
        && prev.data?.elements === next.data?.elements && prev.isCoverDisabled === next.isCoverDisabled;
}

/** A measured part belongs to one server document. Once a layout takes over,
 * keep its last rendered input stable until Next supplies a new document. */
type PagePart<T> = { document: T; page: T; key: string } | { document: T; page: T; owned: true };

export function acceptPagePart<T>(current: PagePart<T> | null, next: PagePart<T>): PagePart<T> {
    if (current?.document === next.document && 'owned' in current) return current;
    return next;
}

export function deferredView<T>(document: T, part: PagePart<T> | null, key?: string) {
    if (part && part.document === document) {
        if ('owned' in part || part.key === key) return { page: part.page, request: false };
    }
    return { page: document, request: !!key };
}
