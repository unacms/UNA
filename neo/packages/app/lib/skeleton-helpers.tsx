import { View } from 'app/design/view'
import { components } from 'app/components/registry';
import { appSetting } from 'app/lib/util';
import {
    getLegacySkeletonName,
    resolveSkeleton,
    skeletonCountFor,
    skeletonSlotsForLayout,
    type SkeletonName,
} from './skeleton-resolution';

export { skeletonSlotsForLayout };

const LIST_CLASS = 'u-max-width-block w-full mx-auto flex flex-wrap flex-row animate-pulse'

export function getSkeletonForList(name: SkeletonName, num = 5, isFirst = true, layout: any, renderItem: any, paddings: any, still = false) {
    const listClass = still ? LIST_CLASS.replace(' animate-pulse', '') : LIST_CLASS
    const skeletonCount = skeletonCountFor(num, isFirst)
    const slots = Array.from({ length: skeletonCount }, (_, index) => index)
    const resolved = resolveSkeleton({
        name,
        layout,
        useNewSkeletons: Boolean(appSetting('browse', 'new_skeletons')),
        hasRenderItem: typeof renderItem === 'function',
        skeletonMap: appSetting('browse', 'skeletons') || {},
    })

    if (resolved.kind === 'unit') {
        return (
            <View className='@container/list'>
                <View className={paddings || ''}>
                    <View className={listClass}>
                        {slots.map((index) => (
                            <View key={'browse_item' + index} className={layout || 'w-full'}>
                                {renderItem({ item: { module: resolved.module, skeleton: true }, index })}
                            </View>
                        ))}
                    </View>
                </View>
            </View>
        )
    }

    const skeletons = (components as any)['skeleton']
    const Item = skeletons[resolved.key] || skeletons[resolved.fallbackKey] || skeletons['default']
    return (
        <View className='@container/list'>
            <View className={paddings || ''}>
                <View className={listClass}>
                    {slots.map((index) => (
                        <View key={'browse_item' + index} className={layout || 'w-full'}>
                            <Item />
                        </View>
                    ))}
                </View>
            </View>
        </View>
    )
}

/**
 * A list's skeletons as its empty state shows them (EmptyState): the same layout and items as
 * the loading skeletons, without their pulse.
 */
/**
 * How far an empty state shrinks the list's preview: a feed's posts to half, so about three show
 * before they fade out; other lists (tiles, rows) a quarter less.
 */
export function skeletonPreviewScale(name: SkeletonName): number {
    return getLegacySkeletonName(name) === 'feed' ? 0.5 : 0.75
}

export function getSkeletonPreview(name: SkeletonName, num: number, layout: any, renderItem: any, paddings?: any) {
    return getSkeletonForList(name, num, true, layout, renderItem, paddings, true)
}
