import { useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Input, Modal, NeoButton } from 'app/design/controls';
import { Text } from 'app/design/typography';
import { Row, View } from 'app/design/view';
import { cartQuantityRequest, type CartQuantity } from 'app/lib/payment/cart-quantity';

type Props = {
    quantity: CartQuantity;
    request: string;
    onCancel: () => void;
    onConfirm: (url: string) => Promise<void>;
};

export default function CartQuantityDialog({ quantity, request, onCancel, onConfirm }: Props) {
    const { t } = useTranslation();
    const [value, setValue] = useState('1');
    const submitted = useRef(false);
    const [pending, setPending] = useState(false);
    const [failed, setFailed] = useState(false);
    const url = cartQuantityRequest(request, value, quantity.max);

    const confirm = async () => {
        if (!url || submitted.current) return;
        submitted.current = true;
        setPending(true);
        setFailed(false);
        try {
            await onConfirm(url);
        } catch {
            setFailed(true);
            submitted.current = false;
            setPending(false);
        }
    };

    return (
        <Modal onVisible title={quantity.label} autoHeight maxWidth="max-w-sm" skipUnsavedGuard onClose={pending ? undefined : onCancel}>
            <View className="gap-4">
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
                {(!url || failed) && <Text className="text-destructive" accessibilityRole="alert">{!url ? quantity.error : t('Something went wrong')}</Text>}
                <Row className="justify-end gap-2">
                    <NeoButton label={t('Cancel')} disabled={pending} onPress={onCancel} />
                    <NeoButton style="borderedProminent" label={t('OK')} disabled={!url || pending} onPress={confirm} />
                </Row>
            </View>
        </Modal>
    );
}
