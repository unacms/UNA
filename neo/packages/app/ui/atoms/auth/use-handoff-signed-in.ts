import { useCallback } from 'react';
import { Platform } from 'react-native';
import { storageClear, getPageData } from 'app/lib/util';
import { useCurrentUser } from 'app/context/user';
import { useRouter, redirectTo } from 'app/lib/hooks/router';

/**
 * What follows a sign-in through UNA's hand-off: web loads the home page again (its HTML comes with the new session),
 * native reads the member from the home page and leaves `go` to open it.
 */
export function useHandoffSignedIn() {
    const router = useRouter();
    const { setCurrentUser } = useCurrentUser();

    return useCallback(async (go?: (url: string) => void) => {
        storageClear();

        if (Platform.OS === 'web') {
            redirectTo(router, '/');
            return;
        }

        try {
            const page = await getPageData('home', false, {}, 'none');
            if (page?.data?.user) setCurrentUser(page.data.user);
        } catch (err) {
            console.error('Sign-in: failed to refresh session', err);
        }
        go?.('/');
    }, [router, setCurrentUser]);
}
