import { memo, useCallback, useMemo, useState, type ComponentType, type Dispatch, type ReactNode, type SetStateAction } from 'react';
import { useTranslation } from 'react-i18next';
import { View, Row } from 'app/design/view';
import { Text } from 'app/design/typography';
import Image from 'app/ui/atoms/image';
import Time from 'app/ui/atoms/time';
import { Skeleton } from 'app/ui/atoms/skeleton';
import AnimatedBlock from 'app/ui/atoms/animated-block';
import ViewExposure from 'app/ui/atoms/view-exposure';
import Profile from 'app/ui/molecules/profile/profile';
import LinkOrModal from 'app/ui/molecules/dialogs/link-or-modal';
import { useOpenModalByUrl, useOpenModalWithContent } from 'app/context/jotai/modal';
import { isProfileFeedEntry } from 'app/lib/feed-profile-event';
import FeedProfileComments from 'app/components/elements/feed-profile-comments';
import { isFeedModalHash, getFeedModalHistoryUrl } from 'app/ui/molecules/dialogs/form-modal';
import { toUnaDisplayImageItem } from 'app/lib/image-helpers';
import { appSetting, cn, decodeText, stripTags } from 'app/lib/util';
import {
    compactFeedRowSurfaceClass,
    extractCompactFeedPreview,
    type CompactFeedItemData,
} from 'app/lib/compact-feed-row';
import {
    ActionMenu,
    FeedEditForm,
    MenuManage,
    prepareData,
} from 'app/components/elements/feed-item-parts';

type FeedMenuData = {
    object?: string;
    items?: Array<{ name?: string; data?: Record<string, unknown> }>;
};

type FeedProfileData = {
    id?: string | number;
    module?: string;
    url?: string;
    display_name?: string;
    name?: string;
    [k: string]: unknown;
};

type FeedViewState = { view: string; data?: unknown };

const TypedActionMenu = ActionMenu as ComponentType<{ data?: FeedMenuData; compact?: boolean }>;
const TypedFeedEditForm = FeedEditForm as ComponentType<{
    setViewState: Dispatch<SetStateAction<FeedViewState>>;
    id?: number | string;
    viewState: FeedViewState;
}>;
const TypedLinkOrModal = LinkOrModal as ComponentType<{
    href?: string;
    showInModal?: boolean;
    className?: string;
    children?: ReactNode;
}>;

export type CompactFeedRowProps = {
    data: Omit<CompactFeedItemData, 'author_data' | 'context_data'> & {
        id?: number | string;
        type?: string;
        date?: number | string;
        skeleton?: boolean;
        views_record?: unknown;
        menu_actions?: FeedMenuData;
        menu_manage?: FeedMenuData;
        author_data?: FeedProfileData | null;
        context_data?: FeedProfileData | null;
    };
    listIndex?: number;
    listCount?: number;
};

function withCommentCallback(menu: FeedMenuData | undefined, callback: (initFormData?: { cmt_id?: number }) => void): FeedMenuData | undefined {
    if (!menu?.items?.some((x) => x.name === 'item-comment' && x.data)) return menu;
    return {
        ...menu,
        items: menu.items.map((x) =>
            x.name === 'item-comment' && x.data
                ? { ...x, data: { ...x.data, callback } }
                : x
        ),
    };
}

function buildCompactActionText(
    data: CompactFeedRowProps['data'],
    t: (key: string) => string
): string {
    const type = String(data?.type || '');
    if (!type) return '';
    const typeKey = 'feed_type_' + type;
    let label = t(typeKey);
    if (label === typeKey) {
        const itemKey = 'item_' + type;
        const item = t(itemKey);
        label = item === itemKey ? '' : `${t('added a')} ${item}`;
    }
    return decodeText(stripTags(label)).trim();
}

