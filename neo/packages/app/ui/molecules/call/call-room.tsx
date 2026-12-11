import { useEffect, useState } from 'react';
import { Modal } from 'react-native';
import { useTranslation } from 'react-i18next';
import {
    AudioSession,
    LiveKitRoom,
    VideoTrack,
    isTrackReference,
    registerGlobals,
    useLocalParticipant,
    useTracks,
} from '@livekit/react-native';
import { Track } from 'livekit-client';
import { View, Row, ScrollView } from 'app/design/view';
import { Text } from 'app/design/typography';
import { NeoButton } from 'app/design/controls';
import { playCue } from 'app/lib/sound';
import { parseCallParticipant } from 'app/lib/calls/call-state';
import Profile from 'app/ui/molecules/profile/profile';
import type { CallRoomProps } from './call-room.types';
import { roomErrorHandler } from './call-errors';

// WebRTC for LiveKit: once, before the first room. This module loads only when a call opens.
registerGlobals();

/**
 * The call window on iOS and Android: a full-screen sheet with everyone's camera (or their picture
 * and name while their camera is off) and the microphone, camera and leave buttons.
 */
export default function CallRoom({ url, token, audioOnly, onLeave, onError }: Readonly<CallRoomProps>) {
    // The audio session starts before the room connects, or iOS can play the call through the earpiece.
    const [audioReady, setAudioReady] = useState(false);
    useEffect(() => {
        let cancelled = false;
        AudioSession.startAudioSession()
            .catch(() => undefined)
            .then(() => {
                if (!cancelled) setAudioReady(true);
            });
        return () => {
            cancelled = true;
            void AudioSession.stopAudioSession();
        };
    }, []);

    return (
        <Modal visible animationType="slide" presentationStyle="fullScreen" onRequestClose={onLeave}>
            {audioReady ? (
                <LiveKitRoom serverUrl={url} token={token} connect audio video={!audioOnly} onDisconnected={onLeave} onError={roomErrorHandler(onError)}>
                    <CallStage onLeave={onLeave} />
                </LiveKitRoom>
            ) : (
                <View className="flex-1 bg-background" />
            )}
        </Modal>
    );
}

/** A member whose camera is off or missing: their picture (or initial on their colour) and name, never a blank tile. */
function CallPerson({ name, metadata }: Readonly<{ name: string; metadata?: string }>) {
    const person = parseCallParticipant(metadata);
    return (
        <View className="items-center gap-2 px-3">
            <Profile
                id={person.id}
                display_name={name}
                url_avatar={person.avatar}
                color={person.color || undefined}
                displayType="unit_wo_info"
                displaySize="2xl"
            />
            <Text className="text-base text-foreground text-center" numberOfLines={2}>
                {name}
            </Text>
        </View>
    );
}

function CallStage({ onLeave }: Readonly<{ onLeave: () => void }>) {
    const { t } = useTranslation();
    const { localParticipant, isMicrophoneEnabled, isCameraEnabled } = useLocalParticipant();
    // One tile per member: their camera, or a placeholder with their name while it is off.
    const tracks = useTracks([{ source: Track.Source.Camera, withPlaceholder: true }], { onlySubscribed: false });

    return (
        <View className="flex-1 bg-background pt-12 pb-8">
            <ScrollView className="flex-1" contentContainerClassName="flex-row flex-wrap gap-2 px-2">
                {tracks.map((trackRef) => {
                    const muted = !isTrackReference(trackRef) || !trackRef.publication || trackRef.publication.isMuted;
                    return (
                        <View
                            key={trackRef.participant.identity + ':' + trackRef.source}
                            className="basis-5/12 aspect-3/4 grow rounded-xl overflow-hidden bg-muted items-center justify-center"
                        >
                            {!muted && isTrackReference(trackRef) ? (
                                <VideoTrack trackRef={trackRef} objectFit="cover" style={{ width: '100%', height: '100%' }} />
                            ) : (
                                <CallPerson name={trackRef.participant.name || ''} metadata={trackRef.participant.metadata} />
                            )}
                        </View>
                    );
                })}
            </ScrollView>
            <Row className="justify-center items-center gap-4 pt-4">
                <NeoButton
                    style="glass"
                    controlSize="large"
                    borderShape="circle"
                    image={isMicrophoneEnabled ? 'Mic' : 'MicOff'}
                    accessibilityLabel={isMicrophoneEnabled ? t('call_mute') : t('call_unmute')}
                    onPress={() => void localParticipant.setMicrophoneEnabled(!isMicrophoneEnabled).catch(() => playCue('error'))}
                />
                <NeoButton
                    style="glass"
                    controlSize="large"
                    borderShape="circle"
                    image={isCameraEnabled ? 'Video' : 'VideoOff'}
                    accessibilityLabel={isCameraEnabled ? t('call_camera_off') : t('call_camera_on')}
                    onPress={() => void localParticipant.setCameraEnabled(!isCameraEnabled).catch(() => playCue('error'))}
                />
                <NeoButton
                    style="borderedProminent"
                    role="destructive"
                    controlSize="large"
                    borderShape="circle"
                    image="PhoneOff"
                    accessibilityLabel={t('call_leave')}
                    onPress={onLeave}
                />
            </Row>
        </View>
    );
}
