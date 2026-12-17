import { createContext } from 'react'

// Limit priority to one visible card, including in nested galleries.
export const LeadCardContext = createContext<{ item: unknown; tabletOnly?: boolean } | null>(null)
