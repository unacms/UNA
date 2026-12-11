import { MediaDeviceFailure } from 'livekit-client';
import { playCue } from 'app/lib/sound';

/**
 * The room's errors for `LiveKitRoom`'s `onError`. A missing camera or microphone, or a refused permission, leaves
 * the member in the call without it, as on the site; any other error (the room could not connect) is `onFail`.
 */
export function roomErrorHandler(onFail: () => void) {
    return (error: Error) => {
        if (MediaDeviceFailure.getFailure(error)) {
            playCue('error');
            return;
        }
        onFail();
    };
}
