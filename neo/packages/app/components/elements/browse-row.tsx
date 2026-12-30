import { useState } from 'react'
import type { LayoutChangeEvent } from 'react-native'
import { View, ScrollView } from 'app/design/view'
import type { BrowseRowProps } from './browse-row.types'

// Two cards side by side from this row width, one below it.
const TWO_CARDS_FROM = 640

/**
 * A row of cards that scrolls sideways. React Native scrolls only a ScrollView, and a share of the width
 * (`w-full`, `w-1/2`) means nothing inside a horizontal one, so the cards get their width from the measured row.
 * Their padding is set here too: the list layouts' container queries are for the web.
 */
export default function BrowseRow({ items, itemClassName, fixedWidth = false }: Readonly<BrowseRowProps>) {
    const [rowWidth, setRowWidth] = useState(0)
    const cardWidth = rowWidth >= TWO_CARDS_FROM ? rowWidth / 2 : rowWidth

    return (
        <View
            className="-mx-2 -my-2"
            onLayout={(event: LayoutChangeEvent) => setRowWidth(event.nativeEvent.layout.width)}
        >
            {rowWidth > 0 ? (
                <ScrollView horizontal showsHorizontalScrollIndicator={false} className="grow-0">
                    {items.map(({ key, card }) => (
                        <View key={key} className={fixedWidth ? itemClassName : 'p-2'} style={fixedWidth ? undefined : { width: cardWidth }}>
                            {card}
                        </View>
                    ))}
                </ScrollView>
            ) : null}
        </View>
    )
}
