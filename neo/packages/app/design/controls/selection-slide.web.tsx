import { createContext, useContext, useLayoutEffect, useCallback, useRef, type ReactNode } from 'react'
import { type ViewInstance } from 'react-native'
import { View } from 'app/design/view'
import { cn } from 'app/lib/util'
import { documentPrefersReducedMotion } from 'app/lib/document-reduced-motion'
import { TABS_SELECTION_DURATION_MS, TABS_SELECTION_WEB_EASING } from 'app/ui/molecules/tabs/tabs-selection-constants'

const SelectionContext = createContext<((surface: HTMLElement) => (() => void) | undefined) | null>(null)

/** A distinct origin per strip, even when Feed and display mode share a header. */
export function SelectionGroup({ children }: { children: ReactNode }) {
    const previous = useRef<HTMLElement | null>(null)
    const select = useCallback((surface: HTMLElement) => {
        const last = previous.current
        previous.current = surface
        if (!last?.isConnected || last === surface || documentPrefersReducedMotion()) return

        // Read both positions after layout, including any scroll offset, RTL and label changes.
        const from = last.getBoundingClientRect()
        const to = surface.getBoundingClientRect()
        if (!from.width || !to.width) return
        const dx = from.left - to.left + (from.width - to.width) / 2
        const slide = surface.animate?.([
            { transform: `translateX(${dx}px) scaleX(${from.width / to.width})` },
            { transform: 'none' },
        ], { duration: TABS_SELECTION_DURATION_MS, easing: TABS_SELECTION_WEB_EASING })
        return () => slide?.cancel()
    }, [])
    return <SelectionContext.Provider value={select}>{children}</SelectionContext.Provider>
}

/** Only the selected surface travels. An open dropdown may use selected colors
 * without changing the group's current tab or taking over its animation. */
export function SelectionFace({ selected, className }: { selected: boolean; className: string }) {
    const select = useContext(SelectionContext)
    const surface = useRef<ViewInstance>(null)
    useLayoutEffect(() => {
        if (selected && surface.current) return select?.(surface.current as unknown as HTMLElement)
    }, [select, selected])
    return <View ref={surface} pointerEvents="none"
        className={cn('absolute inset-0', selected ? 'web:z-[1]' : 'web:transition-colors', className)} />
}
