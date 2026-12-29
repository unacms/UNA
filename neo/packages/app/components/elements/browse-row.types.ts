import type { ReactElement } from 'react'

export type BrowseRowItem = { key: string; card: ReactElement }

export interface BrowseRowProps {
    items: BrowseRowItem[]
    /** Classes of a card's box: its padding, and its width on web or with `fixedWidth`. */
    itemClassName: string
    /** `itemClassName` sets a width of its own (`w-72`), not a part of the row's. */
    fixedWidth?: boolean
}
