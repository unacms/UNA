import { useCallback, useMemo, useRef } from 'react';
import { Platform } from 'react-native';
import { Text } from 'app/design/typography';
import { View, Row, Pressable } from 'app/design/view';
import Time from 'app/ui/atoms/time';
import { Skeleton } from 'app/ui/atoms/skeleton';
import { Icon } from 'app/ui/atoms/icon';
import CountText from 'app/ui/atoms/count-text';
import DropdownMenu from 'app/ui/atoms/dropdown-menu';
import LinkOrModal from 'app/ui/molecules/dialogs/link-or-modal';
import ElementScore from 'app/ui/molecules/objects/scores';
import Profile from 'app/ui/molecules/profile/profile';
import { useCurrentUser } from 'app/context/user';
import { useObjectState } from 'app/lib/object-state';
import {
    objectKey,
    mergeState,
    objectRequest,
    votedChannel,
    useVotedSubscription,
} from 'app/ui/molecules/objects/helpers';
import { appSetting, cn, FeedbackHaptics, sanitazeUrl, setClipboard } from 'app/lib/util';
import { playCue } from 'app/lib/sound';
import { useRouter } from 'app/lib/hooks/router';
import {
    UnitImage,
    UnitText,
    UnitTitle,
    UnitWrapper,
    getShowInModal,
    UnitContentCard,
} from 'app/components/units/helpers';
import {
    buildDiscussionMoreItems,
    computeOptimisticReactionCounts,
    discussionRowSurfaceClass,
    extractResponseReactions,
    isDiscussionReactionDisabled,
    resolveDiscussionActivity,
    resolveDiscussionRowMetrics,
    resolveTargetReaction,
    resolveViewerReactions,
    sumReactionCounterItems,
} from './bx-forum-helpers';
import { useTranslation } from 'react-i18next';

const Units = {};
const isWeb = Platform.OS === 'web';

const reactionsStateFromProps = (props) => ({
    action: props.action,
    counter: props.counter,
    live: props.ts !== undefined ? { ts: props.ts } : {},
    ts: props.ts,
});

