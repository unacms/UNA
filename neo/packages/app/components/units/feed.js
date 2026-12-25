import { Suspense, useState, useMemo, useCallback } from 'react'
import { appSetting } from 'app/lib/util'
import { View, Row } from 'app/design/view'
import { useTranslation } from 'react-i18next'
import { NeoButtonLink } from 'app/design/controls'

import {
    CommentsSection,
    MenuManage,
    ActionsAndStats,
    Author,
    AuthorActions,
    UnitFeed,
    prepareData,
    MainContent,
    FeedEditForm,
} from 'app/components/elements/feed-item-parts'

import { CompactFeedRow } from 'app/components/units/compact-feed-row'
import { CardFeed, CardHeader, CardTitle } from 'app/ui/molecules/page/card';
import AnimatedBlock from 'app/ui/atoms/animated-block'
import { components } from 'app/components/registry'
import Scroll from 'app/ui/molecules/page/scroll'
import { useOpenModalByUrl, useOpenModalWithContent } from 'app/context/jotai/modal';
import { isProfileFeedEntry } from 'app/lib/feed-profile-event';
import FeedProfileComments from 'app/components/elements/feed-profile-comments';
import { isFeedModalHash, getFeedModalHistoryUrl } from 'app/ui/molecules/dialogs/form-modal';
import { Skeleton } from 'app/ui/atoms/skeleton';
import ViewExposure from 'app/ui/atoms/view-exposure';

function TimelineRecommendations({ data }) {
    const { t } = useTranslation()
    const Unit = components['content-list'][data.module]

    return (
        <AnimatedBlock>
            <CardFeed className="mb-0.5 sm:mb-4" padding="py-2 overflow-hidden">
                <CardHeader className=" px-3 lg:px-4 pt-2 sm:pt-3 flex-row items-center justify-between">
                    <CardTitle className="text-secondary-foreground">{t(data.title)}</CardTitle>
                </CardHeader>
                <View className="overflow-hidden px-px ">
                    <Scroll horizontal={true} step={300} className='w-full'>
                        <Row className="gap-3 bg-background/60 mt-3 p-3">
                            {data.content.data.map((item, index) => (
                                <View className="w-[320px] gap-x-4" key={item.id ?? index}>
                                    <Suspense fallback={null}>
                                        <Unit data={item} module={data.module} unitType={'context_recommendations'} />
                                    </Suspense>
                                </View>
                            ))}
                        </Row>
                    </Scroll>
                </View>
                <View className="p-2">
                    <NeoButtonLink
                        href={data.content.page_url}
                        label={t('View all')}
                        style="link"
                        controlSize="small"
                        width="fill"
                        haptics="Medium"
                    />
                </View>
            </CardFeed>
        </AnimatedBlock>
    )
}

/**
 * Copy of a UNA menu with `callback` set on its `item-comment` entry. A copy,
 * not an in-place edit: `data` is the query cache object, shared by every
 * render and reader of the feed.
 */
function withCommentCallback(menu, callback) {
    if (!menu?.items?.some((x) => x.name === 'item-comment' && x.data)) return menu
    return {
        ...menu,
        items: menu.items.map((x) =>
            x.name === 'item-comment' && x.data
                ? { ...x, data: { ...x.data, callback } }
                : x
        ),
    }
}

function DefaultUnit({ data }) {
    if (data.type == 'timeline_recommendations') {
        return <TimelineRecommendations data={data} />
    }

    return <DefaultFeedUnit data={data} />
}

/** The compact feed (`feed_unit: small`): Discussions-style scannable list rows inside one card surface. */
function SmallUnit({ data, listIndex, listCount }) {
    if (data.type == 'timeline_recommendations') {
        return <TimelineRecommendations data={data} />
    }

    return <CompactFeedRow data={data} listIndex={listIndex} listCount={listCount} />
}

