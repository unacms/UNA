import { createContext, useContext, useLayoutEffect, useCallback, useRef, type ReactNode, type RefObject } from 'react'
import { Animated, Easing, Platform, StyleSheet, type ViewInstance } from 'react-native'
import { View } from 'app/design/view'
import { useAnimatedValue } from 'app/lib/hooks/use-animated-value'
import { useReduceMotionSetting } from 'app/lib/hooks/use-reduce-motion'
import { TABS_SELECTION_DURATION_MS, TABS_SELECTION_WEB_EASING } from 'app/ui/molecules/tabs/tabs-selection-constants'

type Cell = RefObject<ViewInstance | null>
const SelectionContext = createContext<((cell: Cell) => ViewInstance | null) | null>(null)

/** A distinct origin per strip, even when Feed and display mode share a header. */
export function SelectionGroup({ children }: { children: ReactNode }) {
    const previous = useRef<Cell | null>(null)
    const reduced = useReduceMotionSetting()
    const select = useCallback((cell: Cell) => {
        // The parent ref attaches after its child's first layout effect. Store the ref
        // itself so the first switch works and removed cells cannot become origins.
        const last = previous.current?.current
        previous.current = cell
        return reduced === false && last ? last : null
    }, [reduced])
    return <SelectionContext.Provider value={select}>{children}</SelectionContext.Provider>
}

/** Only the fill travels. Measure both stationary cells after layout so scrolling,
 * density, RTL and variable labels never need a cached offset or a resize listener. */
export function SelectionSlide({ cell, className }: { cell: Cell; className: string }) {
    const select = useContext(SelectionContext)
    const surface = useRef<ViewInstance | null>(null)
    const x = useAnimatedValue(0)
    const scale = useAnimatedValue(1)

    useLayoutEffect(() => {
        const last = select?.(cell)
        const next = cell.current
        if (!next || !last || last === next) return
        const from = last.getBoundingClientRect()
        const to = next.getBoundingClientRect()
        if (!from.width || !to.width) return
        const dx = from.left - to.left + (from.width - to.width) / 2
        const ratio = from.width / to.width
        if (Platform.OS === 'web') {
            const element = surface.current as unknown as HTMLElement | null
            const slide = element?.animate?.([
                { transform: `translateX(${dx}px) scaleX(${ratio})` },
                { transform: 'none' },
            ], { duration: TABS_SELECTION_DURATION_MS, easing: TABS_SELECTION_WEB_EASING })
            return () => slide?.cancel()
        }
        x.setValue(dx)
        scale.setValue(ratio)
        const timing = { duration: TABS_SELECTION_DURATION_MS, easing: Easing.out(Easing.ease), useNativeDriver: true }
        const slide = Animated.parallel([
            Animated.timing(x, { ...timing, toValue: 0 }),
            Animated.timing(scale, { ...timing, toValue: 1 }),
        ])
        slide.start()
        return () => {
            slide.stop()
            x.setValue(0)
            scale.setValue(1)
        }
    }, [cell, select, scale, x])

    const fill = <View ref={surface} pointerEvents="none" className={className} style={StyleSheet.absoluteFill} />
    if (Platform.OS === 'web') return fill
    return (
        <Animated.View pointerEvents="none" style={[StyleSheet.absoluteFill, { transform: [{ translateX: x }, { scaleX: scale }] }]}>
            {fill}
        </Animated.View>
    )
}
