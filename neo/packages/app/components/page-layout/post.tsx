import { useState, useDeferredValue, useCallback, useMemo, useEffect, useLayoutEffect, useRef, type ComponentType } from 'react';
import { View } from 'app/design/view';
import { usePageChrome } from 'app/ui/molecules/page/page-chrome';
import { BlockByName, DataByName } from 'app/components/block';
import { LAYOUT_BREAKPOINTS, isNativeTabsEnabled, findElementBySource } from 'app/lib/util';
import { CommentsBrowse as CommentsBrowseJs, CommentsForm as CommentsFormJs } from 'app/components/elements/comments-browse'
import KbAvoidingView, { KbStickyView, useStickyComposerListInset } from 'app/ui/atoms/kb-avoiding-view';
import { EdgeBlurView, edgeBlurConfig } from 'app/ui/atoms/edge-blur';
import { Platform } from 'react-native'
import { useLocalSearchParams } from 'app/lib/hooks/router'
import emitter, { EVENTS } from 'app/context/emitter';
import { useHydrated, useIsDesktop, useWindowHeight, useBreakpoint, useBreakpointName } from 'app/context/measure';
import { appSetting } from 'app/lib/util';
import { Block as BlockJs } from 'app/ui/molecules/page/page-block';
import {
    Panel,
    PanelGroup as PanelGroupJs,
    PanelHandler as PanelHandlerJs,
    resolvePanelProps,
} from 'app/ui/molecules/page/resizable-panels'
import { useSetFooter, useHeaderHeight } from 'app/context/jotai/layout';
import { PageFooter } from 'app/components/nav/menu-footer';
import { appStatic } from 'app/lib/app-static';
import { PageHeaderOptions } from 'app/ui/molecules/header/options';
import { useSafeAreaInsets, getWindowSafeAreaInsets } from 'app/lib/hooks/router'
import { useStickyHeaderOffset, stickySidebarStyle } from 'app/lib/hooks/use-sticky-header-offset'
import { Loading } from 'app/customization/loading'
import { useCurrentUser } from 'app/context/user'
import { getNativeTabBarHeight } from 'app/components/nav/tabs/tab-menu'
import { canPreviewItemAuthor, canStackPostSidebar, followsPostComments } from 'app/lib/post-sidebar'
import { resolvePostHeaderTitle } from 'app/lib/post-header-title'
import { decodeTextNode } from 'app/lib/util/html-text'
// Keep in sync with TAB_BAR_HEIGHT in app/components/nav/tabs/native-tabs.js —
// the JS tab bar is in-flow, so the screen (and the composer's coordinate
// space) ends this far above the window bottom.
const JS_TAB_BAR_HEIGHT = Platform.OS === 'ios' ? 52 : 56;
// JS tab bar bounds the screen; the composer just needs breathing room above it.
const COMPOSER_FOOTER_GAP = 4;
const responsiveGuestWeb = Platform.OS === 'web' && (appSetting('layout', 'tablet_mode_from') || 'lg') === 'lg';

// JavaScript components whose props are not typed yet: their optional props read as required.
const CommentsBrowse = CommentsBrowseJs as ComponentType<any>;
const CommentsForm = CommentsFormJs as ComponentType<any>;
const Block = BlockJs as ComponentType<any>;
const PanelGroup = PanelGroupJs as ComponentType<any>;
const PanelHandler = PanelHandlerJs as ComponentType<any>;

/** UNA's page JSON (`get_page_by_request`): its cells and blocks are read by name. */
type PageData = Record<string, any>;

/** A block of a cell, by its source. */
type LayoutBlock = { name: string; block?: { name: string }; [key: string]: any };

type Cells = {
    sideBarBlocks: LayoutBlock[];
    topBlocks: LayoutBlock[];
    centerBlocks: LayoutBlock[];
    leftBarBlocks: LayoutBlock[];
    bottomBlocks?: LayoutBlock[];
};

type PageLayoutProps = {
    data: PageData;
    /** The layout's block names from settings (`layouts`), for pages UNA sends no layout for. */
    blocks?: Record<string, any>;
    isModal?: boolean;
    url?: string;
    pageClasses?: { contentWidth?: string; padding?: string; gap?: string };
    embedded?: boolean;
    headerTitle?: string;
    /** The layout's name in the registry (`task`, `post`); this layout draws the same for each. */
    layoutName?: string;
    infoPrimaryFields?: string[];
    compact?: boolean;
};

// A cell of the page comes as a list or as an object keyed by block.
const cellItems = (cell: unknown): any[] => (Array.isArray(cell) ? cell : Object.values(cell || {}));

const mapLayoutBlocks = (items: unknown): LayoutBlock[] =>
    cellItems(items).map(({ source }) => ({
        name: source,
        block: { name: source },
    }));

const hasContentType = (element: any, type: string): boolean =>
    Array.isArray(element?.content) && element.content.some((c: any) => c?.type === type);

// The page's own comments are the comments block of its bottom cell. Other blocks can share that
// cell (a glossary term's actions come first), so look for the comments, not for the first block.
const getCommentsData = (data: PageData, blocks?: Record<string, any>) => {
    const bottomCell = cellItems(data?.elements?.cell_bottom);

    if (data?.layout_parsed && bottomCell.length > 0) {
        return bottomCell.find((block) => hasContentType(block, 'comments')) || bottomCell[0];
    }

    return DataByName(data, blocks?.comments);
};

