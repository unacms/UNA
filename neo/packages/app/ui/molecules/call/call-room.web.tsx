'use client';
import '@livekit/components-styles';
import { useEffect } from 'react';
import { LiveKitRoom, VideoConference } from '@livekit/components-react';
import { leaveCallOnExit } from 'app/lib/calls';
import { View } from 'app/design/view';
import type { CallRoomProps } from './call-room.types';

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

    return (
        <View data-lk-theme="default" className="fixed inset-0 z-[1000] bg-black">
            <LiveKitRoom
                serverUrl={url}
                token={token}
                connect
                audio
                video={!audioOnly}
                onDisconnected={onLeave}
                onError={onError}
                style={{ height: '100%' }}
            >
                <VideoConference />
            </LiveKitRoom>
        </View>
    );
}
