<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Who an API v2 request acts as.
 *
 * - `Authorization: Bearer <token>`: an OAuth 2 access token from the OAuth2 server module
 *   (bx_oauth) with the `api` scope. The request acts as the token's profile, for this request
 *   only: no session is started and the session cookie is ignored.
 * - `Authorization: Bearer una_pat_...`: a personal access token the account made for itself
 *   (BxDolApiTokens), with the same reach as an OAuth token: it acts as the account's current profile.
 *   Either kind can be pinned to one profile of the account (isProfilePinned()), and then acts as that one.
 * - No Bearer token: the site's own session cookie, for pages of the site itself. A request
 *   that changes something must then come from the site's origin (same scheme, host and port)
 *   or an allowed one (sys_api_origins), so another site can't post a form with the visitor's
 *   cookie. Other Authorization schemes (such as HTTP Basic in front of a staging site) are
 *   not API credentials and are ignored.
 * - Neither: a guest.
 */
class BxDolApiV2Auth
{
    const MODE_GUEST = 'guest';
    const MODE_TOKEN = 'token';
    const MODE_SESSION = 'session';

    const SCOPE = 'api';

    protected $_sMode = self::MODE_GUEST;
    protected $_iProfileId = 0;
    protected $_aToken = null;
    protected $_sCredential = '';

    /**
     * @param string $sMethod HTTP method of the request
     */
    public static function fromRequest($sMethod)
    {
        $o = new static();

        $sAuth = self::_getHeader('Authorization');
        if (self::isBearer($sAuth)) {
            $o->_authToken($sAuth);
            return $o;
        }

        if (($iProfileId = (int)bx_get_logged_profile_id()) > 0) {
            if (!in_array($sMethod, ['GET', 'HEAD', 'OPTIONS'], true) && !self::_isAllowedOrigin(self::_getHeader('Origin')))
                throw new BxDolApiV2Problem(403, 'origin_not_allowed', 'Requests signed in with the site cookie must come from the site');

            $o->_sMode = self::MODE_SESSION;
            $o->_iProfileId = $iProfileId;
            $o->_sCredential = (string)BxDolSession::getSessionCookie();
        }

        return $o;
    }

    /**
     * Acts as a profile that a token named earlier: a one-time upload link of the MCP server
     * (BxDolMcpServer::serveUpload()), while that token still works. The same checks of the account and the profile as a token's.
     */
    public static function fromProfile($iProfileId, $aTokenRef)
    {
        if (!self::isTokenRefValid($aTokenRef))
            throw new BxDolApiV2Problem(401, 'invalid_token', 'The access token this link was made with was revoked or has expired');

        $oProfile = BxDolProfile::getInstance((int)$iProfileId);
        $oAccount = $oProfile ? $oProfile->getAccountObject() : false;
        if (!$oProfile || !$oAccount || $oAccount->isLocked() || $oProfile->getStatus() != BX_PROFILE_STATUS_ACTIVE)
            throw new BxDolApiV2Problem(401, 'invalid_token', 'The profile of this link is not available');

        $o = new static();
        $o->_actAs($oProfile, $oAccount);
        $o->_sMode = self::MODE_TOKEN;
        $o->_iProfileId = $oProfile->id();
        return $o;
    }

    public function getMode()
    {
        return $this->_sMode;
    }

    public function getProfileId()
    {
        return $this->_iProfileId;
    }

    /**
     * What the request was signed in with: the bearer token, or the session cookie's id; '' for
     * a guest. Never sent or logged; BxDolApiV2Idempotency keeps only a digest of it.
     */
    public function getCredential()
    {
        return $this->_sCredential;
    }

    /**
     * Which token the request came with, to be kept and checked later (isTokenRefValid()): it names the
     * token and holds nothing to sign in with.
     */
    public function getTokenRef()
    {
        if ($this->_sMode !== self::MODE_TOKEN || !$this->_aToken)
            return [];

        return isset($this->_aToken['personal_id'])
            ? ['personal_id' => (int)$this->_aToken['personal_id']]
            : ['client_id' => (string)$this->_aToken['client_id'], 'profile_id' => (int)$this->_aToken['profile_id']];
    }