function DiscussionLikeButton({ reaction, fallbackCount, objectId, compact = false }) {
    const { t } = useTranslation();
    const { currentUser } = useCurrentUser();
    const system = reaction?.system || 'bx_forum_reactions';
    const resolvedId = reaction?.object_id ?? objectId ?? 0;
    const key = objectKey(reaction?.type || 'reactions', system, resolvedId);
    const channel = votedChannel(system, reaction?.type || 'reactions', resolvedId);

    const reactionProps = useMemo(
        () => ({
            action: reaction?.action,
            counter: reaction?.counter,
            ts: reaction?.ts,
        }),
        [reaction]
    );

    const [objectState, setObjectState] = useObjectState(key, reactionProps, reactionsStateFromProps);
    const action = objectState?.action;
    const counter = objectState?.counter;
    const live = useMemo(() => objectState?.live || {}, [objectState?.live]);

    const changesRef = useRef(0);
    const syncsRef = useRef(0);

    const setLive = useCallback(
        (updater) => {
            setObjectState((prev) => ({
                ...prev,
                live: typeof updater === 'function' ? updater(prev.live || {}) : updater,
            }));
        },
        [setObjectState]
    );

    const applyUpdate = useCallback(
        (next) => {
            if (next?.reactions !== undefined || next?.reaction !== undefined || next?.is_voted !== undefined) {
                changesRef.current += 1;
            }
            if (next?.counter !== undefined) {
                syncsRef.current += 1;
            }
            setLive((prev) => mergeState(prev, next));
        },
        [setLive]
    );

    useVotedSubscription({
        channel,
        currentUserId: currentUser ? currentUser.id : 0,
        onUpdate: applyUpdate,
    });

    const isVoted = live.is_voted ?? action?.is_voted === true;
    const canUndo = action?.is_undo !== false;
    const isDisabled = isDiscussionReactionDisabled({
        reaction,
        currentUser,
        liveDisabled: live.is_disabled,
        actionDisabled: action?.is_disabled,
        isVoted,
        canUndo,
    });

    const mine = useMemo(
        () => resolveViewerReactions(isVoted, live, action),
        [isVoted, live, action]
    );

    const defaultReaction = action?.default || reaction?.options?.default || 'like';
    const shownReaction = mine[mine.length - 1] || '';

    const totalCount = reaction
        ? sumReactionCounterItems(counter?.items, live.counter)
        : fallbackCount;

    const revertLive = useCallback(
        (before, change, sync) => {
            if (changesRef.current !== change) return;
            setLive((prev) => ({
                ...prev,
                is_voted: before.is_voted,
                reactions: before.reactions,
                reaction: before.reaction,
                counter: syncsRef.current === sync ? before.counter : prev.counter,
            }));
        },
        [setLive]
    );

    const handlePress = useCallback(
        (event) => {
            event?.stopPropagation?.();
            if (isWeb) event?.preventDefault?.();
            if (isDisabled || !resolvedId) return;

            const targetReaction = resolveTargetReaction(isVoted, canUndo, shownReaction, defaultReaction);
            const had = mine.includes(targetReaction);

            FeedbackHaptics();
            playCue('toggle', { direction: had ? 'back' : 'forward', group: 'reactions' });

            const nextMine = had ? mine.filter((name) => name !== targetReaction) : [targetReaction];
            const baseItems = Array.isArray(counter?.items) ? counter.items : [];
            const nextCounts = computeOptimisticReactionCounts(baseItems, live.counter, mine, targetReaction, had);

            const before = live;
            const change = ++changesRef.current;
            const sync = syncsRef.current;
            const undo = () => revertLive(before, change, sync);

            setLive((prev) => ({
                ...prev,
                is_voted: nextMine.length > 0,
                reactions: nextMine,
                reaction: nextMine[nextMine.length - 1] ?? 'default',
                counter: { ...prev.counter, ...nextCounts },
            }));

            objectRequest(
                { service: 'TemplVoteServices', system, objectId: resolvedId },
                'do',
                { value: 1, reaction: targetReaction },
                (responseData) => {
                    if (!responseData || responseData.code) {
                        undo();
                        return;
                    }
                    applyUpdate({ ...responseData, reactions: extractResponseReactions(responseData) });
                }
            ).catch(undo);
        },
        [isDisabled, resolvedId, isVoted, canUndo, shownReaction, defaultReaction, mine, counter, live, system, setLive, applyUpdate, revertLive]
    );

    const toneClass = isVoted ? 'text-accent-700 dark:text-accent-300' : 'text-muted-foreground';
    const label = `${t('Like')}: ${totalCount}`;
    const iconSize = compact ? 14 : 16;
    const textClass = compact ? 'text-xs font-semibold tabular-nums' : 'text-sm font-medium tabular-nums';
    const pillBgClass = isVoted
        ? 'bg-accent-200/60 dark:bg-accent-900/60'
        : compact
            ? 'bg-button'
            : 'bg-transparent web:hover:bg-button';
    const pillSizeClass = compact ? 'h-7 px-2 gap-1' : 'h-8 px-2 gap-1.5';

    if (isDisabled) {
        return (
            <Row
                className={cn(
                    'items-center rounded-full',
                    pillSizeClass,
                    compact || isVoted ? pillBgClass : 'bg-transparent'
                )}
                accessibilityLabel={label}
            >
                <Icon
                    icon="ThumbsUp"
                    size={iconSize}
                    fill={isVoted ? 'currentColor' : undefined}
                    className={toneClass}
                />
                <Text className={cn(textClass, toneClass)}>
                    {totalCount}
                </Text>
            </Row>
        );
    }

    return (
        <Pressable
            onPress={handlePress}
            accessibilityRole="button"
            accessibilityLabel={label}
            accessibilityState={{ selected: isVoted }}
            className={cn(
                'flex-row items-center rounded-full web:transition-colors web:cursor-pointer',
                pillSizeClass,
                pillBgClass
            )}
        >
            <Icon
                icon="ThumbsUp"
                size={iconSize}
                fill={isVoted ? 'currentColor' : undefined}
                className={toneClass}
            />
            <Text className={cn(textClass, toneClass)}>
                <CountText text={String(totalCount)} value={totalCount} owner={resolvedId} />
            </Text>
        </Pressable>
    );
}

// A discussion's card in search results: UnitContentCard, as the other content cards.
Units.Search = function Search({ data, listIndex }) {
    return <UnitContentCard data={data} module="bx_forum" listIndex={listIndex} />;
};

