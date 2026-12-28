<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Messenger Messenger
 * @ingroup     UnaModules
 *
 * @{
 */

use Firebase\JWT\JWT;

/**
 * LiveKit access tokens for video calls.
 *
 * A token lets one profile into one room of the LiveKit server (LiveKit Cloud or a server of the
 * operator's own). The site signs it with the API secret, which never leaves the server; the
 * client gets only the server URL and the token.
 */
class BxMessengerLiveKit
{
    // 10 minutes: a token only lets the member in, and they join at once. LiveKit checks it when they connect and
    // gives a member in the call fresh ones, so a call is not cut. Each call has a room of its own, and a short token
    // keeps one from being used long after it was given.
    const TOKEN_TTL = 600;

    // Bytes: tokens are signed with HS256, whose key must be 256 bits at least (php-jwt refuses a shorter one).
    // LiveKit's own secrets are longer.
    const SECRET_MIN_LENGTH = 32;

    // Seconds the page waits for the LiveKit server when it asks it something.
    const SERVER_TIMEOUT = 3;

    protected $_sUrl;
    protected $_sApiKey;
    protected $_sApiSecret;

    public function __construct($sUrl, $sApiKey, $sApiSecret)
    {
        // Without a trailing slash: the server's API path is added to it (getParticipants).
        $this->_sUrl = rtrim(trim((string)$sUrl), '/');
        $this->_sApiKey = trim((string)$sApiKey);
        $this->_sApiSecret = trim((string)$sApiSecret);
    }

    /**
     * A new participant identity for one connection of the profile: its id and a random part. LiveKit drops a
     * connection when the same identity joins again, so a member on two devices needs two.
     */
    public static function newIdentity($iProfileId)
    {
        return (int)$iProfileId . '-' . bin2hex(random_bytes(4));
    }

    /**
     * Whether the identity is one of the profile's (as newIdentity makes them).
     */
    public static function isIdentityOf($sIdentity, $iProfileId)
    {
        return is_string($sIdentity) && (int)$iProfileId > 0 && preg_match('/^' . (int)$iProfileId . '-[0-9a-f]{8}$/', $sIdentity) === 1;
    }

    /**
     * The server and its key and secret are set, and the secret can sign tokens. Without that the chats have no
     * calls, so a call never starts without a token for it.
     */
    public function isConfigured()
    {
        // strlen: the key's length in bytes is what HS256 needs, not its length in characters.
        return $this->_sUrl !== '' && $this->_sApiKey !== '' && strlen($this->_sApiSecret) >= self::SECRET_MIN_LENGTH;
    }

    /**
     * Server URL for the client, always a WebSocket one (wss:// or ws://).
     */
    public function getUrl()
    {
        if (preg_match('/^https?:\/\//i', $this->_sUrl)) {
            return preg_replace('/^http/i', 'ws', $this->_sUrl);
        }

        if (!preg_match('/^wss?:\/\//i', $this->_sUrl)) {
            return 'wss://' . $this->_sUrl;
        }

        return $this->_sUrl;
    }

    /**
     * @param string $sRoom room name
     * @param int $iProfileId profile that joins, its id is the participant identity
     * @param string $sName display name shown to the others
     * @param array $aMetadata extra data the clients read (avatar)
     * @param string $sIdentity participant identity, a new one (newIdentity) when it's ''
     * @return string|false signed token
     */
    public function getToken($sRoom, $iProfileId, $sName = '', $aMetadata = [], $sIdentity = '')
    {
        if (!$this->isConfigured() || $sRoom === '' || !(int)$iProfileId) {
            return false;
        }

        $iNow = time();
        $aClaims = [
            'iss' => $this->_sApiKey,
            'sub' => self::isIdentityOf($sIdentity, $iProfileId) ? $sIdentity : self::newIdentity($iProfileId),
            'nbf' => $iNow - 10,
            'exp' => $iNow + self::TOKEN_TTL,
            'name' => (string)$sName,
            'metadata' => json_encode(array_merge(['profile' => (int)$iProfileId], $aMetadata)),
            'video' => [
                'room' => (string)$sRoom,
                'roomJoin' => true,
                'canPublish' => true,
                'canSubscribe' => true,
                'canPublishData' => true,
            ],
        ];

        return $this->sign($aClaims);
    }

    /**
     * How many are in the room now, asked from the server.
     * @param string $sRoom room name
     * @return int|null 0 for a room the server doesn't have, null when the server didn't answer
     */
    public function getParticipantsCount($sRoom)
    {
        $aIdentities = $this->getParticipants($sRoom);
        return $aIdentities === null ? null : count($aIdentities);
    }

    /**
     * Who is in the room now, asked from the server (RoomService ListParticipants).
     * @param string $sRoom room name
     * @return array|null participant identities, none for a room the server doesn't have, null when it didn't answer
     */
    public function getParticipants($sRoom)
    {
        if (!$this->isConfigured() || $sRoom === '') {
            return null;
        }

        $iNow = time();
        $sToken = $this->sign([
            'iss' => $this->_sApiKey,
            'sub' => 'una-server',
            'nbf' => $iNow - 10,
            'exp' => $iNow + 60,
            'video' => ['room' => (string)$sRoom, 'roomAdmin' => true],
        ]);
        if (!$sToken) {
            return null;
        }

        // Not null: bx_file_get_contents gives the status only to a variable that isn't.
        $iHttpCode = 0;
        $sUrl = preg_replace('/^ws/i', 'http', $this->getUrl()) . '/twirp/livekit.RoomService/ListParticipants';
        // The server is the one set in Studio, which may be in the site's own network (a self-hosted LiveKit), so the
        // check that keeps requests out of private addresses is off for it, as for the other servers set there.
        $sResponse = bx_file_get_contents($sUrl, ['room' => (string)$sRoom], 'post-json', ['Authorization: Bearer ' . $sToken], $iHttpCode, [], self::SERVER_TIMEOUT, [], true);

        return self::getParticipantsFromResponse((int)$iHttpCode, $sResponse);
    }

    /**
     * Who is in the room, from the server's answer to ListParticipants.
     * @param int $iHttpCode HTTP status of the answer
     * @param string|false $sResponse its body
     * @return array|null participant identities, none for a room the server doesn't have, null for an answer that
     *                    doesn't say
     */
    public static function getParticipantsFromResponse($iHttpCode, $sResponse)
    {
        $aResponse = is_string($sResponse) ? json_decode($sResponse, true) : null;
        if (!is_array($aResponse)) {
            return null;
        }

        if ($iHttpCode == 200) {
            $aParticipants = isset($aResponse['participants']) && is_array($aResponse['participants']) ? $aResponse['participants'] : [];
            return array_values(array_map(fn($a) => is_array($a) && isset($a['identity']) ? (string)$a['identity'] : '', $aParticipants));
        }

        return isset($aResponse['code']) && $aResponse['code'] === 'not_found' ? [] : null;
    }

    /**
     * @return string|false the signed token, false when the secret cannot sign one
     */
    protected function sign($aClaims)
    {
        try {
            return JWT::encode($aClaims, $this->_sApiSecret, 'HS256');
        }
        catch (Exception $oException) {
            bx_log('bx_messenger', 'LiveKit token: ' . $oException->getMessage());
            return false;
        }
    }
}

/** @} */
