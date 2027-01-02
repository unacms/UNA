import { useRef, useState, type ReactNode } from 'react';
import { Platform } from 'react-native';
import { useTranslation } from 'react-i18next';
import { Input, Modal, NeoButton } from 'app/design/controls';
import { Text } from 'app/design/typography';
import { Row, View } from 'app/design/view';
import { cartQuantityRequest, type CartQuantity } from 'app/lib/payment/cart-quantity';

type Props = {
    quantity: CartQuantity;
    request: string;
    onCancel: () => void;
    onConfirm: (url: string) => Promise<string | undefined>;
    children?: ReactNode;
};

export default function CartQuantityDialog({ quantity, request, onCancel, onConfirm, children }: Props) {
    const { t } = useTranslation();
    const [value, setValue] = useState('1');
    const submitted = useRef(false);
    const [pending, setPending] = useState(false);
    const [error, setError] = useState('');
    const url = cartQuantityRequest(request, value, quantity.max);

    const confirm = async () => {
        if (!url || submitted.current) return;
        submitted.current = true;
        setPending(true);
        setError('');
        try {
            const message = await onConfirm(url);
            if (!message) return;
            setError(message);
        } catch {
            setError(t('Something went wrong'));
        }
        submitted.current = false;
        setPending(false);
    };

    return (
        <Modal
            onVisible
            title={children ? undefined : quantity.label}
            autoHeight={!children || Platform.OS !== 'web'}
            maxWidth={children ? undefined : 'max-w-sm'}
            skipUnsavedGuard
            onClose={pending && !children ? undefined : onCancel}
        >
            {children ?? <View className="gap-4">
                <Input
                    value={value}
                    onChangeText={setValue}
                    onSubmitEditing={confirm}
                    inputMode="numeric"
                    accessibilityLabel={quantity.label}
                    aria-invalid={!url}
                    autoFocus
                    editable={!pending}
                />
                {(!url || error) && <Text className="text-destructive" accessibilityRole="alert">{!url ? quantity.error : error}</Text>}
                <Row className="justify-end gap-2">
                    <NeoButton label={t('Cancel')} disabled={pending} onPress={onCancel} />
                    <NeoButton style="borderedProminent" label={t('OK')} disabled={!url || pending} onPress={confirm} />
                </Row>
            </View>}
        </Modal>
    );
}
