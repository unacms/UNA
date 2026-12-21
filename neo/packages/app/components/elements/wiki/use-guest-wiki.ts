import { Platform } from 'react-native'
import { useCurrentUserStore } from 'app/context/user'

// Only guest web documents need the article before the app starts.
export function useGuestWiki(enabled: boolean): boolean {
    return useCurrentUserStore(state => Platform.OS === 'web' && enabled && !state.currentUser)
}
