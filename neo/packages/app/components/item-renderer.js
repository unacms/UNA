import { LeadCardContext } from 'app/context/lead-card';
import { View } from 'app/design/view';
import { memo } from 'react';
import { mediaViewPhoto } from 'app/lib/browse-query/guest-page'
import Unit from 'app/components/unit';
import { BlockByName2 } from 'app/components/block'
import { isTasksHomeUri } from 'app/components/elements/tasks/helpers'

function isTasksListBlock(item) {
    const content = item?.data?.content;
    if (Array.isArray(content) && content.some((entry) => entry?.type === 'tasks_list')) {
        return true;
    }
    if (item?.data?.type === 'tasks_list') return true;
    const name = typeof item?.block === 'string' ? item.block : item?.block?.name;
    return typeof name === 'string' && name.includes('tasks_list');
}

/**
 * `routeIndex`: unit rows get it instead of `route` (see useListScene).
 * `blockClassName`: extra classes for a page block's wrapper (the conductor's inset for blocks in a list).
 */
function ItemRenderer_({ route, routeIndex, initialGuestProfile, leadCard, item, unit, module, unitMode, unitType, sidebar, blockClassName, listIndex, listCount, inCompactList }) {
    if (item?.type === 'block') {
        return <BlockItemRenderer item={item} route={route} sidebar={sidebar} className={blockClassName} />;
    } else {
        const card = (
            <Unit
                initialGuestProfile={initialGuestProfile}
                unitType={unitType}
                module={module}
                unit={unit}
                data={item}
                mode={unitMode}
                listIndex={listIndex}
                listCount={listCount}
                inCompactList={inCompactList}
            />
        );
        return (
            <View key={`${routeIndex ?? route?.index}-${item.id}`} className="sm:h-full">
                {leadCard ? <LeadCardContext.Provider value={{ item, tabletOnly: leadCard === 'tablet' }}>{card}</LeadCardContext.Provider> : card}
            </View>
        );
    }
}

export function BlockItemRenderer({ route, item, sidebar, className = '' }) {
    const isTasksList = isTasksListBlock(item);
    const fillViewport = isTasksList && (
        isTasksHomeUri(route?.pageData?.uri) || isTasksHomeUri(route?.key) || isTasksHomeUri(route?.link)
    );
    const maxWidthClass = isTasksList ? '' : 'u-max-width-block';
    const block = BlockByName2({ 
        b: item.data, 
        name: item.block, 
        fill: fillViewport,
        extraProps: {
            initialGuestProfile: route?.initialGuestProfile,
            guestGallery: route?.guestGallery,
            leadMediaPhoto: route?.guestGallery ? mediaViewPhoto(route.data?.[0]) : undefined,
            pageTitle: route?.title,
            pageContext: route?.pageData?.context,
        },
        // 16px under each block from tablet up, the gap between blocks on UNA's site (.bx-layout-cell gap-4); phones
        // keep blocks nearly flush, edge to edge.
        wrapperClassses: `${item?.block?.classes || ''} ${fillViewport ? 'h-full min-h-0 mb-0' : 'mb-0.5 sm:mb-4'} w-full mx-auto ${maxWidthClass} ${className}`.trim()
    }
    );
    if (!block) {
        return null;
    }
    return block
}

export const ItemRenderer = memo(ItemRenderer_);
export const ItemRendererMemo = memo(ItemRenderer);