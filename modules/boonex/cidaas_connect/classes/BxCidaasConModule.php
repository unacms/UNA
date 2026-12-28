<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    CidaasConnect Cidaas Connect
 * @ingroup     UnaModules
 *
 * @{
 */

use Cidaas\OAuth2\Client\Provider\Cidaas;
use Cidaas\OAuth2\Client\Provider\GrantType;
use GuzzleHttp\HandlerStack;

/**
 * Login via the official Cidaas PHP SDK hosted login page.
 * @see https://github.com/cidaas/cidaas-sdk-php
 */
class BxCidaasConModule extends BxBaseModConnectModule
{
    function __construct(&$aModule)
    {
        parent::__construct($aModule);
    }

    /**
     * The settings the module needs to sign people in are filled in.
     */
    public function isConfigured()
    {
        return (bool)($this->_oConfig->sBaseUrl && $this->_oConfig->sClientID && ($this->_oConfig->bPkce || $this->_oConfig->sSecret));
    }

    /**
     * The sign-in ends in setLogged or _createProfile, so the apps can use it (BxDolAuthHandoff).
     */
    protected function isAppHandoffSupported()
    {
        return true;
    }

    public function actionLogout()
    {
        if (isLogged() && !bx_is_api())
            bx_logout();

        $this->_redirect(BX_DOL_URL_ROOT);
    }

    /**
     * Called by the account logout alert before UNA destroys the session.
     * Leave local cleanup and the other listeners to the original bx_logout call.
     */
    public function serviceLogout()
    {
        if (!isLogged() || bx_is_api())
            return;

        $oSession = BxDolSession::getInstance();
        $sAccessToken = $oSession->getUnsetValue('cidaascon_access_token');
        $oSession->getUnsetValue('cidaascon_id_token');
        if (!$sAccessToken || !$this->_oConfig->sBaseUrl)
            return;

        try {
            $this->_getProvider()->logout($sAccessToken)->wait();
        } catch (Throwable $oException) {
            // An unavailable provider must never prevent local sign-out.
            $this->_logProviderError('logout', $oException);
        }
    }

    function actionStart()
    {
        if (isLogged())
            $this->_redirect($this->_oConfig->sDefaultRedirectUrl);

        if (isset($_GET['error'])) {
            $this->_showProviderError();
            return;
        }

        if (!$this->isConfigured()) {
            require_once(BX_DIRECTORY_PATH_INC . 'design.inc.php');
            $this->_oTemplate->getPage(_t('_bx_cidaascon'), MsgBox(_t('_bx_cidaascon_profile_error_api_keys')));
            return;
        }

        try {
            // The SDK creates and consumes both state and the optional PKCE verifier.
            $this->_getProvider()->loginWithBrowser($this->_oConfig->sScope, [], $this->_oConfig->bPkce);
        } catch (Throwable $oException) {
            $this->_logProviderError('start', $oException);
            $this->_showProviderError();
            return;
        }

        exit;
    }

    function actionHandle()
    {
        if (!$this->isConfigured()) {
            $this->_showProviderError('_bx_cidaascon_profile_error_api_keys');
            return;
        }

        if (!is_string($_GET['state'] ?? null) || !$_GET['state']) {
            $this->_showProviderError('_sys_connect_state_invalid');
            return;
        }

        try {
            $oProvider = $this->_getProvider();
            $aParameters = $oProvider->loginCallback();
        } catch (UnexpectedValueException $oException) {
            $this->_showProviderError('_sys_connect_state_invalid');
            return;
        } catch (Throwable $oException) {
            $this->_logProviderError('callback', $oException);
            $this->_showProviderError();
            return;
        }

        $sCode = $aParameters['code'] ?? '';
        if (!is_string($sCode) || !$sCode || isset($aParameters['error'])) {
            $this->_showProviderError();
            return;
        }

        try {
            $aAuthData = $oProvider->getAccessToken(GrantType::AuthorizationCode, $sCode, '', $this->_oConfig->bPkce)->wait();
            $sAccessToken = $aAuthData['access_token'] ?? '';
            if (!is_string($sAccessToken) || !$sAccessToken) {
                $this->_showProviderError();
                return;
            }

            $aRemoteProfileInfo = $oProvider->getUserProfile($sAccessToken)->wait();
        } catch (Throwable $oException) {
            $this->_logProviderError('sign-in', $oException);
            $this->_showProviderError();
            return;
        }

        if (isset($aRemoteProfileInfo['data']) && is_array($aRemoteProfileInfo['data']))
            $aRemoteProfileInfo = $aRemoteProfileInfo['data'];

        if (empty($aRemoteProfileInfo['id']) && !empty($aRemoteProfileInfo['sub']))
            $aRemoteProfileInfo['id'] = $aRemoteProfileInfo['sub'];

        $sRemoteId = $aRemoteProfileInfo['id'] ?? '';
        if (isset($aRemoteProfileInfo['error']) || !$sRemoteId || (!is_string($sRemoteId) && !is_int($sRemoteId))) {
            $this->_showProviderError('_sys_connect_profile_error_info');
            return;
        }

        BxDolSession::getInstance()->setValue('cidaascon_access_token', $sAccessToken);
        $iLocalProfileId = $this->_oDb->getProfileId($sRemoteId);
        if ($iLocalProfileId && $oProfile = BxDolProfile::getInstance($iLocalProfileId))
            $this->setLogged($oProfile->id(), '', true, true);
        else
            $this->_createProfile($aRemoteProfileInfo);
    }

    public function serviceGetSafeServices()
    {
        return array_merge(parent::serviceGetSafeServices(), [
            'Handle' => '',
        ]);
    }

    /**
     * Sign in (or join) with a Cidaas access token which was received by a client app.
     *
     * Only the access token is taken from the request. The token is introspected by Cidaas
     * to be sure that it was issued for this site's client, and the profile is requested from Cidaas here.
     *
     * @param $mParams - access token as array ['access_token' => '...'] or as JSON string of such array
     */
    public function serviceHandle($mParams = [])
    {
        if (!$this->_bIsApi)
            return;

        $aError = [
            bx_api_get_msg(_t('_sys_connect_profile_error_info'))
        ];

        if (!($sAccessToken = $this->_getAccessToken($mParams)))
            return $aError;

        $aTokenInfo = $this->_requestTokenInfo($sAccessToken);
        if (!$aTokenInfo)
            return $aError;

        $aUserInfo = $this->_requestUserInfo($sAccessToken);
        if (!$aUserInfo)
            return $aError;

        $aRemoteProfileInfo = $this->_buildVerifiedProfile($aTokenInfo, $aUserInfo);
        if (!$aRemoteProfileInfo)
            return $aError;

        $iProfileId = $this->_oDb->getProfileId($aRemoteProfileInfo['id']);
        if ($iProfileId && $oProfile = BxDolProfile::getInstance($iProfileId))
            return $this->setLogged($oProfile->id());
        else
            return $this->_createProfile($aRemoteProfileInfo);
    }

    /**
     * Ask Cidaas about the access token (token introspection, RFC 7662).
     *
     * @return array with token info or false on error
     */
    protected function _requestTokenInfo($sAccessToken)
    {
        $aParams = ['token' => $sAccessToken, 'token_type_hint' => 'access_token', 'client_id' => $this->_oConfig->sClientID];

        $aHeaders = ['Content-Type: application/x-www-form-urlencoded'];
        if ($this->_oConfig->sSecret)
            $aHeaders[] = 'Authorization: Basic ' . base64_encode($this->_oConfig->sClientID . ':' . $this->_oConfig->sSecret);

        $sHttpCode = '';
        $s = bx_file_get_contents($this->_oConfig->sBaseUrl . '/token-srv/introspect', $aParams, 'post', $aHeaders, $sHttpCode, [], 10);

        return $this->_decodeJsonResponse($s, $sHttpCode);
    }

    /**
     * Get the profile of the user the access token was issued for from Cidaas.
     *
     * @return array with profile info or false on error
     */
    protected function _requestUserInfo($sAccessToken)
    {
        try {
            $aProfile = $this->_getProvider()->getUserProfile($sAccessToken)->wait();
        } catch (Exception $oException) {
            return false;
        }

        if (isset($aProfile['data']) && is_array($aProfile['data']))
            $aProfile = $aProfile['data'];

        return is_array($aProfile) && $aProfile && !isset($aProfile['error']) ? $aProfile : false;
    }

    /**
     * Build remote profile info from the data received from Cidaas.
     * Returns false if the token wasn't issued to this site's client, expired, or if the user can't be identified reliably.
     *
     * @param $aTokenInfo - response of the introspection endpoint
     * @param $aUserInfo - response of the user profile endpoint
     * @return array with whitelisted profile fields or false
     */
    protected function _buildVerifiedProfile($aTokenInfo, $aUserInfo)
    {
        if (!is_array($aTokenInfo) || !is_array($aUserInfo) || !$this->_oConfig->sClientID)
            return false;

        if (!isset($aTokenInfo['active']) || !$this->_isRemoteFlagTrue($aTokenInfo['active']))
            return false;

        // the token must be issued to this site's client
        $aAudience = [];
        if (isset($aTokenInfo['client_id']) && is_string($aTokenInfo['client_id']))
            $aAudience[] = $aTokenInfo['client_id'];
        if (isset($aTokenInfo['aud']))
            $aAudience = array_merge($aAudience, (array)$aTokenInfo['aud']);
        if (!in_array($this->_oConfig->sClientID, $aAudience, true))
            return false;

        if (isset($aTokenInfo['exp']) && (!is_numeric($aTokenInfo['exp']) || (int)$aTokenInfo['exp'] <= time()))
            return false;

        // the user must be identified by the stable Cidaas ID
        if (empty($aUserInfo['sub']) || !is_string($aUserInfo['sub']) || !preg_match('/^[A-Za-z0-9_.:-]{1,255}$/D', $aUserInfo['sub']))
            return false;
        if (isset($aTokenInfo['sub']) && $aTokenInfo['sub'] !== $aUserInfo['sub'])
            return false;

        // the email must be verified by Cidaas
        if (empty($aUserInfo['email']) || !is_string($aUserInfo['email']) || !filter_var($aUserInfo['email'], FILTER_VALIDATE_EMAIL))
            return false;
        if (!isset($aUserInfo['email_verified']) || !$this->_isRemoteFlagTrue($aUserInfo['email_verified']))
            return false;

        $aProfileInfo = [
            'id' => $aUserInfo['sub'],
            'sub' => $aUserInfo['sub'],
            'email' => $aUserInfo['email'],
            'email_verified' => true,
        ];
        foreach (['name', 'given_name', 'family_name', 'preferred_username'] as $sKey)
            $aProfileInfo[$sKey] = isset($aUserInfo[$sKey]) && is_string($aUserInfo[$sKey]) ? get_mb_substr($aUserInfo[$sKey], 0, 255) : '';
        $aProfileInfo['picture'] = isset($aUserInfo['picture']) && is_string($aUserInfo['picture']) ? get_mb_substr($aUserInfo['picture'], 0, 2048) : '';

        return $aProfileInfo;
    }

    protected function _isRemoteEmailVerified($aProfileInfo)
    {
        // enforced when Cidaas reports it
        return !isset($aProfileInfo['email_verified']) || $this->_isRemoteFlagTrue($aProfileInfo['email_verified']);
    }

    /**
     * 
     * (
     *     [last_used_identity_id] => 74e3bf36-d1d7-4e4c-a95b-5822abfc6b97
     *     [sub] => 21e029a8-9da8-4fd9-ad14-e5f3c615f55a
     *     [updated_at] => 1787238995
     *     [createdTime] => 2026-08-20T15:16:35.513Z
     *     [userStatus] => VERIFIED
     *     [lastLoggedInTime] => 2026-08-24T10:05:34.3Z
     *     [customFields] => Array
     *         (
     *             [city] => Sydney
     *             [department] => Support
     *             [job_title] => Support
     *             [name_of_company] => UNA Inc
     *             [other_interests] => IT
     *             [responsibilty] => Support
     *         )
     * 
     *     [email] => team@unacms.com
     *     [email_verified] => 1
     *     [provider] => self
     *     [given_name] => UNA
     *     [family_name] => Team
     *     [address] => Array
     *         (
     *             [country] => Australia
     *         )
     * 
     *     [user_status] => VERIFIED
     *     [name] => UNA Team
     *     [last_accessed_at] => 1787565934
     * )
     * 
     * @param $aProfileInfo - remote profile info
     * @param $sAlternativeName - suffix to add to NickName to make it unique
     * @return profile array info, ready for the local database
     */
    protected function _convertRemoteFields($aProfileInfo, $sAlternativeName = '')
    {
        $aProfileFields = $aProfileInfo;

        $sEmail = !empty($aProfileInfo['email']) ? $aProfileInfo['email'] : '';
        if (!$sEmail && !empty($aProfileInfo['identities'][0]['email']))
            $sEmail = $aProfileInfo['identities'][0]['email'];

        $sName = !empty($aProfileInfo['preferred_username']) ? $aProfileInfo['preferred_username'] : '';
        if (!$sName && !empty($aProfileInfo['name']))
            $sName = $aProfileInfo['name'];
        if (!$sName && !empty($aProfileInfo['given_name']))
            $sName = $aProfileInfo['given_name'];
        if (!$sName && $sEmail)
            $sName = explode('@', $sEmail)[0];
        if (!$sName)
            $sName = !empty($aProfileInfo['sub']) ? $aProfileInfo['sub'] : '';

        $sFullname = !empty($aProfileInfo['name']) ? $aProfileInfo['name'] : trim((!empty($aProfileInfo['given_name']) ? $aProfileInfo['given_name'] : '') . ' ' . (!empty($aProfileInfo['family_name']) ? $aProfileInfo['family_name'] : ''));
        if (!$sFullname)
            $sFullname = $sName;

        $aProfileFields['name'] = $sName;
        $aProfileFields['fullname'] = $sFullname;
        $aProfileFields['first_name'] = !empty($aProfileInfo['given_name']) ? $aProfileInfo['given_name'] : '';
        $aProfileFields['last_name'] = !empty($aProfileInfo['family_name']) ? $aProfileInfo['family_name'] : '';
        $aProfileFields['email'] = $sEmail;
        $aProfileFields['picture'] = !empty($aProfileInfo['picture']) ? $aProfileInfo['picture'] : '';
        $aProfileFields['allow_view_to'] = getParam('bx_cidaascon_privacy');

        return $aProfileFields;
    }

    protected function _getProvider()
    {
        $oHandler = HandlerStack::create();
        $oHandler->unshift(static function ($fnHandler) {
            return static function ($oRequest, $aOptions) use ($fnHandler) {
                $aOptions['connect_timeout'] = 3;
                $aOptions['timeout'] = 5;
                $aOptions['allow_redirects'] = false;
                return $fnHandler($oRequest, $aOptions);
            };
        });

        return new Cidaas(
            $this->_oConfig->sBaseUrl,
            $this->_oConfig->sClientID,
            $this->_oConfig->sSecret ?: '',
            $this->_oConfig->sPageHandle,
            $oHandler
        );
    }

    protected function _showProviderError($sKey = '_error occured')
    {
        require_once(BX_DIRECTORY_PATH_INC . 'design.inc.php');
        $this->_oTemplate->getPage(_t('_Error'), MsgBox(_t($sKey)));
    }

    // SDK debug output and exception messages can contain request credentials.
    protected function _logProviderError($sOperation, Throwable $oException)
    {
        if ($this->_oConfig->bDebug)
            bx_log('bx_cidaas', $sOperation . ': ' . get_class($oException) . ' (' . (int)$oException->getCode() . ')');
    }
}

/** @} */
