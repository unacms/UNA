/** Count inline actions against the full row. The counters can wrap onto their
 * own line. Hidden entries keep their indices but consume no space. */
export function visibleActionCount(widths: readonly (number | null)[], available: number, gap: number, trigger: number): number {
    let used = 0;
    let shown = false;
    let beforeTrigger = 0;
    for (const [index, width] of widths.entries()) {
        if (width !== null) {
            used += width + (shown ? gap : 0);
            shown = true;
        }
        if (used > available) return beforeTrigger;
        if (used + trigger <= available) beforeTrigger = index + 1;
    }
    return widths.length;
}

/** DynamicMenu owns the overflow trigger. In label mode views are a separate
 * stat, so the inline copy would render no control but still take a gap. */
export function isInlineGuestAction(item: { name?: string; display_type?: string; data?: { type?: string } }, counters: unknown): boolean {
    return item.name !== 'more-auto'
        && !(counters === 'label' && item.display_type === 'element' && item.data?.type === 'views');
}
