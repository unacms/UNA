<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    DrupalConnect Drupal Connect
 * @ingroup     UnaModules
 *
 * @{
 */

class BxDrupalConfig extends BxBaseModConnectConfig
{
    function __construct($aModule)
    {
        parent::__construct($aModule);

        $this->sSessionUid = 'drupal_session';
        $this->sSessionProfile = 'drupal_session_profile';

        $this -> sEmailTemplatePasswordGenerated = 'bx_drupal_password_generated';
        $this -> sDefaultTitleLangKey = '_bx_drupal';

        $this -> sRedirectPage = getParam('bx_drupal_redirect_page');
        $this -> sProfilesModule = getParam('bx_drupal_module');
        $this -> isAlwaysConfirmEmail = (bool)getParam('bx_drupal_confirm_email'); 
        $this -> isAlwaysAutoApprove = (bool)getParam('bx_drupal_approve');
    }
}

/** @} */
