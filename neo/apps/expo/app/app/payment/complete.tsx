import { useEffect, useRef } from 'react';
import { useTranslation } from 'react-i18next';
import { useLocalSearchParams, useRouter } from 'app/lib/hooks/router';
import { resumeCheckout } from 'app/lib/payment/app-checkout';
import { Text } from 'app/design/typography';
import { View } from 'app/design/view';

/**
 * `neo://app/payment/complete`: the end of a payment on Stripe's page (`app/lib/payment/app-checkout`). iOS hands that
 * address to the browser session only; Android also opens it as a link. The checkout that waits for it finishes by
 * itself, so this screen goes back to it. When Android closed the app meanwhile, the payment is finished here.
 */
export default function PaymentCompleteScreen() {
    const { t } = useTranslation();
    const router = useRouter();
    const { status } = useLocalSearchParams<{ status?: string }>();
    const startedRef = useRef(false);

    useEffect(() => {
        if (startedRef.current) return;
        startedRef.current = true;

        void (async () => {
            const result = await resumeCheckout(status === 'success').catch(() => null);
            if (result?.status === 'paid') router.replace({ pathname: '/tab0', params: { url: result.url } });
            else if (router.canGoBack()) router.back();
            else router.replace('/tab0');
        })();
    }, [router, status]);

    return (
        <View className="flex-1 items-center justify-center bg-background p-6">
            <Text className="text-base text-muted-foreground" aria-live="polite">{t('Loading...')}</Text>
        </View>
    );
}
