<?php defined('BX_DOL') or die('hack attempt');

/**
 * A Drupal core login proves the remote ID only. Keep the ID out of the
 * generic profile/add hook until the visitor verifies an address and joins.
 */
class BxDrupalRegistration extends BxTemplAccountForms
{
    private const SESSION_KEY = 'bx_drupal_registration';
    private const LIFETIME = 900;
    private const ATTEMPTS = 5;
    private const SEND_LIMIT = 3;

    private $oModule;
    private $aRegistration;

    public function __construct($oModule)
    {
        parent::__construct();
        $this->oModule = $oModule;
        $this->aRegistration = BxDolSession::getInstance()->getValue(self::SESSION_KEY);
    }

    public function begin(string $sUid): void
    {
        $this->aRegistration = [
            'uid' => $sUid,
            'endpoint' => $this->endpoint(),
            'expires' => time() + self::LIFETIME,
        ];
        $this->save();
    }

    private function endpoint(): string
    {
        return hash('sha256', trim((string)getParam('bx_drupal_login_url')));
    }

    private function save(): void
    {
        BxDolSession::getInstance()->setValue(self::SESSION_KEY, $this->aRegistration);
    }

    private function clear(): void
    {
        $this->aRegistration = null;
        BxDolSession::getInstance()->unsetValue(self::SESSION_KEY);
    }

    protected function pending(): bool
    {
        return !empty($this->aRegistration['uid']) && !isLogged()
            && $this->aRegistration['expires'] > time()
            && $this->aRegistration['endpoint'] === $this->endpoint()
            && !$this->oModule->_oDb->getProfileId($this->aRegistration['uid']);
    }

    public function getRegistrationForm($sUrl)
    {
        if (!$this->pending() || BxDolAccount::getJoinMode() === BxDolAccount::JOIN_CLOSED) {
            $this->clear();
            return MsgBox(_t('_sys_connect_profile_error_info'));
        }

        $mixedAccess = BxDolAccount::isAllowedCreate(0);
        if ($mixedAccess !== CHECK_ACTION_RESULT_ALLOWED) {
            return MsgBox($mixedAccess);
        }

        if (!empty($this->aRegistration['verified'])) {
            $mixedEmail = BxDolForm::getSubmittedValue('email', BX_DOL_FORM_METHOD_POST);
            if ($mixedEmail !== false && $mixedEmail !== $this->aRegistration['email']) {
                return MsgBox(_t('_sys_txt_error_account_creation'));
            }

            return $this->createAccountForm(['action' => $sUrl]);
        }

        return $this->verificationForm($sUrl);
    }

    private function verificationForm(string $sUrl)
    {
        $bCode = isset($this->aRegistration['code']);
        $sField = $bCode ? 'verification' : 'address';
        $oForm = new BxTemplFormView([
            'form_attrs' => ['id' => 'bx_drupal_' . $sField, 'method' => 'post', 'action' => $sUrl],
            'params' => ['db' => ['submit_name' => 'submit_' . $sField]],
            'inputs' => [
                $sField => [
                    'type' => 'text',
                    'name' => $sField,
                    'caption' => _t($bCode ? '_sys_form_confirm_email_input_code' : '_Email'),
                    'info' => $bCode ? _t('_bx_drupal_enter_code') : '',
                    'required' => true,
                    'checker' => ['func' => $bCode ? 'avail' : 'email', 'error' => _t($bCode ? '_bx_drupal_expired' : '_Incorrect Email')],
                    'db' => ['pass' => 'Xss'],
                ],
                'submit_' . $sField => [
                    'type' => 'submit', 'name' => 'submit_' . $sField,
                    'value' => _t($bCode ? '_bx_drupal_verify' : '_bx_drupal_send_code'),
                ],
            ],
        ]);
        $oForm->initChecker();
        if ($oForm->isSubmittedAndValid()) {
            $sValue = trim((string)$oForm->getCleanValue($sField));
            $sError = $bCode ? $this->verify($sValue) : $this->sendCode(mb_strtolower($sValue));
            if (!$sError) {
                header('Location: ' . $sUrl, true, 303);
                exit;
            }
            $oForm->aInputs[$sField]['error'] = _t($sError);
        }

        return $oForm->getCode();
    }

    protected function sendCode(string $sEmail): string
    {
        if (!filter_var($sEmail, FILTER_VALIDATE_EMAIL) || str_contains($sEmail, ',') || BxDolAccount::getInstance($sEmail)) {
            return '_sys_txt_error_account_creation';
        }

        $sCode = (string)random_int(10000000, 99999999);
        if (!$this->sendVerificationEmail($sEmail, $sCode)) {
            return '_sys_txt_confirm_email_sent_failed';
        }

        $this->aRegistration['email'] = $sEmail;
        $this->aRegistration['code'] = hash('sha256', $sCode);
        $this->aRegistration['remaining'] = self::ATTEMPTS;
        $this->save();
        return '';
    }

    protected function sendVerificationEmail(string $sEmail, string $sCode): bool
    {
        if (BxDolApiV2RateLimit::hit($this->aRegistration['uid'], 'drupal_uid', self::SEND_LIMIT)
            || BxDolApiV2RateLimit::hit($sEmail, 'drupal_mail', self::SEND_LIMIT)) {
            return false;
        }

        return (bool)sendMail($sEmail, _t('_bx_drupal_subject'), _t('_bx_drupal_body', $sCode), 0, [], BX_EMAIL_SYSTEM, 'text');
    }

    protected function verify(string $sCode): string
    {
        if (empty($this->aRegistration['code']) || !$this->pending()) {
            return '_bx_drupal_expired';
        }

        if (!hash_equals($this->aRegistration['code'], hash('sha256', $sCode))) {
            if (--$this->aRegistration['remaining'] <= 0) {
                $this->clear();
            } else {
                $this->save();
            }
            return '_bx_drupal_expired';
        }

        unset($this->aRegistration['code'], $this->aRegistration['remaining']);
        $this->aRegistration['verified'] = true;
        $this->save();
        return '';
    }

    public function getObjectFormAdd()
    {
        $oForm = parent::getObjectFormAdd();
        if ($oForm && isset($oForm->aInputs['email'])) {
            $oForm->aInputs['email']['value'] = $this->aRegistration['email'];
            $oForm->aInputs['email']['attrs']['readonly'] = 'readonly';
        }
        return $oForm;
    }

    public function onAccountCreated($iAccountId, $isSetPendingApproval, $iAction = BX_PROFILE_ACTION_MANUAL, $bNeedToLogin = true)
    {
        $aPending = $this->aRegistration;
        $oAccount = BxDolAccount::getInstance($iAccountId);
        $bVerified = !empty($aPending['verified']) && $this->pending() && $oAccount
            && $oAccount->getEmail() === $aPending['email'];
        $this->clear();

        $bConfirmed = $bVerified && $oAccount->updateEmailConfirmed(true);
        $iProfileId = parent::onAccountCreated($iAccountId, $isSetPendingApproval, $iAction, $bNeedToLogin);
        if ($bConfirmed && $iProfileId) {
            $this->oModule->_oDb->linkNewAccount($iProfileId, $aPending['uid']);
        }

        return $iProfileId;
    }
}
