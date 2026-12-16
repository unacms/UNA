import { createContext } from 'react'

// Only the first card in the guest grid should compete with the page for bandwidth.
export const LeadCardContext = createContext<unknown>(null)