/**
 * The post layout already mounts CommentsBrowse + CommentsForm from
 * `getCommentsData`. Jobs (and similar) still put that same reviews/comments
 * block in `cell_center`, so it would also land in `aItems` and remount a
 * second composer. Drop only that owned block — leave center-only comments
 * alone when the page has no comments data of its own.
 */
function blockSource(item?: LayoutBlock): string | undefined {
    return item?.name || item?.block?.name;
}

function blockHasContentType(item: LayoutBlock, data: PageData, type: string) {
    return hasContentType(findElementBySource(data, blockSource(item)), type);
}

function isOwnedCommentsThreadItem(item: LayoutBlock, data: PageData, commentsData: any, commentsName?: string) {
    const source = blockSource(item);
    if (!source) return false;
    if (commentsData?.source && source === commentsData.source) return true;
    if (commentsName && source === commentsName) return true;
    return blockHasContentType(item, data, 'comments');
}

const defineCells = (blocks: Record<string, any> | undefined, data: PageData): Cells => {
    if (data?.layout_parsed) {
        const elements = data.elements || {};

        const sideBarBlocks = mapLayoutBlocks(elements.cell_right);
        const centerBlocks = mapLayoutBlocks(elements.cell_center);
        const leftBarBlocks = mapLayoutBlocks(elements.cell_left);
        const topBlocks = mapLayoutBlocks(elements.cell_top);
        const bottomBlocks = mapLayoutBlocks(elements.cell_bottom);

        return { sideBarBlocks, topBlocks, centerBlocks, leftBarBlocks, bottomBlocks };
    }

    // No layout config for this page (e.g. a plain UNA page such as
    // `resources-manage/<space>` opened in the post modal): render every
    // cell's blocks in the center column instead of crashing on
    // `Object.entries(undefined)`.
    if (!blocks || typeof blocks !== 'object') {
        const cells = data?.elements && typeof data.elements === 'object' ? Object.values(data.elements) : [];
        const centerBlocks = mapLayoutBlocks(
            cells.flatMap(cell => (Array.isArray(cell) ? cell : Object.values(cell || {})))
        );
        return { sideBarBlocks: [], topBlocks: [], centerBlocks, leftBarBlocks: [] };
    }

    const mapFromBlocks = (predicate: (block: any) => boolean): LayoutBlock[] =>
        Object.entries(blocks)
            .filter(([, value]) => predicate(value))
            .map(([, value]) => (value));

    const sideBarBlocks = mapFromBlocks(b => b.sidebar);
    const topBlocks = mapFromBlocks(b => b.forHeader);
    const centerBlocks = mapFromBlocks(b => b.forList);
    const leftBarBlocks = mapFromBlocks(b => b.leftbar);


    return { sideBarBlocks: sideBarBlocks, topBlocks: topBlocks, centerBlocks: centerBlocks, leftBarBlocks: leftBarBlocks };
};

/**
 * `infoPrimaryFields` (names of info fields) are shown as chips under the title and left out of the
 * Info block; `compact` is passed to the centre blocks: quiet action buttons (tasks).
 */
