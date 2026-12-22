import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { View, Row } from 'app/design/view';
import { Text } from 'app/design/typography';
import { Modal, NeoButton } from 'app/design/controls';
import { fetcher } from 'app/lib/fetcher';
import { storageClear } from 'app/lib/util';
import { redirectTo, useIsFocused, useRouter } from 'app/lib/hooks/router';
import { useIsTabSlideCopy } from 'app/context/tab-route-override';
import emitter, { EVENTS } from 'app/context/emitter';

export type ContextInvitationData = {
    title?: string;
    text?: string;
    accept?: string;
    decline?: string;
    callback_accept?: string;
    callback_decline?: string;
};

// Invitations answered in this app run (each has its own key, so a new one asks again): a page kept from before the
// answer (the apps' page cache) still carries the invitation.
const answered = new Set<string>();

/**
 * The invitation to a group, event or other context the viewer opened, as the site's popup: UNA sends it with the
 * context's page (`invitation`: its words and the requests that accept or decline it) while the viewer is invited.
 * Accept joins and loads the page again, so its Join button and blocks show it. Decline drops the invitation and
 * leaves for the home page, as the site does: a secret context is closed to the viewer from then on.
 */
export default function ContextInvitation({ invitation }: Readonly<{ invitation?: ContextInvitationData | null }>) {
    const { t } = useTranslation();
    const router = useRouter();
    // The apps keep a tab's page mounted after the viewer leaves it, and draw a copy of it while tabs slide.
    const isFocused = useIsFocused();
    const isSlideCopy = useIsTabSlideCopy();
    const [closed, setClosed] = useState(false);
    const [busy, setBusy] = useState(false);
    const [failed, setFailed] = useState(false);

    const acceptUrl = invitation?.callback_accept;
    const declineUrl = invitation?.callback_decline;
    if (!invitation || !acceptUrl || !declineUrl || isSlideCopy) return null;

    const answer = async (accepted: boolean) => {
        setBusy(true);
        setFailed(false);

        let done = false;
        try {
            const reply = await fetcher(accepted ? acceptUrl : declineUrl);
            done = reply?.status === 200 && !reply.error;
        } catch (error) {
            console.warn('Invitation:', (error as Error)?.message || error);
        }

        setBusy(false);
        if (!done) {
            setFailed(true);
            return;
        }

        answered.add(acceptUrl);
        setClosed(true);
        storageClear();
        if (accepted) emitter.emit(EVENTS.connections, { action: 'changed', reload: true });
        else redirectTo(router, '/');
    };

    return (
        <Modal
            title={invitation.title}
            onVisible={isFocused && !closed && !answered.has(acceptUrl)}
            onClose={() => {
                if (!busy) setClosed(true);
            }}
            maxWidth="max-w-md"
            autoHeight
            skipUnsavedGuard
        >
            <View className="gap-4">
                {invitation.text ? <Text className="text-base text-card-foreground">{invitation.text}</Text> : null}
                {failed ? (
                    <Text role="alert" className="text-sm text-destructive">
                        {t('Something didn’t go as planned. Please try again or reload the page.')}
                    </Text>
                ) : null}
                <Row className="gap-2">
                    <NeoButton
                        style="borderedProminent"
                        width="fill"
                        label={invitation.accept}
                        disabled={busy}
                        onPress={() => { void answer(true); }}
                    />
                    <NeoButton
                        width="fill"
                        label={invitation.decline}
                        disabled={busy}
                        onPress={() => { void answer(false); }}
                    />
                </Row>
            </View>
        </Modal>
    );
}
