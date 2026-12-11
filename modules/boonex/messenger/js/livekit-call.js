/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Messenger Messenger
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Video call window of a chat with LiveKit. The media goes through LiveKit; the call record, its
 * message and the ringing of the other members go through the messenger, the same way as for
 * Jitsi: this window gives oMessenger.initJitsi an object with the few methods it uses.
 */
window.oMessengerLiveKitCall = window.oMessengerLiveKitCall || {
    start: function (oOptions) {
        const oGrid = document.getElementById('bx-messenger-jitsi');
        if (!oGrid || typeof LivekitClient === 'undefined')
            return;

        const { Room, RoomEvent, Track } = LivekitClient;
        const oArea = oGrid.closest('.bx-messenger-livekit');
        const oRoom = new Room({ adaptiveStream: true, dynacast: true });

        // What oMessenger.initJitsi and closeJitsi need from a call: ids, events and dispose().
        const oApi = {
            _lotId: oOptions.lot,
            _jotId: 0,
            _handlers: {},
            _disposed: false,
            _inCall: false, // the messenger has the member in the call: leaving needs stop_jvc
            _identity: '', // this window's participant in the room: leaving it keeps the member's other devices in the call
            on: function (sEvent, fHandler) {
                if (!this._handlers[sEvent])
                    this._handlers[sEvent] = [];

                this._handlers[sEvent].push(fHandler);
                return this;
            },
            emit: function (sEvent, oData) {
                (this._handlers[sEvent] || []).forEach((fHandler) => fHandler(oData || {}));
            },
            dispose: function () {
                this._disposed = true;
                oObserver.disconnect();
                oRoom.disconnect();
            }
        };

        // The window closed some other way than Leave (its close button, a page of the site opened in its place): the
        // media stops and the member leaves the call, as Leave does.
        const oObserver = new MutationObserver(() => {
            if (oGrid.isConnected || oApi._disposed)
                return;

            const bInCall = oApi._inCall;
            oApi.dispose();
            if (bInCall)
                oMessenger.onJitsiClose(null, oOptions.lot, oApi._identity);
        });
        oObserver.observe(document.body, { childList: true, subtree: true });

        const fTile = (oParticipant) => {
            const sId = String(oParticipant.identity);
            let oTile = Array.from(oGrid.children).find((o) => o.dataset.identity === sId);
            if (!oTile) {
                oTile = document.createElement('div');
                oTile.className = 'bx-messenger-livekit-tile';
                oTile.dataset.identity = sId;

                const oName = document.createElement('div');
                oName.className = 'bx-messenger-livekit-name';
                oName.textContent = oParticipant.name || '';
                oTile.appendChild(oName);
                oGrid.appendChild(oTile);
            }

            return oTile;
        };

        const fAttach = (oTrack, oParticipant) => {
            const oTile = fTile(oParticipant);
            const oElement = oTrack.attach();
            if (oTrack.kind === Track.Kind.Video) {
                oTile.classList.add('has-video');
                oTile.prepend(oElement);
            }
            else
                oTile.appendChild(oElement);
        };

        const fDetach = (oTrack) => oTrack.detach().forEach((oElement) => {
            const oTile = oElement.closest('.bx-messenger-livekit-tile');
            oElement.remove();
            if (oTile && oTrack.kind === Track.Kind.Video)
                oTile.classList.remove('has-video');
        });

        const fStopSound = () => typeof oMessenger !== 'undefined' && typeof oMessenger.stopActiveSound === 'function' && oMessenger.stopActiveSound();

        // The call didn't start (refused, or no answer): the window closes, and there is no call to leave. The
        // messenger has already left the call it could not give a token for.
        const fFailed = (sMessage) => {
            bx_loading('bx-messenger-jitsi', false);
            bx_alert(sMessage || _t('_bx_messenger_jisti_connection_error'));
            fStopSound();
            oApi.dispose();
            $(oGrid).closest('.bx-popup-applied').dolPopupHide({ removeOnClose: true });
        };

        oRoom
            .on(RoomEvent.TrackSubscribed, (oTrack, oPublication, oParticipant) => fAttach(oTrack, oParticipant))
            .on(RoomEvent.TrackUnsubscribed, (oTrack) => fDetach(oTrack))
            // Own camera only: own sound would echo.
            .on(RoomEvent.LocalTrackPublished, (oPublication, oParticipant) => oPublication.track && oPublication.track.kind === Track.Kind.Video && fAttach(oPublication.track, oParticipant))
            .on(RoomEvent.LocalTrackUnpublished, (oPublication) => oPublication.track && fDetach(oPublication.track))
            .on(RoomEvent.ParticipantConnected, (oParticipant) => {
                fTile(oParticipant);
                fStopSound();
            })
            .on(RoomEvent.ParticipantDisconnected, (oParticipant) => {
                const oTile = Array.from(oGrid.children).find((o) => o.dataset.identity === String(oParticipant.identity));
                if (oTile)
                    oTile.remove();
            })
            .on(RoomEvent.Disconnected, () => {
                if (!oApi._disposed)
                    oApi.emit('videoConferenceLeft');
            });

        const fSetLabel = (oButton, bOn) => {
            if (oButton)
                oButton.textContent = bOn ? oButton.dataset.on : oButton.dataset.off;
        };

        oArea.querySelectorAll('[data-lk-action]').forEach((oButton) => oButton.addEventListener('click', async () => {
            const oLocal = oRoom.localParticipant;
            switch (oButton.dataset.lkAction) {
                case 'mic':
                    await oLocal.setMicrophoneEnabled(!oLocal.isMicrophoneEnabled).catch(() => {});
                    fSetLabel(oButton, oLocal.isMicrophoneEnabled);
                    break;

                case 'camera':
                    await oLocal.setCameraEnabled(!oLocal.isCameraEnabled).catch(() => {});
                    fSetLabel(oButton, oLocal.isCameraEnabled);
                    break;

                case 'leave':
                    oApi._inCall = false; // closeJitsi leaves the call
                    oMessenger.onJitsiClose(oButton, oOptions.lot, oApi._identity);
                    break;
            }
        }));

        // First the call (a new one, or the one in progress), then its room: each call has a room of its own, and the
        // token the messenger gives with the call opens that room only.
        bx_loading('bx-messenger-jitsi', true);
        $.get('modules/?r=messenger/create_jitsi_video_conference/', { lot_id: oOptions.lot }, (oData) => {
            const { jot_id, opened, code, message, url, token } = oData;

            // Closed while the call was starting: the member leaves it at once.
            if (oApi._disposed) {
                if (+code !== 1)
                    oMessenger.onJitsiClose(null, oOptions.lot, oData.identity);
                return;
            }

            if (+code === 1 || !url || !token) {
                fFailed(message);
                return;
            }

            oApi._jotId = jot_id;
            oApi._participantsNumber = oData.parts;
            oApi._identity = oData.identity || '';
            oApi._inCall = true;
            if (Array.isArray(opened))
                oMessenger.updateJots(opened, 'vc');

            oRoom.connect(url, token)
                .then(async () => {
                    // Closed while it was connecting: dispose() has left the call, the room goes too.
                    if (oApi._disposed) {
                        oRoom.disconnect();
                        return;
                    }

                    bx_loading('bx-messenger-jitsi', false);
                    fTile(oRoom.localParticipant);
                    // Those in the call already, also without a camera or microphone on.
                    oRoom.remoteParticipants.forEach((oParticipant) => fTile(oParticipant));

                    // A missing camera or microphone, or a refused permission, leaves the call without it.
                    await oRoom.localParticipant.setMicrophoneEnabled(true).catch(() => {});
                    if (!oOptions.audio_only)
                        await oRoom.localParticipant.setCameraEnabled(true).catch(() => {});

                    fSetLabel(oArea.querySelector('[data-lk-action="mic"]'), oRoom.localParticipant.isMicrophoneEnabled);
                    fSetLabel(oArea.querySelector('[data-lk-action="camera"]'), oRoom.localParticipant.isCameraEnabled);

                    if (oRoom.remoteParticipants.size)
                        fStopSound();

                    oMessenger.initJitsi(oApi, oData.new, oOptions.chat_sync);
                })
                .catch(() => {
                    if (oApi._disposed)
                        return;

                    // The member is in the call on the site's side: leaving it ends a call nobody else is in.
                    bx_loading('bx-messenger-jitsi', false);
                    bx_alert(_t('_bx_messenger_jisti_connection_error'));
                    oApi.dispose();
                    oMessenger.onJitsiClose(oGrid, oOptions.lot, oApi._identity);
                });
        }, 'json')
            .fail(() => {
                if (!oApi._disposed)
                    fFailed();
            });
    }
};

/** @} */
