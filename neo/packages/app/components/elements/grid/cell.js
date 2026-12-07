import { useTranslation } from 'react-i18next';
import { Text } from 'app/design/typography';
import { View, Row } from 'app/design/view';
import Image from 'app/ui/atoms/image';
import Link from 'app/ui/atoms/link';
import Profile from 'app/ui/molecules/profile/profile';
import Switch from 'app/ui/atoms/switcher';
import CheckBox from 'app/ui/atoms/checkbox';
import { Icon } from 'app/ui/atoms/icon';
import { stripTags, formatDate, useDateLocaleTag, cn } from 'app/lib/util';
import { pickUnaDisplaySrc } from 'app/lib/image-helpers';
import { GRID_STATUS_PILL_CLASSES, resolveGridStatusTone, splitRowActions } from 'app/lib/grid-status';
import RowGridButton, { RowActionsOverflow, getRowActions } from './row-grid-button';
import { dedupeGridRowActions } from './actions';
import { useGrid } from './context';

/** Row action buttons the actions column shows directly before folding into `…`. */
const ROW_ACTIONS_VISIBLE = 2;

const isSwitcherOn = (data) => data == 'active' || data == '1';
const NUMERIC_COL_RE = /^(reports|count|views|comments|price|amount|total|score)$/i;

/** Columns have fixed tracks, so every textual cell truncates instead of wrapping. */
const CELL_TEXT_CLASS = 'block max-w-full min-w-0 overflow-hidden truncate text-sm text-secondary-foreground';

function TextCell({ children, tabular = false }) {
    return (
        <Text className={cn(CELL_TEXT_CLASS, tabular && 'tabular-nums')} numberOfLines={1}>
            {children}
        </Text>
    );
}

function StatusPill({ tone, label }) {
    const style = GRID_STATUS_PILL_CLASSES[tone] || GRID_STATUS_PILL_CLASSES.neutral;
    return (
        <View className={cn('inline-flex self-start items-center rounded-full px-2 py-0.5', style.container)}>
            <Text className={cn('text-xs font-medium leading-4 whitespace-nowrap', style.text)} numberOfLines={1}>
                {label}
            </Text>
        </View>
    );
}

/** Text cells share the markup above and differ only in how the value reads. */
const CELL_TEXT_VALUE = {
    text: ({ value }) => stripTags(value),
    status: ({ value }) => stripTags(value),
    price: ({ value: { value, currency } }) => `${value} ${currency}`,
    period: ({ value: { period, unit } }) => `${period} ${unit}`,
};

function LinkCell({ data }) {
    const thumbSrc = typeof data?.thumb === 'string' && data.thumb
        ? data.thumb
        : pickUnaDisplaySrc(data?.thumb || data);

    return (
        <Row className="w-full min-w-0 items-center gap-2.5">
            {thumbSrc ? (
                <Link href={data.url} className="shrink-0">
                    <View className="w-9 h-9 rounded-lg overflow-hidden bg-muted border border-black/10 dark:border-white/10 shrink-0">
                        <Image
                            src={thumbSrc}
                            alt={data.text || ''}
                            width={36}
                            height={36}
                            sizes="36px"
                            view="cover"
                            className="w-9 h-9"
                        />
                    </View>
                </Link>
            ) : null}
            <Link href={data.url} className="flex-1 min-w-0">
                <Text
                    className="block max-w-full min-w-0 truncate text-sm font-medium text-foreground web:hover:text-primary"
                    numberOfLines={1}
                >
                    {data.text}
                </Text>
            </Link>
        </Row>
    );
}

/**
 * A table is read across rows, so dates are absolute (`Nov 12`, `Nov 12, 2025` for another year),
 * not relative as in feeds; `datetime` adds the clock. Empty stamps stay blank.
 */
