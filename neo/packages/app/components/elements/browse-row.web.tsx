import { View, Row } from 'app/design/view'
import type { BrowseRowProps } from './browse-row.types'

/** A row of cards that scrolls sideways: the list layout's container queries size the cards. */
export default function BrowseRow({ items, itemClassName }: Readonly<BrowseRowProps>) {
    return (
        <Row className="@container/list -mx-2 -my-2 overflow-x-scroll">
            {items.map(({ key, card }) => (
                <View key={key} className={itemClassName}>{card}</View>
            ))}
        </Row>
    )
}
