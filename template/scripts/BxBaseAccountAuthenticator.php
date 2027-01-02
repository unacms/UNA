<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use PragmaRX\Google2FA\Google2FA;

class BxBaseAccountAuthenticator
{
    private const SESSION = 'account_authenticator_setup';

    public function getForm()
    {
        $iId = (int)getLoggedId();
        $aAccount = BxDolAccountQuery::getInstance()->getInfoById($iId);
        if (!$aAccount || !empty($aAccount['locked']))
            return false;

        $oApp = new BxDolAuthenticator();
        $sBinding = $oApp->binding($iId);
        if (!$sBinding && getParam('sys_account_authenticator_enable') !== 'on')
            return false;

        header('Cache-Control: private, no-store');
        $oSession = BxDolSession::getInstance();
        $sMode = getParam('sys_account_activation_2fa_enable');
        $bSms = ($sMode === 'on' && getParam('sys_sms_default') !== '')
            || ($sMode === 'account' && !empty($aAccount['two_factor']));
        $sOwner = hash_hmac('sha256', serialize([$iId, $aAccount['password'], $aAccount['phone'], $bSms]), BX_DOL_SECRET);
        $aPending = $oSession->getValue(self::SESSION);
        if (!$sBinding && $aPending && $aPending['owner'] === $sOwner && $aPending['expires'] > time())
            return $this->confirm($oApp, $iId, $aPending);

        $oSession->unsetValue(self::SESSION);
        $oForm = BxDolForm::getObjectInstance('sys_account', 'sys_account_settings_pwd', false, 'authenticator');
        if (!$oForm || !isset($oForm->aInputs['password_current']))
            return MsgBox(_t('_sys_txt_access_denied'));

        $oForm->aFormAttrs['action'] = '';
        $oForm->aFormAttrs['id'] = $oForm->aFormAttrs['name'] = 'sys_authenticator';
        $oForm->aParams['db']['submit_name'] = 'manage_authenticator';
        $aPassword = $oForm->aInputs['password_current'];
        $aPassword['name'] = 'authenticator_password';
        $aPassword['required'] = true;
        $aPassword['checker']['func'] = 'PasswordCurrent';
        $oForm->aInputs = ['authenticator_password' => $aPassword];
        if ($sBinding)
            $oForm->aInputs['verification'] = $this->codeInput('verification', '_sys_authenticator_code');
        $oForm->aInputs['manage_authenticator'] = [
            'type' => 'submit', 'name' => 'manage_authenticator',
            'value' => _t($sBinding ? '_sys_authenticator_remove' : '_sys_authenticator_begin'),
        ];

        if ($oForm->isSubmitted() && !BxDolKey::getInstance()->useNamedCounter('authenticator.manage.' . $iId,
            BX_ACCOUNT_2FA_LOGIN_CODE_ATTEMPTS, BX_ACCOUNT_2FA_LOGIN_CODE_LIFETIME))
            return MsgBox(_t('_sys_authenticator_limit'));

        $oForm->initChecker();
        if (!$oForm->isSubmittedAndValid())
            return $oForm->getCode();

        if ($sBinding) {
            if (!$oApp->verify($iId, $sBinding, trim($oForm->getCleanValue('verification')), true, true))
                return MsgBox(_t('_sys_authenticator_invalid'));

            bx_alert('account', 'edited', $iId, $iId, ['action' => 'remove_authenticator']);
            return MsgBox(_t('_sys_authenticator_removed'));
        }

        $aPending = [
            'owner' => $sOwner, 'secret' => $oApp->generate($iId),
            'expires' => time() + BX_ACCOUNT_2FA_LOGIN_CODE_LIFETIME,
            'counter' => BxDolKey::getInstance()->getNewCounterKey(BX_ACCOUNT_2FA_LOGIN_CODE_LIFETIME),
        ];
        if (!$aPending['counter'])
            return MsgBox(_t('_sys_txt_access_denied'));

        // Replacing SMS requires proof of the existing phone, even during a remembered sign-in.
        if ($bSms) {
            if (!$aAccount['phone'] || !bx_sms_code_send_allowed($iId, $aAccount['phone']))
                return MsgBox(_t('_sys_txt_sms_send_limit'));

            $sCode = (string)random_int(100000, 999999);
            $sPhone = $aAccount['phone'];
            if (!BxTemplServiceLogin::send2faCode($iId, $sPhone, $sCode))
                return MsgBox(_t('_sys_txt_login_2fa_sms_error_occured'));

            $aPending['sms'] = hash_hmac('sha256', $sCode, BX_DOL_SECRET);
        }
        $oSession->setValue(self::SESSION, $aPending);
        return $this->confirm($oApp, $iId, $aPending);
    }

