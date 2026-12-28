<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    AzureConnect Azure Connect
 * @ingroup     UnaModules
 *
 * @{
 */


class BxAzrConModule extends BxBaseModConnectModule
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
        return (bool)($this->_oConfig->sAuthority && trim((string)$this->_oConfig->sClientID) && trim((string)$this->_oConfig->sSecret));
    }

    /**
     * The sign-in ends in setLogged or _createProfile, so the apps can use it (BxDolAuthHandoff).
     */
    protected function isAppHandoffSupported()
    {
        return true;
    }

    /**
     * Redirect to remote site login form
     *
     * @return n/a - redirect or HTML page in case of error
     */
    function actionStart()
    {
        if (isLogged()) {
            $this->_redirect($this->_oConfig->sDefaultRedirectUrl);
            return;
        }

        if (!$this->isConfigured()) {
            $this->showSignInError('_bx_azrcon_profile_error_api_keys');
            return;
        }

        $this->authorize();
    }

    public function actionLink()
    {
        $iProfile = (int)bx_get_logged_profile_id();
        if (!$this->isConfigured() || !$this->canLink($iProfile)) {
            $this->showSignInError('_sys_connect_profile_error_info');
            return;
        }

        $oForm = new BxTemplFormView([
            'form_attrs' => [
                'id' => 'bx_azrcon_link',
                'method' => 'post',
                'action' => BX_DOL_URL_ROOT . $this->_oConfig->getBaseUri() . 'link',
            ],
            'params' => ['db' => ['submit_name' => 'submit']],
            'inputs' => [
                'submit' => ['type' => 'submit', 'name' => 'submit', 'value' => _t('_bx_azrcon_link')],
            ],
        ]);
        $oForm->initChecker();
        if ($oForm->isSubmittedAndValid()) {
            $this->authorize($iProfile);
            return;
        }

        $this->_oTemplate->getPage(_t('_bx_azrcon_link'), $oForm->getCode());
    }

    protected function canLink(int $iProfile): bool
    {
        $oAccount = BxDolAccount::getInstance();
        return $iProfile && $oAccount && !$oAccount->isLocked() && $iProfile === (int)bx_get_logged_profile_id()
            && ($oProfile = BxDolProfile::getInstance($iProfile)) && (int)$oProfile->getAccountId() === (int)$oAccount->id()
            && $this->_oDb->hasLegacyLink((int)$oAccount->id()) && !$this->_oDb->getRemoteProfileId($iProfile);
    }

    protected function authorize(int $iLink = 0)
    {
        $sState = bin2hex(random_bytes(32));
        BxDolSession::getInstance()->setValue($this->getName() . '_authorization', [
            'state' => $sState,
            'link' => $iLink,
            'authority' => $this->_oConfig->sAuthority,
            'client' => $this->_oConfig->sClientID,
            'expires' => time() + 3600,
        ]);
        $aParams = [
            'state' => $sState,
            'scope' => $this->_oConfig->sScope,
            'response_type' => 'code',
            'client_id' => $this->_oConfig->sClientID,
            'redirect_uri' => $this->_oConfig->sPageHandle,
        ];
        if ($iLink) {
            $aParams['prompt'] = 'select_account';
        }
        $this->_redirect(bx_append_url_params($this->_oConfig->sAuthority . '/authorize', $aParams));
    }

    protected function consumeState($sState, &$iLink): bool
    {
        $oSession = BxDolSession::getInstance();
        $sKey = $this->getName() . '_authorization';
        $aRequest = $oSession->getValue($sKey);
        if (!is_string($sState) || empty($aRequest['state']) || !hash_equals($aRequest['state'], $sState)) {
            return false;
        }

        $oSession->unsetValue($sKey);
        $iLink = (int)$aRequest['link'];
        return ($iLink ? $this->canLink($iLink) : !isLogged())
            && $aRequest['expires'] > time() && $aRequest['authority'] === $this->_oConfig->sAuthority
            && $aRequest['client'] === $this->_oConfig->sClientID;
    }

    function actionHandle()
    {
        if (!$this->isConfigured() || !$this->consumeState(bx_get('state'), $iLink)) {
            $this->showSignInError('_sys_connect_state_invalid');
            return;
        }

        $sCode = bx_get('code');
        $aProfile = is_string($sCode) && $sCode !== '' && !bx_get('error') ? $this->fetchProfile($sCode) : [];
        if (!$aProfile) {
            $this->showSignInError('_sys_connect_profile_error_info');
        } elseif ($iLink) {
            if ($this->_oDb->linkOnce($iLink, $aProfile['id'])) {
                $this->_redirect($this->_oConfig->sDefaultRedirectUrl);
            } else {
                $this->showSignInError('_sys_connect_profile_error_info');
            }
        } else {
            $this->signInProfile($aProfile);
        }
    }

    private function fetchProfile(string $sCode): array
    {
        $aToken = $this->requestMicrosoft($this->_oConfig->sAuthority . '/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $this->_oConfig->sClientID,
            'redirect_uri' => $this->_oConfig->sPageHandle,
            'code' => $sCode,
            'client_secret' => $this->_oConfig->sSecret,
        ], 'post', ['Content-Type: application/x-www-form-urlencoded']);
        if (empty($aToken['access_token']) || !is_string($aToken['access_token']) || preg_match('/[\r\n]/', $aToken['access_token'])) {
            return [];
        }

        $aProfile = $this->requestMicrosoft('https://graph.microsoft.com/v1.0/me', [], 'get', [
            'Accept: application/json',
            'Authorization: Bearer ' . $aToken['access_token'],
        ]);
        if (empty($aProfile['id']) || !is_string($aProfile['id']) || get_mb_len($aProfile['id']) > 64) {
            return [];
        }

        // Keep workforce IDs unchanged. External tenants have a separate namespace
        // within the existing 64-character remote_profile column.
        if ($this->_oConfig->sExternalTenant !== '') {
            $aProfile['id'] = hash('sha256', 'external:' . mb_strtolower($this->_oConfig->sTenantID) . ':' . $aProfile['id']);
        }

        return $aProfile;
    }

    private function signInProfile(array $aProfile)
    {
        $iId = $this->_oDb->getProfileId($aProfile['id']);
        if ($iId && BxDolProfile::getInstance($iId)) {
            return $this->setLogged($iId, '', true, true);
        }

        if ($this->_oConfig->sExternalTenant !== '' && !filter_var($aProfile['mail'] ?? '', FILTER_VALIDATE_EMAIL)) {
            $this->showSignInError('_sys_connect_profile_error_info');
            return;
        }

        // Even a verified workforce address must not silently migrate a B2C account.
        $sEmail = $aProfile['mail'] ?? $aProfile['userPrincipalName'] ?? '';
        if (is_string($sEmail) && $sEmail !== '' && ($oExisting = BxDolAccount::getInstance($sEmail))
            && $this->_oDb->hasLegacyLink((int)$oExisting->id())) {
            $this->showSignInError('_sys_txt_error_account_creation');
            return;
        }

        $this->_createProfile($aProfile);
    }

    protected function requestMicrosoft($sUrl, $aParams, $sMethod, $aHeaders): array
    {
        $sBody = bx_file_get_contents($sUrl, $aParams, $sMethod, $aHeaders, $iStatus, [], 0, [CURLOPT_FOLLOWLOCATION => false]);
        $aResult = $sBody && (int)$iStatus === 200 ? json_decode($sBody, true) : null;
        return is_array($aResult) && !isset($aResult['error']) ? $aResult : [];
    }

    protected function showSignInError($sKey)
    {
        require_once BX_DIRECTORY_PATH_INC . 'design.inc.php';
        $this->_oTemplate->getPage(_t('_Error'), MsgBox(_t($sKey)));
    }

    /**
     * @param $aProfileInfo - remote profile info
     * @param $sAlternativeName - suffix to add to NickName to make it unique
     * @return profile array info, ready for the local database
     */
    protected function _convertRemoteFields($aProfileInfo, $sAlternativeName = '')
    {
        $aProfileFields = $aProfileInfo;

        $sEmail = $aProfileInfo['mail'] ?? $aProfileInfo['userPrincipalName'] ?? '';
        $sName = explode('@', $aProfileInfo['userPrincipalName'] ?? $sEmail)[0];

        $aProfileFields['name'] = !empty($aProfileInfo['displayName']) ? $aProfileInfo['displayName'] : $sName;
        $aProfileFields['fullname'] = !empty($aProfileInfo['givenName']) ? $aProfileInfo['givenName'] : $aProfileFields['name'];
        $aProfileFields['last_name'] = !empty($aProfileInfo['surname']) ? ' ' . $aProfileInfo['surname'] : '';
        $aProfileFields['email'] = $sEmail;
        $aProfileFields['picture'] = '';
        $aProfileFields['allow_view_to'] = getParam('bx_azrcon_privacy');

        return $aProfileFields;
    }

    /**
     * The 'mail' attribute is not verified by Microsoft (it can be set to any address by the admin of a tenant),
     * so it can't be used to log in to an existing account. The domain of 'userPrincipalName'
     * belongs to the tenant of the user, so only the address which equals to it is trusted.
     */
    protected function _isRemoteEmailVerified($aProfileInfo)
    {
        if (!empty($this->_oConfig->sExternalTenant)) {
            return false;
        }

        if (empty($aProfileInfo['mail'])) {
            return !empty($aProfileInfo['userPrincipalName']);
        }

        return !empty($aProfileInfo['userPrincipalName']) && is_string($aProfileInfo['mail']) && is_string($aProfileInfo['userPrincipalName']) && 0 === strcasecmp($aProfileInfo['mail'], $aProfileInfo['userPrincipalName']);
    }
}

/** @} */
