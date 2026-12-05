export type SkeletonName = string | readonly (string | undefined)[] | undefined | null;

export type ResolvedSkeleton =
    | { kind: 'unit'; module: string }
    | { kind: 'legacy'; key: string; fallbackKey: 'default' | 'feed' };

/**
 * First page: 5 * num. Footer / next-page: 2 * num. num=0 -> none.
 */
export function skeletonCountFor(num: number, isFirst: boolean): number {
    return Math.max(0, (isFirst ? 5 : 2) * num);
}

/**
 * Skeleton slots per page for a list layout: one for a single-column list,
 * `gridSlots` when the layout has fractional widths (`w-1/2`, `w-1/3`, ...).
 */
export function skeletonSlotsForLayout(layout: string | undefined, gridSlots = 5): number {
    return /(^|[\s:])w-\d+\/\d+/.test(layout || '') ? gridSlots : 1;
}

export function getSkeletonModuleName(name: SkeletonName, map: Record<string, string> = {}): string {
    let key = '';
    if (Array.isArray(name)) {
        if (name.includes('feed')) {
            key = 'feed';
        } else {
            const [base, unitKey] = name;
            key = (unitKey && map[unitKey]) || base || unitKey || '';
        }
    } else if (typeof name === 'string') {
        key = name;
    }
    return (key && map[key]) || key;
}

export function getLegacySkeletonName(name: SkeletonName): string {
    if (!Array.isArray(name)) {
        return typeof name === 'string' ? name : '';
    }
    if (name.includes('feed')) return 'feed';
    return name.filter((part): part is string => Boolean(part)).join('_');
}

/**
 * Decides whether a list's loading skeleton can render through `renderItem` (the unit's own
 * skeleton) or must fall back to the skeleton registry. Calling `renderItem` without a resolved
 * module/unit (e.g. while a Conductor tab's page JSON has not loaded yet) produces empty slots.
 */
export function resolveSkeleton(options: {
    name: SkeletonName;
    layout?: string;
    useNewSkeletons: boolean;
    hasRenderItem: boolean;
    skeletonMap?: Record<string, string>;
}): ResolvedSkeleton {
    const module = getSkeletonModuleName(options.name, options.skeletonMap ?? {});
    if (options.useNewSkeletons && options.hasRenderItem && module) {
        return { kind: 'unit', module };
    }
    const fallbackKey = skeletonSlotsForLayout(options.layout) > 1 ? 'default' : 'feed';
    const key = getLegacySkeletonName(options.name) || fallbackKey;
    return { kind: 'legacy', key, fallbackKey };
}
