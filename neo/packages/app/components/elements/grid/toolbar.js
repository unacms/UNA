import { useTranslation } from 'react-i18next';
import { Text } from 'app/design/typography';
import { View, Row } from 'app/design/view';
import { NeoButton, NeoButtonLink, Input } from 'app/design/controls';
import DropdownMenu from 'app/ui/atoms/dropdown-menu';
import { hasSearchFilter, mapFilterDropdownItems } from './filters';
import { useGrid } from './context';

/** Shared chrome for independent toolbar actions (add / menu / link) — same row, same size. */
const INDEPENDENT_BUTTON = {
    style: 'borderedProminent',
    controlSize: 'small',
};

const BULK_BUTTON = {
    style: 'bordered',
    controlSize: 'mini',
    borderShape: 'capsule',
};

/**
 * Independent "add" action that opens a dropdown of create callbacks
 * (each loads a form into the bottom sheet).
 */
function MultiAdd({ data }) {
    const openGridModal = useGrid((state) => state.openGridModal);

    return (
        <DropdownMenu
            items={data.values}
            onSelect={(item) => void openGridModal({ callback: item.callback, title: ' ' })}
        >
            <NeoButton {...INDEPENDENT_BUTTON} image="Plus" label={data.title} interactive />
        </DropdownMenu>
    );
}

/**
 * UNA `actions.bulk` is a list of `{ name, … }`. Only calculate / delete /
 * Stripe / credits are rendered; anything else is skipped.
 * Handlers read the selection from the store, so nothing is passed down.
 */
function BulkGridButton({ item }) {
    const { t } = useTranslation();
    const deleteSelected = useGrid((state) => state.deleteSelected);
    const calculateSelected = useGrid((state) => state.calculateSelected);
    const checkoutSelected = useGrid((state) => state.checkoutSelected);

    switch (item.name) {
        case 'calculate':
            return (
                <NeoButton {...BULK_BUTTON} label={t('Calculate')} onPress={() => void calculateSelected()} />
            );
        case 'delete':
            return (
                <NeoButton {...BULK_BUTTON} role="destructive" image="Trash" label={t('Delete')} onPress={deleteSelected} />
            );
        case 'stripe_v3':
            return (
                <NeoButton
                    {...BULK_BUTTON}
                    label={t('Checkout with Stripe')}
                    onPress={() => void checkoutSelected('stripe_v3', item.payment_type)}
                />
            );
        case 'credits':
            return (
                <NeoButton
                    {...BULK_BUTTON}
                    label={t('Checkout with Credits')}
                    onPress={() => void checkoutSelected('credits')}
                />
            );
        default:
            return null;
    }
}

/**
 * Independent toolbar controls (`modal` button, `menu` dropdown, `link`).
 * Type switch — not a props map like bulk buttons.
 */
function IndependentGridButton({ item }) {
    const { t } = useTranslation();
    const openGridModal = useGrid((state) => state.openGridModal);

    switch (item.type) {
        case 'modal':
            return (
                <NeoButton
                    {...INDEPENDENT_BUTTON}
                    image="Plus"
                    label={t(item?.title || 'Add new')}
                    onPress={() => void openGridModal(item)}
                />
            );
        case 'menu':
            return (
                <MultiAdd data={item} />
            );
        case 'link':
            return (
                <NeoButtonLink
                    href={item.link || item.url}
                    {...INDEPENDENT_BUTTON}
                    label={item.title}
                />
            );
        default:
            return null;
    }
}

/**
 * Grid chrome: filters/search, independent add/link actions, and a contextual
 * bulk selection bar that appears when one or more rows are checked.
 */
export default function GridToolbar({
    actionsBulk,
    actionsIndependent,
    dropdownFilterKeys,
    settings,
    selectedFilters,
    handleFilter,
    handleSearch,
}) {
    const { t } = useTranslation();
    const selectedCount = useGrid((state) => state.selected.size);
    const clearSelected = useGrid((state) => state.clearSelected);
    const showBulkBar = selectedCount > 0 && actionsBulk.length > 0;

    return (
        <View className="w-full gap-2.5 mt-2 mb-3">
            <Row className="w-full flex-wrap items-center justify-between gap-2.5">
                {(dropdownFilterKeys.length > 0 || hasSearchFilter(settings.filters)) ? (
                    <Row className="flex-1 min-w-48 flex-wrap gap-2 items-center">
                        {dropdownFilterKeys.map((filterKey) => {
                            const items = mapFilterDropdownItems(settings.filters[filterKey]);
                            const selectedFilter = selectedFilters[filterKey];
                            return (
                                <DropdownMenu
                                    key={filterKey}
                                    items={items}
                                    onSelect={(oItem) => handleFilter(filterKey, oItem)}
                                >
                                    <NeoButton
                                        style="bordered"
                                        controlSize="small"
                                        label={selectedFilter?.title ?? items[0]?.title}
                                        interactive
                                    />
                                </DropdownMenu>
                            );
                        })}
                        {hasSearchFilter(settings.filters) ? (
                            <Input size="small" placeholder={t('Search')} name="search" onChangeText={handleSearch} className="min-w-40 flex-1" />
                        ) : null}
                    </Row>
                ) : null}
                {actionsIndependent.length > 0 ? (
                    <Row className="flex-wrap gap-2 items-center shrink-0">
                        {actionsIndependent.map((item) => (
                            <IndependentGridButton key={`btn-${item.name}`} item={item} />
                        ))}
                    </Row>
                ) : null}
            </Row>

            {showBulkBar ? (
                <Row className="w-full flex-wrap items-center justify-between gap-2 rounded-xl bg-accent/10 dark:bg-accent/15 border border-accent/20 px-3 py-2">
                    <Row className="flex-wrap items-center gap-2">
                        <View className="min-w-6 h-6 px-2 rounded-full bg-primary items-center justify-center">
                            <Text className="text-xs font-semibold text-primary-foreground tabular-nums">
                                {selectedCount}
                            </Text>
                        </View>
                        {actionsBulk.map((item) => (
                            <BulkGridButton key={item.name} item={item} />
                        ))}
                    </Row>
                    <NeoButton
                        style="borderless"
                        controlSize="mini"
                        borderShape="capsule"
                        label={t('Clear')}
                        onPress={clearSelected}
                    />
                </Row>
            ) : null}
        </View>
    );
}
