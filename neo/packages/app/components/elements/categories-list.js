import { usePathname, useLocalSearchParams } from 'app/lib/hooks/router'
import { buildMenuCurrentUrl } from 'app/lib/conductor-route-match'
import ElementMenu from './menu'

/**
 * Category lists (`TemplServiceCategory::categories_list`) render through the canonical
 * `ElementMenu` vertical menu rows (-8px block pull, 44px rounded-xl rows, soft-accent active
 * state, and spaced trailing count pills hidden when 0).
 */
export default function CategoriesList({ data, blockWrapperProps, url, itemsClassName = '' }) {
    const pathname = usePathname()
    const searchParams = useLocalSearchParams()

    // No categories: no block (UNA sends none now; an older UNA sent it empty).
    if (!Array.isArray(data) || !data.length) return null

    const items = data.map((item, index) => {
        const count = Number(item?.num) || 0
        return {
            id: item?.id ?? item?.value ?? item?.name ?? `cat-${index}`,
            name: item?.value != null ? `cat-${item.value}` : (item?.name || `cat-${index}`),
            title: item?.title || item?.name || '',
            url: item?.url || item?.link || '',
            icon: item?.icon || '',
            addon: count > 0 ? { text: String(count), variant: 'neutral', hideZero: true } : undefined,
        }
    })

    return (
        <ElementMenu
            data={{ content: { items } }}
            blockWrapperProps={blockWrapperProps}
            url={buildMenuCurrentUrl(url, pathname, searchParams)}
            itemsClassName={itemsClassName}
        />
    )
}