    private function codeInput(string $sName, string $sCaption): array
    {
        return [
            'type' => 'text', 'name' => $sName, 'required' => true, 'caption' => _t($sCaption),
            'checker' => ['func' => 'avail', 'error' => _t('_sys_form_login_input_code_error_empty')],
            'db' => ['pass' => 'Xss'],
        ];
    }

    private function confirm(BxDolAuthenticator $oApp, int $iId, array $aPending)
    {
        $aInputs = ['app_code' => $this->codeInput('app_code', '_sys_authenticator_confirm')];
        if (isset($aPending['sms']))
            $aInputs['sms_code'] = $this->codeInput('sms_code', '_sys_form_login_input_code');
        $aInputs['verify_authenticator'] = ['type' => 'submit', 'name' => 'verify_authenticator', 'value' => _t('_sys_confirm')];
        $oForm = new BxTemplFormView([
            'form_attrs' => ['id' => 'sys_authenticator_verify', 'method' => 'post', 'action' => ''],
            'params' => ['db' => ['submit_name' => 'verify_authenticator']],
            'inputs' => $aInputs,
        ]);
        $oForm->initChecker();
        $oTemplate = BxDolTemplate::getInstance();
        if ($oForm->isSubmittedAndValid()) {
            $iTry = BxDolKey::getInstance()->useCounterKey($aPending['counter'], BX_ACCOUNT_2FA_LOGIN_CODE_ATTEMPTS);
            $bSms = !isset($aPending['sms']) || hash_equals($aPending['sms'], hash_hmac('sha256', trim($oForm->getCleanValue('sms_code')), BX_DOL_SECRET));
            if ($iTry && $bSms && ($aCodes = $oApp->enroll($iId, $aPending['secret'], trim($oForm->getCleanValue('app_code'))))) {
                BxDolSession::getInstance()->unsetValue(self::SESSION);
                bx_alert('account', 'edited', $iId, $iId, ['action' => 'add_authenticator']);
                return $oTemplate->parseHtmlByName('authenticator_recovery.html', ['bx_repeat:codes' => $aCodes]);
            }

            if (!$iTry || $iTry >= BX_ACCOUNT_2FA_LOGIN_CODE_ATTEMPTS) {
                BxDolSession::getInstance()->unsetValue(self::SESSION);
                return MsgBox(_t('_sys_authenticator_invalid'));
            }
            $oForm->aInputs['app_code']['error'] = _t('_sys_authenticator_invalid');
        }

        $sSecret = $oApp->open($iId, $aPending['secret']);
        if ($sSecret === '')
            return MsgBox(_t('_sys_txt_access_denied'));

        $sUri = (new Google2FA())->getQRCodeUrl(parse_url(BX_DOL_URL_ROOT, PHP_URL_HOST), (string)$iId, $sSecret);
        $oWriter = new Writer(new ImageRenderer(new RendererStyle(240), new SvgImageBackEnd()));
        return $oTemplate->parseHtmlByName('authenticator_setup.html', [
            'qr' => base64_encode($oWriter->writeString($sUri)),
            'secret' => bx_html_attribute($sSecret),
        ]) . $oForm->getCode();
    }
}
