<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxBaseAccountTwoFactor
{
    private const PERSONAL = 1;
    private const REQUIRED = 2;
    private const SESSION = 'account_two_factor_settings';

    public static function isAvailable(): bool
    {
        return isLogged() && !bx_is_api() && getParam('sys_account_activation_2fa_enable') === 'account'
            && getParam('sys_sms_default') != '';
    }

    public static function canManage(array $aAccount): bool
    {
        return self::isAvailable() && isAdmin() && (int)$aAccount['id'] !== (int)getLoggedId()
            && !((int)$aAccount['role'] & BX_DOL_ROLE_ADMIN)
            && BxDolModuleQuery::getInstance()->isEnabledByName('bx_accounts');
    }

    public function getForm()
    {
        if (!self::isAvailable())
            return MsgBox(_t('_sys_txt_access_denied'));

        $iActor = (int)getLoggedId();
        $iTarget = bx_get('manage_id') === false ? $iActor : (int)bx_get('manage_id');
        $bManage = $iTarget !== $iActor;
        $aAccount = BxDolAccountQuery::getInstance()->getInfoById($iTarget);
        if (!$aAccount || ($bManage && !self::canManage($aAccount)))
            return MsgBox(_t('_sys_txt_access_denied'));

        if (!$bManage && (int)$aAccount['two_factor'] === self::REQUIRED)
            return MsgBox(_t('_sys_two_factor_account_required'));

        if (empty($aAccount['two_factor']) && (empty($aAccount['phone']) || empty($aAccount['phone_confirmed'])))
            return MsgBox(_t('_sys_two_factor_account_phone'));

        $aActor = $bManage ? BxDolAccountQuery::getInstance()->getInfoById($iActor) : $aAccount;
        $sInfo = $bManage ? MsgBox(_t('_sys_two_factor_account_target', $iTarget)) : '';
        return $sInfo . $this->settings($aActor, $aAccount, $bManage);
    }

    private function settings(array $aActor, array $aAccount, bool $bManage)
    {
        $oSession = BxDolSession::getInstance();
        $aPending = $oSession->getValue(self::SESSION);
        if ($aPending && $aPending['binding'] === $this->binding($aActor, $aAccount) && $aPending['expires'] > time())
            return $this->confirm($aAccount, $aPending);

        $oForm = BxDolForm::getObjectInstance('sys_account', 'sys_account_settings_two_factor');
        if (!$oForm || !isset($oForm->aInputs['password_current'], $oForm->aInputs['use_two_factor']))
            return MsgBox(_t('_sys_txt_access_denied'));

        $oForm->aFormAttrs['action'] = '';
        $oForm->aInputs['password_current']['required'] = true;
        $oForm->aInputs['password_current']['checker']['func'] = 'PasswordCurrent';
        $oForm->aInputs['use_two_factor']['checked'] = !empty($aAccount['two_factor']);
        $oForm->initChecker();
        if (!$oForm->isSubmittedAndValid())
            return $oForm->getCode();

        $iNext = $oForm->getCleanValueByPass('use_two_factor', 'Int') ? ($bManage ? self::REQUIRED : self::PERSONAL) : 0;
        if ($iNext === (int)$aAccount['two_factor'])
            return MsgBox(_t('_sys_two_factor_account_saved'));

        // An administrator proves their own factors. Never send a management code to the target.
        if ($bManage && empty($aActor['two_factor']))
            return $this->save($aAccount, $iNext);

        $oSession->unsetValue(self::SESSION);
        return $this->challenge($aActor, $aAccount, $iNext);
    }

    private function binding(array $aActor, array $aAccount): array
    {
        return [$aActor['id'], $aActor['phone'], $aActor['two_factor'],
            $aAccount['id'], $aAccount['phone'], $aAccount['two_factor']];
    }

    private function challenge(array $aActor, array $aAccount, int $iNext)
    {
        if (empty($aActor['phone']) || !bx_sms_code_send_allowed($aActor['id'], $aActor['phone']))
            return MsgBox(_t('_sys_txt_sms_send_limit'));

        $sCode = (string)random_int(100000, 999999);
        $sCounter = BxDolKey::getInstance()->getNewCounterKey(BX_ACCOUNT_2FA_LOGIN_CODE_LIFETIME);
        if (!$sCounter || !$this->send($aActor['phone'], $sCode))
            return MsgBox(_t('_sys_txt_confirm_phone_send_sms_error_occured'));

        $aPending = [
            'binding' => $this->binding($aActor, $aAccount), 'next' => $iNext,
            'expires' => time() + BX_ACCOUNT_2FA_LOGIN_CODE_LIFETIME,
            'counter' => $sCounter, 'code' => hash('sha256', $sCode),
        ];
        BxDolSession::getInstance()->setValue(self::SESSION, $aPending);
        return $this->confirm($aAccount, $aPending);
    }

    protected function send(string $sPhone, string $sCode): bool
    {
        $oSms = BxDolSms::getObjectInstance();
        return $oSms && $oSms->send($sPhone, _t('_sys_two_factor_account_sms', $sCode));
    }

    private function confirm(array $aAccount, array $aPending)
    {
        $oForm = new BxTemplFormView([
            'form_attrs' => ['id' => 'sys_two_factor_verify', 'method' => 'post', 'action' => ''],
            'params' => ['db' => ['submit_name' => 'verify_change']],
            'inputs' => [
                'verification' => [
                    'type' => 'text', 'name' => 'verification', 'required' => true,
                    'caption' => _t('_sys_form_confirm_phone_confirmation_input_code'),
                    'info' => _t('_sys_two_factor_account_confirm'),
                    'checker' => ['func' => 'avail', 'error' => _t('_sys_form_confirm_phone_input_code_error_empty')],
                    'db' => ['pass' => 'Xss'],
                ],
                'verify_change' => ['type' => 'submit', 'name' => 'verify_change', 'value' => _t('_sys_confirm')],
            ],
        ]);
        $oForm->initChecker();
        if (!$oForm->isSubmittedAndValid())
            return $oForm->getCode();

        $iTry = BxDolKey::getInstance()->useCounterKey($aPending['counter'], BX_ACCOUNT_2FA_LOGIN_CODE_ATTEMPTS);
        if ($iTry && hash_equals($aPending['code'], hash('sha256', trim($oForm->getCleanValue('verification')))))
            return $this->save($aAccount, $aPending['next']);

        if (!$iTry || $iTry >= BX_ACCOUNT_2FA_LOGIN_CODE_ATTEMPTS) {
            BxDolSession::getInstance()->unsetValue(self::SESSION);
            return MsgBox(_t('_sys_two_factor_account_invalid'));
        }

        $oForm->aInputs['verification']['error'] = _t('_sys_two_factor_account_invalid');
        return $oForm->getCode();
    }

    private function save(array $aAccount, int $iNext)
    {
        BxDolSession::getInstance()->unsetValue(self::SESSION);
        if (!BxDolAccountQuery::getInstance()->setTwoFactor($aAccount, $iNext))
            return MsgBox(_t('_sys_txt_access_denied'));

        BxDolAccount::getInstance((int)$aAccount['id'], true);
        bx_alert('account', 'edited', $aAccount['id'], getLoggedId(), ['action' => 'change_two_factor']);
        return MsgBox(_t('_sys_two_factor_account_saved'));
    }
}
