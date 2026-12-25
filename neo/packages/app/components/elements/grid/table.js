import { useShallow } from 'zustand/react/shallow';
import { useTranslation } from 'react-i18next';
import { Text } from 'app/design/typography';
import { View, Row, ScrollView } from 'app/design/view';
import UniList from 'app/ui/atoms/unilist';
import Loading from 'app/ui/atoms/loading';
import { useBreakpoint } from 'app/context/measure';
import { LAYOUT_BREAKPOINTS } from 'app/lib/util';
import { resolveGridTableState } from 'app/lib/grid-table-state';
import { isDragHandleCell } from 'app/lib/grid-status';
import GridRow, { GridMobileCard } from './row';
import { useGrid } from './context';

/**
 * Sticky-width header + virtualized body on tablet/desktop (`>=768px`), and
 * stacked mobile cards (`GridMobileCard`) below `md` (`<768px`) so narrow screens
 * never overflow horizontally.
 */
export default function GridTable({ rows, query }) {
    const { t } = useTranslation();
    const breakpoint = useBreakpoint();
    const isMobileCardMode = breakpoint < LAYOUT_BREAKPOINTS.md;
    const { status, hasNextPage, isFetchingNextPage, isRefetching, handleEndReached, reloadGrid } = query;
    const { columns, tableMinWidth, sortRows } = useGrid(
        useShallow((state) => ({
            columns: state.columns,
            tableMinWidth: state.tableMinWidth,
            sortRows: state.sortRows,
        }))
    );

    const isSortable = isDragHandleCell(rows?.[0]?.order);
    const tableState = resolveGridTableState({ rows, status, hasNextPage });

    const listFooter = hasNextPage && isFetchingNextPage ? (
        <View className="p-4 items-center">
            <Loading size="small" />
        </View>
    ) : null;

    if (isMobileCardMode) {
        return (
            <View className="w-full min-w-0">
                {tableState === 'rows' && (
                    <UniList
                        height={400}
                        sortable={isSortable}
                        onSort={sortRows}
                        data={rows}
                        onEndReached={handleEndReached}
                        refreshing={isRefetching}
                        onRefresh={reloadGrid}
                        ListFooterComponent={listFooter}
                        renderItem={({ item }) => <GridMobileCard item={item} />}
                    />
                )}

                {tableState === 'loading' && (
                    <View className="w-full items-center justify-center px-4 py-8">
                        <Loading size="small" />
                    </View>
                )}

                {tableState === 'empty' && (
                    <View className="w-full items-center justify-center px-4 py-8 rounded-xl border border-border/60">
                        <Text className="text-secondary-foreground text-center">{t('Nothing to show')}</Text>
                    </View>
                )}
            </View>
        );
    }

    return (
        <View className="w-full border border-border/60 rounded-xl overflow-hidden">
            <ScrollView
                horizontal
                className="w-full"
                contentContainerClassName="min-w-full shrink-0"
                showsHorizontalScrollIndicator
            >
                <View
                    className="flex-1"
                    style={{ minWidth: tableMinWidth }}
                >
                    <Row className="w-full items-center gap-2 px-3 py-2.5 bg-neutral-950/[0.02] dark:bg-neutral-50/[0.03] border-b border-border/60">
                        {columns.map((column, index) => (
                            <View
                                key={column.name + index}
                                style={column.style}
                                className={`justify-center min-w-0 ${column.align}`}
                            >
                                <Text
                                    className="text-xs font-medium text-muted-foreground text-left"
                                    numberOfLines={1}
                                >
                                    {column.label}
                                </Text>
                            </View>
                        ))}
                    </Row>

                    {tableState === 'rows' && (
                        <UniList
                            height={400}
                            sortable={isSortable}
                            onSort={sortRows}
                            data={rows}
                            onEndReached={handleEndReached}
                            refreshing={isRefetching}
                            onRefresh={reloadGrid}
                            ListFooterComponent={listFooter}
                            renderItem={({ item }) => <GridRow item={item} />}
                        />
                    )}
                </View>
            </ScrollView>

            {tableState === 'loading' && (
                <View className="w-full items-center justify-center px-4 py-8">
                    <Loading size="small" />
                </View>
            )}

            {tableState === 'empty' && (
                <View className="w-full items-center justify-center px-4 py-8">
                    <Text className="text-secondary-foreground text-center">{t('Nothing to show')}</Text>
                </View>
            )}
        </View>
    );
}