function DefaultFeedUnit({ data, compact = false }) {
    const isSkeleton = data?.skeleton;
    const { t } = useTranslation()
    const [viewState, setViewState] = useState({ view: '' })
    const openModalByUrl = useOpenModalByUrl();
    const openModalWithContent = useOpenModalWithContent();

    const isCommentsModal = appSetting('browse', 'show_in_modal', 'bx_timeline') // && isWeb
    const { url, commentsData, isShowMoreComments } = useMemo(
        () => prepareData(data),
        [data]
    )

    const showCommentsModal = useCallback((initFormData) => {
        // An entry about a profile ("Muha joined"): its page is the profile, which is no content
        // page to draw in the post modal. Its comments open next to a small card of the profile.
        if (isProfileFeedEntry(data)) {
            openModalWithContent({
                title: data.author_data?.display_name || ' ',
                content: <FeedProfileComments data={data} />,
            });
            return;
        }
        const url2 = (url.startsWith('/') ? url.slice(1) : url) + (initFormData?.cmt_id > 0 ? '#cmt_id=' + initFormData?.cmt_id : '#cmts');
        // #cmts (scroll + focus the comment form) is only for the click, not for reopening after reload
        openModalByUrl(url2, isFeedModalHash() ? getFeedModalHistoryUrl(url2.replace(/#cmts$/, '')) : '');
    }, [url, data, openModalByUrl, openModalWithContent])

    const menuActions = useMemo(
        () => isCommentsModal ? withCommentCallback(data?.menu_actions, showCommentsModal) : data?.menu_actions,
        [isCommentsModal, data?.menu_actions, showCommentsModal]
    )
    const menuCounters = useMemo(
        () => isCommentsModal ? withCommentCallback(data?.menu_counters, showCommentsModal) : data?.menu_counters,
        [isCommentsModal, data?.menu_counters, showCommentsModal]
    )

    if (viewState.view == 'deleted') return null

    return (
        <AnimatedBlock>
          {/* The post counts a view once it was on screen (UNA's `views_record`). */}
          <ViewExposure record={isSkeleton ? null : data?.views_record}>
            {viewState.view == 'edited' && (
                <FeedEditForm
                    setViewState={setViewState}
                    id={data.id}
                    viewState={viewState}
                />
            )}
            <CardFeed
                className="mb-0.5 sm:mb-3"
                padding="px-0"
            >
                <Row className="gap-3 ps-4 pt-4 pe-3 pb-3 flex-auto">
                    <Skeleton visible={isSkeleton} preset='feed_author'>
                        <Author data={data} url={url} t={t} />
                        <Row className="flex-none mb-auto -mt-1 items-center gap-1">
                            <AuthorActions data={data} />
                            <MenuManage
                                id={data.id}
                                menu={data?.menu_manage}
                                setViewState={setViewState}
                                data={data}
                            />
                        </Row>
                    </Skeleton>
                </Row>
                <View className="flex-auto px-4 ">
                    <Skeleton visible={isSkeleton} preset='multitext'>
                        <MainContent url={url} data={data} compact={compact} />
                    </Skeleton>
                </View>
                {/* Actions and stats on one line, the stats above when both don't fit (the menu's Counters). */}
                <View className="flex-auto p-3">
                    <ActionsAndStats actions={menuActions} counters={appSetting('feed', 'counters_menu') ? menuCounters : null} />
                </View>
                {commentsData && !compact && (
                    <View className="">
                        <CommentsSection
                            url={url}
                            t={t}
                            isCommentsModal={isCommentsModal}
                            showCommentsModal={showCommentsModal}
                            commentsDataInline={commentsData}
                            data={data}
                            isShowMoreComments={isShowMoreComments}
                        />
                    </View>
                )}
            </CardFeed>
          </ViewExposure>
        </AnimatedBlock>
    )
}

function SearchUnit({ data }) {
    return <View className="@lg/list:p-1.5"><UnitFeed_ data={{ ...data, cmts: {} }} /></View>
}

export default function UnitFeed_({ data, mode, listIndex, listCount }) {
    const UnitView = mode == 'search' ? SearchUnit : UnitFeed
    return (
        <UnitView
            data={data}
            mode={mode}
            listIndex={listIndex}
            listCount={listCount}
            SmallUnit={SmallUnit}
            DefaultUnit={DefaultUnit}
        />
    )
}
