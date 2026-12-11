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
    // gives a member in the call fresh ones, so a call is not cut. The chat's room is the same for its every call, so
    // a long token would let a member who has left the chat into its later calls.
    const TOKEN_TTL = 600;

    // Bytes: tokens are signed with HS256, whose key must be 256 bits at least (php-jwt refuses a shorter one).
    // LiveKit's own secrets are longer.
    const SECRET_MIN_LENGTH = 32;

    protected $_sUrl;
    protected $_sApiKey;
    protected $_sApiSecret;

    public function __construct($sUrl, $sApiKey, $sApiSecret)
    {
        $this->_sUrl = trim((string)$sUrl);
        $this->_sApiKey = trim((string)$sApiKey);
        $this->_sApiSecret = trim((string)$sApiSecret);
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
     * @return string|false signed token
     */
    public function getToken($sRoom, $iProfileId, $sName = '', $aMetadata = [])
    {
        if (!$this->isConfigured() || $sRoom === '' || !(int)$iProfileId) {
            return false;
        }

        $iNow = time();
        $aClaims = [
            'iss' => $this->_sApiKey,
            'sub' => (string)(int)$iProfileId,
            'nbf' => $iNow - 10,
            'exp' => $iNow + self::TOKEN_TTL,
            'name' => (string)$sName,
            'metadata' => json_encode($aMetadata ? $aMetadata : new stdClass()),
            'video' => [
                'room' => (string)$sRoom,
                'roomJoin' => true,
                'canPublish' => true,
                'canSubscribe' => true,
                'canPublishData' => true,
            ],
        ];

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
