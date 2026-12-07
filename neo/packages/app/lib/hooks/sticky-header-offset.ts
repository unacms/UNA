export type HeaderFixedCandidate = {
    isNested: boolean
    isAriaHidden: boolean
    position: string
    display: string
    visibility: string
    opacity: number
    top: number
    bottom: number
    height: number
    marginTop: number
    marginBottom: number
}

/**
 * Compute the vertical offset occupied by active fixed/sticky `.header-fixed` bars.
 * Skips nested descendants, hidden/offscreen layers, and non-fixed/non-sticky elements,
 * and merges overlapping `position: fixed` intervals so transitional overlays never double-count.
 */
export function computeHeaderFixedOffset(candidates: Iterable<HeaderFixedCandidate>): number {
    const fixedIntervals: Array<[number, number]> = []
    let stickySum = 0

    for (const item of candidates) {
        if (item.isNested || item.isAriaHidden) continue
        if (item.height <= 0) continue
        if (item.display === 'none' || item.visibility === 'hidden' || item.opacity === 0) continue
        if (item.position !== 'fixed' && item.position !== 'sticky') continue

        if (item.position === 'fixed') {
            // Skip fixed bars slid completely above the viewport (e.g. collapsed header).
            if (item.bottom <= 0) continue
            const start = Math.max(0, item.top - item.marginTop)
            const end = Math.max(start, item.bottom + item.marginBottom)
            if (end > start) {
                fixedIntervals.push([start, end])
            }
            continue
        }

        stickySum += item.height + item.marginTop + item.marginBottom
    }

    let fixedSum = 0
    if (fixedIntervals.length > 0) {
        fixedIntervals.sort((a, b) => a[0] - b[0])
        let [curStart, curEnd] = fixedIntervals[0]!
        for (let i = 1; i < fixedIntervals.length; i += 1) {
            const [nextStart, nextEnd] = fixedIntervals[i]!
            if (nextStart <= curEnd) {
                curEnd = Math.max(curEnd, nextEnd)
            } else {
                fixedSum += curEnd - curStart
                curStart = nextStart
                curEnd = nextEnd
            }
        }
        fixedSum += curEnd - curStart
    }

    return fixedSum + stickySum
}
