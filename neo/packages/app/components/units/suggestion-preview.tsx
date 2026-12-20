import { createContext, useState, type ReactElement } from 'react'
import type { LayoutChangeEvent } from 'react-native'
import { View } from 'app/design/view'
import { isWeb, LAYOUT_BREAKPOINTS } from 'app/lib/util'
import { suggestionColumns } from 'app/lib/list-layout'

export const SuggestionCardContext = createContext(false)

/** Keep each unit mounted across resizes so a pending request stays pending. */
export function SuggestionPreview({ children, layout }: { children: ReactElement[]; layout: string }) {
    const [width, setWidth] = useState(0)
    const [cellWidth, setCellWidth] = useState(0)
    // On web the profile grid's container queries own the breakpoints (in rem).
    // Read one cell so changes to the root font size or a fork's grid also switch the presentation.
    const columns = isWeb
        ? (cellWidth > 0 ? Math.round(width / cellWidth) : 1)
        : suggestionColumns(width, LAYOUT_BREAKPOINTS)
    const cards = columns > 1
    const measureCell = ({ nativeEvent }: LayoutChangeEvent) => setCellWidth(nativeEvent.layout.width)

    return (
        <SuggestionCardContext.Provider value={cards}>
            <View
                className={cards ? '@container/list w-full flex-row flex-wrap' : '@container/list w-full flex-row flex-wrap gap-y-0.5'}
                onLayout={({ nativeEvent }) => setWidth(nativeEvent.layout.width)}
                layoutBeforePaint={isWeb}
            >
                {children.map((item, index) => (
                    <View
                        key={item.key}
                        className={isWeb ? layout : cards ? 'p-2' : 'w-full'}
                        style={!isWeb && cards ? { width: `${100 / columns}%` } : undefined}
                        onLayout={isWeb && index === 0 ? measureCell : undefined}
                        layoutBeforePaint={isWeb && index === 0}
                    >
                        {item}
                    </View>
                ))}
            </View>
        </SuggestionCardContext.Provider>
    )
}
