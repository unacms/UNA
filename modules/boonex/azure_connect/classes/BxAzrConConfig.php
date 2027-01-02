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

class BxAzrConConfig extends BxBaseModConnectConfig
{
    public $sTenantID = 'common';
    public $sExternalTenant = '';
    public $sAuthority = '';
    public $sClientID;
    public $sSecret;

    public $sScope = 'User.Read';
    public $sLogoutUrl = '';

    public $sPageStart;
    public $sPageHandle;

    function __construct($aModule)
    {
        parent::__construct($aModule);

        $this->sTenantID = trim((string)getParam('bx_azrcon_tenant_id'));
        $this->sExternalTenant = trim((string)getParam('bx_azrcon_external_tenant'));
        $this->sAuthority = self::authority($this->sTenantID, $this->sExternalTenant);
        $this->sLogoutUrl = $this->sAuthority ? $this->sAuthority . '/logout' : '';
        $this->sSessionUid = 'bx_azrcon_session_uid';
        $this -> sClientID = getParam('bx_azrcon_client_id');
        $this -> sSecret = getParam('bx_azrcon_secret');

        $this -> sEmailTemplatePasswordGenerated = 'bx_azrcon_password_generated';
        $this -> sDefaultTitleLangKey = '_bx_azrcon';

        $this -> sRedirectPage = getParam('bx_azrcon_redirect_page');
        $this -> sProfilesModule = getParam('bx_azrcon_module');
        // An External ID profile's mail attribute is not proof of email ownership.
        $this->isAlwaysConfirmEmail = $this->sExternalTenant === '' && getParam('bx_azrcon_confirm_email');
        $this -> isAlwaysAutoApprove = (bool)getParam('bx_azrcon_approve');

        $this -> sPageStart = BX_DOL_URL_ROOT . $this -> getBaseUri() . 'start';
        $this -> sPageHandle = BX_DOL_URL_ROOT . $this -> getBaseUri() . 'handle';
    }

    /** Only accept tenant identifiers, never a URL supplied by an operator. */
    public static function authority(string $sTenant, string $sExternal): string
    {
        $sHost = 'login.microsoftonline.com';
        if ($sExternal !== '') {
            if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/iD', $sExternal)
                || !preg_match('/^[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}$/iD', $sTenant)) {
                return '';
            }

            $sHost = $sExternal . '.ciamlogin.com';
        } elseif (!filter_var($sTenant, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return '';
        }

        return 'https://' . $sHost . '/' . $sTenant . '/oauth2/v2.0';
    }
}

/** @} */
