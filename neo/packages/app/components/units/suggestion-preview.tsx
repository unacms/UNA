import { createContext, useState, type ReactElement } from 'react'
import type { LayoutChangeEvent } from 'react-native'
import { View } from 'app/design/view'
import { cn, isWeb, LAYOUT_BREAKPOINTS } from 'app/lib/util'
import { PROFILE_CARD_LIST_LAYOUT, suggestionColumns } from 'app/lib/list-layout'

// Explicit row and gallery views outside a responsive preview keep their own spacing.
export const SuggestionCardContext = createContext<boolean | null>(null)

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
    // Balance the standard grid's p-2 cells inside the measured box. Its query width
    // must stay independent of the gutters so resizing cannot flip the breakpoint.
    const balanceGutters = cards && (!isWeb || layout === PROFILE_CARD_LIST_LAYOUT)
    const measureCell = ({ nativeEvent }: LayoutChangeEvent) => setCellWidth(nativeEvent.layout.width)

    return (
        <SuggestionCardContext.Provider value={cards}>
            <View
                className="@container/list w-full"
                onLayout={({ nativeEvent }) => setWidth(nativeEvent.layout.width)}
                layoutBeforePaint={isWeb}
            >
                <View className={cn('flex-row flex-wrap', !cards && 'gap-y-4', balanceGutters && '-m-2')}>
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
            </View>
        </SuggestionCardContext.Provider>
    )
}
