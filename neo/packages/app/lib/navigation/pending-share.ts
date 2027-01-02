import { create } from 'zustand'
import { useCurrentUserStore, type CurrentUserState } from 'app/context/user'
import type { SharedMessage, SharedMedia } from './shared-message'

export type PendingShare = {
    message: SharedMessage | null
    prepare: () => Promise<{ assets: SharedMedia[]; discard: () => void }>
    clear: () => void
}

export const usePendingShare = create<PendingShare | null>(() => null)

function viewer(user: CurrentUserState) {
    return user && user.id ? `${user.id}:${user.current_context || 0}` : null
}

let release: (() => void) | undefined

export function dismissShare(share: PendingShare) {
    if (share !== usePendingShare.getState()) return
    release?.()
    usePendingShare.setState(null, true)
    share.clear()
}

/** A cold start can precede sign-in. Bind to the first active profile and
 * drop the share immediately if that profile signs out or switches. */
export function offerShare(share: PendingShare) {
    // Expo has one shared inbox. Clearing the previous item here would erase the new one.
    release?.()
    let owner = viewer(useCurrentUserStore.getState().currentUser)
    const unsubscribe = useCurrentUserStore.subscribe(({ currentUser }) => {
        const next = viewer(currentUser)
        if (owner && next !== owner) dismissShare(share)
        else owner = next
    })
    const timer = setTimeout(() => dismissShare(share), 5 * 60_000)
    release = () => {
        clearTimeout(timer)
        unsubscribe()
        release = undefined
    }
    usePendingShare.setState(share, true)
}
