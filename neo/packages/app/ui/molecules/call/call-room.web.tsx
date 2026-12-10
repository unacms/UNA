'use client';
import '@livekit/components-styles';
import { LiveKitRoom, VideoConference } from '@livekit/components-react';
import { View } from 'app/design/view';
import type { CallRoomProps } from './call-room.types';

/**
 * The call window on the web: LiveKit's own conference view (participants' grid, microphone,
 * camera, screen sharing, leave) over the whole page.
 */
export default function CallRoom({ url, token, audioOnly, onLeave }: Readonly<CallRoomProps>) {
    return (
        <View data-lk-theme="default" className="fixed inset-0 z-[1000] bg-black">
            <LiveKitRoom
                serverUrl={url}
                token={token}
                connect
                audio
                video={!audioOnly}
                onDisconnected={onLeave}
                style={{ height: '100%' }}
            >
                <VideoConference />
            </LiveKitRoom>
        </View>
    );
}