Units.Small = function Small({ data, module }) {
    const { t } = useTranslation();
    const isSkeleton = Boolean(data?.skeleton);
    const metrics = useMemo(() => resolveDiscussionRowMetrics(data), [data]);

    if (isSkeleton) {
        return (
            <UnitWrapper data={data} module={module} as="list" padding="p-0">
                <View className="flex-1 flex-col gap-2 p-4 min-w-0">
                    <Row className="items-center justify-between gap-2">
                        <Skeleton className="h-5 w-20" rounded="rounded-full" visible />
                        <Skeleton className="h-3.5 w-8" rounded="rounded-md" visible />
                    </Row>
                    <Skeleton className="h-5 w-4/5 mt-0.5" rounded="rounded-md" visible />
                    <Skeleton className="h-4 w-full" rounded="rounded-md" visible />
                    <Skeleton className="h-4 w-2/3" rounded="rounded-md" visible />
                    <Row className="mt-auto pt-3 items-center justify-between gap-2">
                        <Row className="items-center gap-1.5 flex-1 min-w-0">
                            <Skeleton className="h-5 w-5 shrink-0" rounded="rounded-full" visible />
                            <Skeleton className="h-3.5 w-24" rounded="rounded-md" visible />
                        </Row>
                        <Row className="items-center gap-1.5 shrink-0">
                            <Skeleton className="h-7 w-14" rounded="rounded-full" visible />
                            <Skeleton className="h-7 w-9" rounded="rounded-full" visible />
                        </Row>
                    </Row>
                </View>
            </UnitWrapper>
        );
    }

    const numericPostedTs = metrics.postedTs !== null ? Number(metrics.postedTs) : Number.NaN;
    const hasPostedTs = Number.isFinite(numericPostedTs) && numericPostedTs > 0;
    const hasTopMeta = Boolean(
        metrics.categoryName || metrics.isPinned || metrics.isResolved || metrics.isLocked || hasPostedTs
    );
    const showImage = Boolean(data?.image);

    return (
        <UnitWrapper data={data} module={module} as="list" padding="p-0" className="h-full">
            <View className="flex-1 flex-col h-full min-w-0">
                {showImage ? (
                    <View className="p-2 pb-0">
                        <View className="aspect-video w-full rounded-xl overflow-hidden bg-muted outline outline-1 -outline-offset-1 outline-black/10 dark:outline-white/10">
                            <UnitImage
                                image={data.image}
                                alt={data.title}
                                view="cover"
                                rounded="rounded-xl"
                            />
                        </View>
                    </View>
                ) : null}
                <View className="flex-1 flex-col gap-2 p-4 min-w-0">
                    {hasTopMeta ? (
                        <Row className="items-center justify-between gap-2 min-w-0">
                            <View className="flex-1 min-w-0 flex-row items-center">
                                {metrics.categoryName ? (
                                    <View className="flex-row items-center max-w-full bg-button rounded-full px-2 py-0.5 min-w-0">
                                        <Text
                                            numberOfLines={1}
                                            className="text-xs leading-4 font-medium text-secondary-foreground truncate"
                                        >
                                            {metrics.categoryName}
                                        </Text>
                                    </View>
                                ) : null}
                            </View>
                            <Row className="shrink-0 items-center gap-1.5">
                                {metrics.isPinned ? <Icon icon="Pin" size={14} className="shrink-0 text-primary" /> : null}
                                {metrics.isResolved ? (
                                    <Icon icon="CircleCheck" size={14} className="shrink-0 text-emerald-600 dark:text-emerald-400" />
                                ) : null}
                                {metrics.isLocked ? <Icon icon="Lock" size={14} className="shrink-0 text-muted-foreground" /> : null}
                                {hasPostedTs ? (
                                    <Time stylesName="text-xs leading-4 text-muted-foreground" ts={numericPostedTs} />
                                ) : null}
                            </Row>
                        </Row>
                    ) : null}

                    <View className="gap-1.5 min-w-0">
                        <UnitTitle
                            title={data?.title}
                            numberOfLines={2}
                            className="text-base leading-6 font-semibold tracking-tight text-foreground web:hover:underline"
                        />
                        {data?.summary_plain ? (
                            <UnitText
                                text={data.summary_plain}
                                numberOfLines={2}
                                className="text-sm leading-5 text-secondary-foreground"
                            />
                        ) : null}
                    </View>

                    <Row className="mt-auto pt-3 items-center justify-between gap-2 min-w-0">
                        <Row className="flex-1 min-w-0 items-center gap-1.5">
                            <View className="shrink-0">
                                <Profile
                                    {...data?.author_data}
                                    displayType="unit_wo_info"
                                    displaySize="2xs"
                                    className="min-w-control-mini min-h-control-mini items-center justify-center"
                                    emulate
                                />
                            </View>
                            {metrics.authorName ? (
                                <Text
                                    numberOfLines={1}
                                    className="flex-1 min-w-0 text-xs leading-4 font-medium text-secondary-foreground truncate"
                                >
                                    {metrics.authorName}
                                </Text>
                            ) : null}
                        </Row>
                        <Row className="shrink-0 items-center gap-1.5">
                            {metrics.scores ? (
                                <ElementScore
                                    {...metrics.scores}
                                    params={{
                                        ...(metrics.scores.params || {}),
                                        button_size: 'mini',
                                        show_combined: true,
                                    }}
                                />
                            ) : (
                                <DiscussionLikeButton
                                    reaction={metrics.reactions}
                                    fallbackCount={metrics.likesCount}
                                    objectId={data?.id}
                                    compact
                                />
                            )}
                            <Row
                                className="items-center gap-1 h-7 px-1.5 rounded-full"
                                accessibilityLabel={`${t('Comments')}: ${metrics.commentsCount}`}
                            >
                                <Icon icon="MessageCircle" size={14} className="text-muted-foreground" />
                                <Text className="text-xs font-medium tabular-nums text-muted-foreground">
                                    {metrics.commentsCount}
                                </Text>
                            </Row>
                        </Row>
                    </Row>
                </View>
            </View>
        </UnitWrapper>
    );
};