    /**
     * Whether a personal token is still there and has not expired; for an OAuth token, whether its app is
     * still connected (its access tokens are short, and the app gets new ones).
     */
    public static function isTokenRefValid($aRef)
    {
        if (!empty($aRef['personal_id'])) {
            $aToken = BxDolApiQuery::getInstance()->getTokenById($aRef['personal_id']);
            return !empty($aToken) && (!(int)$aToken['expires'] || (int)$aToken['expires'] > time());
        }

        return !empty($aRef['client_id']) && !empty($aRef['profile_id'])
            && BxDolModuleQuery::getInstance()->isEnabledByName('bx_oauth')
            && bx_srv('bx_oauth', 'is_app_connected', [$aRef['client_id'], $aRef['profile_id']]);
    }

    public function getClientId()
    {
        return $this->_aToken['client_id'] ?? null;
    }

    /**
     * Whether the token is pinned to one profile: a personal access token made for one profile, or an OAuth
     * grant given with "Act only as this profile". It then acts as that profile whatever the account's current one
     * is, and can't switch profiles (setActiveProfile).
     */
    public function isProfilePinned()
    {
        return $this->_sMode === self::MODE_TOKEN && !empty($this->_aToken['pinned']);
    }

    /**
     * After the account switched profiles within this request.
     */
    public function setProfile($oProfile)
    {
        $this->_iProfileId = $oProfile->id();
        if ($this->_sMode === self::MODE_TOKEN)
            $GLOBALS['glForceCurrentProfileId'] = $oProfile->id();
    }

