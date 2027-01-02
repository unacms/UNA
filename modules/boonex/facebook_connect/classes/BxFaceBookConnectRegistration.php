<?php defined('BX_DOL') or die('hack attempt');

/**
 * An unlinked Facebook account with no email must prove its contact independently.
 * Keep the remote ID out of Connect's generic profile/add listener.
 */
class BxFaceBookConnectRegistration extends BxTemplAccountForms
{
    public const SESSION = 'bx_facebook_registration';
    private const LIFETIME = 900;
    private const MAX_ATTEMPTS = 5;
    private $oModule;
    private $aPending;
    private $sAppFinish;
    private $oSignUp;

    public function __construct($oModule)
    {
        parent::__construct();
        $this->oModule = $oModule;
        $this->aPending = BxDolSession::getInstance()->getValue(self::SESSION);
    }

    public function begin(string $sUid): bool
    {
        $this->clear();
        if (!preg_match('/^[1-9][0-9]*$/D', $sUid) || (string)(int)$sUid !== $sUid ||
            BxDolAccount::getJoinMode() === BxDolAccount::JOIN_CLOSED || isLogged())
            return false;

        $this->aPending = [
            'uid' => $sUid,
            'app' => (string)$this->oModule->_oConfig->mApiID,
            'expires' => time() + self::LIFETIME,
        ];
        $this->save();
        return true;
    }

    private function save(): void
    {
        BxDolSession::getInstance()->setValue(self::SESSION, $this->aPending);
    }

    public function clear(): void
    {
        $this->aPending = null;
        BxDolSession::getInstance()->unsetValue(self::SESSION);
    }

    protected function pending(): bool
    {
        return !empty($this->aPending['uid']) && !isLogged() && $this->oModule->isConfigured()
            && $this->aPending['expires'] > time()
            && $this->aPending['app'] === (string)$this->oModule->_oConfig->mApiID
            && BxDolAccount::getJoinMode() !== BxDolAccount::JOIN_CLOSED
            && !$this->oModule->_oDb->getProfileId($this->aPending['uid']);
    }

    private function signUpForm()
    {
        return $this->oSignUp ??= parent::getObjectFormAdd();
    }

    protected function phoneEnabled(): bool
    {
        return isset($this->signUpForm()->aInputs['phone']) && BxDolSms::getObjectInstance();
    }

