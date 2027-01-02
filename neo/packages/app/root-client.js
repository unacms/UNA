'use client'
import { useCallback, useEffect, useLayoutEffect, useRef, useState } from 'react'
import { usePathname, useSearchParams } from 'next/navigation'
import { useHydrated, useScreenTier } from 'app/context/measure'
import { acceptPagePart, deferredView, insertDeferredBlocks } from 'app/lib/deferred-blocks'
import { FullDocument, TakeOverDeferredPage } from 'app/lib/document-menu'
import { appSetting } from 'app/config'
import { fetcher } from 'app/lib/fetcher'
import { Root } from 'app/root'
import { appStatic } from 'app/lib/app-static'

export function UnavailablePage() {
    return <main id="main-content">{appStatic('page_error', { reset: () => window.location.reload() })}</main>
}

function DeferredPage({ data, deferred, ...props }) {
    const hydrated = useHydrated()
    const tier = useScreenTier()
    const location = usePathname() + '?' + useSearchParams().toString()
    const initial = useRef(null)
    const [part, setPart] = useState(null)
    const slots = hydrated && data.deferred_blocks[tier]
    // Tablet and desktop often show the same set of blocks.
    const key = slots ? JSON.stringify(slots) : undefined
    const { page, request: needsPart } = deferredView(data, part, key)
    const displayed = useRef({ document: data, page })
    useLayoutEffect(() => {
        displayed.current = { document: data, page }
    }, [data, page])

    // A response may arrive while the layout reloads. Freeze the last committed
    // input, not the snapshot from when that asynchronous reload started.
    const takeOver = useCallback(() => {
        const snapshot = displayed.current
        if (snapshot.document !== data) return false
        setPart(current => acceptPagePart(current, { ...snapshot, owned: true }))
        return true
    }, [data])

    useEffect(() => {
        // Section tabs use pushState without replacing the document. The active
        // tab handles its own requests until the reader returns to this URL.
        if (initial.current?.data !== data) initial.current = { data, location }
        if (!needsPart || initial.current.location !== location) return
        const controller = new AbortController()
        const path = deferred + '&neo_deferred=1&neo_screen=' + tier
        const headers = { 'x-neo-guest-list': '1', 'x-neo-guest-paging': 'reputation_actions' }
        const request = appSetting('config', 'use_proxy_web') ? [path, null, null, null, headers] : path
        fetcher(request, false, { signal: controller.signal }).then(({ data: page }) => {
            if (controller.signal.aborted || !page?.elements || page.page_status || page.redirect) return
            if (page.id !== data.id || page.user?.id !== data.user?.id) return
            const elements = insertDeferredBlocks(data.elements, page.elements, slots)
            const next = { document: data, key, page: { ...data, elements } }
            setPart(current => acceptPagePart(current, next))
        }).catch(() => {
            // The common blocks remain usable if a request failed or was cancelled.
        })
        return () => controller.abort()
    }, [data, deferred, key, needsPart, location, slots, tier])

    return (
        <TakeOverDeferredPage.Provider value={takeOver}>
            <Root {...props} data={page} />
        </TakeOverDeferredPage.Provider>
    )
}

export default function RootClient(props) {
    if (props.fullDocument) return <FullDocument.Provider value={true}><Root {...props} /></FullDocument.Provider>
    return props.deferred ? <DeferredPage {...props} /> : <Root {...props} />
}
