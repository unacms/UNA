<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * System service for login form functionality.
 */
class BxBaseServiceLogin extends BxDol
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-login Login
     * @subsubsection bx_system_general-test test
     * 
     * @code bx_srv('system', 'test', [3], 'TemplServiceLogin'); @endcode
     * @code {{~system:test:TemplServiceLogin[3]~}} @endcode
     * 
     * Test method which returns provided number multiplied by 2
     * @param $n number 
     * 
     * @see BxBaseServiceLogin::serviceTest
     */
    /** 
     * @ref bx_system_general-test "test"
     * @api @ref bx_system_general-test "test"
     */
    public function serviceTest ($n = 1)
    {
        return $n*2;
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-login Login
     * @subsubsection bx_system_general-member_auth_code member_auth_code
     * 
     * @code bx_srv('system', 'member_auth_code', [], 'TemplServiceLogin'); @endcode
     * @code {{~system:member_auth_code:TemplServiceLogin~}} @endcode
     * 
     * Display external login buttons such as Facebook, Twitter, etc
     * @param $aAuthTypes optional list of external login buttons
     * 
     * @see BxBaseServiceLogin::serviceMemberAuthCode
     */
    /** 
     * @ref bx_system_general-member_auth_code "member_auth_code"
     */
    public function serviceMemberAuthCode($aAuthTypes = array(), $bSeparator = false)
    {
        // The first argument is ignored: a caller-supplied OnClick would be written into the page.
        $aAuthTypes = BxDolAccountQuery::getInstance()->getAuthTypes();

        $oTemplate = BxDolTemplate::getInstance();

        // One full-width button per sign-in method, its logo before its name. The buttons are plain: a provider's
        // colours are in its logo, as the providers' sign-in guidelines ask.
        $aTmplButtons = array();
        foreach($aAuthTypes as $iKey => $aItems) {
            if(!$this->isAuthShown($aItems)) {
                continue;
            }

            $sIcon = !empty($aItems['Icon']) ? $aItems['Icon'] : '';
            $sSvg = $this->_getAuthBrandIcon($sIcon);

            $aTmplButtons[] = array( 
                'class' => 'sys-auth-' . $aItems['Name'],
                'href' => !empty($aItems['Link']) ? BX_DOL_URL_ROOT . $aItems['Link'] : 'javascript:void(0)',
                'title' => _t($aItems['Title']),
                'bx_if:show_onclick' => array(
                    'condition' => !empty($aItems['OnClick']),
                    'content' => array(
                        'onclick' => 'javascript:' . $aItems['OnClick']
                    )
                ),
                'bx_if:show_brand' => array(
                    'condition' => $sSvg !== '',
                    'content' => array(
                        'svg' => $sSvg
                    )
                ),
                'bx_if:show_icon' => array(
                    'condition' => $sSvg === '' && $sIcon !== '',
                    'content' => array(
                        'icon' => $sIcon
                    )
                ),
            );
        }

        if(empty($aTmplButtons))
            return '';

        return $oTemplate->parseHtmlByName('auth.html', array(
            'bx_if:show_or' => array(
                'condition' => (bool)$bSeparator,
                'content' => array(
                    'text' => _t('_sys_txt_auth_or')
                )
            ),
            'bx_repeat:buttons' => $aTmplButtons,
        ));
    }

    /**
     * The other sign-in methods for the apps (NEO), the ones the login form shows: each one's name, title, icon and
     * the site's link that starts it, and `app`, what an app needs to sign in with it on its own (the connect module's
     * getAuthAppConfig: the method and its public settings, as Google's client IDs), null when an app can't.
     * The apps show the methods they can sign in with, so turning a connect module on and off in Studio and its
     * settings drive the apps' buttons. A member signed in already gets an empty list.
     * @return array
     */
    public function serviceGetAuthsApi()
    {
        if(isLogged()) {
            return [];
        }

        $aResult = [];
        $aAuthTypes = BxDolAccountQuery::getInstance()->getAuthTypes();
        foreach($aAuthTypes as $aAuth) {
            if(!$this->isAuthShown($aAuth)) {
                continue;
            }

            $aApp = null;
            if(!empty($aAuth['Name']) && BxDolModuleQuery::getInstance()->isEnabledByName($aAuth['Name'])) {
                $oModule = BxDolModule::getInstance($aAuth['Name']);
                if($oModule && method_exists($oModule, 'getAuthAppConfig') && is_array($aConfig = $oModule->getAuthAppConfig())) {
                    $aApp = $aConfig;
                }
            }

            $aResult[] = [
                'name' => $aAuth['Name'],
                'title' => _t($aAuth['Title']),
                'icon' => !empty($aAuth['Icon']) ? $aAuth['Icon'] : '',
                'url' => !empty($aAuth['Link']) ? BX_DOL_URL_ROOT . $aAuth['Link'] : '',
                'app' => $aApp,
            ];
        }

        return $aResult;
    }

    /**
     * A sign-in method added by a connect module is shown once that module is configured: before that its button
     * leads to a "Please configure the module" message.
     */
    protected function isAuthShown($aAuth)
    {
        if(empty($aAuth['Name']) || !BxDolModuleQuery::getInstance()->isEnabledByName($aAuth['Name'])) {
            return true;
        }

        $oModule = BxDolModule::getInstance($aAuth['Name']);
        if(!$oModule || !method_exists($oModule, 'isAuthButtonShown')) {
            return true;
        }

        return (bool)$oModule->isAuthButtonShown();
    }

    /**
     * The logo of a sign-in method whose icon is a brand ("fab google", "fab facebook-square" ...): the icon set
     * in use may have no brand glyphs (Lucide has none), so brands are drawn from template/images/icons/auth-<name>.svg.
     * @return string inline SVG, or an empty string when the icon isn't a brand or has no logo file
     */
    protected function _getAuthBrandIcon($sIcon)
    {
        if(!preg_match('/^fab ([a-z0-9-]+)$/', trim($sIcon), $aMatch))
            return '';

        $oTemplate = BxDolTemplate::getInstance();
        $sName = 'auth-' . $aMatch[1] . '.svg';
        if(!$oTemplate->getIconPath($sName))
            return '';

        $sSvg = $oTemplate->getIconContent($sName);
        return $sSvg ? trim(preg_replace('/<!--.*?-->/s', '', $sSvg)) : '';
    }

    /**
     * Display login form without join text
     * @see ::serviceLoginForm
     */
    public function serviceLoginFormOnly ($sParams = '', $sForceRelocate = '')
    {
    	if(strpos($sParams, 'no_join_text') === false)
    		$sParams = ($sParams != '' ? ' ' : '') . 'no_join_text';

    	return $this->serviceLoginForm($sParams, $sForceRelocate);
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-login Login
     * @subsubsection bx_system_general-login_form login_form
     * 
     * @code bx_srv('system', 'login_form', ["no_auth_buttons"], 'TemplServiceLogin'); @endcode
     * @code {{~system:login_form:TemplServiceLogin["no_auth_buttons"]~}} @endcode
     * 
     * Display login form
     * @param $sParams optional string with additional params:
     *          - no_join_text
     *          - no_auth_buttons
     *          - ajax_form
     * @param $sForceRelocate optional URL to redirect to after login
     * 
     * @see BxBaseServiceLogin::serviceLoginForm
     */
    /** 
     * @ref bx_system_general-login_form "login_form"
     * @api @ref bx_system_general-login_form "login_form"
     */
    public function serviceLoginForm ($sParams = '', $sForceRelocate = '')
    {
        $bApi = bx_is_api();

        if(isLogged() && 'login' == bx_get('i')) {
            if(!$bApi) {
                header('Location: ' . BX_DOL_URL_ROOT);
                exit;
            } 
            else
                return [
                    ['id' => 2, 'type' => 'redirect', 'data' => ['uri' => '/']],
                ];
        }

        $oPemalink = BxDolPermalinks::getInstance();
        $oForm = BxDolForm::getObjectInstance('sys_login', 'sys_login');

        $sCustomHtmlBefore = '';
        $sCustomHtmlAfter = '';
        /**
         * @hooks
         * @hookdef hook-profile-show_login_form 'profile', 'show_login_form' - hook before dhow login form
         * - $unit_name - equals `profile`
         * - $action - equals `show_login_form` 
         * - $object_id - not used  
         * - $sender_id - not used 
         * - $extra_params - array of additional params with the following array keys:
         *      - `oForm` - [object] by ref, object of BxDolForm, can be overridden in hook processing
         *      - `sParams` - [string] by ref, paramenters, can be overridden in hook processing
         *      - `sCustomHtmlBefore` - [string] by ref, html before form, can be overridden in hook processing
         *      - `sCustomHtmlAfter` - [string] by ref,  html after form, can be overridden in hook processing
         *      - `aAuthTypes` - [array] by ref,  Auth Types, can be overridden in hook processing
         * @hook @ref hook-account-show_login_form
         */
        bx_alert('profile', 'show_login_form', 0, 0, array(
            'oForm' => &$oForm, 
            'sParams' => &$sParams, 
            'sCustomHtmlBefore' => &$sCustomHtmlBefore, 
            'sCustomHtmlAfter' => &$sCustomHtmlAfter, 
            'aAuthTypes' => &$aAuthTypes,

            'form_inputs_ref' => &$oForm->aInputs, 
            'sParams_ref' => &$sParams, 
            'sCustomHtmlBefore_ref' => &$sCustomHtmlBefore, 
            'sCustomHtmlAfter_ref' => &$sCustomHtmlAfter, 
            'aAuthTypes_ref' => &$aAuthTypes,
        ));

        if (isset($oForm->aInputs['relocate'])) {
            if ($sForceRelocate && 0 === mb_stripos($sForceRelocate, BX_DOL_URL_ROOT))
                $oForm->aInputs['relocate']['value'] = $sForceRelocate;
            elseif ('homepage' == $sForceRelocate)
                $oForm->aInputs['relocate']['value'] = BX_DOL_URL_ROOT;
        }

        $bAuthButtons = strpos($sParams, 'no_auth_buttons') === false;
        $bJoinText = strpos($sParams, 'no_join_text') === false;
        $bFormShown = !(bool)getParam('sys_account_disable_login_form');

        if ($bApi) {
            // With the form go the parts the block shows around it, for the apps to draw inside the block as the site
            // does: whether other sign-in methods are offered here, the link to the join form and the block's footer.
            $aFormExt = [
                'request' => ['url' => '/api.php?r=system/login_form/TemplServiceLogin', 'immutable' => true],
                'auth' => [
                    'methods' => $bAuthButtons,
                    'separator' => $bFormShown,
                    // for an app that doesn't draw "Forgot password?" by the Password field
                    'forgot' => !$bFormShown ? null : [
                        'action' => _t('_sys_txt_forgot_pasword'),
                        'url' => bx_api_get_relative_url($oPemalink->permalink('page.php?i=forgot-password')),
                    ],
                    'switch' => !$bJoinText ? null : [
                        'text' => _t('_sys_txt_login_description'),
                        'action' => _t('_sys_txt_login_description_action'),
                        'url' => bx_api_get_relative_url($oPemalink->permalink('page.php?i=create-account')),
                    ],
                ],
                'footer' => $this->_getAgreement('_sys_txt_login_agreement', true),
            ];

            $oForm->initChecker();
            if ($oForm->isSubmittedAndValid()) {
                $oAccount = BxDolAccount::getInstance(trim($oForm->getCleanValue('ID')));
                // Same two-factor gate as member.php: a correct password does not sign in yet.
                $sUrl = self::start2faLogin($oAccount->id(), $oForm->getRememberMe());
                if($sUrl) {
                    return [
                        bx_api_get_block('redirect', ['uri' => bx_api_get_relative_url($sUrl)]),
                    ];
                }
                bx_login($oAccount->id(), $oForm->getRememberMe());
                return [
                    //bx_api_get_block('login', ['session' => BxDolSession::getInstance()->getId()], ['id' => 2]),
                    bx_api_get_block('redirect', ['uri' => '/']),
                    bx_api_get_block('form', $oForm->getCodeAPI(), ['ext' => $aFormExt]),
                ];
            } 
            else {
                return getParam('sys_account_disable_login_form') ? null : [
                     bx_api_get_block('form', $oForm->getCodeAPI(), ['ext' => $aFormExt]),
                ];
            }
        }

        $aTmplVarsForm = [];
        if($bFormShown)
            $aTmplVarsForm['content'] = $oForm->getCode();

        $aTmplVarsAuth = [];
        if($bAuthButtons)
            $aTmplVarsAuth['content'] = $this->serviceMemberAuthCode([], !empty($aTmplVarsForm)); // under the form, after an "or"

        $aTmplVarsJoin = [];
        if($bJoinText)
            $aTmplVarsJoin['url'] = bx_absolute_url($oPemalink->permalink('page.php?i=create-account'));

        $oTemplate = BxDolTemplate::getInstance();
        $oTemplate->addJs(array('jquery.form.min.js'));        
        return $oTemplate->parseHtmlByName('block_login.html', [
            'custom_html_before' => $sCustomHtmlBefore,
            'bx_if:show_auth' => [
                'condition' => !empty($aTmplVarsAuth),
                'content' => $aTmplVarsAuth
            ],
            'bx_if:show_form' => [
                'condition' => !empty($aTmplVarsForm),
                'content' => $aTmplVarsForm,
            ],
            'custom_html_after' => $sCustomHtmlAfter,
            'bx_if:show_join' => [
                'condition' => !empty($aTmplVarsJoin),
                'content' => $aTmplVarsJoin
            ],
            'bx_if:show_js_code' => [
                'condition' => strpos($sParams, 'ajax_form') !== false,
                'content' => []
            ],
            'footer' => BxTemplFunctions::getInstance()->designBoxFooter($this->_getAgreement('_sys_txt_login_agreement')),
        ]);

    }
    
    /**
     * The terms notice under a sign-in or join form, with links to the Terms and Privacy pages. An operator who doesn't
     * want it empties the language string.
     * @param $sKey language key with {0} (terms URL) and {1} (privacy URL)
     * @param $bApi links relative to the site, for the apps
     */
    public function serviceGetAgreement($sKey, $bApi = false)
    {
        return $this->_getAgreement($sKey, $bApi);
    }

    protected function _getAgreement($sKey, $bApi = false)
    {
        $oPermalink = BxDolPermalinks::getInstance();

        $aUrls = [];
        foreach(['terms', 'privacy'] as $sPage) {
            $sUrl = $oPermalink->permalink('page.php?i=' . $sPage);
            $aUrls[] = $bApi ? bx_api_get_relative_url($sUrl) : bx_absolute_url($sUrl);
        }

        $sText = _t($sKey, $aUrls[0], $aUrls[1]);
        return $sText == $sKey ? '' : trim($sText);
    }

    public function serviceLoginFormStep2 ()
    {
        if(isLogged()){
            header('Location: ' . BX_DOL_URL_ROOT);
            exit;
        }

        $oSession = BxDolSession::getInstance();
        $iAccountId = $oSession->getValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_ACCOUNT_ID);
        if ($iAccountId == '')
            return false;

        $aChallenge = $oSession->getValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_CODE);
        if (!empty($aChallenge['authenticator']) || (new BxDolAuthenticator())->binding((int)$iAccountId) !== '')
            return false;

        $oForm = BxDolForm::getObjectInstance('sys_login', 'sys_login_step2');
        $oForm->aFormAttrs['action'] = '';
        
        $oAccount = BxDolAccount::getInstance($iAccountId);
        $a = $oAccount ? $oAccount->getInfo() : false;
        if (empty($a))
            return false;

        // A new code shares the count of tries of the earlier ones. If those are used up, or the count expires
        // before a new code would, the sign-in starts over: an SMS with a code that can't be tried isn't sent.
        $sAttemptsKey = $this->_get2faAttemptsKey();
        if ($sAttemptsKey === false) {
            self::reset2faLogin();
            return MsgBox(_t('_sys_form_login_input_code_error_restart', bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=login'))));
        }

        // An account with a phone gets the code there: whoever knows only the password can't send it to another phone.
        // An account without one names a phone here, and it becomes the account's once the code sent to it is entered.
        $sPhoneNumber = trim($a['phone']);
        if ($sPhoneNumber !== '')
            $oForm->aInputs['phone'] = array_merge($oForm->aInputs['phone'], [
                'type' => 'value',
                'value' => $this->_getPhoneMasked($sPhoneNumber),
                'info' => '',
                'required' => false,
            ]);

        $oForm->initChecker();
        if ($oForm->isSubmittedAndValid()) {
            $sNewPhoneNumber = $sPhoneNumber === '' ? trim($oForm->getCleanValue('phone')) : '';
            $sSendTo = $sPhoneNumber !== '' ? $sPhoneNumber : $sNewPhoneNumber;
            if (!bx_sms_code_send_allowed($oAccount->id(), $sSendTo)) {
                return MsgBox(_t('_sys_txt_sms_send_limit'));
            }

            $sActivationCode = (string)random_int(100000, 999999);
            if (!self::send2faCode($oAccount->id(), $sSendTo, $sActivationCode))
                return MsgBox(_t('_sys_txt_login_2fa_sms_error_occured'));

            // A new code keeps the count of tried ones: asking for codes again gives no more guesses.
            // A new phone is saved as the one the code went to, which the hook above may have changed.
            $oSession->setValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_CODE, [
                'code' => $sActivationCode,
                'phone' => $sNewPhoneNumber !== '' ? trim((string)$sSendTo) : '',
                'expires' => time() + BX_ACCOUNT_2FA_LOGIN_CODE_LIFETIME,
                'attempts_key' => $sAttemptsKey !== '' ? $sAttemptsKey : (string)BxDolKey::getInstance()->getNewCounterKey(BX_ACCOUNT_2FA_LOGIN_ATTEMPTS_LIFETIME),
            ]);
            header('Location: ' . bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=login-step3')));
        }

        return '<div class="bx-def-padding-sec-bottom">' . _t($sPhoneNumber !== '' ? '_sys_txt_login_2fa_description_phone' : '_sys_txt_login_2fa_description') . '</div>' .$oForm->getCode();
    }
    
    public static function send2faCode(int $iAccountId, string &$sSendTo, string $sActivationCode): bool
    {
        $sActivationText = _t('_sys_txt_login_2fa_sms_text', $sActivationCode);

        $mixedOverrideResult = null;
        /**
         * @hooks
         * @hookdef hook-account-before_2fa_send_sms 'account', 'before_2fa_send_sms' - hook before the SMS with the code of two-factor login is sent
         * - $unit_name - equals `system`
         * - $action - equals `before_2fa_send_sms`
         * - $object_id - account id
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `phone_number` - [string] by ref, the phone the SMS goes to, can be overridden in hook processing
         *      - `sms_text` - [string] by ref, the text of the SMS with the code, can be overridden in hook processing
         *      - `override_result` - [mixed] by ref, set it to send the SMS yourself: the system then doesn't send it
         * @hook @ref hook-account-before_2fa_send_sms
         */
        bx_alert('account', 'before_2fa_send_sms', $iAccountId, false, [
            'phone_number' => &$sSendTo,
            'sms_text' => &$sActivationText,

            'phone_number_ref' => &$sSendTo,
            'sms_text_ref' => &$sActivationText,

            'override_result' => &$mixedOverrideResult
        ]);

        if ($mixedOverrideResult !== null)
            return $mixedOverrideResult !== false;

        $oSms = BxDolSms::getObjectInstance();
        return $oSms && $oSms->send($sSendTo, $sActivationText);
    }

    public function serviceLoginFormStep3 ()
    {
        if(isLogged()){
            header('Location: ' . BX_DOL_URL_ROOT);
            exit;
        }
        
        $oForm = BxDolForm::getObjectInstance('sys_login', 'sys_login_step3');
        $aChallenge = BxDolSession::getInstance()->getValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_CODE);
        if (!empty($aChallenge['authenticator'])) {
            unset($oForm->aInputs['back']);
            $oForm->aInputs['code']['caption'] = _t('_sys_authenticator_code');
        } else
            $oForm->aInputs['back']['caption'] = _t( $oForm->aInputs['back']['caption_src'], bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=login-step2')));
        $oForm->aFormAttrs['action'] = '';
        $oForm->initChecker();
        
        // The code checker (BxFormLoginCheckerHelper::checkCodeExist) has checked the account and the code from the session.
        if ($oForm->isSubmittedAndValid()) {
            $oSession = BxDolSession::getInstance();
            $aCode = $oSession->getValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_CODE);
            $oAccount = BxDolAccount::getInstance($oSession->getValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_ACCOUNT_ID));
            $oAuthenticator = new BxDolAuthenticator();
            if (!$oAccount || (!empty($aCode['authenticator'])
                ? !$oAuthenticator->verify($oAccount->id(), $aCode['authenticator'], trim($oForm->getCleanValue('code')))
                : $oAuthenticator->binding($oAccount->id()) !== '')) {
                self::reset2faLogin();
                return MsgBox(_t('_sys_form_login_input_code_error_restart', bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=login'))));
            }
            $bRememberMe = $oSession->getValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_IS_REMEMBER);
            $sUrlRelocate = $oForm->getCleanValue('relocate');
            if (!$sUrlRelocate) {
                $sUrlRelocate = (string)$oSession->getValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_RELOCATE);
            }
            self::reset2faLogin();

            // The phone the code was sent to is the account's from now on, unless another account
            // has taken it since the code was sent, even at the same moment: one phone belongs to one account.
            if (!empty($aCode['phone']))
                $oAccount->updatePhone($aCode['phone'], false, true);

            $aAccount = bx_login($oAccount->id(), $bRememberMe);

            if (!$sUrlRelocate || 0 !== strncmp($sUrlRelocate, BX_DOL_URL_ROOT, strlen(BX_DOL_URL_ROOT)))
                $sUrlRelocate = BX_DOL_ROLE_ADMIN == $oForm->getRole() ? BX_DOL_URL_STUDIO . 'launcher.php' : BX_DOL_URL_ROOT . 'member.php';

            /**
             * @hooks
             * @hookdef hook-account-login_after 'account', 'login_after' - hook on after login to rewrite url for redirect after login
             * - $unit_name - equals `account`
             * - $action - equals `login_after` 
             * - $object_id - account id 
             * - $sender_id - not used 
             * - $extra_params - array of additional params with the following array keys:
             *      - `account` - [array] contains account info from $oAccount->getInfo()
             *      - `url_relocate` - [string] by ref, rl for redirect after login, can be overridden in hook processing
             * @hook @ref hook-account-login_after
             */
            bx_alert('account', 'login_after', $oAccount->id(),  false, array(
                'account' => $aAccount,
                'url_relocate' => &$sUrlRelocate,
                'url_relocate_ref' => &$sUrlRelocate,
            ));

            BxDolTemplate::getInstance()->setPageNameIndex (BX_PAGE_TRANSITION);
            BxDolTemplate::getInstance()->setPageHeader (_t('_Please Wait'));
            BxDolTemplate::getInstance()->setPageContent ('page_main_code', BxDolTemplate::getInstance()->parseHtmlByName('transition_wait.html', ['text' => _t('_Please Wait')]));
            BxDolTemplate::getInstance()->setPageContent ('url_relocate', bx_html_attribute($sUrlRelocate, BX_ESCAPE_STR_QUOTE));
            
            header('Location: ' . $sUrlRelocate);
        } 
        return $oForm->getCode();
    }

    protected static function startSmsLogin($iAccountId, $bRememberMe, $sRelocate)
    {
        $bOn = getParam('sys_account_activation_2fa_enable') == 'on' && getParam('sys_sms_default') != '';
        $oAccount = $bOn ? BxDolAccount::getInstance((int)$iAccountId) : null;
        $aAccountInfo = $oAccount ? $oAccount->getInfo() : false;

        // the code isn't asked again within the lifetime of the last sign-in
        $iLifetime = (int)getParam('sys_account_activation_2fa_lifetime');
        if (empty($aAccountInfo) || ($iLifetime != 0 && time() - $aAccountInfo['logged'] <= $iLifetime)) {
            return '';
        }

        $oSession = BxDolSession::getInstance();
        $oSession->setValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_ACCOUNT_ID, $oAccount->id());
        $oSession->setValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_IS_REMEMBER, $bRememberMe);
        $oSession->setValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_RELOCATE, (string)$sRelocate);
        $oSession->unsetValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_CODE);

        return BxDolPermalinks::getInstance()->permalink('page.php?i=login-step2');
    }

    /**
     * All password and Connect sign-ins go through this gate.
     * An enrolled app takes precedence over SMS and its remembered sign-in window.
     */
    public static function start2faLogin($iAccountId, $bRememberMe = false, $sRelocate = '')
    {
        $sBinding = (new BxDolAuthenticator())->binding((int)$iAccountId);
        if ($sBinding !== '') {
            $oSession = BxDolSession::getInstance();
            $oSession->setValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_ACCOUNT_ID, (int)$iAccountId);
            $oSession->setValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_IS_REMEMBER, $bRememberMe);
            $oSession->setValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_RELOCATE, (string)$sRelocate);
            $oSession->setValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_CODE, [
                'authenticator' => $sBinding,
                'expires' => time() + BX_ACCOUNT_2FA_LOGIN_CODE_LIFETIME,
                'attempts_key' => BxDolKey::getInstance()->getNewCounterKey(BX_ACCOUNT_2FA_LOGIN_ATTEMPTS_LIFETIME),
            ]);
            return BxDolPermalinks::getInstance()->permalink('page.php?i=login-step3');
        }

        return self::startSmsLogin($iAccountId, $bRememberMe, $sRelocate);
    }

    /**
     * Forget the two-factor login in progress: the next try starts over from the password.
     */
    public static function reset2faLogin()
    {
        // The count of tries stays in sys_keys until it expires: a request that read the session before
        // this one still can't try a code more times than the count allows, and a right code sent twice signs in.
        $oSession = BxDolSession::getInstance();
        foreach ([BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_CODE, BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_ACCOUNT_ID, BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_IS_REMEMBER, BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_RELOCATE] as $sKey) {
            $oSession->unsetValue($sKey);
        }
    }

    /**
     * The count of tries that a new code of the two-factor login in progress shares with the earlier ones:
     * '' when there is none yet, false when it's used up or expires before a new code would.
     */
    protected function _get2faAttemptsKey()
    {
        $aCode = BxDolSession::getInstance()->getValue(BX_ACCOUNT_SESSION_KEY_FOR_2FA_LOGIN_CODE);
        if (!is_array($aCode) || empty($aCode['attempts_key']))
            return '';

        return BxDolKey::getInstance()->canUseCounterKey($aCode['attempts_key'], BX_ACCOUNT_2FA_LOGIN_CODE_ATTEMPTS, BX_ACCOUNT_2FA_LOGIN_CODE_LIFETIME) ? $aCode['attempts_key'] : false;
    }

    /**
     * Phone number with all digits but the last two hidden, for showing where a code goes.
     */
    protected function _getPhoneMasked($sPhone)
    {
        return htmlspecialchars(preg_replace('/\d(?=(?:\D*\d){2})/u', '•', $sPhone));
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-login Login
     * @subsubsection bx_system_general-logout logout
     * 
     * @code bx_srv('system', 'logout', [], 'TemplServiceLogin'); @endcode
     * 
     * Logout
     * 
     * @see BxBaseServiceLogin::serviceLogout
     */
    /** 
     * @ref bx_system_general-logout "logout"
     * @api @ref bx_system_general-logout "logout"
     */
    public function serviceLogout ()
    {
        bx_logout();

        if (bx_is_api()) {
            return [
                bx_api_get_block('logout', ['uri' => '/'])
            ];
        }
        else {
            header("Location: " . BX_DOL_URL_ROOT);
        }

        return true;
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services
     * @subsection bx_system_general-login Login
     * @subsubsection bx_system_general-auth_code_exchange auth_code_exchange
     *
     * @code bx_srv('system', 'auth_code_exchange', [['code' => '...', 'verifier' => '...', 'return' => 'neo://app/auth/complete']], 'TemplServiceLogin'); @endcode
     *
     * Signs an app in with the one-time code a connect app's sign-in on the site sent to the app's return
     * address (BxDolAuthHandoff). The app proves the code is its own with the PKCE verifier of the challenge
     * it started with. POST only, so the code stays out of URLs and logs; a code works once.
     *
     * @param $mParams array or JSON string: `code`, `verifier`, `return` (the return address the sign-in
     *        started with) and `remember` (keep the session, when the site offers "Remember me")
     * @return array API blocks: a redirect to the home page when signed in, a message otherwise
     *
     * @see BxBaseServiceLogin::serviceAuthCodeExchange
     */
    /**
     * @ref bx_system_general-auth_code_exchange "auth_code_exchange"
     */
    public function serviceAuthCodeExchange ($mParams = [])
    {
        if (is_string($mParams)) {
            $mParams = bx_api_get_browse_params($mParams);
        }

        $aError = [bx_api_get_msg(_t('_sys_txt_auth_handoff_invalid'))];
        if (!is_array($mParams) || 'POST' !== ($_SERVER['REQUEST_METHOD'] ?? '')) {
            return $aError;
        }

        $iAccountId = BxDolAuthHandoff::exchange($mParams['code'] ?? '', $mParams['verifier'] ?? '', $mParams['return'] ?? '');
        if (!$iAccountId) {
            return $aError;
        }

        $sError = bx_check_login_allowed($iAccountId);
        if ($sError) {
            return [bx_api_get_msg($sError)];
        }

        if (!bx_login($iAccountId, bx_is_remember_me() && !empty($mParams['remember']))) {
            return $aError;
        }

        return [bx_api_get_block('redirect', ['uri' => '/'])];
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services
     * @subsection bx_system_general-login Login
     * @subsubsection bx_system_general-touch_session touch_session
     *
     * @code bx_srv('system', 'touch_session', [], 'TemplServiceLogin'); @endcode
     *
     * Sends a remembered session's cookie with its current end (the session start moves it
     * when due). NEO's proxy calls it every few hours: the end often moves on NEO's
     * server-side page fetch, whose Set-Cookie never reaches the browser.
     *
     * @return array with 'logged' key: 1 for a member, 0 for a guest
     *
     * @see BxBaseServiceLogin::serviceTouchSession
     */
    /**
     * @ref bx_system_general-touch_session "touch_session"
     * @api @ref bx_system_general-touch_session "touch_session"
     */
    public function serviceTouchSession ()
    {
        $bLogged = isLogged();

        $oSession = BxDolSession::getInstance();
        $iTTL = $bLogged ? $oSession->getTTL() : 0;
        if ($iTTL) {
            $oSession->setTTL($iTTL);
        }

        return ['logged' => $bLogged ? 1 : 0];
    }
}

/** @} */
