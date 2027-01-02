/**
 * Whether a UNA page shows its cover to this viewer: `sys_objects_page.cover`, sent as the page's
 * `cover` (Studio → Pages → page → Cover). No app imports, so
 * `node --test packages/app/lib/page-cover.test.ts` runs it from the NEO root.
 *
 * 0 disabled, 1 enabled for all, 2 for visitors only, 3 for members only. UNA sends a
 * boolean when a page sets its cover in code (`setPageCover`).
 */
export function isPageCoverShown(cover: unknown, isMember: boolean): boolean {
    if (typeof cover === 'boolean') return cover;
    switch (Number(cover)) {
        case 1:
            return true;
        case 2:
            return !isMember;
        case 3:
            return isMember;
        default:
            return false;
    }
}

/**
 * Whether the page's cover is hidden on this screen size (its title has its own, isPageTitleHiddenOn):
 * `cover_hidden_on` (Studio → Pages → page → Cover hidden on: phone, tablet, desktop, mobile-app).
 * The native apps count as the mobile app as well as their screen size, as UNA's mobile app does.
 */
export function isPageCoverHiddenOn(hiddenOn: unknown, tier: string, isApp: boolean): boolean {
    if (!Array.isArray(hiddenOn)) return false;
    return hiddenOn.includes(tier) || (isApp && hiddenOn.includes('mobile-app'));
}

/** The page fields the title settings come in (UNA's page JSON). */
export type PageTitleSettings = {
    cover?: unknown;
    cover_hidden_on?: unknown;
    title_show?: unknown;
    title_hidden_on?: unknown;
} | null | undefined;

/**
 * Whether a UNA page shows its title to this viewer, with or without its cover: `title_show`
 * (Studio → Pages → page → Title), the same values as `cover`. An older UNA sends none: its
 * title follows the cover.
 */
export function isPageTitleShown(page: PageTitleSettings, isMember: boolean): boolean {
    const mode = page?.title_show ?? page?.cover;
    return isPageCoverShown(mode, isMember);
}

/**
 * Whether the page's title is hidden on this screen size: `title_hidden_on` (Studio → Pages → page →
 * Title hidden on). An older UNA sends none: the title follows the cover's `cover_hidden_on`.
 */
export function isPageTitleHiddenOn(page: PageTitleSettings, tier: string, isApp: boolean): boolean {
    const hiddenOn = page?.title_hidden_on ?? page?.cover_hidden_on;
    return isPageCoverHiddenOn(hiddenOn, tier, isApp);
}

/** Both: the page's title shows to this viewer on this screen size (in the apps when `isApp`). */
export function isPageTitleOn(page: PageTitleSettings, isMember: boolean, tier: string, isApp: boolean): boolean {
    return isPageTitleShown(page, isMember) && !isPageTitleHiddenOn(page, tier, isApp);
}

export type PageTitleMode = 'visible' | 'sr-only' | 'none';

/**
 * How `<PageTitle>` should render its `<h1>` on web:
 * - `'none'` when the page has no title or is an error status page (403/404 render their own `<h1>`).
 * - `'visible'` when the page's title is enabled on desktop (visible from `lg`, `sr-only` below so mobile still has a semantic `<h1>`).
 * - `'sr-only'` when the visible title is off in Studio (e.g. `/contact` with `cover=0`) and the page does not render its own `<h1>`.
 * - `'none'` when the visible title is off and the page renders its own `<h1>` (`isOwnHeading`).
 */
export function resolvePageTitleMode(
    page: (PageTitleSettings & { name?: unknown; cover_title?: unknown; page_status?: unknown }) | null | undefined,
    isMember: boolean,
    isOwnHeading: boolean,
): PageTitleMode {
    const rawTitle = page?.cover_title || page?.name;
    if (!rawTitle || typeof rawTitle !== 'string' || !rawTitle.trim() || page?.page_status) {
        return 'none';
    }
    if (isPageTitleOn(page, isMember, 'desktop', false)) {
        return 'visible';
    }
    return isOwnHeading ? 'none' : 'sr-only';
}

type TitledBlock = { id?: string | number; title?: unknown; content?: unknown; hidden?: unknown; hidden_on?: unknown };

/** A block with nothing in it (`content: []`) draws nothing. */
const hasBlockContent = (content: unknown): boolean =>
    !!content && (typeof content !== 'object' || Object.keys(content).length > 0);

