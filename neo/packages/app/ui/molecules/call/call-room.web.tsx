'use client';
import '@livekit/components-styles';
import { useEffect } from 'react';
import { Modal } from 'react-native';
import { LiveKitRoom, VideoConference } from '@livekit/components-react';
import { leaveCallOnExit } from 'app/lib/calls';
import { View } from 'app/design/view';
import type { CallRoomProps } from './call-room.types';
import { roomErrorHandler } from './call-errors';

/**
 * The call window on the web: LiveKit's own conference view (participants' grid, microphone,
 * camera, screen sharing, leave) over the whole page.
 */
export default function CallRoom({ url, token, audioOnly, onLeave, onError }: Readonly<CallRoomProps>) {
    // A closed tab leaves the call, or it would stay in progress for the others.
    useEffect(() => {
        window.addEventListener('pagehide', leaveCallOnExit);
        return () => window.removeEventListener('pagehide', leaveCallOnExit);
    }, []);

    // A modal of its own over the page (a portal at the end of the page), on the page chrome's top layer (z-50): the
    // later one of the same layer is drawn over the others.
    return (
        <Modal visible transparent animationType="none" onRequestClose={onLeave}>
            <View data-lk-theme="default" className="fixed inset-0 z-50 bg-background">
                <LiveKitRoom
                    serverUrl={url}
                    token={token}
                    connect
                    audio
                    video={!audioOnly}
                    onDisconnected={onLeave}
                    onError={roomErrorHandler(onError)}
                    style={{ height: '100%' }}
                >
                    <VideoConference />
                </LiveKitRoom>
            </View>
        </Modal>
    );
}
