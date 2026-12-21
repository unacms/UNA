import { useEffect, useRef } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import type { Dispatch, RefObject, SetStateAction } from 'react'
import emitter, { EVENTS } from 'app/context/emitter'

/** The part of a conductor route this file reads and resets. */
type ConductorRoute = {
    index: number
    item?: { name?: string }
    endpoint?: { request_url?: string }
    [key: string]: unknown
}

type ResetRoutesOptions<R extends ConductorRoute> = {
    routes: R[]
    /** The open route. */
    index: number
    setRoutes: Dispatch<SetStateAction<R[]>>
    /** Native: act only while this screen is focused. */
    isFocusedRef?: RefObject<boolean>
}

/**
 * Routes named in `names` (menu item names), except the open one, as never loaded: each loads its
 * page again when opened. The open route can't reload itself until the index changes.
 */
export function resetConductorRoutes<R extends ConductorRoute>(routes: R[], names: unknown, activeIndex: number): R[] {
    if (!Array.isArray(names) || !names.length) return routes
    let changed = false
    const next = routes.map((route): R => {
        if (route.index === activeIndex || !names.includes(route.item?.name)) return route
        changed = true
        return { ...route, inited: false, data: [], sidebar: {}, leftbar: {}, pageData: null }
    })
    return changed ? next : routes
}

/**
 * `emitter.emit(EVENTS.conductor, { action: 'reset_routes', names: [...] })`: forget what the named
 * routes loaded, their lists' cached pages included (`conductorListQueryKey` starts with the
 * request url), e.g. after a change that alters those pages. Nothing happens when nobody emits it.
 */
export function useConductorResetRoutes<R extends ConductorRoute>({ routes, index, setRoutes, isFocusedRef }: ResetRoutesOptions<R>) {
    const queryClient = useQueryClient()
    const stateRef = useRef({ routes, index })
    useEffect(() => {
        stateRef.current = { routes, index }
    }, [routes, index])

    useEffect(() => {
        const subscription = emitter.addListener(EVENTS.conductor, (payload: { action?: string; names?: unknown }) => {
            if (payload?.action !== 'reset_routes' || !Array.isArray(payload.names)) return
            const names: unknown[] = payload.names
            if (isFocusedRef && !isFocusedRef.current) return
            const { routes: current, index: activeIndex } = stateRef.current
            ;(current || [])
                .filter((route) => route.index !== activeIndex && names.includes(route.item?.name))
                .forEach((route) => {
                    const requestUrl = route.endpoint?.request_url
                    if (requestUrl) queryClient.removeQueries({ predicate: ({ queryKey }) => queryKey[0] === requestUrl })
                })
            setRoutes((prev) => resetConductorRoutes(prev, names, stateRef.current.index))
        })
        return () => subscription.remove()
    }, [queryClient, setRoutes, isFocusedRef])
}