    protected function _authToken($sHeader)
    {
        $aUnauthorized = ['WWW-Authenticate' => 'Bearer realm="api", error="invalid_token"'];

        if (!preg_match('/^Bearer\s+(\S+)$/i', trim($sHeader), $m))
            throw new BxDolApiV2Problem(401, 'invalid_token', 'Send an access token as "Authorization: Bearer <token>"', [], $aUnauthorized);

        $aToken = false;
        if (BxDolApiTokens::isToken($m[1])) {
            // a personal access token (account settings > Connectors): its account's, no scopes
            $aPersonal = BxDolApiTokens::find($m[1]);
            if (empty($aPersonal))
                throw new BxDolApiV2Problem(401, 'invalid_token', 'The access token is unknown, revoked or has expired', [], $aUnauthorized);

            $oAccount = BxDolAccount::getInstance((int)$aPersonal['account_id']);
            $iProfileId = $oAccount ? (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($oAccount->id()) : 0;
            // an account that never chose one acts as its first profile, as at sign-in
            if (!$iProfileId && $oAccount && ($oFirst = BxDolProfile::getInstanceByAccount($oAccount->id())))
                $iProfileId = (int)$oFirst->id();
            // a token pinned to one profile acts as it, while it is still a profile of the account
            $bPinned = (int)($aPersonal['profile_id'] ?? 0) > 0;
            if ($bPinned) {
                $oPinned = BxDolProfile::getInstance((int)$aPersonal['profile_id']);
                if (!$oPinned || (int)$oPinned->getAccountId() !== (int)$aPersonal['account_id'])
                    throw new BxDolApiV2Problem(401, 'invalid_token', 'The profile of this token is not available', [], $aUnauthorized);
                $iProfileId = (int)$oPinned->id();
            }
            // a membership level without Connectors (Studio > Memberships) doesn't use its tokens either: the level of
            // the profile the token acts as, so a pinned token answers to its own profile's level
            if ($iProfileId && !BxDolApiTokens::isAllowed($iProfileId))
                throw new BxDolApiV2Problem(403, 'access_denied', 'The membership level of this profile does not use access tokens');
            $aToken = ['profile_id' => $iProfileId, 'scopes' => [self::SCOPE], 'client_id' => null, 'personal_id' => (int)$aPersonal['id'], 'pinned' => $bPinned];
        }
        elseif (BxDolModuleQuery::getInstance()->isEnabledByName('bx_oauth'))
            $aToken = bx_srv('bx_oauth', 'get_access_token_data', [$m[1]]);

        if (empty($aToken) || !is_array($aToken))
            throw new BxDolApiV2Problem(401, 'invalid_token', 'The access token is unknown or has expired', [], $aUnauthorized);

        if (!in_array(self::SCOPE, $aToken['scopes'], true))
            throw new BxDolApiV2Problem(403, 'insufficient_scope', 'The access token needs the "' . self::SCOPE . '" scope', [], ['WWW-Authenticate' => 'Bearer realm="api", error="insufficient_scope", scope="' . self::SCOPE . '"']);

        $oProfile = BxDolProfile::getInstance($aToken['profile_id']);
        $oAccount = $oProfile ? $oProfile->getAccountObject() : false;
        if (!$oProfile || !$oAccount || $oAccount->isLocked())
            throw new BxDolApiV2Problem(401, 'invalid_token', 'The account of this token is not available', [], $aUnauthorized);
        // a personal token belongs to its account, never to the one its profile might have moved to
        if (isset($aToken['personal_id']) && (int)$oAccount->id() !== (int)$aPersonal['account_id'])
            throw new BxDolApiV2Problem(401, 'invalid_token', 'The account of this token is not available', [], $aUnauthorized);

        // The token belongs to the account; like a site session it acts as the account's current
        // profile, so switching profiles (PUT /me/active-profile) works the same as on the site.
        // A profile of another account (admins can switch to any) is never taken from there.
        // A token pinned to one profile keeps acting as it (isProfilePinned()).
        if (empty($aToken['pinned'])) {
            $iCurrentId = (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($oAccount->id());
            $oCurrent = $iCurrentId ? BxDolProfile::getInstance($iCurrentId) : false;
            if ($oCurrent && (int)$oCurrent->getAccountId() === (int)$oAccount->id())
                $oProfile = $oCurrent;
        }

        if ($oProfile->getStatus() != BX_PROFILE_STATUS_ACTIVE)
            throw new BxDolApiV2Problem(401, 'invalid_token', 'The profile of this token is not active', [], $aUnauthorized);

        $this->_actAs($oProfile, $oAccount);

        $this->_sMode = self::MODE_TOKEN;
        $this->_iProfileId = $oProfile->id();
        $this->_aToken = $aToken;
        $this->_sCredential = $m[1];
    }

    /**
     * Act as the profile for the rest of this request, the way UNA's AI tools and content
     * services do, so every permission check sees that profile and account.
     */
    protected function _actAs($oProfile, $oAccount)
    {
        $aInfo = $oAccount->getInfo();
        $iRole = (int)($aInfo['role'] ?? 0);

        $GLOBALS['logged'] = [
            'admin' => (bool)($iRole & BX_DOL_ROLE_ADMIN),
            'member' => (bool)($iRole & BX_DOL_ROLE_MEMBER),
        ];
        $GLOBALS['glForceCurrentProfileId'] = $oProfile->id();
    }

    protected static function _isAllowedOrigin($sOrigin)
    {
        if ($sOrigin === '')
            return true; // not a browser cross-site request: browsers send Origin on every POST, PUT, PATCH and DELETE

        $sNormalized = self::origin($sOrigin);
        if ($sNormalized !== null && $sNormalized === self::origin(BX_DOL_URL_ROOT))
            return true;

        return (bool)BxDolApiQuery::getInstance()->getOrigin($sOrigin);
    }

    /**
     * Whether an Authorization header carries a Bearer token (RFC 6750); other schemes are not
     * API credentials.
     */
    public static function isBearer($sHeader)
    {
        return (bool)preg_match('/^\s*Bearer(\s|$)/i', (string)$sHeader);
    }

    /**
     * The origin of a URL as browsers serialize it, scheme://host[:port] with the default port
     * left out, or null for something that is not an http(s) URL.
     */
    public static function origin($sUrl)
    {
        $a = parse_url((string)$sUrl);
        if (!is_array($a) || empty($a['host']))
            return null;

        $sScheme = strtolower($a['scheme'] ?? '');
        if (!in_array($sScheme, ['http', 'https'], true))
            return null;

        $iPort = isset($a['port']) ? (int)$a['port'] : ($sScheme === 'https' ? 443 : 80);
        $bDefault = ($sScheme === 'https' && $iPort === 443) || ($sScheme === 'http' && $iPort === 80);
        return $sScheme . '://' . strtolower($a['host']) . ($bDefault ? '' : ':' . $iPort);
    }

    protected static function _getHeader($sName)
    {
        $sKey = 'HTTP_' . strtoupper(str_replace('-', '_', $sName));
        if (!empty($_SERVER[$sKey]))
            return (string)$_SERVER[$sKey];
        if (!empty($_SERVER['REDIRECT_' . $sKey]))
            return (string)$_SERVER['REDIRECT_' . $sKey];

        if (function_exists('getallheaders'))
            foreach ((array)getallheaders() as $k => $v)
                if (strcasecmp($k, $sName) === 0)
                    return (string)$v;

        return '';
    }
}

/** @} */
