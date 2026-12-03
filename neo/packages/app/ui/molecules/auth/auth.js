import { View, Row } from 'app/design/view'
import dynamic from 'next/dynamic'
import { DynamicFallback } from 'app/lib/dynamic-fallback'
import AuthGitHub from 'app/ui/atoms/auth/AuthGitHub'
import AuthLinkedIn from 'app/ui/atoms/auth/AuthLinkedIn'
import AuthX from 'app/ui/atoms/auth/AuthX'
import AuthPasskey from 'app/ui/atoms/auth/AuthPasskey'
import AuthSAML from 'app/ui/atoms/auth/AuthSAML'
import { appSetting } from 'app/lib/util'
import { useGoogleClientIds, googleClientIdForPlatform, useRedirectAuths } from 'app/context/site-auths'
import Link from 'app/ui/atoms/link'
import { NeoButtonLink } from 'app/design/controls'
import { Text } from 'app/design/typography'
import { useTranslation } from 'react-i18next'

// expo-auth-session is its own chunk: only pages with this panel load it.
const AuthGoogle = dynamic(() => import('app/ui/atoms/auth/google'), { loading: DynamicFallback })
const AuthRedirect = dynamic(() => import('app/ui/atoms/auth/redirect'), { loading: DynamicFallback })

/**
 * Other sign-in methods are offered: Google where UNA's Google Connect app is on for this platform (the app's own
 * `auth.google` with an older UNA, see `useGoogleClientIds`), UNA's connect apps that sign in on its pages
 * (`useRedirectAuths`), and the methods the app turns on itself.
 */
export function useAltAuth() {
    const google = googleClientIdForPlatform(useGoogleClientIds())
    const redirects = useRedirectAuths()
    return !!(
        google ||
        redirects.length > 0 ||
        appSetting('auth', 'github') ||
        appSetting('auth', 'linkedin') ||
        appSetting('auth', 'x') ||
        appSetting('auth', 'passkey') ||
        appSetting('auth', 'saml')
    )
}

export default function AuthPanel({
    showSeparator = false,
    forgotPasswordLink = false,
    createAccountLink = false,
    loginLink = false,
}) {

    const { t } = useTranslation()
    const googleIds = useGoogleClientIds()
    const hasGoogle = !!googleClientIdForPlatform(googleIds)
    const redirectAuths = useRedirectAuths()
    const altAuth = useAltAuth()
    return (
        <View className="w-full gap-6">
            {forgotPasswordLink && (
                // Same size as the "Don't have an account? Sign up" line under it (the splash
                // and login layouts draw that one at md / text-base).
                <Link
                    className="mx-auto"
                    variant="accent"
                    size="md"
                    href="/forgot-password"
                    haptics="Medium"
                >
                    {t('Forgot password?')}
                </Link>
            )}
            {createAccountLink && (
                <Row
                    className="text-center flex-none mx-auto text-sm items-center text-muted-foreground gap-1"
                >
                    <Text
                        className="text-muted-foreground"
                        accessibilityRole="text"
                    >
                        {t('splash_page_login2')}
                    </Text>
                    <Link
                        variant="primary"
                        size="sm"
                        href="/create-account"
                        haptics="Medium"

                    >
                        {t('splash_page_new_account')}
                    </Link>
                </Row>
            )}

            {loginLink && (
                <NeoButtonLink
                    href="/login"
                    controlSize="large"
                    width="fill"
                    image="UserRoundPlus"
                    label={t('Continue with email')}
                />
            )}

            {/* 16px above and below the "or", as on UNA's site (template/auth.html, .sys-auth-or my-4): the panel's
                24px gap less 8px under it, and 16px over it from the form (AuthBlockPart). */}
            {showSeparator && altAuth ? (
                <View
                    className="flex-row items-center justify-center w-full -mb-2"
                    accessibilityRole="separator"
                    accessibilityLabel={t('splash_page_login3')}
                >

                    <View
                        className="flex-1 h-px w-full bg-border/70"
                        accessibilityElementsHidden={true}
                        importantForAccessibility="no"
                    />
                    <Text
                        className="px-3 text-sm text-muted-foreground"
                        accessibilityRole="text"
                    >
                        {t('splash_page_login3')}
                    </Text>
                    <View
                        className="flex-1 h-px w-full bg-border/70"
                        accessibilityElementsHidden={true}
                        importantForAccessibility="no"
                    />

                </View>
            ) : null}
            {altAuth ? (
                <View
                    className="web:flex-row web:flex-wrap gap-x-2 gap-y-2 w-full"
                    accessibilityRole="group"
                    accessibilityLabel={t('auth_alt_methods_a11y')}
                >
                    {hasGoogle ? <AuthGoogle clientIds={googleIds} /> : null}
                    {redirectAuths.map((auth) => <AuthRedirect key={auth.name} auth={auth} />)}
                    {appSetting('auth', 'github') ? <AuthGitHub /> : null}
                    {appSetting('auth', 'linkedin') ? <AuthLinkedIn /> : null}
                    {appSetting('auth', 'x') ? <AuthX /> : null}
                    {appSetting('auth', 'passkey') ? <AuthPasskey /> : null}
                    {appSetting('auth', 'saml') ? <AuthSAML /> : null}
                </View>
            ) : null}
        </View>
    )
}
