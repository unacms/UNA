import { View, Row } from 'app/design/view'
import { BlockByData, BlockByName } from 'app/components/block'
import React, { useState, useMemo, useRef, useLayoutEffect, useCallback } from 'react'
import { appSetting } from 'app/lib/util'
import { usePref, setPref } from 'app/context/prefs'
import { useCurrentUser } from 'app/context/user'
import { isHiddenOn } from 'app/lib/hidden-on'
import Profile from 'app/ui/molecules/profile/profile'
import { Text } from 'app/design/typography'
import { Platform } from 'react-native'
import { FeedSegments } from 'app/components/elements/feed-controls'
import {
    Panel,
    PanelGroup,
    PanelHandler,
    resolvePanelProps
} from 'app/ui/molecules/page/resizable-panels'
import { useLayoutSettings } from 'app/context/layout-settings'
import Badge from 'app/ui/molecules/profile/badge'
import Badges from 'app/ui/molecules/profile/badges'
import { useScreenTier, useBreakpointName } from 'app/context/measure';
import { useHeaderHeight, useInformerStripVisibleHeight } from 'app/context/jotai/layout';
import { PageHeaderOptions } from 'app/ui/molecules/header/options';
import { NeoButtonLink } from 'app/design/controls';
import HomeCover from 'app/components/elements/covers/home-cover';
import { PageFooter } from 'app/components/nav/menu-footer';
import { hasMenuProfile } from 'app/components/elements/profile-menu';
import { useTranslation } from 'react-i18next';
import EmptyState from 'app/ui/molecules/misc/empty-state';
import { isPageCoverHiddenOn } from 'app/lib/page-cover';
import { emptyHomeState, homeFeedBlocks, pickFeedType } from 'app/lib/feed-switcher';

// A block UNA marks `splash_only` (the sign-in and join blocks while they are off for the apps) is for the splash,
// which finds it in the page's blocks; the home page leaves it out.
const mapLayoutBlocks = (items = []) =>
    items.filter((item) => !item?.splash_only).map(({ source }) => ({
        name: source,
        block: { name: source },
    }));

const defineCells = (blocks, data) => {
    if (data?.layout_parsed) {
        const elements = data.elements || {};
        return {
            sideBarBlocks: mapLayoutBlocks(elements.cell_right),
            centerBlocks: mapLayoutBlocks(elements.cell_top),
            navBarBlocks: mapLayoutBlocks(elements.cell_left),
            topBlocks: [],
        };
    }

    const mapFromBlocks = (predicate) =>
        Object.entries(blocks || {})
            .filter(([, value]) => predicate(value))
            .map(([key, value]) => ({ name: key, block: value }));

    const sideBarBlocks = mapFromBlocks(b => b.sidebar);
    const topBlocks = mapFromBlocks(b => b.topbar);
    const centerBlocks = mapFromBlocks(b => b.center);
    const navBarBlocks = mapFromBlocks(b => b.leftbar);
    return { sideBarBlocks, topBlocks, centerBlocks, navBarBlocks };
};


/**
 * UNA's left column draws the member's profile itself: its Profile stats block, a `profile_menu` item with the member
 * in `profile` (UNA 15.0 and later). The home then draws no profile row of its own; for an older UNA, which sends only
 * the menu, it does.
 */
export const leftCellHasProfile = (data) =>
    Boolean(data?.layout_parsed) && (data?.elements?.cell_left || []).some((block) =>
        Array.isArray(block?.content) && block.content.some((item) => item?.type === 'profile_menu' && hasMenuProfile(item?.data)))

/**
 * What the home page has beside and under its top blocks on this screen: side columns (web only, where they are
 * pinned to the window: the member's profile or left blocks, right blocks) and a feed (a guest's home
 * has none unless UNA gives guests a timeline block).
 */
const homeColumns = ({ isWeb, currentUser, hasFeed, navBarBlocks, sideBarBlocks }) => {
    const hasProfile = Boolean(appSetting('layout', 'show_profile_info') && currentUser)
    const hasLeftColumn = (hasProfile || navBarBlocks.length > 0)
    const hasSideColumns = isWeb && (hasLeftColumn || sideBarBlocks.length > 0)
    // Native: the feed list owns the scrolling and the space under the floating header, so the cover and the center
    // blocks go at the top of the list (centerInFeed). Above the list they would sit under the header.
    const centerInFeed = !isWeb && hasFeed && !hasSideColumns
    return { hasSideColumns, hasFeed, centerInFeed, centerAbove: !hasSideColumns && !centerInFeed }
}

