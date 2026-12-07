import { useEffect, useState } from 'react'
import { Platform } from 'react-native'
import { computeHeaderFixedOffset, type HeaderFixedCandidate } from './sticky-header-offset'

export { computeHeaderFixedOffset, type HeaderFixedCandidate }

/** Sum of active `.header-fixed` stacks (page header + sticky cover/tab bar). */
export function measureHeaderFixedOffset(): number {
    if (typeof document === 'undefined') return 0
    const candidates: HeaderFixedCandidate[] = []
    document.querySelectorAll('.header-fixed').forEach((el) => {
        const rect = el.getBoundingClientRect()
        const style = getComputedStyle(el)
        candidates.push({
            isNested: Boolean(el.parentElement?.closest('.header-fixed')),
            isAriaHidden: Boolean(el.closest('[aria-hidden="true"]')),
            position: style.position || '',
            display: style.display || '',
            visibility: style.visibility || '',
            opacity: parseFloat(style.opacity || '1'),
            top: rect.top,
            bottom: rect.bottom,
            height: rect.height,
            marginTop: parseFloat(style.marginTop || '0') || 0,
            marginBottom: parseFloat(style.marginBottom || '0') || 0,
        })
    })
    return computeHeaderFixedOffset(candidates)
}

/**
 * Sticky sidebar top offset that clears the live header-fixed stack.
 * Prefer this over wiki's top:0 + padding when opaque fixed cover/tab bars exist.
 * Web-only listeners: on RN `window` exists as a stub without addEventListener.
 */
export function useStickyHeaderOffset(fallback: number | string = 0): number {
    const fallbackNum = Number(fallback) || 0
    const [measuredOffset, setMeasuredOffset] = useState<number | null>(null)

    useEffect(() => {
        if (
            Platform.OS !== 'web' ||
            typeof window === 'undefined' ||
            typeof window.addEventListener !== 'function'
        ) {
            return undefined
        }

        const update = () => {
            const next = measureHeaderFixedOffset()
            setMeasuredOffset(next > 0 ? next : null)
        }

        let resizeObserver: ResizeObserver | null = null
        const observeHeaders = () => {
            if (typeof ResizeObserver === 'undefined' || typeof document === 'undefined') return
            resizeObserver?.disconnect()
            resizeObserver = new ResizeObserver(update)
            document.querySelectorAll('.header-fixed').forEach((el) => {
                if (!el.parentElement?.closest('.header-fixed')) {
                    resizeObserver?.observe(el)
                }
            })
        }

        const onResize = () => {
            observeHeaders()
            update()
        }

        observeHeaders()
        const frame = typeof requestAnimationFrame === 'function' ? requestAnimationFrame(onResize) : 0
        window.addEventListener('scroll', update, { passive: true })
        window.addEventListener('resize', onResize)
        window.addEventListener('resize_panel', onResize)
        return () => {
            if (frame && typeof cancelAnimationFrame === 'function') cancelAnimationFrame(frame)
            resizeObserver?.disconnect()
            window.removeEventListener('scroll', update)
            window.removeEventListener('resize', onResize)
            window.removeEventListener('resize_panel', onResize)
        }
    }, [fallbackNum])

    return Platform.OS === 'web' && measuredOffset !== null ? measuredOffset : fallbackNum
}

export function stickySidebarStyle(stickyTop: number | string | null | undefined): { top: number; maxHeight: string } {
    const top = Number(stickyTop) || 0
    return {
        top,
        maxHeight: `calc(100dvh - ${top}px)`,
    }
}