function DiscussionRowTitle({ title, isPinned, isLocked, isResolved }) {
    return (
        <Row className="items-start @list-narrow/list:items-center gap-1.5 min-w-0">
            {isPinned ? <Icon icon="Pin" size={14} className="shrink-0 text-primary mt-0.5 @list-narrow/list:mt-0" /> : null}
            {isLocked ? <Icon icon="Lock" size={14} className="shrink-0 text-muted-foreground mt-0.5 @list-narrow/list:mt-0" /> : null}
            {isResolved ? (
                <Icon icon="CircleCheck" size={14} className="shrink-0 text-emerald-600 dark:text-emerald-400 mt-0.5 @list-narrow/list:mt-0" />
            ) : null}
            <Text
                numberOfLines={2}
                className="flex-1 min-w-0 text-[15px] leading-5 font-semibold text-foreground line-clamp-2 @list-narrow/list:line-clamp-1"
            >
                {title}
            </Text>
        </Row>
    );
}

function DiscussionRowSubtitle({ activity, categoryName, actionVerb }) {
    const numericTs = activity.ts !== null ? Number(activity.ts) : Number.NaN;
    const hasNumericTs = Number.isFinite(numericTs) && numericTs > 0;

    return (
        <Row className="items-center gap-1 min-w-0 overflow-hidden">
            {activity.kind === 'reply' ? (
                <Icon icon="CornerDownRight" size={13} className="shrink-0 text-muted-foreground" />
            ) : null}
            <Text
                numberOfLines={1}
                className="flex-1 min-w-0 text-xs leading-4 text-muted-foreground truncate"
            >
                {activity.actorName ? `${activity.actorName} ` : ''}
                {actionVerb}
                {hasNumericTs ? (
                    <>
                        {' '}
                        <Time stylesName="text-xs leading-4 text-muted-foreground" ts={numericTs} />
                    </>
                ) : null}
                {categoryName ? ` · ${categoryName}` : ''}
            </Text>
        </Row>
    );
}

