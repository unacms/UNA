import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { AccessibilityInfo } from 'react-native';
import { View } from 'app/design/view';
import { Text } from 'app/design/typography';
import { Modal, NeoButton } from 'app/design/controls';
import { Icon } from 'app/ui/atoms/icon';
import { useCurrentUser } from 'app/context/user';
import { subscribe } from 'app/ui/atoms/socket';
import { playCue } from 'app/lib/sound';
import { lazyComponent } from 'app/lib/lazy-component';
import Snackbar from 'app/ui/atoms/snackbar';
import {
    clearCallError,
    declineCall,
    failCall,
    getChatCallInfo,
    handleCallEvent,
    leaveCall,
    resetCalls,
    startCall,
    useCallState,
    type IncomingCall,
} from 'app/lib/calls';

// LiveKit's SDK loads with the first call, not with every page.
const CallRoom = lazyComponent(() => import('./call-room'), { name: 'CallRoom' });

/**
 * Video calls of Messenger chats, mounted once per layout: listens to the member's
 * `call_<profile id>` events, rings for an incoming call and shows the call window.
 */
export default function CallHost() {
    const { currentUser } = useCurrentUser();
    const memberId = currentUser ? currentUser.id : undefined;
    const { active, incoming, error } = useCallState();
    const { t } = useTranslation();
    const hasError = error !== undefined && error !== null;

    useEffect(() => {
        if (!memberId) return;
        return subscribe('bx_messenger', 'call_' + memberId, handleCallEvent);
    }, [memberId]);

    // Signing out ends the call on this device, and a ringing call stays with the member who signed out.
    useEffect(() => {
        if (!memberId) resetCalls();
    }, [memberId]);

    // An error shows for a few seconds, and screen readers say it.
    useEffect(() => {
        if (!hasError) return;
        AccessibilityInfo.announceForAccessibility(error || t('call_failed'));
        const timer = setTimeout(clearCallError, 6000);
        return () => clearTimeout(timer);
    }, [hasError, error, t]);

    if (!memberId) return null;

    return (
        <>
            {incoming && !active ? <IncomingCallDialog key={incoming.lot} incoming={incoming} /> : null}
            {active ? <CallRoom url={active.url} token={active.token} audioOnly={active.audioOnly} onLeave={() => void leaveCall()} onError={failCall} /> : null}
            <Snackbar visible={hasError} title={error || t('call_failed')} icon="CircleAlert" position="top" showButton={false} dismissible onPress={clearCallError} onDismiss={clearCallError} />
        </>
    );
}

function IncomingCallDialog({ incoming }: Readonly<{ incoming: IncomingCall }>) {
    const { t } = useTranslation();
    const [caller, setCaller] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');

    useEffect(() => {
        let cancelled = false;
        playCue('attention', { emphasis: 'strong' });
        // Without the caller's name the dialog still rings.
        getChatCallInfo(incoming.lot)
            .then((info) => {
                if (!cancelled && info?.author_data?.display_name) setCaller(info.author_data.display_name);
            })
            .catch(() => undefined);
        return () => {
            cancelled = true;
        };
    }, [incoming.lot]);

    const handleAccept = async () => {
        setBusy(true);
        try {
            const result = await startCall(incoming.lot);
            if (result.error !== undefined) setError(result.error || t('call_failed'));
        } catch {
            setError(t('call_failed'));
        } finally {
            setBusy(false);
        }
    };

    return (
        <Modal
            onVisible
            onClose={() => void declineCall()}
            accessibilityLabel={t('call_incoming')}
            maxWidth="max-w-sm"
            padding="p-6"
            autoHeight
            skipUnsavedGuard
        >
            <View className="items-center gap-y-4">
                <View className="size-12 rounded-xl bg-accent items-center justify-center">
                    <Icon icon="Video" size={24} className="text-accent-foreground" />
                </View>
                <View className="items-center gap-y-1">
                    <Text role="heading" aria-level={2} className="text-lg leading-7 font-semibold text-card-foreground text-center">
                        {t('call_incoming')}
                    </Text>
                    {caller ? (
                        <Text className="text-sm leading-5 text-muted-foreground text-center">
                            {t('call_incoming_from', { name: caller })}
                        </Text>
                    ) : null}
                    {error ? (
                        <Text className="text-sm leading-5 text-destructive text-center">{error}</Text>
                    ) : null}
                </View>
                <View className="w-full gap-y-2 pt-2">
                    <NeoButton
                        style="borderedProminent"
                        controlSize="large"
                        width="fill"
                        image="Video"
                        label={t('call_accept')}
                        disabled={busy}
                        onPress={() => void handleAccept()}
                    />
                    <NeoButton
                        style="borderless"
                        role="cancel"
                        controlSize="large"
                        width="fill"
                        label={t('call_decline')}
                        onPress={() => void declineCall()}
                    />
                </View>
            </View>
        </Modal>
    );
}
