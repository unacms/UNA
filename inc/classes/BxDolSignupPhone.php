<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

/** SMS proof for guests. No password, account or profile exists during this step. */
class BxDolSignupPhone
{
    private const SESSION = 'sys_signup_phone';

    public function available($oForm)
    {
        return !isLogged() && isset($oForm->aInputs['phone']) && empty($oForm->aInputs['email']['required'])
            && in_array(getParam('sys_account_confirmation_type'), [BX_ACCOUNT_CONFIRMATION_PHONE, BX_ACCOUNT_CONFIRMATION_EMAIL_OR_PHONE], true)
            && BxDolAccount::getJoinMode() !== BxDolAccount::JOIN_CLOSED && BxDolSms::getObjectInstance();
    }

    public function hasCode()
    {
        return !empty($this->pending()['digest']);
    }

    public function verifiedPhone()
    {
        $aPending = $this->pending();
        return !empty($aPending['proof']) ? $aPending['phone'] : '';
    }

    private function pending()
    {
        $aPending = BxDolSession::getInstance()->getValue(self::SESSION);
        return !isLogged() && ($aPending['expires'] ?? 0) > time() ? $aPending : [];
    }

    protected function deliver($sPhone, $sCode)
    {
        $oSms = BxDolSms::getObjectInstance();
        return $oSms && $oSms->send($sPhone, _t('_sys_txt_confirm_phone_sms_text', $sCode));
    }

    public function send($sPhone)
    {
        $sPhone = str_replace(' ', '', trim($sPhone));
        if (isLogged() || !preg_match('/^\+[1-9][0-9]{6,14}$/D', $sPhone))
            return false;

        // Guests have no account ID. Limit the source and share the destination
        // budget with sign-in and phone confirmation.
        $oKeys = BxDolKey::getInstance();
        if (!$oKeys->useNamedCounter('signup:ip:' . getVisitorIP(), BX_ACCOUNT_SMS_SENDS_LIMIT, BX_ACCOUNT_SMS_SENDS_WINDOW)
            || !$oKeys->useNamedCounter('sms:phone:' . preg_replace('/\D/', '', $sPhone), BX_ACCOUNT_SMS_SENDS_LIMIT, BX_ACCOUNT_SMS_SENDS_WINDOW))
            return false;

        $sCode = (string)random_int(10000000, 99999999);
        $sCounter = $oKeys->getNewCounterKey(BX_ACCOUNT_2FA_LOGIN_CODE_LIFETIME);
        if (!$sCounter)
            return false;

        // Return the same code prompt for a number already on file. Never send
        // a registration code for it or use it to enter an existing account.
        $bExisting = BxDolAccountQuery::getInstance()->getIdByPhone($sPhone);
        if (!$bExisting && !$this->deliver($sPhone, $sCode))
            return false;

        BxDolSession::getInstance()->setValue(self::SESSION, [
            'phone' => $sPhone,
            'expires' => time() + BX_ACCOUNT_2FA_LOGIN_CODE_LIFETIME,
            'attempts' => $sCounter,
            'digest' => hash_hmac('sha256', $sCounter . $sCode, BX_DOL_SECRET),
        ]);
        return true;
    }

    public function verify($sCode)
    {
        $aPending = $this->pending();
        $oKeys = BxDolKey::getInstance();
        if (empty($aPending['digest']) || !$oKeys->useCounterKey($aPending['attempts'], BX_ACCOUNT_2FA_LOGIN_CODE_ATTEMPTS)
            || !hash_equals($aPending['digest'], hash_hmac('sha256', $aPending['attempts'] . $sCode, BX_DOL_SECRET))
            || BxDolAccountQuery::getInstance()->getIdByPhone($aPending['phone']))
            return false;

        $sProof = $oKeys->getNewCounterKey(BX_ACCOUNT_2FA_LOGIN_CODE_LIFETIME);
        if (!$sProof)
            return false;

        BxDolSession::getInstance()->setValue(self::SESSION, [
            'phone' => $aPending['phone'],
            'expires' => time() + BX_ACCOUNT_2FA_LOGIN_CODE_LIFETIME,
            'proof' => $sProof,
        ]);
        return true;
    }

    public function claim($sPhone)
    {
        $aPending = $this->pending();
        if (empty($aPending['proof']) || $aPending['phone'] !== $sPhone
            || BxDolAccountQuery::getInstance()->getIdByPhone($sPhone)
            || !BxDolKey::getInstance()->useCounterKey($aPending['proof'], 1)
            // Two sessions could have proved the same number before either inserted it.
            || !BxDolKey::getInstance()->useNamedCounter('signup:claim:' . $sPhone, 1, BX_ACCOUNT_2FA_LOGIN_CODE_LIFETIME))
            return false;

        BxDolSession::getInstance()->unsetValue(self::SESSION);
        return true;
    }
}
