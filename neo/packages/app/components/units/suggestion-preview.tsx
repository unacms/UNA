import { createContext, useState, type ReactElement } from 'react'
import type { LayoutChangeEvent } from 'react-native'
import { View } from 'app/design/view'
import { isWeb, LAYOUT_BREAKPOINTS } from 'app/lib/util'
import { suggestionColumns } from 'app/lib/list-layout'

export const SuggestionCardContext = createContext(false)

/** Measure the list once for all suggestions, including narrow sidebars on wide screens.
 * Keep each unit mounted across resizes so a pending request stays pending. */
export function SuggestionPreview({ children, layout }: { children: ReactElement[]; layout: string }) {
    const [columns, setColumns] = useState(1)
    const onLayout = ({ nativeEvent }: LayoutChangeEvent) =>
        setColumns(suggestionColumns(nativeEvent.layout.width, LAYOUT_BREAKPOINTS))
    const cards = columns > 1
    return (
        <SuggestionCardContext.Provider value={cards}>
            <View
                className={cards ? '@container/list w-full flex-row flex-wrap' : '@container/list w-full gap-0.5'}
                onLayout={onLayout}
                {...(isWeb ? { layoutBeforePaint: true } : {})}
            >
                {children.map(item => (
                    <View
                        key={item.key}
                        className={isWeb ? layout : cards ? 'p-2' : 'w-full'}
                        style={!isWeb && cards ? { width: `${100 / columns}%` } : undefined}
                    >
                        {item}
                    </View>
                ))}
            </View>
        </SuggestionCardContext.Provider>
    )
}
