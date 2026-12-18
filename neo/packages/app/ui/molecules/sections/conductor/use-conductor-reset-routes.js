import { useEffect, useRef } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import emitter, { EVENTS } from 'app/context/emitter'

/**
 * Routes named in `names` (menu item names), except the open one, as never loaded: each loads its
 * page again when opened. The open route can't reload itself until the index changes.
 */
export function resetConductorRoutes(routes, names, activeIndex) {
    if (!Array.isArray(names) || !names.length) return routes
    let changed = false
    const next = routes.map((route) => {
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
 *
 * @param {object}   opts
 * @param {array}    opts.routes
 * @param {number}   opts.index        The open route.
 * @param {Function} opts.setRoutes
 * @param {object}   [opts.isFocusedRef] Native: act only while this screen is focused.
 */
export function useConductorResetRoutes({ routes, index, setRoutes, isFocusedRef }) {
    const queryClient = useQueryClient()
    const stateRef = useRef({ routes, index })
    useEffect(() => {
        stateRef.current = { routes, index }
    }, [routes, index])

    useEffect(() => {
        const subscription = emitter.addListener(EVENTS.conductor, (payload) => {
            if (payload?.action !== 'reset_routes' || !Array.isArray(payload.names)) return
            if (isFocusedRef && !isFocusedRef.current) return
            const { routes: current, index: activeIndex } = stateRef.current
            ;(current || [])
                .filter((route) => route.index !== activeIndex && payload.names.includes(route.item?.name))
                .forEach((route) => {
                    const requestUrl = route.endpoint?.request_url
                    if (requestUrl) queryClient.removeQueries({ predicate: ({ queryKey }) => queryKey[0] === requestUrl })
                })
            setRoutes((prev) => resetConductorRoutes(prev, payload.names, stateRef.current.index))
        })
        return () => subscription.remove()
    }, [queryClient, setRoutes, isFocusedRef])
}
