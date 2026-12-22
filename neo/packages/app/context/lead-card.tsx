import type { GuestCardPriority } from 'app/lib/browse-query/guest-page'
import { createContext, use, useMemo, type ReactNode } from 'react'

type LeadCard = { item: unknown; priority: GuestCardPriority }
const LeadCardContext = createContext<LeadCard | null>(null)

// Limit the hint to the matching card, including in nested galleries.
export function LeadCardProvider({ item, priority, children }: Readonly<LeadCard & { children: ReactNode }>) {
    const value = useMemo(() => ({ item, priority }), [item, priority])
    return <LeadCardContext.Provider value={value}>{children}</LeadCardContext.Provider>
}

export function useLeadCardPriority(item: unknown) {
    const hint = use(LeadCardContext)
    return hint?.item === item ? hint?.priority : undefined
}
