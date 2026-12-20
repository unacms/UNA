import { createContext, useCallback, useContext, useLayoutEffect, useMemo, useRef, useState, type ReactNode } from 'react'
import { I18nManager, StyleSheet, type ViewInstance } from 'react-native'
import Animated, { Easing, LinearTransition, ReduceMotion } from 'react-native-reanimated'
import { View } from 'app/design/view'
import { useReduceMotionSetting } from 'app/lib/hooks/use-reduce-motion'
import { TABS_SELECTION_DURATION_MS } from 'app/ui/molecules/tabs/tabs-selection-constants'

type Face = { selected: boolean; className: string }
type Slot = Face & { key: number; style: { start: number; top: number; width: number; height: number } }
type Group = {
    register: (node: ViewInstance, face: Face) => () => void
    measure: () => void
}
const SelectionContext = createContext<Group | null>(null)
const transition = LinearTransition.duration(TABS_SELECTION_DURATION_MS).easing(Easing.out(Easing.ease))
    .reduceMotion(ReduceMotion.Never) // The group resolves the app preference and system setting together.

/** Native sibling views cannot interleave their children. Draw all backgrounds in
 * one layer under the touch cells, and move a single highlight above the rest. */
export function SelectionGroup({ children }: { children: ReactNode }) {
    const layer = useRef<ViewInstance>(null)
    const cells = useRef(new Map<ViewInstance, Face>())
    const frame = useRef<number | null>(null)
    const [slots, setSlots] = useState<Slot[]>([])
    const reduced = useReduceMotionSetting()

    const measure = useCallback(() => {
        if (frame.current !== null) return
        frame.current = requestAnimationFrame(() => {
            frame.current = null
            const root = layer.current?.getBoundingClientRect()
            if (!root) return
            const next: Slot[] = []
            cells.current.forEach((face, node) => {
                const rect = node.getBoundingClientRect()
                if (!rect.width || !rect.height) return
                const style = { start: I18nManager.isRTL ? root.right - rect.right : rect.left - root.left, top: rect.top - root.top, width: rect.width, height: rect.height }
                next.push({ ...face, key: next.length, style })
            })
            setSlots(next)
        })
    }, [])
    const register = useCallback((node: ViewInstance, face: Face) => {
        cells.current.set(node, face)
        measure()
        return () => {
            cells.current.delete(node)
            measure()
        }
    }, [measure])
    useLayoutEffect(() => () => {
        if (frame.current !== null) cancelAnimationFrame(frame.current)
        frame.current = null
    }, [])
    const group = useMemo(() => ({ register, measure }), [register, measure])
    const active = slots.find(slot => slot.selected)
    return (
        <SelectionContext.Provider value={group}>
            <View ref={layer} pointerEvents="none" style={StyleSheet.absoluteFill} onLayout={measure} collapsable={false}>
                {slots.map(slot => !slot.selected && (
                    <View key={slot.key} className={slot.className} style={[styles.face, slot.style]} />
                ))}
                {active && (
                    <Animated.View layout={reduced === false ? transition : undefined} style={[styles.face, active.style]}>
                        <View className={active.className} style={StyleSheet.absoluteFill} />
                    </Animated.View>
                )}
            </View>
            {children}
        </SelectionContext.Provider>
    )
}

const styles = StyleSheet.create({ face: { position: 'absolute' } })

export function SelectionFace({ selected, className }: Face) {
    const group = useContext(SelectionContext)
    const ref = useRef<ViewInstance>(null)
    useLayoutEffect(() => {
        if (ref.current && group) return group.register(ref.current, { selected, className })
    }, [group, selected, className])
    return (
        <View ref={ref} pointerEvents="none" collapsable={false} onLayout={group?.measure}
            className={group ? undefined : className} style={StyleSheet.absoluteFill} />
    )
}
