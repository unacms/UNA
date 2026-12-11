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
                oRoom.disconnect();
            }
        };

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
                    oMessenger.onJitsiClose(oButton, oOptions.lot);
                    break;
            }
        }));

        // First the call (a new one, or the one in progress), then its room: each call has a room of its own, and the
        // token the messenger gives with the call opens that room only.
        bx_loading('bx-messenger-jitsi', true);
        $.get('modules/?r=messenger/create_jitsi_video_conference/', { lot_id: oOptions.lot }, (oData) => {
            const { jot_id, opened, code, message, url, token } = oData;
            if (+code === 1 || !url || !token) {
                bx_loading('bx-messenger-jitsi', false);
                bx_alert(message || _t('_bx_messenger_jisti_connection_error'));
                oApi.dispose();
                oMessenger.onJitsiClose(oGrid, oOptions.lot);
                return;
            }

            oApi._jotId = jot_id;
            oApi._participantsNumber = oData.parts;
            if (Array.isArray(opened))
                oMessenger.updateJots(opened, 'vc');

            oRoom.connect(url, token)
                .then(async () => {
                    bx_loading('bx-messenger-jitsi', false);
                    fTile(oRoom.localParticipant);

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
                    // The member is in the call on the site's side: leaving it ends a call nobody else is in.
                    bx_loading('bx-messenger-jitsi', false);
                    bx_alert(_t('_bx_messenger_jisti_connection_error'));
                    oApi.dispose();
                    oMessenger.onJitsiClose(oGrid, oOptions.lot);
                });
        }, 'json')
            .fail(() => {
                bx_loading('bx-messenger-jitsi', false);
                bx_alert(_t('_bx_messenger_jisti_connection_error'));
            });
    }
};

/** @} */