/**
 * The block right under the page's title that says the same ("Create Group" on the Create Group page), so
 * the title is not shown twice in a row: the first block desktop shows, when its title is the page's.
 * `plain` turns a stored title into the text on screen.
 */
export function blockRepeatingPageTitle(
    page: { name?: unknown; cover_title?: unknown; elements?: unknown } | null | undefined,
    plain: (title: string) => string = (title) => title,
): string | undefined {
    const text = (title: unknown) => (typeof title === 'string' ? plain(title).trim().toLowerCase() : '');
    const pageTitle = text(page?.cover_title || page?.name);
    if (!pageTitle || !page?.elements || typeof page.elements !== 'object') return undefined;

    const first = Object.values(page.elements)
        .flatMap((cell): TitledBlock[] => (Array.isArray(cell) ? cell : []))
        .find((block) => hasBlockContent(block?.content) && block.hidden != true
            && !(Array.isArray(block.hidden_on) && block.hidden_on.includes('desktop')));
    return first?.id != null && text(first.title) === pageTitle ? String(first.id) : undefined;
}

/** An explicit header preference wins. Otherwise a page with its own heading
 * suppresses the default title, even if a section supplies a custom title. */
export function resolveHeaderTitleOverride(
    showTitle: boolean | null | undefined,
    ownHeading: boolean,
    customTitle: unknown,
): boolean | null | undefined {
    if (showTitle != null) return showTitle;
    if (ownHeading) return false;
    return customTitle ? true : showTitle;
}

/** Before hydration the server has no viewport. Let the browser apply Studio's guest title tiers. */
export function guestHeaderTitleClass(page: PageTitleSettings, override?: boolean | null, homeCover?: unknown): string | null {
    // Home registers showTitle={false} when its own heading mounts after hydration.
    if (homeCover && override == null) return null;
    const phone = override ?? isPageTitleOn(page, false, 'phone', false);
    const tablet = override ?? isPageTitleOn(page, false, 'tablet', false);
    if (phone) return tablet ? 'lg:hidden' : 'sm:hidden';
    return tablet ? 'hidden sm:flex lg:hidden' : null;
}

/** Mirror CoverArt's fallback and let the browser pick a single desktop image. */
export function pageCoverArtHints(light: string | undefined, dark: string | undefined, desktop: number) {
    const media = `(min-width: ${desktop}px)`;
    if (light && dark && light !== dark) {
        return [
            { src: light, media: `${media} and (prefers-color-scheme: light)` },
            { src: dark, media: `${media} and (prefers-color-scheme: dark)` },
        ];
    }
    const src = light || dark;
    return src ? [{ src, media }] : [];
}

// Before two-axis repositioning UNA wrote an unused x, often zero. Applying it
// would silently move existing covers away from their centred crop on phones.
function coverPercent(value: unknown): number | undefined {
    if (typeof value !== 'number' && (typeof value !== 'string' || !value.trim())) return undefined;
    const number = Number(value);
    return Number.isFinite(number) && number >= 0 && number <= 100 ? number : undefined;
}

export function profileCoverOffset(settings: unknown, allowLegacy = false):
    { left: `${number}%`; top: `${number}%` } | undefined {
    if (typeof settings !== 'string' || !settings) return undefined;
    try {
        const position = JSON.parse(settings);
        const y = coverPercent(position?.y);
        if (y === undefined || (!allowLegacy && position.focus !== true)) return undefined;
        const x = position.focus === true ? coverPercent(position.x) : 50;
        return { left: `${x ?? 50}%`, top: `${y}%` };
    } catch {
        return undefined;
    }
}

export function savedProfileCoverPosition(settings: unknown): string | undefined {
    const offset = profileCoverOffset(settings, true);
    return offset && `${offset.left} ${offset.top}`;
}

/** A tab can use UNA's home template without being the site's home. Only use the
 * welcome content sent for this guest tab, never the page the section opened on. */
export function guestSectionCover<T>(
    page: { cover_home?: T; cover?: unknown; user?: unknown; page_status?: unknown } | null | undefined,
    currentUser: unknown,
): T | undefined {
    if (!page?.cover_home || currentUser || page.user || page.page_status) return undefined;
    if (page.cover != null && !isPageCoverShown(page.cover, false)) return undefined;
    return page.cover_home;
}
