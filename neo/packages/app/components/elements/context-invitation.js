/**
 * The invitation to a group, event or other context the viewer opened, as the site's popup: UNA sends it with the
 * context's page (`invitation`: its words and the requests that accept or decline it) while the viewer is invited.
 * Accept joins, Decline drops the invitation; either way the page is loaded again, so its Join button and blocks
 * show what changed.
 */
import { useState } from 'react';
import { View, Row } from 'app/design/view';
import { Text } from 'app/design/typography';
import { Modal, NeoButton } from 'app/design/controls';
import { fetcher } from 'app/lib/fetcher';
import { storageClear } from 'app/lib/util';
import emitter, { EVENTS } from 'app/context/emitter';

export default function ContextInvitation({ invitation }) {
    const [closed, setClosed] = useState(false);
    const [busy, setBusy] = useState(false);

    if (!invitation?.callback_accept || !invitation?.callback_decline)
        return null;

    const answer = async (url) => {
        setBusy(true);
        try {
            await fetcher(url);
        } finally {
            setBusy(false);
            setClosed(true);
            storageClear();
            emitter.emit(EVENTS.connections, { action: 'changed', reload: true });
        }
    };

    return (
        <Modal title={invitation.title} onVisible={!closed} onClose={() => setClosed(true)}>
            <View className="gap-4 p-1">
                {invitation.text ? <Text className="text-base text-card-foreground">{invitation.text}</Text> : null}
                <Row className="gap-2">
                    <NeoButton
                        style="borderedProminent"
                        width="fill"
                        label={invitation.accept}
                        disabled={busy}
                        onPress={() => answer(invitation.callback_accept)}
                    />
                    <NeoButton
                        width="fill"
                        label={invitation.decline}
                        disabled={busy}
                        onPress={() => answer(invitation.callback_decline)}
                    />
                </Row>
            </View>
        </Modal>
    );
}
