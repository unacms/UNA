import { memo } from 'react';
import { Text } from 'app/design/typography';
import { View, Row } from 'app/design/view';
import { partitionMobileCardColumns } from 'app/lib/grid-status';
import Cell from './cell';
import { useGrid } from './context';

/**
 * One desktop row of the grid. Memoized because the list re-renders on every fetch and
 * on every selection change, while a row itself only depends on its own data.
 * Column tracks and `field_id` come from the store — both are computed once per
 * grid, so subscribing here keeps `item` the only prop.
 */
export default memo(function GridRow({ item }) {
    const columns = useGrid((state) => state.columns);
    const fieldId = useGrid((state) => state.fieldId);
    const id = item[fieldId];

    return (
        <Row className="w-full min-h-14 items-center gap-2 px-3 py-2 border-b border-border/50 web:hover:bg-neutral-950/[0.03] web:dark:hover:bg-neutral-50/[0.04] web:transition-colors">
            {columns.map((column, index) => (
                <View
                    key={column.name + index}
                    style={column.style}
                    className={`justify-center min-h-9 min-w-0 ${column.align}`}
                >
                    <Cell cell={item[column.name]} id={id} label={column.label} column={column.name} />
                </View>
            ))}
        </Row>
    );
});

/**
 * Stacked mobile card layout for `<768px` viewports:
 * primary item (thumb/avatar + title) and status/switch on top,
 * key-value metadata rows in the middle, and row actions at the bottom.
 */
export const GridMobileCard = memo(function GridMobileCard({ item }) {
    const columns = useGrid((state) => state.columns);
    const fieldId = useGrid((state) => state.fieldId);
    const id = item[fieldId];

    const { checkboxCol, primaryCol, statusCol, actionsCol, metaCols } = partitionMobileCardColumns(columns, item);
    const visibleMeta = metaCols.filter((col) => item[col.name] != null);

    return (
        <View className="w-full rounded-xl border border-border/60 bg-card/40 p-3 mb-2.5 gap-2">
            <Row className="w-full items-center gap-2.5 min-w-0">
                {checkboxCol && item[checkboxCol.name] ? (
                    <View className="shrink-0">
                        <Cell cell={item[checkboxCol.name]} id={id} label={checkboxCol.label} column={checkboxCol.name} />
                    </View>
                ) : null}
                {primaryCol && item[primaryCol.name] ? (
                    <View className="flex-1 min-w-0">
                        <Cell cell={item[primaryCol.name]} id={id} label={primaryCol.label} column={primaryCol.name} />
                    </View>
                ) : null}
                {statusCol && item[statusCol.name] ? (
                    <View className="shrink-0">
                        <Cell cell={item[statusCol.name]} id={id} label={statusCol.label} column={statusCol.name} />
                    </View>
                ) : null}
            </Row>

            {visibleMeta.length > 0 ? (
                <View className="w-full gap-1.5">
                    {visibleMeta.map((col) => (
                        <Row key={col.name} className="w-full items-center justify-between gap-3 min-w-0">
                            {col.label ? (
                                <Text className="text-xs font-medium text-muted-foreground shrink-0" numberOfLines={1}>
                                    {col.label}
                                </Text>
                            ) : null}
                            <View className="flex-1 min-w-0 items-end">
                                <Cell cell={item[col.name]} id={id} label={col.label} column={col.name} />
                            </View>
                        </Row>
                    ))}
                </View>
            ) : null}

            {actionsCol && item[actionsCol.name] ? (
                <View className="w-full pt-2 mt-0.5 border-t border-border/50">
                    <Cell cell={item[actionsCol.name]} id={id} label={actionsCol.label} column={actionsCol.name} />
                </View>
            ) : null}
        </View>
    );
});
