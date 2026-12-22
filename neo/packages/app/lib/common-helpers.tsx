import { View } from 'app/design/view';
import { NeoButton, NeoButtonLink } from 'app/design/controls';
import { Platform } from 'react-native'
import i18n from 'i18next';
import { memo } from 'react';
import Unit from 'app/components/unit'

export function getBackButtonWeb() {
    const isWeb = Platform.OS === 'web';
    if (!isWeb) return <></>;
    // Guard against SSR - history is only available in browser
    const hasHistory = typeof window !== 'undefined' && window.history && window.history.length > 2;
    if (hasHistory) {
        return (
            <View className="lg:hidden"  >
               <NeoButton style="borderless" borderShape="circle" image="ArrowLeft" accessibilityLabel={i18n.t('Back')} onPress={() => window.history.back()} />
            </View>
        )
    }
    else{
        return (
            <View className="lg:hidden mr-1"  >
                <NeoButtonLink href='/' controlSize="small" borderShape="circle" image="ArrowLeft" accessibilityLabel={i18n.t('Back')} />
            </View>
        )
    }
}

type BrowseItemProps = { item: any; index: any; listCount?: number; numColumns: any; data: any; unitMode: any; props: any };

function shallowEqualObjects(a: Record<string, any> | null | undefined, b: Record<string, any> | null | undefined): boolean {
    if (a === b) return true;
    if (!a || !b) return false;
    const aKeys = Object.keys(a);
    if (aKeys.length !== Object.keys(b).length) return false;
    return aKeys.every((k) => Object.prototype.hasOwnProperty.call(b, k) && Object.is(a[k], b[k]));
}

/**
 * `props` is the whole element props object (spread into every unit — forks may
 * read any key). The parent hands in a fresh object whenever it re-renders, so
 * compare it key by key; otherwise memo never skips and every card re-renders.
 */
function sameBrowseItem(prev: BrowseItemProps, next: BrowseItemProps): boolean {
    return prev.item === next.item
        && prev.index === next.index
        && prev.listCount === next.listCount
        && prev.numColumns === next.numColumns
        && prev.data === next.data
        && prev.unitMode === next.unitMode
        && shallowEqualObjects(prev.props, next.props);
}

export function resolveBrowseItemWrapperClass(numColumns: number, isForumList: boolean, unit?: string): string {
    if (numColumns > 1) return 'w-full h-full pb-2';
    if (isForumList) return 'w-full';
    if (unit === 'notifications') return 'w-full mb-1';
    if (unit != 'feed') return 'w-full sm:h-full mb-0.5';
    return '';
}

export const BrowseItem = memo(function BrowseItem({ item, index, listCount, numColumns, data, unitMode, props }: BrowseItemProps) {
    const isForumList = (data?.module === 'bx_forum' || item?.module === 'bx_forum') && numColumns <= 1 && unitMode !== 'search';
    const wrapperClass = resolveBrowseItemWrapperClass(numColumns, isForumList, data?.unit);
    const inCompactList = isForumList && Platform.OS === 'web' && !item?.skeleton && !props?.sidebar && !props?.noContainer;

    return (
        <View className={wrapperClass}>
            <Unit
                unit={data.unit ? data.unit : ''}
                mode={unitMode}
                module={data.module ? data.module : ''}
                sidebar={props.sidebar}
                object_id={data.object_id ? data.object_id : ''}
                view={data.view ? data.view : ''}
                listIndex={index}
                listCount={listCount}
                inCompactList={inCompactList || undefined}
                {...props}
                data={item}
            />
        </View>
    );
}, sameBrowseItem)
