import { useEffect, useEffectEvent, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { NeoButton } from 'app/design/controls';
import { Text } from 'app/design/typography';
import { View } from 'app/design/view';
import { payInApp } from 'app/lib/payment/app-checkout';
import { itemsToParam } from 'app/lib/payment/checkout-params';
import Redirect, { type RedirectHandle } from 'app/ui/atoms/redirect';

type StripeProps = {
    seller_id: string | number;
    items: string | string[];
    payment_type: string;
    /** The member left Stripe's page, or the payment is done: the dialog around it closes. */
    onClose?: () => void;
};

/**
 * Checkout in the apps: opens Stripe's own page at once (`lib/payment/app-checkout`), the one the site embeds
 * (`stripe.web.js`), then UNA's page for what was bought.
 */
export default function NativeStripe({ seller_id, items, payment_type, onClose }: Readonly<StripeProps>) {
    const { t } = useTranslation();
    const [error, setError] = useState<{ text: string; retry: boolean } | null>(null);
    const redirectRef = useRef<RedirectHandle | null>(null);
    const startedRef = useRef(false);

    // Trying again doesn't pay twice: `payInApp` finishes a payment already made first.
    const start = async () => {
        setError(null);
        try {
            const result = await payInApp({ payment_type, seller_id, items: itemsToParam(items) });
            if (result.status === 'error') {
                setError({ text: result.message || t('payment_failed'), retry: !result.message });
                return;
            }
            if (result.status === 'paid') redirectRef.current?.redirect(result.url);
            onClose?.();
        } catch (err) {
            console.error('Stripe checkout failed', err);
            setError({ text: t('payment_failed'), retry: true });
        }
    };

    const open = useEffectEvent(() => {
        if (startedRef.current) return;
        startedRef.current = true;
        void start();
    });
    useEffect(() => {
        open();
    }, []);

    return (
        <View className="p-4 gap-4">
            <Redirect ref={redirectRef} />
            {error === null ? (
                <Text className="text-muted-foreground" aria-live="polite">{t('Loading...')}</Text>
            ) : (
                <>
                    <Text className="text-destructive" aria-live="polite">{error.text}</Text>
                    {error.retry ? <NeoButton label={t('Retry')} onPress={start} style="bordered" width="fill" /> : null}
                </>
            )}
        </View>
    );
}
