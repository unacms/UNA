import { useRef, useState } from 'react';
import { Platform } from 'react-native';
import * as WebBrowser from 'expo-web-browser';
import { useTranslation } from 'react-i18next';
import { NeoButton } from 'app/design/controls';
import { View } from 'app/design/view';
import { FormError } from 'app/components/form-fields/_field';
import Redirect, { type RedirectHandle } from 'app/ui/atoms/redirect';
import { findIconFromRemote } from 'app/lib/util/menu';
import { completeHandoffFromUrl, startHandoff } from 'app/lib/auth-handoff';
import type { SiteAuth } from 'app/context/site-auths';
import { useHandoffSignedIn } from './use-handoff-signed-in';

/**
 * The method's icon: UNA's (`fab facebook-square`, `sign-in-alt` ...) as the app draws it. A brand NEO has no mark
 * for (`fab microsoft`) gets the sign-in icon rather than a missing one. A mark that has its brand colour on UNA's
 * buttons (Facebook's blue, template/images/icons/auth-*.svg) has it here too.
 */
const BRAND_COLOR_ICONS: Record<string, string> = { BrandFacebook: 'BrandFacebookColor' };

export function redirectAuthIcon(icon: string | undefined): string {
    if (!icon) return 'LogIn';
    const name = String(findIconFromRemote(icon));
    if (/\bfab\b/.test(icon) && !name.startsWith('Brand')) return 'LogIn';
    if (!/^[A-Z]/.test(name)) return 'LogIn';
    return BRAND_COLOR_ICONS[name] ?? name;
}

/**
 * "Continue with ..." for a connect app the apps sign in with through UNA's own pages (`app.type: 'redirect'`, see
 * `app/lib/auth-handoff`). Web goes to the method's start in this tab and comes back at `/auth/complete`; the apps
 * open it in an auth session that ends at `neo://app/auth/complete`.
 */
export default function AuthRedirect({ auth }: Readonly<{ auth: SiteAuth }>) {
    const { t } = useTranslation();
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const redirectRef = useRef<RedirectHandle | null>(null);
    const signedIn = useHandoffSignedIn();
    const startUrl = typeof auth.app?.start_url === 'string' ? auth.app.start_url : '';

    if (!startUrl) return null;

    const onPress = async () => {
        setError('');
        setBusy(true);
        let leaving = false;
        try {
            // Web Crypto's digest needs a secure context: on plain http (other than localhost) the start fails here.
            const started = await startHandoff(startUrl, auth.name);
            if (!started) {
                setError(t('auth_handoff_failed'));
                return;
            }

            if (Platform.OS === 'web') {
                leaving = true; // the page goes away; the button stays busy until it does
                window.location.assign(started.url);
                return;
            }

            const session = await WebBrowser.openAuthSessionAsync(started.url, started.returnUrl);
            if (session.type !== 'success') return;

            // On Android the deep link's screen may have taken the code first; then there is nothing left to do here.
            const result = await completeHandoffFromUrl(session.url);
            if (!result) return;
            if (!result.ok) {
                setError(result.error || t('auth_handoff_failed'));
                return;
            }
            await signedIn((url) => redirectRef.current?.redirect(url));
        } catch (err) {
            console.error('Sign-in: the start failed', err);
            setError(t('auth_handoff_failed'));
        } finally {
            if (!leaving) setBusy(false);
        }
    };

    return (
        <View className="w-full">
            <Redirect ref={redirectRef} />
            <NeoButton
                label={auth.title}
                onPress={onPress}
                loading={busy}
                width="fill"
                controlSize="regular"
                style="bordered"
                image={redirectAuthIcon(auth.icon)}
            />
            {error ? <FormError errorText={error} /> : null}
        </View>
    );
}
