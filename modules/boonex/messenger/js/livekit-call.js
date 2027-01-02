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
        // A directory room has its own membership and no conversation, messages or ringing.
        const oSession = oOptions.room_session;
        const oPresence = oSession?.presence;
        let iRenew;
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
            _callId: 0, // the call this window is in: leaving it touches no other call of the chat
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
                clearTimeout(iRenew);
                oObserver.disconnect();
                oRoom.disconnect();
            }
        };

        const fLeaveRoom = async (bUnlist = true) => {
            if (oApi._disposed)
                return;

            oApi.dispose();
            if (bUnlist && oPresence) {
                // Wait for the directory change before returning to it. The lease covers lost connections.
                const oRequest = fetch(oPresence.url, {
                    method: 'POST', keepalive: true,
                    body: new URLSearchParams({ room_id: oPresence.id, csrf_token: oPresence.leave, unlist: '1' })
                }).catch(() => {});
                await Promise.race([oRequest, new Promise(resolve => setTimeout(resolve, 2000))]);
            }
            window.location.replace(oSession.back);
        };

        const fRenew = (bRetry = false) => {
            if (oApi._disposed || !oPresence)
                return;

            // A lost response may have consumed the first one-time form token.
            $.ajax({
                url: oPresence.url, method: 'POST', dataType: 'json', timeout: oPresence.interval / 2,
                data: {
                    room_id: oPresence.id, csrf_token: bRetry ? oPresence.retry : oPresence.csrf,
                    retry: bRetry ? '1' : '0'
                }
            }).done((oResult) => {
                if (oApi._disposed)
                    return;
                if (!oResult?.ok) {
                    bx_alert(oSession.error);
                    return;
                }

                oPresence.csrf = oResult.csrf;
                if (bRetry)
                    oPresence.retry = oResult.retry;
                iRenew = setTimeout(fRenew, oPresence.interval);
            }).fail(() => {
                if (oApi._disposed)
                    return;
                if (bRetry)
                    bx_alert(oSession.error);
                else
                    iRenew = setTimeout(() => fRenew(true), oPresence.interval / 4);
            });
        };

        // The window closed some other way than Leave (its close button, a page of the site opened in its place): the
        // media stops and the member leaves the call, as Leave does.
        const oObserver = new MutationObserver(() => {
            if (oGrid.isConnected || oApi._disposed)
                return;

            const bInCall = oApi._inCall;
            oApi.dispose();
            if (bInCall)
                oMessenger.onJitsiClose(null, oOptions.lot, oApi._identity, oApi._callId);
        });
        oObserver.observe(document.body, { childList: true, subtree: true });

        const oTileTemplate = oArea.querySelector('.bx-messenger-livekit-tile-tpl');
        const fFindTile = (oParticipant) => Array.from(oGrid.children).find((o) => o.dataset.identity === String(oParticipant.identity));

        // Who the tile is while their camera is off: their picture, or the first letter of their name on their colour,
        // as the site draws a member without a picture. The site puts both in the participant's metadata.
        const fSetPerson = (oTile, oParticipant) => {
            let oMeta = {};
            try {
                oMeta = JSON.parse(oParticipant.metadata || '{}') || {};
            }
            catch (e) {
                oMeta = {};
            }

            const sName = oParticipant.name || '';
            oTile.querySelector('.bx-messenger-livekit-name').textContent = sName;

            const oAvatar = oTile.querySelector('.bx-messenger-livekit-avatar');
            const oLetter = oTile.querySelector('.bx-messenger-livekit-letter');
            if (oMeta.avatar) {
                oAvatar.src = oMeta.avatar;
                oAvatar.alt = sName;
                oAvatar.hidden = false;
                oLetter.hidden = true;
            }
            else {
                oAvatar.removeAttribute('src');
                oAvatar.hidden = true;
                oLetter.hidden = false;
                oLetter.textContent = (Array.from(sName.trim())[0] || '').toUpperCase();
                if (oMeta.color)
                    oLetter.style.backgroundColor = oMeta.color;
            }
        };

        // The video shows while the member sends one (the camera or a shared screen, which NEO web can share); otherwise
        // the picture or the letter does, never a black area.
        const fUpdateVideo = (oParticipant) => {
            const oTile = fFindTile(oParticipant);
            if (!oTile)
                return;

            const aVideos = oParticipant.videoTrackPublications ? Array.from(oParticipant.videoTrackPublications.values()) : [];
            const bSending = aVideos.some((oPublication) => oPublication.track && !oPublication.isMuted);
            const bVideo = bSending && !!oTile.querySelector('video');
            oTile.classList.toggle('has-video', bVideo);
        };

        const fTile = (oParticipant) => {
            let oTile = fFindTile(oParticipant);
            if (!oTile) {
                oTile = oTileTemplate.content.firstElementChild.cloneNode(true);
                oTile.dataset.identity = String(oParticipant.identity);
                fSetPerson(oTile, oParticipant);
                oGrid.appendChild(oTile);
            }

            return oTile;
        };

        const fAttach = (oTrack, oParticipant) => {
            const oTile = fTile(oParticipant);
            const oElement = oTrack.attach();
            if (oTrack.kind === Track.Kind.Video)
                oTile.prepend(oElement);
            else
                oTile.appendChild(oElement);

            fUpdateVideo(oParticipant);
        };

        const fDetach = (oTrack, oParticipant) => {
            oTrack.detach().forEach((oElement) => oElement.remove());
            if (oParticipant)
                fUpdateVideo(oParticipant);
        };

        const fStopSound = () => !oSession && typeof oMessenger !== 'undefined' && typeof oMessenger.stopActiveSound === 'function' && oMessenger.stopActiveSound();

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
            .on(RoomEvent.TrackUnsubscribed, (oTrack, oPublication, oParticipant) => fDetach(oTrack, oParticipant))
            // Own camera only: own sound would echo.
            .on(RoomEvent.LocalTrackPublished, (oPublication, oParticipant) => oPublication.track && oPublication.track.kind === Track.Kind.Video && fAttach(oPublication.track, oParticipant))
            .on(RoomEvent.LocalTrackUnpublished, (oPublication, oParticipant) => oPublication.track && fDetach(oPublication.track, oParticipant))
            // A camera turned off is muted, not unpublished: its last frame or a black area would stay.
            .on(RoomEvent.TrackMuted, (oPublication, oParticipant) => fUpdateVideo(oParticipant))
            .on(RoomEvent.TrackUnmuted, (oPublication, oParticipant) => fUpdateVideo(oParticipant))
            .on(RoomEvent.ParticipantMetadataChanged, (sPrior, oParticipant) => oParticipant && fFindTile(oParticipant) && fSetPerson(fFindTile(oParticipant), oParticipant))
            .on(RoomEvent.ParticipantNameChanged, (sName, oParticipant) => oParticipant && fFindTile(oParticipant) && fSetPerson(fFindTile(oParticipant), oParticipant))
            .on(RoomEvent.ParticipantConnected, (oParticipant) => {
                fTile(oParticipant);
                fStopSound();
            })
            .on(RoomEvent.ParticipantDisconnected, (oParticipant) => {
                const oTile = fFindTile(oParticipant);
                if (oTile)
                    oTile.remove();
            })
            .on(RoomEvent.Disconnected, async (iReason) => {
                if (oApi._disposed)
                    return;
                if (oSession)
                    await fLeaveRoom(iReason == null || iReason !== LivekitClient.DisconnectReason?.DUPLICATE_IDENTITY);
                else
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
                    fUpdateVideo(oLocal);
                    break;

                case 'leave':
                    if (oSession) {
                        await fLeaveRoom();
                        return;
                    }
                    oApi._inCall = false; // closeJitsi leaves the call
                    oMessenger.onJitsiClose(oButton, oOptions.lot, oApi._identity, oApi._callId);
                    break;
            }
        }));

        // First the call (a new one, or the one in progress), then its room: each call has a room of its own, and the
        // token the messenger gives with the call opens that room only.
        bx_loading('bx-messenger-jitsi', true);
        const fConnect = (oData) => {
            const { jot_id, opened, code, message, url, token } = oData;

            // Closed while the call was starting: the member leaves it at once.
            if (oApi._disposed) {
                if (!oSession && +code !== 1)
                    oMessenger.onJitsiClose(null, oOptions.lot, oData.identity, oData.call);
                return;
            }

            if (+code === 1 || !url || !token) {
                fFailed(message);
                return;
            }

            oApi._jotId = jot_id;
            oApi._participantsNumber = oData.parts;
            oApi._identity = oData.identity || '';
            oApi._callId = +oData.call || 0;
            oApi._inCall = !oSession;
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

                    // Directory visitors choose when to share devices.
                    if (oSession) {
                        fSetLabel(oArea.querySelector('[data-lk-action="mic"]'), false);
                        fSetLabel(oArea.querySelector('[data-lk-action="camera"]'), false);
                        fRenew();
                        return;
                    }

                    // A missing camera or microphone, or a refused permission, leaves the call without it.
                    await oRoom.localParticipant.setMicrophoneEnabled(true).catch(() => {});
                    if (!oOptions.audio_only)
                        await oRoom.localParticipant.setCameraEnabled(true).catch(() => {});

                    fSetLabel(oArea.querySelector('[data-lk-action="mic"]'), oRoom.localParticipant.isMicrophoneEnabled);
                    fSetLabel(oArea.querySelector('[data-lk-action="camera"]'), oRoom.localParticipant.isCameraEnabled);
                    fUpdateVideo(oRoom.localParticipant);

                    if (oRoom.remoteParticipants.size)
                        fStopSound();

                    oMessenger.initJitsi(oApi, oData.new, oOptions.chat_sync);
                })
                .catch(() => {
                    if (oApi._disposed)
                        return;

                    if (oSession) {
                        bx_loading('bx-messenger-jitsi', false);
                        oApi.dispose();
                        oGrid.textContent = oSession.error;
                        return;
                    }

                    // The member is in the call on the site's side: leaving it ends a call nobody else is in.
                    bx_loading('bx-messenger-jitsi', false);
                    bx_alert(_t('_bx_messenger_jisti_connection_error'));
                    oApi.dispose();
                    oMessenger.onJitsiClose(oGrid, oOptions.lot, oApi._identity, oApi._callId);
                });
        };

        if (oSession) {
            fConnect(oSession);
            return;
        }

        $.get('modules/?r=messenger/create_jitsi_video_conference/', { lot_id: oOptions.lot }, fConnect, 'json')
            .fail(() => {
                if (!oApi._disposed)
                    fFailed();
            });
    }
};

/** @} */
