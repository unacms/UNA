/** A product's files as the product page lists them: the latest version, older versions, updates. */
export type MarketFile = Record<string, any> & {
    file_name?: string;
    /** Type and versions UNA stores for the file. An older UNA sends none: they are read from the name. */
    kind?: 'version' | 'update';
    version?: string;
    version_to?: string;
    is_main?: boolean;
};

export type MarketItem = MarketFile & { title: string; downloadUrl: string };

const VERSION_RE = /[-_]v\.?(\d+(?:\.\d+)*)/i;
const UPDATE_RE = /_update_(\d+(?:\.\d+)*)_(\d+(?:\.\d+)*)/i;

export function compareVersions(a: unknown, b: unknown): number {
    const pa = String(a ?? '').split('.').map((n) => parseInt(n, 10) || 0);
    const pb = String(b ?? '').split('.').map((n) => parseInt(n, 10) || 0);
    for (let i = 0; i < Math.max(pa.length, pb.length); i++) {
        const diff = (pa[i] || 0) - (pb[i] || 0);
        if (diff) return diff;
    }
    return 0;
}

function fromName(file: MarketFile): MarketFile {
    const name = file.file_name || '';
    const update = name.match(UPDATE_RE);
    if (update) return { ...file, kind: 'update', version: update[1], version_to: update[2] };
    return { ...file, kind: 'version', version: name.match(VERSION_RE)?.[1] ?? '' };
}

export function classifyAttachments(data: unknown) {
    const versions: MarketItem[] = [];
    const updates: MarketItem[] = [];

    for (const raw of (Array.isArray(data) ? data : []) as MarketFile[]) {
        if (!raw) continue;
        const file = raw.kind ? raw : fromName(raw);
        const name = file.file_name || '';
        const downloadUrl = file.url || file.file_url || file.src || '';

        // A file saved without its versions is still downloadable, under its name.
        if (file.kind === 'update') {
            const title = file.version && file.version_to ? `from ${file.version} to ${file.version_to}` : name;
            updates.push({ ...file, title, downloadUrl });
        } else {
            versions.push({ ...file, title: file.version || name, downloadUrl });
        }
    }

    versions.sort((a, b) => Number(!!b.is_main) - Number(!!a.is_main) || compareVersions(b.version, a.version));
    updates.sort((a, b) => compareVersions(b.version_to, a.version_to) || compareVersions(b.version, a.version));

    return { latest: versions[0] ?? null, older: versions.slice(1), updates };
}