/** The top blocks open the middle column beside side columns, else they run across the page's content width. */
const topBlocksClassName = (inColumn) => inColumn
    ? 'w-full gap-4 pb-4'
    : `${appSetting('layout', 'page_content_width_default')} mx-auto gap-4 px-0 pt-0 sm:px-4 sm:pt-4`

export default function PageCustomHome({ data, blocks }) {
/*
return <View className='bg-blue-500 w-full h-full pt-24'>
 <Link
                            href={'/view-persons-profile/dr-andrey-yasko-phd'}
                    
                          
                        >
                            <Text>df sdf sdf</Text>
                        </Link>
</View>*/
 /*   return  <>
   
    <NeoButton style="bordered" label="Save" image="Save" onPress={() => {}} />
         <NeoButton style="bordered" width="fill" align="start" controlSize="large" onPress={() => {}}>
                                <Row className="flex-row items-center gap-3 flex-1 w-full">
                                    <Icon icon="FileText" size={22} className="text-foreground" />
                                    <View className="flex-1">
                                        <Text className="text-foreground font-medium">Untitled.md</Text>
                                        <Text className="text-muted-foreground text-xs">Edited 5 minutes ago</Text>
                                    </View>
                                    <Icon icon="ChevronRight" size={20} className="text-muted-foreground" />
                                </Row>
                            </NeoButton>
        </>*/
  /*  return <>
    <View className='mt-24'>
    <Button onPress={() => {
        console.log('onPress')
    }} title="Button" variant="primary" startDecorator='Plus'></Button>

<Button onPress={() => {
        console.log('onPress')
    }} variant="primary" startDecorator='Plus'></Button>
    <Button onPress={() => {
        console.log('onPress')
    }} variant="primary" startDecorator='Minus' rounded></Button>
    <Button  title="NoButton" variant="primary" startDecorator='Plus'></Button>
     <ButtonLink  fullWidth href='/about' title="ButtonLink" variant="primary" startDecorator='Plus'></ButtonLink>
     <ButtonLink   href='https://www.google.com' target='_blank' title="ButtonLink google" variant="primary" ></ButtonLink>


    

     <Link href='https://www.google.com' target='_blank'>google</Link>
     </View>
    </>  */
    /*  return <>
      <Text fontFamily="font-main" className="text-red-500 text-3xl" >The quick brown fox jumps over the lazy dog.  
 Packz my box with five dozen liquor jugs. 
 </Text>
      <Text fontFamily="font-title" className="text-red-500 text-3xl" >The quick brown fox jumps over the lazy dog.  
 Pack my box with five dozen liquor jugs.    
 </Text>
 
  <Text  className="text-red-500 text-3xl" >The quick brown fox jumps over the lazy dog.  
 Pack my box with five dozen liquor jugs.   
 </Text>
 </>
    /* const wh = useWindowWidth();
     console.log("whwhwh", wh)
     return
    /*   const currentBreakpoint = useBreakpoint();
      const isDesktop = useIsDesktop();
      // const windowSize = useWindowSize();
       //console.log("!!!!!!!useWindowSize ", windowSize )
          console.log("!!!!!!!bucket ", currentBreakpoint )
 return;*/
    //  return <Button variant="accent" title="dfsdfsd" startDecorator="Plus"></Button>

    // return <Loading/>
    /*return (
    <Text className="text-red-500">zcxzxc zxc<Icon className="text-red-500 " icon="Plus"></Icon></Text>
    <Button startDecorator="Plus" title="fdfdsf" variant="badge"></Button>
     <Button startDecorator="Plus" variant="badge" title="fdfdsf"></Button>
</>
    )*/
    const { t } = useTranslation()
    const isWeb = Platform.OS === 'web'
    const tier = useScreenTier()
    const { feedUnit } = useLayoutSettings();

    const headerHeight = useHeaderHeight();
    // The fixed side columns start under the informer strip while it is in view (layout.web.js).
    const columnsTop = headerHeight + useInformerStripVisibleHeight();
    const [sideBarWidth, setSideBarWidth] = useState(undefined);
    const [asideWidth, setAsideWidth] = useState(undefined);

    const { currentUser } = useCurrentUser()
    const { sideBarBlocks, navBarBlocks, topBlocks, centerBlocks } = useMemo(() => defineCells(blocks, data), [blocks, data])
    const rows = useMemo(() => homeFeedBlocks(
        (data?.elements?.cell_center || []).filter(block => !block.splash_only),
        block => !isHiddenOn(block.hidden_on, tier, !isWeb)
    ), [data, tier, isWeb])
    const primary = rows.findIndex(({ block }) => block.content?.[0]?.data?.unit === 'feed')
    // Projects without a parsed Studio layout still supply their own named lists.
    const projectFeeds = data?.layout_parsed ? [] : appSetting('feed', 'list').filter(item => blocks?.[item.name + '_feed'])
    const projectType = pickFeedType(usePref('feedType'), projectFeeds, appSetting('feed', 'default_feed'))
    const hasFeed = primary >= 0 || projectFeeds.length > 0

    const handleSideBarLayout = useCallback(({ nativeEvent: { layout } }) => {
        const nextWidth = layout?.width;
        if (!nextWidth) return;
        setSideBarWidth(prevWidth => (prevWidth === nextWidth ? prevWidth : nextWidth));
    }, []);

    const handleAsideLayout = useCallback(({ nativeEvent: { layout } }) => {
        const nextWidth = layout?.width;
        if (!nextWidth) return;
        setAsideWidth(prevWidth => (prevWidth === nextWidth ? prevWidth : nextWidth));
    }, []);

    const profileFromUna = leftCellHasProfile(data);


    let dUser = Object.assign({}, currentUser)
    dUser.url_avatar = dUser.avatar
    dUser.url = appSetting('dashboard', 'url')
    
    // UNA's home cover (Studio > Pages > Home > Cover, sent as `cover_home`) and the blocks of the top cell (the home
    // menu). On the web the side columns are fixed to the window, so whatever is above them would slide under them:
    // with side columns these go at the top of the middle column, above the feed; without any (a guest's home), across
    // the page's content width above it, as UNA's site shows them.
    const { hasSideColumns, centerInFeed, centerAbove } = homeColumns({ isWeb, currentUser, hasFeed, navBarBlocks, sideBarBlocks })
    const hasTop = Boolean(data?.cover_home) || centerBlocks?.length > 0
    const emptyHome = emptyHomeState({
        ready: Boolean(data?.elements && !data.page_status && data.layout !== 'splash'),
        hasCover: Boolean(data?.cover_home && !isPageCoverHiddenOn(data.cover_hidden_on, tier, !isWeb)),
        hasBlocks: Boolean(centerBlocks.length || topBlocks.length || rows.length || hasFeed),
        operator: Boolean(currentUser?.operator),
    })
    const BlocksCenter = hasTop ? <View className={topBlocksClassName(hasSideColumns)}>
        <HomeCover cover={data?.cover_home} hiddenOn={data?.cover_hidden_on} />
        {centerBlocks?.map((item, index) => {
            return (
                <BlockByName
                    key={'block_' + index}
                    name={item.block}
                    data={data}
                    {...item.block.props}
                />
            )
        })}</View> : null

    const renderRow = ({ block, legacy }, index, headerBlocks) => (
        <View key={block.id ?? index} className="mb-0.5 sm:mb-3">
            <BlockByData
                uri={data.uri}
                url={data.url}
                data={block}
                name={block.source}
                legacyFeeds={legacy}
                unitMode={block.content?.[0]?.data?.unit === 'feed' ? feedUnit : undefined}
                exProps={{ headerBlocks }}
            />
        </View>
    )

    // Web siblings keep the composer mounted through a view change. On native,
    // the primary list scrolls its preceding blocks under the floating header.
    const before = centerInFeed ? (
        <>
            {BlocksCenter}
            {rows.slice(0, primary).map((row, index) => renderRow(row, index))}
        </>
    ) : null
    const projectHeader = (
        <>
            {centerInFeed ? BlocksCenter : null}
            {topBlocks.map(({ block }, index) => (
                <BlockByName key={index} name={block} data={data} {...block.props} />
            ))}
            <FeedSegments items={projectFeeds} selected={projectType} onSelect={name => setPref('feedType', name)} />
        </>
    )
    const FeedContent = data?.layout_parsed
        ? rows.map((row, index) => centerInFeed && index < primary ? null : renderRow(row, index, index === primary ? before : null))
        : hasFeed ? (
            <View key={projectType}>
                <BlockByName data={data} name={blocks[projectType + '_feed_form']} />
                <BlockByName data={data} name={blocks[projectType + '_feed']} unitMode={feedUnit} exProps={{ headerBlocks: projectHeader }} />
            </View>
        ) : projectHeader

    const AsideContent = (
        <>
            {sideBarBlocks.map((item, index) => {
                return (
                    <BlockByName
                        exProps={item.block}
                        key={'block_' + index}
                        name={item.block}
                        data={data}
                        {...item.block.props}
                    />
                )
            })}
        </>
    )

    const SideBarContent = (
        <View
            style={{
                top: columnsTop,
                height: `calc(100vh - ${columnsTop}px)`,
                width: sideBarWidth,
            }}
            className="flex-auto min-w-0 p-4 pb-20 lg:pb-4 gap-4 fixed overflow-scroll"
        >
            
                {/* A guest's home without the splash (Studio > Designer > Splash off) has no profile to show, and UNA's left
                    block draws the member itself where it sends one (leftCellHasProfile). */}
                {appSetting('layout', 'show_profile_info') && currentUser && !profileFromUna && (
                    <View className="-mx-2">
                        <NeoButtonLink
                            href={currentUser.url}
                            alt={currentUser.display_name}
                            style="borderless"
                            // Matches the sidebar menu items below (see
                            // menu-items/sidebar-with-wrapper.js) so the profile row
                            // is not taller than the list it sits above.
                            controlSize="regular"
                            width="fill"
                            align="start"
                            contentInsets={{ x: 8 }}
                            className="group"
                        >
                            <Row className="w-full min-w-0 items-center">
                                <View className="shrink-0">
                                    <Profile
                                        {...currentUser}
                                        url_avatar={currentUser.avatar}
                                        color={currentUser.color}
                                        displayType="unit_wo_info"
                                        displaySize="sm"
                                        showLinks={false}
                                    />
                                </View>
                                <Row className="flex-auto min-w-0 items-center gap-1">
                                    <Row className="items-center gap-1 flex-auto min-w-0">
                                        <Text className="px-2 text-sm leading-tighter font-semibold truncate text-card-foreground web:group-hover:text-foreground">
                                            {currentUser.display_name}
                                        </Text>
                                        {currentUser.badges ? <Badges badges={currentUser.badges} size="xs" /> : null}
                                    </Row>
                                    {currentUser.membership_name ? (
                                        <Badge
                                            size="xs"
                                            variant="default"
                                            data={{
                                                text: currentUser.membership_name,
                                                icon: currentUser.membership_icon,
                                                icon_url: currentUser.membership_icon_url
                                            }}
                                        />
                                    ) : null}
                                </Row>
                            </Row>
                        </NeoButtonLink>
                    </View>
                )}

                {navBarBlocks.map((item, index) => {
                    return (
                        <View className={appSetting('layout', 'show_profile_info') || index > 0 ? " " : ''} key={'block_' + index}>
                            <BlockByName
                                name={item.block}
                                data={data}
                                {...item.block.props}
                            />
                        </View>
                    )
                })}
            
        </View>
    )

    const AsidePanelContent = (
        <View
            style={{
                top: columnsTop,
                height: `calc(100vh - ${columnsTop}px)`,
                width: asideWidth,
            }}
            className="fixed min-w-0 overflow-scroll p-4 gap-4"
        >
           
            {AsideContent}
        </View>
    )

    const cellsCustomConfig = useMemo(() => {
        return appSetting('layouts', 'home') || appSetting('layouts', 'cols-l-c-r');
    }, []);
    const groupRef = useRef(null);
    const { cells = {} } = cellsCustomConfig || {};
    const currentBreakpointName = useBreakpointName();

    // LEFT
    const {
        breakpoint: leftBreakpoint = 'md',
        responsive: leftResponsive,
        ...leftBase
    } = cells.left ?? {};
    const leftPanelProps = resolvePanelProps(leftBase, leftResponsive, currentBreakpointName);


    // CENTER
    const {
        breakpoint: centerBreakpoint,
        responsive: centerResponsive,
        ...centerBase
    } = cells.center ?? {};
    const centerPanelProps = resolvePanelProps(centerBase, centerResponsive, currentBreakpointName);

    // RIGHT
    const {
        breakpoint: rightBreakpoint = 'lg',
        responsive: rightResponsive,
        ...rightBase
    } = cells.right ?? {};
    const rightPanelProps = resolvePanelProps(rightBase, rightResponsive, currentBreakpointName);

    const onLayout = useCallback((_sizes) => {
        if (isWeb) {
            setTimeout(() => window.dispatchEvent(new Event('resize_panel')), 100);
        }
    }, [isWeb]);

    // Before paint: until hydration the panels take their size from CSS (`sizes`), and the
    // group's own layout still has the server breakpoint's sizes; one painted frame of those
    // would shift the columns.
    useLayoutEffect(() => {
        if (isWeb) {
            groupRef.current?.setLayout([
                leftPanelProps.defaultSize,
                centerPanelProps.defaultSize,
                rightPanelProps.defaultSize,
            ]);
        }
    }, [
        isWeb,
        currentBreakpointName,
        leftPanelProps.defaultSize,
        centerPanelProps.defaultSize,
        rightPanelProps.defaultSize,
    ]);

    const content = (
        <>
            {/* The home cover is the page's heading: no title in the header over it. */}
            {data?.cover_home ? <PageHeaderOptions showTitle={false} /> : null}
            {centerAbove ? BlocksCenter : null}
        
            {emptyHome || hasFeed || hasSideColumns || rows.length || topBlocks.length ? <PanelGroup
                ref={groupRef}
                key={`cells-home${cellsCustomConfig.sizable ? 'sizable' : 'static'}`}
                autoSaveId={cellsCustomConfig.sizable ? `cells-home` : undefined}
                direction="horizontal"
                className={`${appSetting('layout', 'page_content_width_default')} mx-auto flex-auto flex-row`}
                onLayout={onLayout}
            >
                {isWeb && (
                    <>
                        <Panel
                            className={`hidden ${leftBreakpoint}:block w-full`}
                            sizes={{ base: leftBase, responsive: leftResponsive }}
                            {...leftPanelProps}
                        >
                            <View onLayout={handleSideBarLayout} layoutBeforePaint className="flex-auto h-full w-full">
                                {SideBarContent}
                            </View>
                        </Panel>
                        <PanelHandler
                            gap={`hidden ${leftBreakpoint}:block`}
                            sizable={cellsCustomConfig.sizable}
                            panelLine={cellsCustomConfig['panel-line']}
                        />
                    </>
                )}
                <Panel
                    className="w-full min-w-0 native:w-full"
                    sizes={{ base: centerBase, responsive: centerResponsive }}
                    {...centerPanelProps}
                >
                    <View className={`${appSetting('layout', 'feed_container')}`}>
                        {hasSideColumns ? BlocksCenter : null}
                        {FeedContent}
                        {emptyHome ? (
                            <EmptyState
                                fallbackTitle={t('Nothing here yet')}
                                state={emptyHome === 'operator' ? { text: t('home_feed_setup') } : undefined}
                            />
                        ) : null}
                    </View>
                </Panel>

                {isWeb && (
                    <>
                        <PanelHandler
                            gap={`hidden ${rightBreakpoint}:block`}
                            sizable={cellsCustomConfig.sizable}
                            panelLine={cellsCustomConfig['panel-line']}
                        />
                        <Panel
                            className={`hidden ${rightBreakpoint}:block w-full`}
                            sizes={{ base: rightBase, responsive: rightResponsive }}
                            {...rightPanelProps}
                        >
                            <View onLayout={handleAsideLayout} layoutBeforePaint className="flex-auto h-full w-full">
                                {AsidePanelContent}
                            </View>
                        </Panel>
                    </>
                )}
            </PanelGroup> : null}
        </>
    )

    // A member's feed loads on as it scrolls and has the footer's links in the account menu. A guest's home ends with
    // the site footer, at the bottom of the screen at least, as UNA's does.
    if (currentUser) return content
    return (
        <View className="w-full flex-col" style={isWeb ? { minHeight: `calc(100dvh - ${headerHeight}px - var(--neo-page-bottom, 0px))` } : undefined}>
            {content}
            <View className="flex-1" />
            <PageFooter />
        </View>
    )
}
