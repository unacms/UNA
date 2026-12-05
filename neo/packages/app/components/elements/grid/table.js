import { useShallow } from 'zustand/react/shallow';
import { useTranslation } from 'react-i18next';
import { Text } from 'app/design/typography';
import { View, Row, ScrollView } from 'app/design/view';
import UniList from 'app/ui/atoms/unilist';
import Loading from 'app/ui/atoms/loading';
import { resolveGridTableState } from 'app/lib/grid-table-state';
import GridRow from './row';
import { useGrid } from './context';

/**
 * Sticky-width header + virtualized body. Horizontal ScrollView lets wide
 * UNA grids scroll instead of squashing text columns.
 */
export default function GridTable({ rows, query }) {
    const { t } = useTranslation();
    const { status, hasNextPage, isFetchingNextPage, isRefetching, handleEndReached, reloadGrid } = query;
    const { columns, tableMinWidth, isSortable, sortRows } = useGrid(
        useShallow((state) => ({
            columns: state.columns,
            tableMinWidth: state.tableMinWidth,
            isSortable: state.isSortable,
            sortRows: state.sortRows,
        }))
    );

    const tableState = resolveGridTableState({ rows, status, hasNextPage });

    return (
        <View className="w-full border border-border/60 rounded-lg overflow-hidden">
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
                    <Row className="w-full items-center gap-2 px-2 py-2 border-b border-border/60">
                        {columns.map((column, index) => (
                            <View
                                key={column.name + index}
                                style={column.style}
                                className={`justify-center py-1 min-w-0 ${column.align}`}
                            >
                                <Text
                                    className="text-sm font-semibold text-muted-foreground text-left"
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
                            ListFooterComponent={hasNextPage && isFetchingNextPage ? (
                                <View className="p-4 items-center">
                                    <Loading size="small" />
                                </View>
                            ) : null}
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