Units.Base = function Base({ data, module, listIndex, listCount, inCompactList }) {
    const { t } = useTranslation();
    const router = useRouter();
    const isSkeleton = Boolean(data?.skeleton);

    const activity = useMemo(() => resolveDiscussionActivity(data), [data]);
    const metrics = useMemo(() => resolveDiscussionRowMetrics(data), [data]);
    const moreItems = useMemo(
        () => buildDiscussionMoreItems(data, t('Copy link')),
        [data, t]
    );

    const surfaceClass = discussionRowSurfaceClass({
        inCompactList: Boolean(inCompactList),
        listIndex,
        listCount,
    });

    const handleMoreSelect = useCallback(
        (item) => {
            if (!item) return;
            if (item.name === 'copy-link') {
                const relativeUrl = sanitazeUrl(data?.url || '');
                if (!relativeUrl) return;
                const fullUrl =
                    isWeb && typeof window !== 'undefined'
                        ? new URL(relativeUrl, window.location.origin).toString()
                        : `${appSetting('config', 'app_url') || ''}${relativeUrl}`;
                void setClipboard(fullUrl).catch(() => {});
                return;
            }
            if (item.link) {
                router.push(sanitazeUrl(item.link));
            }
        },
        [data?.url, router]
    );

    if (isSkeleton) {
        return (
            <View className={cn('w-full', surfaceClass)}>
                <Row className="w-full items-center gap-3 px-4 py-3.5 min-h-[68px]">
                    <Skeleton className="h-9 w-9 shrink-0" rounded="rounded-full" visible />
                    <View className="flex-1 min-w-0 gap-1.5">
                        <Skeleton className="h-4 w-3/4" rounded="rounded-md" visible />
                        <Skeleton className="h-3 w-1/2" rounded="rounded-md" visible />
                    </View>
                    <Row className="items-center gap-3 shrink-0">
                        <Skeleton className="h-4 w-9" rounded="rounded-md" visible />
                        <Skeleton className="h-4 w-9" rounded="rounded-md" visible />
                    </Row>
                </Row>
            </View>
        );
    }

    const showInModal = getShowInModal(module ?? data?.module);
    const actionVerb = activity.kind === 'reply' ? t('replied') : t('posted');

    return (
        <View className={cn('w-full', surfaceClass)}>
            <Row className="w-full flex-wrap @list-narrow/list:flex-nowrap items-start @list-narrow/list:items-center gap-x-3 gap-y-1.5 px-3 py-2.5 @list-narrow/list:px-4 @list-narrow/list:py-3.5 @list-narrow/list:min-h-[68px] web:hover:bg-muted/40 web:transition-colors">
                <LinkOrModal
                    href={data?.url}
                    showInModal={showInModal}
                    className="flex basis-full @list-narrow/list:basis-auto flex-1 min-w-0 flex-row items-start @list-narrow/list:items-center gap-2.5 @list-narrow/list:gap-3"
                >
                    <View className="shrink-0 mt-0.5 @list-narrow/list:mt-0">
                        <Profile
                            {...data?.author_data}
                            displayType="unit_wo_info"
                            displaySize="md"
                            emulate
                        />
                    </View>

                    <View className="flex-1 min-w-0 gap-0.5">
                        <DiscussionRowTitle
                            title={data?.title}
                            isPinned={metrics.isPinned}
                            isLocked={metrics.isLocked}
                            isResolved={metrics.isResolved}
                        />
                        <DiscussionRowSubtitle
                            activity={activity}
                            categoryName={metrics.categoryName}
                            actionVerb={actionVerb}
                        />
                    </View>
                </LinkOrModal>

                <Row className="w-full ps-11 @list-narrow/list:w-auto @list-narrow/list:ps-0 shrink-0 items-center gap-1 @list-narrow/list:gap-2">
                    <DiscussionLikeButton
                        reaction={metrics.reactions}
                        fallbackCount={metrics.likesCount}
                        objectId={data?.id}
                    />

                    <LinkOrModal
                        href={metrics.commentsUrl}
                        showInModal={showInModal}
                        className="flex flex-row items-center gap-1.5 h-8 px-2 rounded-full web:hover:bg-button web:transition-colors"
                        alt={`${t('Comments')}: ${metrics.commentsCount}`}
                    >
                        <Icon icon="MessageCircle" size={16} className="text-muted-foreground" />
                        <Text className="text-sm font-medium tabular-nums text-muted-foreground">
                            {metrics.commentsCount}
                        </Text>
                    </LinkOrModal>

                    {moreItems.length > 0 ? (
                        <View className="ms-auto @list-narrow/list:ms-0">
                            <DropdownMenu
                                mode="popup"
                                align="end"
                                items={moreItems}
                                onSelect={handleMoreSelect}
                                buttonProps={{
                                    image: 'Ellipsis',
                                    style: 'borderless',
                                    borderShape: 'circle',
                                    controlSize: 'mini',
                                    classNames: { surface: 'w-8 h-8 min-w-8' },
                                    accessibilityLabel: t('More options'),
                                }}
                            />
                        </View>
                    ) : null}
                </Row>
            </Row>
        </View>
    );
};

export default function BxForum({ data, module, unitType, mode, listIndex, listCount, inCompactList }) {
    const variantProps = { data, module, listIndex, listCount, inCompactList };
    if (mode === 'search') return <Units.Search {...variantProps} />;

    const map =
        appSetting('browse', 'unit_by_mode_' + module) ||
        appSetting('browse', 'unit_by_mode_default') ||
        {};
    const variant = map[unitType] || 'Base';

    if (variant === 'Small') return <Units.Small {...variantProps} />;
    if (variant === 'Search') return <Units.Search {...variantProps} />;
    return <Units.Base {...variantProps} />;
}
