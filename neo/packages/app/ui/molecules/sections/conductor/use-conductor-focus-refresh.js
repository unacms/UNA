import { useCallback, useEffect, useRef } from 'react'
import { useFocusEffect } from 'app/lib/hooks/router'
import { useAppState } from 'app/lib/hooks/use-app-state'
import { appSetting } from 'app/lib/util'
import { consumeNotificationsConductorStale } from 'app/lib/cache/native-conductor-cache'

/** The list's request is one `browse.refresh_on_focus` names. */
function isRefreshOnFocusList(route) {
    const requestUrl = route?.endpoint?.request_url
    if (!requestUrl) return false
    const sources = appSetting('browse', 'refresh_on_focus')
    return Array.isArray(sources) && sources.some((source) => requestUrl.includes(source))
}

/**
 * Catch up on what changed while this screen was in the background (section 5 of `index.js`):
 * notifications that arrived, and the lists of `browse.refresh_on_focus`, read again when their
 * tab comes back into view (the screen regains focus or the app returns), without clearing the
 * rows. Header chrome itself is declared with `PageHeaderOptions` in the render tree, so focus no
 * longer has to claim or release anything.
 */
export function useConductorFocusRefresh({ routesRef, indexRef, onStartRefresh, refetchList, isFocused }) {
    const refetchListRef = useRef(refetchList)
    useEffect(() => {
        refetchListRef.current = refetchList
    }, [refetchList])

    const refreshListOnReturn = useCallback(() => {
        const route = routesRef.current?.[indexRef.current]
        if (!route?.inited || !isRefreshOnFocusList(route)) return
        Promise.resolve(refetchListRef.current?.()).catch(() => { })
    }, [routesRef, indexRef])

    const focusCountRef = useRef(0)
    useFocusEffect(
        useCallback(() => {
            const unit = routesRef.current?.[indexRef.current]?.endpoint?.unit
            if (unit === 'notifications' && consumeNotificationsConductorStale()) {
                onStartRefresh()
            }
            // The first focus is the mount: the list loads anyway.
            if (focusCountRef.current++ > 0) refreshListOnReturn()
        }, [routesRef, indexRef, onStartRefresh, refreshListOnReturn])
    )

    // The app back from the background while this screen is the one shown.
    const isAppActive = useAppState()
    const wasActiveRef = useRef(isAppActive)
    useEffect(() => {
        const wasActive = wasActiveRef.current
        wasActiveRef.current = isAppActive
        if (!wasActive && isAppActive && isFocused) refreshListOnReturn()
    }, [isAppActive, isFocused, refreshListOnReturn])
}
