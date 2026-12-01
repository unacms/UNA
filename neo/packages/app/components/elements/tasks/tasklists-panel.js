import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { View, Row, Pressable } from 'app/design/view';
import { Text } from 'app/design/typography';
import { Icon } from 'app/ui/atoms/icon';
import { cn, decodeTextNode } from 'app/lib/util';
import { TaskActionsDropdown } from './actions';
import { isSameListId, isTasklistGroup, listIdOrNull, tasklistProgress } from './helpers';

function TasklistProgress({ percent = 0 }) {
    const clamped = Math.min(100, Math.max(0, Number(percent) || 0));

    return (
        <View
            className="h-1 w-full overflow-hidden rounded-full bg-button"
            accessibilityRole="progressbar"
            accessibilityValue={{ min: 0, max: 100, now: Math.round(clamped) }}
        >
            {clamped > 0 ? (
                <View className="h-full rounded-full bg-primary" style={{ width: `${clamped}%` }} />
            ) : null}
        </View>
    );
}

function isRowSelected(item, selectedId, selectedContextId) {
    if (!isSameListId(selectedId, item?.id)) return false;
    if (item?.context_id == null || selectedContextId == null) return true;
    return String(item.context_id) === String(selectedContextId);
}

function Chevron({ expanded, size = 16 }) {
    return (
        <Icon
            icon={expanded ? 'ChevronDown' : 'ChevronRight'}
            size={size}
            className="text-muted-foreground shrink-0"
        />
    );
}

function TasklistRow({ item, selected, onSelect, actionHandlers }) {
    const { percent, total, done } = tasklistProgress(item);
    const completed = item?.done != null ? done : Math.round((percent / 100) * total);
    return (
        <Row className={cn('items-center gap-1 rounded-lg pr-1', selected && 'bg-muted/50')}>
            <Pressable
                onPress={() => onSelect(item)}
                className="min-w-0 flex-1 gap-1.5 px-2 py-2 web:hover:bg-muted/50 rounded-lg"
                accessibilityLabel={total
                    ? `${item.title}, ${completed} / ${total}`
                    : item.title}
            >
                <Row className="items-center gap-2">
                    <Text className="min-w-0 flex-1 text-sm font-medium text-card-foreground" numberOfLines={1}>
                        {item.title}
                    </Text>
                    {total ? (
                        <Text className="shrink-0 text-xs tabular-nums text-muted-foreground">
                            {completed} / {total}
                        </Text>
                    ) : null}
                </Row>
                <TasklistProgress percent={percent} />
            </Pressable>
            {item.actions?.length ? (
                <TaskActionsDropdown actions={item.actions} {...actionHandlers} />
            ) : null}
        </Row>
    );
}

/** A context (space/profile) with its tasklists, collapsible. */
function TasklistGroup({ group, selectedId, selectedContextId, onSelect, actionHandlers }) {
    const { t } = useTranslation();
    const [expanded, setExpanded] = useState(true);
    const groupSelected = selectedContextId != null
        && String(selectedContextId) === String(group.id)
        && listIdOrNull(selectedId) == null;

    return (
        <View className="gap-1">
            <Row className={cn(
                'items-center rounded-lg',
                groupSelected && 'bg-muted/50',
            )}>
                <Pressable
                    onPress={() => onSelect(group)}
                    className="min-w-0 flex-1 flex-row items-center gap-2 py-2 px-2 web:hover:bg-muted/50 rounded-lg"
                    accessibilityRole="button"
                    accessibilityLabel={decodeTextNode(group.title)}
                >
                    <Text className="min-w-0 flex-1 text-sm font-semibold text-foreground" numberOfLines={1}>
                        {group.title}
                    </Text>
                </Pressable>
                <Pressable
                    onPress={() => setExpanded((prev) => !prev)}
                    className="shrink-0 p-2 web:hover:bg-muted/50 rounded-lg"
                    accessibilityRole="button"
                    accessibilityLabel={expanded ? t('Collapse') : t('Expand')}
                >
                    <Chevron expanded={expanded} size={14} />
                </Pressable>
            </Row>
            {expanded ? (group.children || []).map((item) => (
                <TasklistRow
                    key={item.id}
                    item={item}
                    selected={isRowSelected(item, selectedId, selectedContextId)}
                    onSelect={onSelect}
                    actionHandlers={actionHandlers}
                />
            )) : null}
        </View>
    );
}

/**
 * Sidebar with tasklists. `tasklists` is either a flat list (inside a context)
 * or groups with `children` (profile home, one group per context).
 */
export default function TasklistsPanel({
    tasklists,
    selectedId,
    selectedContextId,
    onSelect,
    actionHandlers,
    defaultCollapsed = false,
    fill = false,
}) {
    const { t } = useTranslation();
    const [expanded, setExpanded] = useState(!defaultCollapsed);

    if (!tasklists.length) return null;

    const itemProps = { selectedId, selectedContextId, onSelect, actionHandlers };

    return (
        <View
            className={cn(
                'w-full lg:w-72 shrink-0',
                fill && 'lg:h-full lg:max-h-full lg:min-h-0',
            )}
        >
            <Pressable
                onPress={() => setExpanded((prev) => !prev)}
                className="flex-row items-center justify-start gap-2 mx-4 my-2.5 shrink-0 self-start"
                accessibilityRole="button"
                accessibilityLabel={expanded ? t('Collapse tasklists') : t('Expand tasklists')}
            >
                <Text className="text-base font-semibold text-foreground shrink-0">{t('Tasklists')}</Text>
                <Chevron expanded={expanded} />
            </Pressable>

            {expanded ? (
                <View className={cn(
                    'p-2 gap-1',
                    fill && 'lg:min-h-0 lg:flex-1 lg:overflow-y-auto',
                )}>
                    {tasklists.map((item) => (
                        isTasklistGroup(item) ? (
                            <TasklistGroup key={item.id} group={item} {...itemProps} />
                        ) : (
                            <TasklistRow
                                key={item.id}
                                item={item}
                                selected={isRowSelected(item, selectedId, selectedContextId)}
                                onSelect={onSelect}
                                actionHandlers={actionHandlers}
                            />
                        )
                    ))}
                </View>
            ) : null}
        </View>
    );
}
