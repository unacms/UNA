import { Suspense } from 'react'
import dynamic from 'next/dynamic'
import { appStatic } from 'app/lib/app-static'
import { DynamicFallback } from 'app/lib/dynamic-fallback'
import { BlockWrapper } from 'app/components/block-wrapper'

// Core's own components for elements UNA names, each its own chunk. They are not in the static
// registry, so a project's `components_<name>` (customization/static.js) replaces one.
const CORE = {
    // The Sign up page's picture, heading and text (UNA's `system:create_account_intro`).
    page_intro: dynamic(() => import('app/ui/molecules/content/page-intro'), { loading: DynamicFallback }),
    // Explore's search (UNA's `system:get_block_search_window`)
    search_window: dynamic(() => import('app/ui/molecules/search-window/explore-search')),
}

/**
 * `static` element: a UNA block content item of type `static` with `data.element: '<name>'`
 * renders the frontend static component `components_<name>` in the regular block wrapper.
 * UNA decides where it goes on the page; the content lives in the static registry (see
 * appStatic in lib/app-static.tsx), or in core for the elements UNA itself sends (`CORE`).
 * The component gets the item's `data`, for an element UNA sends content with.
 *
 * A name neither has draws nothing, so UNA can send a new element to apps built before it.
 */
export default function ElementStatic({ data, blockWrapperProps, extraProps }) {
    const element = data?.element
    if (!element) return null

    const Core = Object.hasOwn(CORE, element) ? CORE[element] : null

    const component = appStatic('components_' + element, { data }) ?? (Core ? <Core data={data} /> : null)
    // The initial field and the Explore previews must enter the document together.
    const separate = element === 'search_window' && !extraProps?.guestGallery
    return (
        <BlockWrapper {...blockWrapperProps}>
            {separate ? <Suspense fallback={null}>{component}</Suspense> : component}
        </BlockWrapper>
    )
}

ElementStatic.checkEmpty = (item) => Boolean(item?.data?.element)