export const CompactFeedRow = memo(function CompactFeedRow({
    data,
    listIndex,
    listCount,
}: CompactFeedRowProps) {
    const isSkeleton = Boolean(data?.skeleton);
    const { t } = useTranslation();
    const [viewState, setViewState] = useState<{ view: string; data?: unknown }>({ view: '' });
    const openModalByUrl = useOpenModalByUrl();
    const openModalWithContent = useOpenModalWithContent();

    const isCommentsModal = Boolean(appSetting('browse', 'show_in_modal', 'bx_timeline'));
    const { url } = useMemo(() => prepareData(data), [data]);

    const showCommentsModal = useCallback(
        (initFormData?: { cmt_id?: number }) => {
            if (isProfileFeedEntry(data)) {
                openModalWithContent({
                    title: data.author_data?.display_name || ' ',
                    content: <FeedProfileComments data={data} />,
                });
                return;
            }
            const cleanUrl = url.startsWith('/') ? url.slice(1) : url;
            const cmtId = initFormData?.cmt_id ?? 0;
            const modalUrl = cleanUrl + (cmtId > 0 ? `#cmt_id=${cmtId}` : '#cmts');
            openModalByUrl(
                modalUrl,
                isFeedModalHash() ? getFeedModalHistoryUrl(modalUrl.replace(/#cmts$/, '')) : ''
            );
        },
        [url, data, openModalByUrl, openModalWithContent]
    );

    const menuActions = useMemo(
        () => (isCommentsModal ? withCommentCallback(data?.menu_actions, showCommentsModal) : data?.menu_actions),
        [isCommentsModal, data?.menu_actions, showCommentsModal]
    );

    const surfaceClass = compactFeedRowSurfaceClass({ listIndex, listCount });

    if (viewState.view === 'deleted') return null;

    if (isSkeleton) {
        return (
            <View className={cn('w-full', surfaceClass)}>
                <Row className="w-full items-center gap-3 px-4 py-3 min-h-[68px]">
                    <Skeleton className="h-9 w-9 shrink-0" rounded="rounded-full" visible />
                    <View className="flex-1 min-w-0 gap-1.5">
                        <Skeleton className="h-4 w-3/4" rounded="rounded-md" visible />
                        <Skeleton className="h-3 w-1/2" rounded="rounded-md" visible />
                    </View>
                    <Row className="items-center gap-2 shrink-0">
                        <Skeleton className="h-7 w-9" rounded="rounded-full" visible />
                        <Skeleton className="h-7 w-9" rounded="rounded-full" visible />
                    </Row>
                </Row>
            </View>
        );
    }

    const dataIcon =
        typeof data?.object_privacy_view === 'number' && data.object_privacy_view < 0 && data.feed_type !== 'owner'
            ? data.context_data
            : data.author_data;

    const authorName = String(dataIcon?.display_name || dataIcon?.name || '').trim();
    const actionText = buildCompactActionText(data, t);
    const preview = extractCompactFeedPreview(data, {
        stripTags,
        decodeText,
        toDisplayImage: (pic) => toUnaDisplayImageItem(pic as Parameters<typeof toUnaDisplayImageItem>[0]) as Record<string, unknown> | null,
    });
    const showInModal = Boolean(appSetting('browse', 'show_in_modal', data?.type));
    const numericTs = data?.date !== undefined && data?.date !== null ? Number(data.date) : Number.NaN;
    const hasTs = Number.isFinite(numericTs) && numericTs > 0;
    const headline = preview.primaryText || authorName;

    return (
        <AnimatedBlock>
            <ViewExposure record={data?.views_record}>
                {viewState.view === 'edited' && (
                    <TypedFeedEditForm setViewState={setViewState} id={data.id} viewState={viewState} />
                )}
                <View className={cn('w-full', surfaceClass)}>
                    <Row className="w-full flex-wrap @list-narrow/list:flex-nowrap items-start @list-narrow/list:items-center gap-x-3 gap-y-1.5 px-3 py-2.5 @list-narrow/list:px-4 @list-narrow/list:py-3 @list-narrow/list:min-h-[68px] web:hover:bg-muted/40 web:transition-colors">
                        <TypedLinkOrModal
                            href={url}
                            showInModal={showInModal}
                            className="flex basis-full @list-narrow/list:basis-auto flex-1 min-w-0 flex-row items-start @list-narrow/list:items-center gap-2.5 @list-narrow/list:gap-3"
                        >
                            <View className="shrink-0 mt-0.5 @list-narrow/list:mt-0">
                                <Profile
                                    {...dataIcon}
                                    displayType="unit_wo_info"
                                    displaySize="md"
                                    emulate
                                />
                            </View>

                            <View className="flex-1 min-w-0 gap-0.5">
                                {headline ? (
                                    <Text
                                        numberOfLines={preview.hasTitle ? 1 : 2}
                                        className="text-[15px] leading-5 font-semibold text-foreground tracking-tight line-clamp-2 @list-narrow/list:line-clamp-1"
                                    >
                                        {headline}
                                    </Text>
                                ) : null}
                                {preview.excerpt ? (
                                    <Text
                                        numberOfLines={1}
                                        className="text-[13px] leading-[18px] text-secondary-foreground line-clamp-1"
                                    >
                                        {preview.excerpt}
                                    </Text>
                                ) : null}
                                <Row className="items-center gap-1 min-w-0 overflow-hidden">
                                    <Text
                                        numberOfLines={1}
                                        className="flex-1 min-w-0 text-xs leading-4 text-muted-foreground truncate"
                                    >
                                        {authorName ? (
                                            <Text className="text-xs leading-4 font-medium text-secondary-foreground">
                                                {authorName}
                                            </Text>
                                        ) : null}
                                        {authorName && hasTs ? ' · ' : ''}
                                        {hasTs ? (
                                            <Time stylesName="text-xs leading-4 text-muted-foreground" ts={numericTs} />
                                        ) : null}
                                        {actionText ? ` · ${actionText}` : ''}
                                    </Text>
                                </Row>
                            </View>

                            {preview.thumb ? (
                                <View className="flex-none w-11 h-11 rounded-lg overflow-hidden bg-muted self-center">
                                    <Image
                                        {...preview.thumb}
                                        alt=""
                                        view="cover"
                                        className="u-cover w-full h-full"
                                        sizes="44px"
                                    />
                                </View>
                            ) : null}
                        </TypedLinkOrModal>

                        <Row className="w-full ps-11 @list-narrow/list:w-auto @list-narrow/list:ps-0 shrink-0 items-center gap-1">
                            {menuActions ? <TypedActionMenu data={menuActions} compact /> : null}
                            <View className="ms-auto @list-narrow/list:ms-0">
                                <MenuManage
                                    id={data.id}
                                    menu={data?.menu_manage}
                                    setViewState={setViewState}
                                    data={data}
                                />
                            </View>
                        </Row>
                    </Row>
                </View>
            </ViewExposure>
        </AnimatedBlock>
    );
});

export default CompactFeedRow;
