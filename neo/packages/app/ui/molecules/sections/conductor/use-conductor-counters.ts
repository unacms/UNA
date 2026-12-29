import { useEffect } from 'react'
import type { Dispatch, SetStateAction } from 'react'
import emitter, { EVENTS } from 'app/context/emitter'
import { withFreshAddons } from 'app/lib/conductor-addon'

type CounterRoute = Parameters<typeof withFreshAddons>[0][number]

type CountersOptions<R extends CounterRoute> = {
    /** The object name of the menu the tabs are built from. */
    menuObject?: string
    setRoutes: Dispatch<SetStateAction<R[]>>
}

/**
 * The tabs' counters follow the page `Layouts` loads again when the viewer's connections change
 * (`EVENTS.page` 'updated'): a friend request accepted on the page leaves its counter at once, not after
 * a visit to another tab. Only the counters are taken: the lists follow the change on their own
 * (lib/connection-cache.ts). A page with another menu (a native screen in the background) is not ours.
 */
export function useConductorCounters<R extends CounterRoute>({ menuObject, setRoutes }: CountersOptions<R>) {
    useEffect(() => {
        if (!menuObject) return
        const subscription = emitter.addListener(EVENTS.page, (payload: { action?: string; data?: { menu?: { object?: string; items?: unknown } } }) => {
            const menu = payload?.action === 'updated' ? payload.data?.menu : null
            if (!menu || menu.object !== menuObject) return
            setRoutes((routes) => withFreshAddons(routes, menu.items))
        })
        return () => subscription.remove()
    }, [menuObject, setRoutes])
}