    public function getRegistrationForm(string $sUrl)
    {
        if (!$this->pending() || (($this->aPending['field'] ?? '') === 'phone' && !$this->phoneEnabled())) {
            $this->clear();
            return MsgBox(_t('_sys_connect_profile_error_info'));
        }

        $mixedAccess = BxDolAccount::isAllowedCreate(0);
        if ($mixedAccess !== CHECK_ACTION_RESULT_ALLOWED)
            return MsgBox($mixedAccess);

        if (BxDolAccount::getJoinMode() === BxDolAccount::JOIN_INVITE && BxDolModuleQuery::getInstance()->isEnabledByName('bx_invites')) {
            $sInvite = BxDolService::call('bx_invites', 'account_add_form_check');
            if ($sInvite)
                return $sInvite;
        }

        if (!isset($this->signUpForm()->aInputs['email']) && (!$this->phoneEnabled()
            || !in_array(getParam('sys_account_confirmation_type'), [BX_ACCOUNT_CONFIRMATION_PHONE, BX_ACCOUNT_CONFIRMATION_EMAIL_OR_PHONE], true)))
            return MsgBox(_t('_sys_txt_error_account_creation'));

        if (empty($this->aPending['verified']))
            return $this->verificationForm($sUrl);

        $sField = $this->aPending['field'];
        $mixedValue = BxDolForm::getSubmittedValue($sField, BX_DOL_FORM_METHOD_POST);
        if ((($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $mixedValue !== $this->aPending['contact']) ||
            $this->inUse($sField, $this->aPending['contact']))
            return MsgBox(_t('_sys_txt_error_account_creation'));

        // Registration can only return to the normal site or to the app that started this sign-in.
        BxDolForm::setSubmittedValue('relocate', '', BX_DOL_FORM_METHOD_POST);
        return $this->createAccountForm(['action' => $sUrl]);
    }

    private function verificationForm(string $sUrl)
    {
        $bCode = isset($this->aPending['code']);
        $bPhone = !$bCode && $this->phoneEnabled();
        $sCaption = $bPhone ? '_bx_facebook_join_contact' : '_Email';
        $sInfo = $bPhone ? '_bx_facebook_join_phone_info' : '';
        if ($bPhone && !isset($this->signUpForm()->aInputs['email'])) {
            $sCaption = '_sys_form_login_input_phone';
            $sInfo = '_sys_form_login_input_phone_info';
        }
        $sField = $bCode ? 'verification' : 'contact';
        $oForm = new BxTemplFormView([
            'form_attrs' => ['id' => 'bx_facebook_' . $sField, 'method' => 'post', 'action' => $sUrl],
            'params' => ['db' => ['submit_name' => 'submit_' . $sField]],
            'inputs' => [
                $sField => [
                    'type' => 'text', 'name' => $sField, 'required' => true,
                    'caption' => _t($bCode ? '_sys_form_confirm_email_input_code' : $sCaption),
                    'info' => $bCode ? _t('_bx_facebook_join_enter') : ($sInfo ? _t($sInfo) : ''),
                    'checker' => ['func' => 'avail', 'error' => _t('_sys_form_confirm_phone_input_code_error_empty')],
                    'db' => ['pass' => 'Xss'],
                ],
                'submit_' . $sField => [
                    'type' => 'submit', 'name' => 'submit_' . $sField,
                    'value' => _t($bCode ? '_sys_confirm' : '_bx_facebook_join_send'),
                ],
            ],
        ]);
        $oForm->initChecker();
        if ($oForm->isSubmittedAndValid()) {
            $sValue = trim((string)$oForm->getCleanValue($sField));
            if ($bCode ? $this->verify($sValue) : $this->sendCode($sValue)) {
                header('Location: ' . $sUrl, true, 303);
                exit;
            }
            $oForm->aInputs[$sField]['error'] = _t($bCode ? '_bx_facebook_join_invalid' : '_bx_facebook_join_failed');
        }

        return $oForm->getCode();
    }

    private function inUse(string $sField, string $sValue): bool
    {
        $oAccounts = BxDolAccountQuery::getInstance();
        return $sField === 'phone' ? (bool)$oAccounts->getIdByPhone($sValue) : (bool)$oAccounts->getIdByEmail($sValue);
    }

    protected function sendCode(string $sValue): bool
    {
        if (!$this->pending() || isset($this->aPending['contact']))
            return false;

        $sField = 'email';
        if (str_starts_with($sValue, '+') && !str_contains($sValue, '@')) {
            $sField = 'phone';
            $sValue = str_replace(' ', '', $sValue);
            if (!$this->phoneEnabled() || !preg_match('/^\+[1-9][0-9]{6,14}$/D', $sValue))
                return false;
        } else {
            if (!isset($this->signUpForm()->aInputs['email']))
                return false;
            $sValue = mb_strtolower($sValue);
            if (!filter_var($sValue, FILTER_VALIDATE_EMAIL) || str_contains($sValue, ','))
                return false;
        }

        if (BxDolApiV2RateLimit::hit($this->aPending['uid'], 'fb_join_uid', 3) ||
            BxDolApiV2RateLimit::hit($sValue, 'fb_join_contact', 3) ||
            BxDolApiV2RateLimit::hit(BxDolApiV2RateLimit::subject(0) ?? 'ip:unknown', 'fb_join_ip', 10) || $this->inUse($sField, $sValue))
            return false;

        $sCode = (string)random_int(10000000, 99999999);
        if (!$this->deliver($sField, $sValue, $sCode))
            return false;

        $this->aPending['field'] = $sField;
        $this->aPending['contact'] = $sValue;
        $this->aPending['code'] = hash('sha256', $sCode);
        $this->aPending['remaining'] = self::MAX_ATTEMPTS;
        $this->save();
        return true;
    }

    protected function deliver(string $sField, string $sValue, string $sCode): bool
    {
        $sMessage = _t('_bx_facebook_join_message', $sCode);
        if ($sField === 'phone')
            return ($oSms = BxDolSms::getObjectInstance()) && $oSms->send($sValue, $sMessage);

        return (bool)sendMail($sValue, _t('_bx_facebook_join_subject'), $sMessage, 0, [], BX_EMAIL_SYSTEM, 'text');
    }

    protected function verify(string $sCode): bool
    {
        if (empty($this->aPending['code']) || !$this->pending())
            return false;

        if (!hash_equals($this->aPending['code'], hash('sha256', $sCode))) {
            if (--$this->aPending['remaining'] <= 0)
                $this->clear();
            else
                $this->save();
            return false;
        }

        unset($this->aPending['code'], $this->aPending['remaining']);
        $this->aPending['verified'] = true;
        $this->save();
        return true;
    }

    public function getObjectFormAdd()
    {
        $oForm = $this->signUpForm();
        $sField = $this->aPending['field'];
        if (!isset($oForm->aInputs[$sField]))
            return false;

        if ($sField === 'phone' && !empty($this->aPending['verified']) && $this->phoneEnabled() && $this->pending())
            $oForm->setVerifiedSignupPhone($this->aPending['contact']);

        $oForm->aInputs[$sField]['value'] = $this->aPending['contact'];
        $oForm->aInputs[$sField]['attrs']['readonly'] = 'readonly';
        return $oForm;
    }

    public function onAccountCreated($iAccountId, $isSetPendingApproval, $iAction = BX_PROFILE_ACTION_MANUAL, $bNeedToLogin = true)
    {
        $aPending = $this->aPending;
        $oAccount = BxDolAccount::getInstance($iAccountId);
        $bVerified = !empty($aPending['verified']) && $this->pending() && $oAccount
            && $oAccount->getInfo()[$aPending['field']] === $aPending['contact'];
        $this->clear();

        $bConfirmed = $bVerified && ($aPending['field'] === 'phone'
            ? $oAccount->updatePhoneConfirmed(true) : $oAccount->updateEmailConfirmed(true));
        $iProfileId = parent::onAccountCreated($iAccountId, $isSetPendingApproval, $iAction, $bNeedToLogin);
        if ($bConfirmed && $iProfileId && $this->oModule->_oDb->linkNewAccount($iProfileId, $aPending['uid'])
            && $bNeedToLogin && (BxDolAuthHandoff::getPending()['method'] ?? '') === $this->oModule->getName()) {
            // Let createAccountForm finish processing files, ACL usage and automatic profile creation.
            $this->sAppFinish = BX_DOL_URL_ROOT . $this->oModule->_oConfig->getBaseUri() . 'app_finish';
            BxDolForm::setSubmittedValue('relocate', $this->sAppFinish, BX_DOL_FORM_METHOD_POST);
        }

        return $iProfileId;
    }

    protected function _redirectAndExit($sUrl, $isPermalink = true, $aMarkers = false)
    {
        if ($this->sAppFinish)
            return parent::_redirectAndExit($this->sAppFinish, false);

        return parent::_redirectAndExit($sUrl, $isPermalink, $aMarkers);
    }
}