function TimeCell({ ts, format }) {
    const { t } = useTranslation();
    const locale = useDateLocaleTag();

    if (!Number(ts)) return null;

    const text = formatDate(new Date(Number(ts) * 1000), t, { showTime: format === 'datetime', locale });
    return (
        <Text className="text-sm text-muted-foreground tabular-nums" numberOfLines={1}>
            {text}
        </Text>
    );
}

/** Interactive cells subscribe to the store themselves — plain cells stay pure. */
function SwitcherCell({ id, data, label, column, action }) {
    const { t } = useTranslation();
    const toggleSwitch = useGrid((state) => state.toggleSwitch);

    return (
        <View className="items-start justify-center">
            <Switch
                size="small"
                onValueChange={() => void toggleSwitch(id, column, action)}
                value={isSwitcherOn(data)}
                // Some grids leave the switcher column untitled (bx_albums_common); the switch still needs a name.
                label={label || t('Enabled')}
            />
        </View>
    );
}

/** Subscribes to its own checked flag, so checking a row re-renders one cell. */
function SelectCell({ rowId }) {
    const isSelected = useGrid((state) => state.selected.has(rowId));
    const toggleSelected = useGrid((state) => state.toggleSelected);

    return (
        <View className="items-start justify-center">
            <CheckBox
                value={isSelected}
                status={isSelected ? 'checked' : 'unchecked'}
                onPress={() => toggleSelected(rowId)}
                isBackground={false}
                compact
            />
        </View>
    );
}

/**
 * Render one UNA grid cell by `cell.type` (text, date, switcher, actions, …).
 * Unknown types fall back to JSON so new backend types are visible in UI.
 */
export default function Cell({ cell, id, label, column }) {
    switch (cell?.type) {
        case 'time':
        case 'datetime':
            return <TimeCell ts={cell.data} format={cell.type} />;
        case 'link':
            return <LinkCell data={cell.data} />;
        case 'status':
        case 'text': {
            const text = CELL_TEXT_VALUE[cell.type](cell);
            const statusTone = resolveGridStatusTone({
                rawStatus: cell.status,
                text,
                column,
                cellType: cell.type,
            });
            if (statusTone && text) {
                return <StatusPill tone={statusTone} label={text} />;
            }
            const isNumeric = NUMERIC_COL_RE.test(column || '') || /^\d+([.,]\d+)?$/.test(String(text || '').trim());
            return <TextCell tabular={isNumeric}>{text}</TextCell>;
        }
        case 'price':
        case 'period':
            return <TextCell tabular>{CELL_TEXT_VALUE[cell.type](cell)}</TextCell>;
        case 'order':
            return (
                <View className="items-start justify-center">
                    <Icon icon="GripVertical" size={18} className="text-muted-foreground" />
                </View>
            );
        case 'switcher':
            // a grid can have two switches, on the site ('enable') and in the apps ('enable_api'); each names its action
            return <SwitcherCell id={id} data={cell.data} label={label} column={column} action={cell.action} />;
        case 'checkbox':
            return <SelectCell rowId={cell.data} />;
        case 'profile':
            // Bounded to the column, so a long name ends in an ellipsis (Profile truncates it) instead of running over the next one.
            return (
                <View className="w-full min-w-0 overflow-hidden">
                    <Profile {...cell.data} displaySize="sm" showOnline />
                </View>
            );
        case 'actions': {
            // Max 2 direct 32×32 circular ghost triggers + canonical "…" overflow popup.
            const actions = getRowActions(dedupeGridRowActions(cell.data));
            const { visible, folded } = splitRowActions(actions, ROW_ACTIONS_VISIBLE);
            return (
                <View className="w-full items-end justify-center">
                    <Row className="gap-1 items-center justify-end flex-nowrap">
                        {visible.map((itemAction, index) => (
                            <RowGridButton
                                key={"ab" + index}
                                itemAction={itemAction}
                                id={id}
                            />
                        ))}
                        {folded.length ? <RowActionsOverflow id={id} actions={folded} /> : null}
                    </Row>
                </View>
            );
        }
    }
    return <TextCell>{JSON.stringify(cell)}</TextCell>;
}
