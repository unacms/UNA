import { useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { View } from 'app/design/view';
import { Text } from 'app/design/typography';
import { NeoButtonLink } from 'app/design/controls';
import { FormError } from 'app/components/form-fields/_field';
import { completeHandoff } from 'app/lib/auth-handoff';
import { useHandoffSignedIn } from 'app/ui/atoms/auth/use-handoff-signed-in';

/**
 * `/auth/complete`, where UNA sends the browser (web) or the app (`neo://app/auth/complete`) with the code after a
 * sign-in on its pages. It exchanges the code once. A code this tab or app run didn't ask for is refused, so a link
 * with someone else's code signs nobody in.
 *
 * @param code the `code` query parameter, '' when there is none
 * @param onNothingToDo native: the sign-in finished elsewhere (the auth session took the code), go on to the app
 * @param go native: open a page once signed in
 */
export default function AuthComplete({ code, onNothingToDo, go }: Readonly<{
    code: string;
    onNothingToDo?: () => void;
    go?: (url: string) => void;
}>) {
    const { t } = useTranslation();
    const [error, setError] = useState<string | null>(null);
    const signedIn = useHandoffSignedIn();
    const started = useRef(false);

    useEffect(() => {
        if (started.current) return;
        started.current = true;

        void (async () => {
            const result = code ? await completeHandoff(code) : null;
            if (result === null && onNothingToDo) {
                onNothingToDo();
                return;
            }
            if (!result || !result.ok) {
                setError(result && !result.ok && result.error ? result.error : t('auth_handoff_failed'));
                return;
            }
            await signedIn(go);
        })();
    }, [code, go, onNothingToDo, signedIn, t]);

    return (
        <View className="flex-1 w-full min-h-80 items-center justify-center gap-6 p-6">
            {error === null ? (
                <Text className="text-base text-muted-foreground" accessibilityRole="text" aria-live="polite">
                    {t('auth_handoff_completing')}
                </Text>
            ) : (
                <View className="w-full max-w-sm gap-6">
                    <FormError errorText={error} />
                    <NeoButtonLink href="/login" controlSize="large" width="fill" label={t('Log In')} />
                </View>
            )}
        </View>
    );
}
