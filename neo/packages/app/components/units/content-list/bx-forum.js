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
    UnitAuthor,
    UnitImage,
    UnitText,
    UnitTitle,
    UnitWrapper,
    getShowInModal,
    UnitContentCard,
} from 'app/components/units/helpers';
import {
    buildDiscussionMoreItems,
    discussionRowSurfaceClass,
    resolveDiscussionActivity,
    resolveDiscussionRowMetrics,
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

function DiscussionLikeButton({ reaction, fallbackCount, objectId }) {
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
    const isDisabled = !reaction || !currentUser || ((live.is_disabled ?? action?.is_disabled === true) && !(isVoted && canUndo));

    const mine = useMemo(() => {
        if (!isVoted) return [];
        if (Array.isArray(live.reactions)) return live.reactions;
        if (Array.isArray(action?.reactions)) return action.reactions;
        const single = live.reaction || action?.reaction;
        return single ? [single] : [];
    }, [isVoted, live.reactions, live.reaction, action?.reactions, action?.reaction]);

    const defaultReaction = action?.default || reaction?.options?.default || 'like';
    const shownReaction = mine[mine.length - 1] || '';

    const totalCount = reaction
        ? sumReactionCounterItems(counter?.items, live.counter)
        : fallbackCount;

    const handlePress = useCallback(
        (event) => {
            event?.stopPropagation?.();
            if (isWeb) event?.preventDefault?.();
            if (isDisabled || !resolvedId) return;

            const targetReaction = isVoted && canUndo && shownReaction ? shownReaction : defaultReaction;
            const had = mine.includes(targetReaction);

            FeedbackHaptics();
            playCue('toggle', { direction: had ? 'back' : 'forward', group: 'reactions' });

            const nextMine = had ? mine.filter((name) => name !== targetReaction) : [targetReaction];
            const nextCounts = {};
            const baseItems = Array.isArray(counter?.items) ? counter.items : [];
            for (const item of baseItems) {
                if (!item?.name || item.name === 'default') continue;
                const current = Number(live.counter ? live.counter['count_' + item.name] : item.count) || 0;
                nextCounts['count_' + item.name] = current;
            }
            if (live.counter) {
                for (const [k, v] of Object.entries(live.counter)) {
                    if (k.startsWith('count_') && k !== 'count_default') {
                        nextCounts[k] = Number(v) || 0;
                    }
                }
            }
            const bump = (name, by) => {
                nextCounts['count_' + name] = Math.max(0, (nextCounts['count_' + name] ?? 0) + by);
            };
            bump(targetReaction, had ? -1 : 1);
            if (!had) {
                for (const prevName of mine) {
                    if (prevName !== targetReaction) bump(prevName, -1);
                }
            }

            const before = live;
            const change = ++changesRef.current;
            const sync = syncsRef.current;
            const undo = () => {
                if (changesRef.current !== change) return;
                setLive((prev) => ({
                    ...prev,
                    is_voted: before.is_voted,
                    reactions: before.reactions,
                    reaction: before.reaction,
                    counter: syncsRef.current === sync ? before.counter : prev.counter,
                }));
            };

            setLive((prev) => ({
                ...prev,
                is_voted: nextMine.length > 0,
                reactions: nextMine,
                reaction: nextMine[nextMine.length - 1] ?? 'default',
                counter: { ...(prev.counter ?? {}), ...nextCounts },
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
                    const nextReactions = Array.isArray(responseData.reactions)
                        ? responseData.reactions
                        : responseData.is_voted && responseData.reaction
                          ? [responseData.reaction]
                          : [];
                    applyUpdate({ ...responseData, reactions: nextReactions });
                }
            ).catch(() => {
                undo();
            });
        },
        [isDisabled, resolvedId, isVoted, canUndo, shownReaction, defaultReaction, mine, counter, live, system, setLive, applyUpdate]
    );

    const toneClass = isVoted ? 'text-primary' : 'text-muted-foreground';
    const label = `${t('Like')}: ${totalCount}`;

    if (isDisabled) {
        return (
            <Row className="items-center gap-1.5 py-1 px-1" accessibilityLabel={label}>
                <Icon
                    icon="ThumbsUp"
                    size={16}
                    fill={isVoted ? 'currentColor' : undefined}
                    className={toneClass}
                />
                <Text className={cn('text-sm font-medium tabular-nums', toneClass)}>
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
            className="flex-row items-center gap-1.5 py-1 px-1.5 rounded-md web:hover:bg-muted/60 web:transition-colors web:cursor-pointer"
        >
            <Icon
                icon="ThumbsUp"
                size={16}
                fill={isVoted ? 'currentColor' : undefined}
                className={toneClass}
            />
            <Text className={cn('text-sm font-medium tabular-nums', toneClass)}>
                <CountText text={String(totalCount)} value={totalCount} owner={resolvedId} />
            </Text>
        </Pressable>
    );
}

// A discussion's card in search results: UnitContentCard, as the other content cards.
Units.Search = function Search({ data, listIndex }) {
    return <UnitContentCard data={data} module="bx_forum" listIndex={listIndex} />;
};

Units.Small = function Small({ data }) {
    const isSkeleton = data?.skeleton;
    return (
        <UnitWrapper data={data} as="list" padding="p-2">
            <View className="aspect-video flex-none rounded-xl overflow-hidden mb-auto w-full bg-muted">
                <UnitImage
                    image={data.image}
                    alt={data.title}
                    skeleton={isSkeleton}
                    view="cover"
                    skeletonClassName="h-full w-full"
                    rounded="rounded-xl"
                />
            </View>
            <View className="flex-auto sm:h-40 flex-col p-2">
                <UnitTitle
                    title={data.title}
                    skeleton={isSkeleton}
                    skeletonClassName="h-6 w-3/4 mt-2"
                />
                <UnitText
                    text={data.summary_plain}
                    skeleton={isSkeleton}
                    numberOfLines={3}
                    skeletonClassName="h-16 w-full mt-2"
                    className="text-muted-foreground mt-2 mb-auto text-xs"
                />
                <UnitAuthor authorData={data.author_data} skeleton={isSkeleton} className="mt-2" />
            </View>
        </UnitWrapper>
    );
};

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
    const numericTs = activity.ts !== null ? Number(activity.ts) : NaN;
    const hasNumericTs = Number.isFinite(numericTs) && numericTs > 0;
    const actionVerb = activity.kind === 'reply' ? t('replied') : t('posted');

    return (
        <View className={cn('w-full', surfaceClass)}>
            <Row className="w-full items-center gap-3 px-4 py-3.5 min-h-[68px] web:hover:bg-muted/40 web:transition-colors">
                <LinkOrModal
                    href={data?.url}
                    showInModal={showInModal}
                    className="flex-1 min-w-0 flex-row items-center gap-3"
                >
                    <View className="shrink-0">
                        <Profile
                            {...data?.author_data}
                            displayType="unit_wo_info"
                            displaySize="md"
                            emulate
                        />
                    </View>

                    <View className="flex-1 min-w-0 gap-0.5">
                        <Row className="items-center gap-1.5 min-w-0">
                            {metrics.isPinned ? (
                                <Icon icon="Pin" size={14} className="shrink-0 text-primary" />
                            ) : null}
                            {metrics.isLocked ? (
                                <Icon icon="Lock" size={14} className="shrink-0 text-muted-foreground" />
                            ) : null}
                            {metrics.isResolved ? (
                                <Icon icon="CircleCheck" size={14} className="shrink-0 text-emerald-600 dark:text-emerald-400" />
                            ) : null}
                            <Text
                                numberOfLines={1}
                                className="flex-1 min-w-0 text-[15px] leading-5 font-semibold text-foreground truncate"
                            >
                                {data?.title}
                            </Text>
                        </Row>

                        <Row className="items-center gap-1 min-w-0 overflow-hidden">
                            {activity.kind === 'reply' ? (
                                <Icon
                                    icon="CornerDownRight"
                                    size={13}
                                    className="shrink-0 text-muted-foreground"
                                />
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
                                        <Time
                                            stylesName="text-xs leading-4 text-muted-foreground"
                                            ts={numericTs}
                                        />
                                    </>
                                ) : null}
                                {metrics.categoryName ? ` · ${metrics.categoryName}` : ''}
                            </Text>
                        </Row>
                    </View>
                </LinkOrModal>

                <Row className="shrink-0 items-center gap-2 sm:gap-3">
                    <DiscussionLikeButton
                        reaction={metrics.reactions}
                        fallbackCount={metrics.likesCount}
                        objectId={data?.id}
                    />

                    <LinkOrModal
                        href={metrics.commentsUrl}
                        showInModal={showInModal}
                        className="flex-row items-center gap-1.5 py-1 px-1.5 rounded-md web:hover:bg-muted/60 web:transition-colors"
                        accessibilityLabel={`${t('Comments')}: ${metrics.commentsCount}`}
                    >
                        <Icon icon="MessageCircle" size={16} className="text-muted-foreground" />
                        <Text className="text-sm font-medium tabular-nums text-muted-foreground">
                            {metrics.commentsCount}
                        </Text>
                    </LinkOrModal>

                    {moreItems.length > 0 ? (
                        <DropdownMenu
                            mode="popup"
                            align="right"
                            items={moreItems}
                            onSelect={handleMoreSelect}
                            buttonProps={{
                                image: 'Ellipsis',
                                style: 'borderless',
                                borderShape: 'circle',
                                controlSize: 'mini',
                                accessibilityLabel: t('More options'),
                            }}
                        />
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
