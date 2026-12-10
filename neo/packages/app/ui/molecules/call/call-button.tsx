import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { NeoButton } from 'app/design/controls';
import type { NeoButtonStyle } from 'app/design/controls/neo-button/neo-button.types';
import { playCue } from 'app/lib/sound';
import { getChatCallInfo, startCall, useCallState, type ChatCallInfo } from 'app/lib/calls';

/**
 * Video call button of a chat's header: starts a call, or joins the one in progress. Shown only
 * where UNA allows calls for the member (video calls on, LiveKit set up, the kind of chat allowed).
 */
export function ConvoCallButton({ lotId, style = 'glass' }: Readonly<{ lotId?: number | string; style?: NeoButtonStyle }>) {
    const { t } = useTranslation();
    const lot = Number(lotId) || 0;
    const [info, setInfo] = useState<{ lot: number; call: ChatCallInfo | null } | null>(null);
    const [busy, setBusy] = useState(false);
    const { active } = useCallState();

    useEffect(() => {
        if (!lot) return;
        let cancelled = false;
        getChatCallInfo(lot)
            .then((call) => {
                if (!cancelled) setInfo({ lot, call });
            })
            .catch(() => {
                if (!cancelled) setInfo({ lot, call: null });
            });
        return () => {
            cancelled = true;
        };
    }, [lot, active?.lot]);

    const call = info?.lot === lot ? info.call : null;
    if (!lot || !call?.enabled) return null;

    const handlePress = async () => {
        setBusy(true);
        try {
            const result = await startCall(lot);
            if (result.error !== undefined) playCue('error');
        } catch {
            playCue('error');
        } finally {
            setBusy(false);
        }
    };

    return (
        <NeoButton
            style={style}
            controlSize="regular"
            borderShape="circle"
            image="Video"
            selected={call.active}
            accessibilityLabel={call.active ? t('call_join') : t('call_start')}
            disabled={busy || active?.lot === lot}
            onPress={() => void handlePress()}
        />
    );
}
