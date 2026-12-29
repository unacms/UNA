import { useEffect, useEffectEvent, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useLocalSearchParams, useRouter } from 'app/lib/hooks/router';
import { resumeCheckout } from 'app/lib/payment/app-checkout';
import { NeoButton } from 'app/design/controls';
import { Text } from 'app/design/typography';
import { View } from 'app/design/view';

/**
 * `neo://app/payment/complete`: the end of a payment on Stripe's page (`app/lib/payment/app-checkout`). iOS hands that
 * address to the browser session only; Android also opens it as a link. While the checkout waits in the app the link
 * is not followed (`+native-intent.ts`). When Android closed the app meanwhile, the payment is finished here.
 */
export default function PaymentCompleteScreen() {
    const { t } = useTranslation();
    const router = useRouter();
    const { status } = useLocalSearchParams<{ status?: string }>();
    const [error, setError] = useState<{ text: string; retry: boolean } | null>(null);
    const startedRef = useRef(false);

    const finish = async () => {
        setError(null);
        const failed = { status: 'error', message: '' } as const;
        const result = await resumeCheckout(status === 'success').catch(() => failed);
        if (result?.status === 'error') {
            // UNA's answer doesn't change when asked again; without one the payment is still kept to be finished.
            setError({ text: result.message || t('payment_failed'), retry: !result.message });
        } else if (result?.status === 'paid' && result.url.startsWith('/')) {
            router.replace({ pathname: '/tab0', params: { url: result.url, refresh: Date.now() } });
        } else if (!result && router.canGoBack()) {
            router.back();
        } else {
            router.replace('/tab0');
        }
    };

    const open = useEffectEvent(() => {
        if (startedRef.current) return;
        startedRef.current = true;
        void finish();
    });
    useEffect(() => {
        open();
    }, []);

    return (
        <View className="flex-1 items-center justify-center gap-4 bg-background p-6">
            {error === null ? (
                <Text className="text-base text-muted-foreground" aria-live="polite">{t('Loading...')}</Text>
            ) : (
                <>
                    <Text className="text-base text-center text-destructive" aria-live="polite">{error.text}</Text>
                    {error.retry ? <NeoButton label={t('Retry')} onPress={() => void finish()} style="bordered" /> : null}
                    <NeoButton label={t('Close')} onPress={() => router.replace('/tab0')} style="plain" />
                </>
            )}
        </View>
    );
}