export default function PageLayout({ data, blocks, isModal = false, url, pageClasses, embedded = false, headerTitle, infoPrimaryFields, compact = false }: PageLayoutProps) {
    const { contentWidth, padding, gap } = pageClasses ?? {};
    const isWeb = Platform.OS == 'web';
    const windowHeight = useWindowHeight();
    const insets = useSafeAreaInsets();
    const { currentUser } = useCurrentUser();
    const desktop = useIsDesktop();
    const hydrated = useHydrated();
    const { designbox } = usePageChrome();
    // Keep the same boundary when the touch layout remounts the server-rendered rows.
    const [fromServer] = useState(!hydrated);
    const guestEntry = !data?.user && !currentUser && !isModal && !embedded;
    const initialGuestEntry = fromServer && guestEntry;
    // Keep the visible entry while the folded sidebar's chunks are loading.
    const deferredDesktop = useDeferredValue(desktop);
    const isDesktop = initialGuestEntry ? deferredDesktop : desktop;
    const [replyId, setReplyId] = useState<string | false>(false);
    const [scrollToEnd, setScrollToEnd] = useState<string | boolean>(false);
    const [formHeight, setFormHeight] = useState(0);
    const [listWidth, setListWidth] = useState(0)
    const [modalListHeight, setModalListHeight] = useState(0)
    // Clearance so the last comment can scroll clear of the floating composer.
    // Must track the composer's real height (measured by `handleLayout`) — a fixed
    // constant leaves the last comment stuck behind it.
    const { marginBottom: listBottomInset } = useStickyComposerListInset(formHeight);
    // Resting gap between the composer and the screen bottom (native page only):
    // with native tabs the page paints behind the system tab bar, so the composer
    // must clear it (taller on Android with labels); with JS tabs the screen
    // already ends above the footer.
    // Window insets, not `insets`: the NativeTabs nested SafeAreaProvider can
    // report bottom = keyboard height, which would bounce the composer.
    const composerBottomGap = isWeb
        ? 0
        : isNativeTabsEnabled()
            ? getNativeTabBarHeight(currentUser) + (getWindowSafeAreaInsets().bottom || 0)
            : COMPOSER_FOOTER_GAP;
    // KeyboardStickyView translates by (keyboardHeight − opened), so landing the
    // composer flush on the keyboard requires opened == its resting distance
    // from the *window* bottom. NativeTabs: the screen is full-window, so that's
    // just composerBottomGap. JS tabs: the in-flow tab bar (plus Android's root
    // SafeAreaView bottom padding) sits below the screen and must be added.
    const composerStickyOpened = isNativeTabsEnabled()
        ? composerBottomGap
        : JS_TAB_BAR_HEIGHT
            + composerBottomGap
            + (Platform.OS === 'android' ? (getWindowSafeAreaInsets().bottom || 0) : 0);
    const currentBreakpoint = useBreakpoint();
    const currentBreakpointName = useBreakpointName()
    const isLgUp = currentBreakpoint >= LAYOUT_BREAKPOINTS.lg;
    const isFormFixed = isWeb && !isLgUp && !guestEntry;
    const groupRef = useRef<any>(null)
    const setFooter = useSetFooter();
    const searchParams = useLocalSearchParams();
    const pageHeaderHeight = useHeaderHeight();
    const stickyTop = useStickyHeaderOffset(isWeb ? pageHeaderHeight : 0);
    const stickySidebarScrollStyle = stickySidebarStyle(stickyTop);

    const localUrl = (isModal ? url : searchParams.url) as string | undefined;
    const commentsData = useMemo(() => getCommentsData(data, blocks), [data, blocks?.comments]);
    const commentsContent = commentsData?.content?.[0];
    const commentsBrowse = commentsContent?.browse;
    const commentsModule = commentsBrowse?.data?.module || commentsData?.module;
    const commentsObjectId = commentsBrowse?.data?.object_id;
    const commentsForm = commentsContent?.form;
    const commentsFormMsg = commentsContent?.form_msg;
    const commentsRequestUrl = commentsContent?.url;

    

    // The URL's hash says where to go: a reply (`cmt_id=`), a comment from a notification (`cid=`), or the
    // comments (anything else). Read as the page renders, whenever the URL or the page changes.
    const urlHash = localUrl?.split('#')[1] || '';
    const [seenTarget, setSeenTarget] = useState<{ url?: string; data: PageData } | null>(null);
    if (urlHash && (seenTarget?.url !== localUrl || seenTarget?.data !== data)) {
        setSeenTarget({ url: localUrl, data });
        if (urlHash.includes('cmt_id=')) {
            // click on reply — focus deferred to CommentsFormInner after mention settles
            setReplyId(urlHash);
            setScrollToEnd(urlHash.replace('cmt_id=', ''));
        } else if (urlHash.includes('cid=')) {
            // click from notifs
            setScrollToEnd(urlHash.replace('cid=', ''));
        } else {
            // click on comments
            setScrollToEnd(true);
        }
    }

    // Click on comments: the composer takes the focus (an event for the editor, so an effect).
    useEffect(() => {
        if (urlHash && !urlHash.includes('cmt_id=') && !urlHash.includes('cid='))
            emitter.emit(EVENTS.editor, { action: 'focus', note: "a", timeout: 800 });
    }, [localUrl, urlHash, data]);


    useEffect(() => {


        const subscription2 = emitter.addListener(EVENTS.comment, (data: any) => {
            if (data.action == 'send') {
                setReplyId(false)
            }
        })

        return () => {
            subscription2.remove();
        }
    }, [])

    // Memoized: a new block descriptor makes BlockByName re-render its block, and a block that is
    // still hydrating is then dropped and drawn again (a layout shift right after load).
    const cellBlocks = useMemo(() => defineCells(blocks, data), [blocks, data]);
    const { leftBarBlocks, sideBarBlocks, topBlocks, centerBlocks: cellCenterBlocks, bottomBlocks = [] } = cellBlocks;

    // A page with an empty centre cell keeps its content in the top and bottom cells (a glossary
    // term: the text on top, the actions and comments below). Draw those, or nothing would show.
    const isOuterOnly = cellCenterBlocks.length === 0;
    // The entry itself can sit in the top cell above the centre's text and actions (a photo: the
    // picture, its title and description). It opens the column, as on the site.
    const topContentBlocks = isOuterOnly ? [] : topBlocks.filter((item) => blockHasContentType(item, data, 'entity_text'));
    const contentBlocks = isOuterOnly ? [...topBlocks, ...bottomBlocks] : [...topContentBlocks, ...cellCenterBlocks];

    // UNA puts some entities' action bars (Discussions) in the top cell, where the
    // web site draws them above the content. Show them after the text, where Posts
    // keep theirs. Other top blocks stay off this layout.
    const topActionBlocks = isOuterOnly ? [] : topBlocks.filter((item) => blockHasContentType(item, data, 'entity_actions'));
    const textIndex = contentBlocks.findIndex((item) => blockHasContentType(item, data, 'entity_text'));
    const actionsAt = textIndex < 0 ? 0 : textIndex + 1;
    const centerBlocks = topActionBlocks.length
        ? [...contentBlocks.slice(0, actionsAt), ...topActionBlocks, ...contentBlocks.slice(actionsAt)]
        : contentBlocks;

    const hasTextBlock = centerBlocks.some((item) => blockHasContentType(item, data, 'entity_text'));
    const commentsAt = centerBlocks.findIndex((item) => blockHasContentType(item, data, 'comments'));
    const ownsPageComments = !!(commentsBrowse || commentsForm);
    const responsiveGuest = initialGuestEntry && responsiveGuestWeb;
    const guestRightColumn = responsiveGuestWeb && guestEntry && data?.layout_parsed
        && !ownsPageComments && !leftBarBlocks.length
        && (appSetting('layouts', data.uri) || appSetting('layouts', 'cols-c-r'))?.cells?.right?.breakpoint === 'lg';
    // Keep the default post panels mounted so Featured can follow the thread.
    const defaultGuestSidebar = guestRightColumn
        && hasTextBlock && !infoPrimaryFields?.length && commentsAt >= 0
        && canStackPostSidebar(data.layout, findElementBySource(data, blockSource(centerBlocks[commentsAt])),
            sideBarBlocks.map(item => findElementBySource(data, blockSource(item))));
    // Before the viewport resolves, position the existing author panel where the
    // folded thread will put it. After hydration the narrow DOM keeps author-first
    // keyboard order. Never render a second copy of the profile or its actions.
    const previewAuthor = initialGuestEntry && guestRightColumn && isDesktop
        && !topBlocks.length && !bottomBlocks.length && sideBarBlocks.length === 1
        && centerBlocks[0] && blockHasContentType(centerBlocks[0], data, 'feed_item')
        && canPreviewItemAuthor(data.layout,
            centerBlocks.map(item => findElementBySource(data, blockSource(item))),
            sideBarBlocks.map(item => findElementBySource(data, blockSource(item))), designbox);
    const stackFeatured = initialGuestEntry && defaultGuestSidebar;
    const stackedList = stackFeatured && !isDesktop;
    const showPanels = isDesktop || stackFeatured;

    // Desktop page keeps INFO in the right column. When that column folds
    // (mobile, or the post modal) those blocks used to append after the body.
    // Lift `entity_info` into the text block, between title and description.
    const foldSidebars = !(showPanels && !isModal);
    const foldedSideBlocks = foldSidebars ? [...sideBarBlocks, ...leftBarBlocks] : [];
    const infoBlocks = foldedSideBlocks.filter((item) => blockHasContentType(item, data, 'entity_info'));
    const otherFoldedBlocks = foldedSideBlocks.filter((item) => !blockHasContentType(item, data, 'entity_info'));
    // The primary fields are chips under the title on every size; the Info block keeps the rest.
    const allInfoBlocks = [...sideBarBlocks, ...leftBarBlocks].filter((item) => blockHasContentType(item, data, 'entity_info'));
    const primaryFields = hasTextBlock && allInfoBlocks.length > 0 && infoPrimaryFields?.length ? infoPrimaryFields : null;
    // Server panels start in desktop mode. Until the viewport is known, let CSS put
    // read-only details in the same place as the phone layout. Never repeat a mixed
    // block (it may contain a form), or a task's separately configured primary fields.
    const previewInfo = responsiveGuest && !foldSidebars && (!hydrated || !desktop) && !primaryFields
        && allInfoBlocks.every(item => findElementBySource(data, blockSource(item))?.content?.length === 1);
    const inlineInfo = previewInfo ? allInfoBlocks : infoBlocks;
    const showFoldedInfo = hasTextBlock && inlineInfo.length > 0;
    const infoPadding = previewInfo ? 'py-3 lg:hidden' : 'py-3';
    const centerPadding = (responsiveGuest ? 'lg:p-4' : 'mt-0.5 sm:m-0 sm:p-4')
        + (stackFeatured || previewAuthor ? ' max-lg:h-auto!' : '');
    const afterTitle = showFoldedInfo || primaryFields
        ? (
            <View className={primaryFields ? 'pt-2 pb-3 gap-2' : infoPadding}>
                {primaryFields ? allInfoBlocks.map((value) => (
                    <BlockByName
                        key={`primary_${value.name}`}
                        isModal={isModal}
                        initialGuestEntry={initialGuestEntry}
                        data={data}
                        name={value}
                        contentOnly
                        infoVariant="chips"
                        infoOnly={primaryFields}
                    />
                )) : null}
                {showFoldedInfo ? inlineInfo.map((value) => (
                    <BlockByName
                        key={value.name}
                        isModal={isModal}
                        initialGuestEntry={initialGuestEntry}
                        data={data}
                        name={value}
                        contentOnly
                        infoExclude={primaryFields || undefined}
                    />
                )) : null}
            </View>
        )
        : null;

    // Folded side blocks read in the page's order, not after its comments: the author opens the
    // column (where Posts keep theirs), the rest goes before a comments block the centre holds.
    const hasAuthorBlock = centerBlocks.some((item) => blockHasContentType(item, data, 'entity_author'));
    const isFoldedAuthor = (item: LayoutBlock) => !hasAuthorBlock && blockHasContentType(item, data, 'entity_author');
    const foldedAuthorBlocks = otherFoldedBlocks.filter(isFoldedAuthor);
    const foldedRestBlocks = otherFoldedBlocks.filter((item) => !isFoldedAuthor(item));
    const beforeComments = commentsAt < 0 ? centerBlocks : centerBlocks.slice(0, commentsAt);
    const fromComments = commentsAt < 0 ? [] : centerBlocks.slice(commentsAt);
    // A guest phone renders comments in the centre on the server. Keep them there
    // as the default right-hand recommendations join the single column.
    const recommendationsLast = defaultGuestSidebar || (foldSidebars && isWeb && guestEntry
        && data?.layout_parsed && !ownsPageComments && commentsAt >= 0 && foldedRestBlocks.length === 1
        && sideBarBlocks.at(-1) === foldedRestBlocks[0]
        && followsPostComments(data.layout,
            findElementBySource(data, blockSource(fromComments[0])),
            findElementBySource(data, blockSource(foldedRestBlocks[0]))));
    const tail = recommendationsLast
        ? [...fromComments, ...foldedRestBlocks]
        : [...foldedRestBlocks, ...fromComments];
    const orderedBlocks = foldSidebars
        ? [...foldedAuthorBlocks, ...beforeComments, ...(hasTextBlock ? [] : infoBlocks), ...tail]
        : centerBlocks;
    // The author opens the column on every type, as on Posts, also where UNA puts it after the
    // text and actions (photos, videos).
    const isAuthor = (item: LayoutBlock) => blockHasContentType(item, data, 'entity_author');
    const mainBlocks = [...orderedBlocks.filter(isAuthor), ...orderedBlocks.filter((item) => !isAuthor(item))];
    const commentsBlockName = blocks?.comments?.name;
    const threadBlocks = ownsPageComments
        ? mainBlocks.filter((item) => !isOwnedCommentsThreadItem(item, data, commentsData, commentsBlockName))
        : mainBlocks;

    let primaryEntry = threadBlocks.find((item) =>
        blockHasContentType(item, data, 'entity_text') || blockHasContentType(item, data, 'entity_poll'));
    // A standalone Timeline item can open the column in place of a text or poll entry.
    if (isWeb && initialGuestEntry && !primaryEntry) {
        const first = threadBlocks.find((item) => !isAuthor(item));
        if (first && blockHasContentType(first, data, 'feed_item')) primaryEntry = first;
    }
    const firstItemPadding = previewAuthor ? 'lg:pb-3 lg:pt-4 max-lg:pt-0!' : 'sm:pb-3 sm:pt-4';
    const aItems = useMemo(() => threadBlocks.map((value, index) => ({
        id: `block_${value.name}`,
        data: (
            <View className={'px-4 py-2.5 ' + (index != 0 ? 'pt-0' : firstItemPadding)}>
                <BlockByName
                    isModal={isModal}
                    data={data}
                    name={value}
                    contentOnly={true}
                    compact={compact}
                    initialGuestEntry={initialGuestEntry}
                    priorityCover={initialGuestEntry && value === primaryEntry}
                    afterTitle={blockHasContentType(value, data, 'entity_text') ? afterTitle : undefined}
                />
            </View>
        )
    })), [threadBlocks, data, isModal, afterTitle, compact, initialGuestEntry, primaryEntry, firstItemPadding]);

    const isRightCol = sideBarBlocks.length > 0 && showPanels
    const isLeftCol = leftBarBlocks.length > 0 && showPanels

    // The site footer belongs after the entire page, outside the scrolling thread
    // and resizable columns. Let short guest pages share the viewport with it.
    // A project may draw its own (`components_guest_footer` in customization/static.js).
    const guestFooter = isWeb && guestEntry ? (appStatic('components_guest_footer', undefined) ?? <PageFooter />) : null;
    // Keep a permitted guest composer in flow above the footer. A thread
    // without inputs must not leave a fixed wash over the footer controls.
    const guestComposer = guestFooter && commentsForm?.data?.inputs ? (
        <CommentsForm
            objectId={commentsObjectId}
            module={commentsModule}
            form={commentsForm}
            requestUrl={commentsRequestUrl}
        />
    ) : null;
    const guestPageStyle = { minHeight: `calc(100dvh - ${pageHeaderHeight}px - var(--neo-page-bottom, 0px))` };
    const viewProps = isWeb && !embedded && !guestFooter ? {
        style: { minHeight: !isDesktop ? windowHeight : windowHeight - 64 },
    } : {};

    const handleLayout = useCallback((event: any) => {
        //if (isWeb)
            setFormHeight(event.nativeEvent.layout.height)
    }, []);

    const handleListLayout = (event: any) => {
        setListWidth(event.nativeEvent.layout.width - 2)
    }

    // Modal only: the comments list must scroll inside its own bounded box (the
    // pinned composer sits below it), and that requires a resolved px height.
    // Ignore sub-pixel jitter so the measure→height→measure loop settles.
    const handleModalListLayout = useCallback((event: any) => {
        const next = Math.round(event.nativeEvent.layout.height)
        setModalListHeight(prev => (Math.abs(prev - next) > 1 ? next : prev))
    }, []);

    const layoutCols =
        !isLeftCol && !isRightCol
            ? 'c'
            : !isLeftCol
                ? 'c-r'
                : !isRightCol
                    ? 'l-c'
                    : 'l-c-r'

    const cellsCustomConfig = useMemo(() => {
        return (
            appSetting('layouts', data?.uri) ||
            appSetting('layouts', `cols-${layoutCols}`)
        )
    }, [data?.uri, layoutCols])

    const { cells = {} } = cellsCustomConfig || {}

    // LEFT
    const {
        breakpoint: leftBreakpoint,
        responsive: leftResponsive,
        ...leftBase
    } = cells.left ?? {}
    const leftPanelProps: Record<string, any> = resolvePanelProps(
        leftBase,
        leftResponsive,
        currentBreakpointName
    )

    // CENTER
    const {
        breakpoint: centerBreakpoint,
        responsive: centerResponsive,
        ...centerBase
    } = cells.center ?? {}
    const centerPanelProps: Record<string, any> = resolvePanelProps(
        centerBase,
        centerResponsive,
        currentBreakpointName
    )

    // RIGHT
    const {
        breakpoint: rightBreakpoint,
        responsive: rightResponsive,
        ...rightBase
    } = cells.right ?? {}
    const rightPanelProps: Record<string, any> = resolvePanelProps(
        rightBase,
        rightResponsive,
        currentBreakpointName
    )

    const onLayout = (_sizes: unknown) => {
        setTimeout(() => window.dispatchEvent(new Event('resize_panel')), 100)
    }

    // Before paint: until hydration the panels take their size from CSS (`sizes`), and the
    // group's own layout still has the server breakpoint's sizes; one painted frame of those
    // would shift the columns.
    useLayoutEffect(() => {
        const layouts = []
        if (isLeftCol) {
            layouts.push(leftPanelProps.defaultSize)
        }
        layouts.push(centerPanelProps.defaultSize)
        if (isRightCol) {
            layouts.push(rightPanelProps.defaultSize)
        }

        const isValid = layouts.length > 0 && layouts.every(s => typeof s === 'number' && s > 0)

        if (groupRef && isValid) {
            groupRef.current?.setLayout(layouts)
        }
    }, [currentBreakpointName, groupRef])

    const isMultiColumn = leftBarBlocks.length > 0 || sideBarBlocks.length > 0;

    useEffect(() => {
        if (embedded) return;
        setFooter(false);
        return () => {
            setFooter(true);
        };
    }, [embedded]);

    let offset2 = 56;
    if (isDesktop)
        offset2 += 0;// offsets in modal web

    if (!isWeb) {
            offset2 = insets.bottom + insets.top;
            if (Platform.OS == 'ios') {
                offset2 = insets.bottom + insets.top + 80;
            }
        }
    // Small screens (native + mobile web): title + back go into the pinned
    // header chrome; the author block stays in-flow in the list (like desktop
    // and the modal, which owns its own chrome).
    const headerOptions = (isModal || embedded) ? null : (
        <PageHeaderOptions
            backButton
            title={resolvePostHeaderTitle(data, headerTitle, decodeTextNode)}
            mobileOnly
        />
    );

    if (isModal) {
        return (
            <View className="w-full flex-1 relative">
                <View className="flex-1 w-full min-h-0" onLayout={handleModalListLayout}>
                        {(data as unknown) == 'loading' ?
                            <Loading />
                        : <CommentsBrowse
                            useCustomScrollHandler={true}
                            scrollToIndex={scrollToEnd}
                            addItems={aItems}
                            isModal={true}
                            browse={commentsBrowse}
                            module={commentsModule}
                            requestUrl={commentsRequestUrl}
                            replyId={replyId}
                            canPost={Boolean(commentsForm)}
                            formMsg={commentsFormMsg}
                            marginBottom={listBottomInset}
                            // The composer below is pinned only because this column is
                            // height-bounded, so the list has to scroll itself rather
                            // than delegate outwards. That needs a real px height —
                            // flex gives this wrapper one, so measure and pass it down.
                            height={modalListHeight}
                        />}
                </View>

                {/* Floats over the list (parent is `relative`) so comments scroll
                    behind the composer's bottom-anchored fade. The list keeps its
                    own clearance via `listBottomInset`. */}
                {/* `style`, not `className`: KbStickyView wraps react-native's View
                    (RNW drops className) and KeyboardStickyView on native. */}
                {ownsPageComments && (
                    <KbStickyView
                        style={{ position: 'absolute', left: 0, right: 0, bottom: 0 }}
                        offset={{ closed: 0, opened: insets.bottom }}
                    >
                        <View onLayout={handleLayout}>
                            <CommentsForm
                                isModal={isModal}
                                fadeSurface="card"
                                objectId={commentsObjectId}
                                module={commentsModule}
                                form={commentsForm}
                                requestUrl={commentsRequestUrl}
                            />
                        </View>
                    </KbStickyView>
                )}
            </View>
        )

       /* else {

            return (
                <View className="w-full flex-1 ">
                    <View className="w-full flex-1" >
                        <CommentsBrowse
                            useCustomScrollHandler={true}
                            height={windowHeight > 0 ? windowHeight - 160 : undefined}
                            scrollToIndex={scrollToEnd}
                            addItems={aItems}
                            isModal={true}
                            browse={commentsData?.content[0]?.browse}
                            module={commentsData?.content[0].browse?.data?.module || commentsData?.module}
                            requestUrl={commentsData?.content[0]?.url}
                            replyId={replyId}
                        />
                    </View>
                    <KbAvoidingView modalOffset={90}>
                        <View
                            onLayout={handleLayout}
                            className="border-t border-border/60"
                        >
                            <CommentsForm
                                isModal={isModal}
                                objectId={commentsData?.content[0]?.browse.data.object_id}
                                module={commentsData?.content[0]?.browse?.data?.module || commentsData?.module}
                                form={commentsData?.content[0]?.form}
                                requestUrl={commentsData?.content[0]?.url}
                            />
                        </View>
                    </KbAvoidingView>
                </View>
            )
        }*/
    }

    if (!isWeb || !showPanels) {
        // Native page: same overlay composer as modal (KbStickyView). KbAvoidingView
        // padding + Keyboard.dismiss after submit floated the form mid-screen.
        if (!isWeb) {
            return (
                <View {...viewProps} className="w-full h-full">
                    {headerOptions}
                    <View className="max-w-5xl w-full flex-1 bg-card text-card-foreground relative mx-auto">
                        <View className="flex-1 w-full min-h-0">
                            <CommentsBrowse
                                scrollToIndex={scrollToEnd}
                                addItems={aItems}
                                initialGuestEntry={initialGuestEntry}
                                browse={commentsBrowse}
                                module={commentsModule}
                                requestUrl={commentsRequestUrl}
                                replyId={replyId}
                                canPost={Boolean(commentsForm)}
                                formMsg={commentsFormMsg}
                                marginBottom={listBottomInset + composerBottomGap}
                            />
                        </View>
                        {ownsPageComments && (
                            <KbStickyView
                                style={{ position: 'absolute', left: 0, right: 0, bottom: composerBottomGap }}
                                offset={{ closed: 0, opened: composerStickyOpened }}
                            >
                                <View onLayout={handleLayout}>
                                    <CommentsForm
                                        isModal={isModal}
                                        fadeSurface="card"
                                        objectId={commentsObjectId}
                                        module={commentsModule}
                                        form={commentsForm}
                                        requestUrl={commentsRequestUrl}
                                    />
                                </View>
                            </KbStickyView>
                        )}
                    </View>
                </View>
            );
        }

        return (
            <View className="w-full" style={guestFooter ? guestPageStyle : viewProps.style}>
                {headerOptions}
                <View className={embedded
                    ? 'w-full flex-1'
                    : 'max-w-5xl w-full flex-1 bg-card text-card-foreground lg:rounded-2xl lg:my-4 mx-auto '
                }>
                    <View
                        onLayout={handleListLayout}
                        style={{ pointerEvents: 'box-none', ...(isFormFixed ? { marginBottom: formHeight } : null) }}
                        className="w-full flex-1 "
                    >
                        <CommentsBrowse
                            embedded={embedded}
                            scrollToIndex={scrollToEnd}
                            addItems={aItems}
                            initialGuestEntry={initialGuestEntry}
                            browse={commentsBrowse}
                            module={commentsModule}
                            requestUrl={commentsRequestUrl}
                            replyId={replyId}
                            canPost={Boolean(commentsForm)}
                            formMsg={commentsFormMsg}
                        />
                    </View>
                    {guestFooter ? guestComposer : ownsPageComments && (
                        <KbAvoidingView>
                            <EdgeBlurView
                                edge="bottom"
                                config={edgeBlurConfig('footer')}
                                onLayout={handleLayout}
                                style={isFormFixed && listWidth ? { width: listWidth + 5 } : undefined}
                                // pt-12: fade runs above the input (bottom-anchored panel grows upward).
                                className="pt-12 lg:pt-0 web:fixed web:bottom-0 web:z-50 lg:static lg:z-0 lg:w-full"
                                washClassName="bg-linear-to-t from-card from-40% to-transparent"
                            >
                                <CommentsForm
                                    isModal={isModal}
                                    objectId={commentsObjectId}
                                    module={commentsModule}
                                    form={commentsForm}
                                    requestUrl={commentsRequestUrl}
                                />
                            </EdgeBlurView>
                        </KbAvoidingView>
                    )}
                </View>
                {guestFooter}
            </View>
        );
    }

    const panelLayout = stackFeatured ? 'max-lg:block! max-lg:h-auto!'
        : previewAuthor ? 'max-lg:grid! max-lg:h-auto! max-lg:content-start' : '';
    const rightPanelClass = previewAuthor ? 'block max-lg:order-first max-lg:h-auto!'
        : stackFeatured ? 'block max-lg:h-auto!' : `hidden ${rightBreakpoint}:block`;
    const panels = (
        <PanelGroup
            ref={groupRef}
            key={`${data?.uri || 'default'}-pnl2-${cellsCustomConfig.sizable ? 'sizable' : 'static'
                }`}
            autoSaveId={
                cellsCustomConfig.sizable
                    ? `cells-${data?.uri || 'default'}`
                    : undefined
            }
            direction="horizontal"
            {...viewProps}
            className={`${contentWidth} ${panelLayout} ${isMultiColumn ? 'mx-auto' : ` mx-auto flex-1${embedded ? '' : ' h-full sm:min-h-[calc(100vh-16rem)]'}`} `}
            // Default panel-group overflow:hidden creates a scrollport and breaks
            // window-scroll sticky. clip still contains resize overflow without that.
            // Embedded list-open: grow with the blocks so the browse card scrolls.
            style={{
                ...(viewProps.style || {}),
                overflow: embedded ? 'visible' : 'clip',
                ...(embedded ? { height: 'auto', minHeight: '100%' } : {}),
            }}
            onLayout={onLayout}
        >
            {isLeftCol && (
                <>
                    <Panel
                        className={`hidden ${leftBreakpoint}:block `}
                        {...leftPanelProps}
                        sizes={{ base: leftBase, responsive: leftResponsive }}
                    >
                        <View className="h-full w-full">
                            <View
                                className={embedded
                                    ? 'web:sticky top-0 w-full hidden sm:flex gap-y-3'
                                    : 'web:sticky w-full hidden sm:flex gap-y-3 web:overflow-y-auto'}
                                style={embedded ? { top: 0 } : stickySidebarScrollStyle}
                            >
                                {
                                    leftBarBlocks.map(([, value]: any) => {
                                        return (
                                            <BlockByName key={value.name} data={data} name={value} sidebar={true} infoExclude={primaryFields || undefined} />
                                        )
                                    })}
                            </View>
                        </View>
                    </Panel>
                    <PanelHandler
                        gap={`hidden ${leftBreakpoint}:block`}
                        sizable={cellsCustomConfig.sizable}
                        panelLine={cellsCustomConfig['panel-line']}
                    />
                </>
            )}
            {/* Embedded (a task in its list) sits in a section that pads it already: no second 16px here. */}
            <Panel {...centerPanelProps} sizes={{ base: centerBase, responsive: centerResponsive }} className={embedded ? '' : centerPadding}>
                {embedded ? (
                    // A card like the side blocks next to it: on a bare background the entry read as part of the page.
                    <Block isBg className="w-full mx-auto">
                        <CommentsBrowse
                            embedded
                            scrollToIndex={scrollToEnd}
                            addItems={aItems}
                            initialGuestEntry={initialGuestEntry}
                            browse={commentsBrowse}
                            module={commentsModule}
                            requestUrl={commentsRequestUrl}
                            replyId={replyId}
                            canPost={Boolean(commentsForm)}
                            formMsg={commentsFormMsg}
                        />
                        {ownsPageComments && (
                            <CommentsForm
                                objectId={commentsObjectId}
                                module={commentsModule}
                                form={commentsForm}
                                requestUrl={commentsRequestUrl}
                            />
                        )}
                    </Block>
                ) : (
                <Block isBg={previewAuthor ? ['desktop'] : true} visibleOnEnter={previewAuthor} className="w-full mx-auto">
                    <View
                        onLayout={handleListLayout}
                        style={{ pointerEvents: 'box-none', ...(isFormFixed ? { marginBottom: formHeight } : null) }}
                        className="w-full flex-1"
                    >
                        <CommentsBrowse
                            scrollToIndex={scrollToEnd}
                            addItems={aItems}
                            initialGuestEntry={initialGuestEntry}
                            browse={commentsBrowse}
                            module={commentsModule}
                            requestUrl={commentsRequestUrl}
                            replyId={replyId}
                            canPost={Boolean(commentsForm)}
                            formMsg={commentsFormMsg}
                        />
                    </View>
                    {guestFooter ? guestComposer : ownsPageComments && (
                        <KbAvoidingView>
                            <View
                                onLayout={handleLayout}
                                style={isFormFixed && listWidth ? { width: listWidth + 5 } : undefined}
                                className="w-full max-lg:web:fixed max-lg:web:bottom-0 max-lg:z-50 lg:static min-h-4"
                            >
                                    <CommentsForm
                                        // No fade here: this branch only renders when
                                        // `isDesktop` (>= lg), where the composer is
                                        // `lg:static` — in flow, with nothing behind it.
                                        objectId={commentsObjectId}
                                        module={commentsModule}
                                        form={commentsForm}
                                        requestUrl={commentsRequestUrl}
                                    />
                            </View>
                        </KbAvoidingView>
                    )}
                </Block>
                )}
            </Panel>
            {isRightCol && (
                <>
                    <PanelHandler
                        gap={`hidden ${rightBreakpoint}:block`}
                        sizable={cellsCustomConfig.sizable}
                        panelLine={cellsCustomConfig['panel-line']}
                    />
                    <Panel
                        className={rightPanelClass}
                        {...rightPanelProps}
                        sizes={{ base: rightBase, responsive: rightResponsive }}
                    >
                        <View className="h-full w-full">
                            <View
                                // 16px between the blocks, and from the center column's: the column takes back
                                // the center's 16px padding (-ms-4; no w-full, so the box grows into it and the outer
                                // gutter stays 16px) and keeps its own for the blocks' shadows.
                                className={embedded
                                    // The centre has no padding to take back: 16px from it, tops aligned.
                                    ? 'web:sticky top-0 hidden sm:flex gap-4 sm:ps-4'
                                    : previewAuthor
                                        ? 'flex gap-4 lg:web:sticky lg:-ms-4 lg:p-4 lg:web:overflow-y-auto max-lg:static! max-lg:max-h-none! max-lg:px-4 max-lg:py-2.5 sm:max-lg:pt-4 sm:max-lg:pb-3'
                                        : stackFeatured
                                            ? 'flex gap-4 lg:web:sticky lg:-ms-4 lg:p-4 lg:web:overflow-y-auto sm:max-lg:px-4 max-lg:static! max-lg:max-h-none! max-lg:bg-card'
                                            : 'web:sticky hidden sm:flex gap-4 mt-0.5 sm:mt-0 sm:-ms-4 sm:p-4 web:overflow-y-auto'}
                                style={embedded ? { top: 0 } : stickySidebarScrollStyle}
                            >
                                {
                                    sideBarBlocks.map((value) => {
                                        if (stackFeatured && allInfoBlocks.includes(value)) {
                                            return (
                                                <View key={value.name} className="hidden lg:contents">
                                                    <BlockByName data={data} name={value} sidebar />
                                                </View>
                                            );
                                        }
                                        return (
                                            <BlockByName
                                                key={value.name}
                                                data={data}
                                                name={value}
                                                sidebar={!stackedList}
                                                stackFeatured={stackFeatured}
                                                initialGuestEntry={stackFeatured || previewAuthor}
                                                {...(previewAuthor ? { showTitle: ['desktop'], showBg: ['desktop'], showPadding: ['desktop'] } : {})}
                                                infoExclude={primaryFields || undefined}
                                            />
                                        )
                                    })}
                            </View>
                        </View>
                    </Panel>
                </>
            )}
        </PanelGroup>
    );

    if (guestFooter) {
        return (
            <View className="w-full" style={guestPageStyle}>
                {headerOptions}
                <View className={previewAuthor ? "w-full flex-auto max-lg:bg-card" : "w-full flex-auto"}>{panels}</View>
                {guestFooter}
            </View>
        );
    }

    // Stacked tablets use the panels too. PageHeaderOptions handles the desktop cutoff.
    return (
        <>
            {headerOptions}
            {panels}
        </>
    );
}