<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class RegistrationHoneypotTest extends BxDolAccountTestCase
{
    public function testOnlyTheEnabledWebSignUpFormGetsTheExtraField(): void
    {
        $sOld = getParam('sys_account_signup_honeypot');
        try {
            $this->bxSetParamCache('sys_account_signup_honeypot', '');
            $this->assertStringNotContainsString('bx_signup_check', $this->bxAccountForm('sys_account_create')->getCode());
            $this->bxSetParamCache('sys_account_signup_honeypot', 'on');
            $oForm = $this->bxAccountForm('sys_account_create');
            $this->assertStringContainsString('name="bx_signup_check"', $oForm->getCode());
            $sId = bx_html_attribute($oForm->getId() . '_signup_check');
            $this->assertStringContainsString('for="' . $sId . '"', $oForm->getCode());
            $this->assertStringContainsString('id="' . $sId . '"', $oForm->getCode());
            $this->assertSame(1, substr_count($oForm->getCode(), 'name="bx_signup_check"'));
            $this->assertArrayNotHasKey('bx_signup_check', $oForm->aInputs);
            $this->assertStringNotContainsString('bx_signup_check', $this->bxAccountForm('sys_account_settings_info')->getCode());
        } finally {
            $this->bxSetParamCache('sys_account_signup_honeypot', $sOld);
        }
    }

    public function testRejectsFilledFieldsButLeavesOrdinarySubmissionsAlone(): void
    {
        $sOld = getParam('sys_account_signup_honeypot');
        $aOldPost = $_POST;
        try {
            foreach([['on', null, true], ['on', '', true], ['on', '0', false], ['on', ['filled'], false], ['on', 'filled', false], ['', 'filled', true]] as [$sSetting, $mixedInput, $bValid]) {
                $this->bxSetParamCache('sys_account_signup_honeypot', $sSetting);
                $oForm = $this->bxAccountForm('sys_account_create');
                $_POST = ['name' => 'Join test', 'email' => 'join-' . bin2hex(random_bytes(4)) . '@example.com', 'password' => 'UnaTest1a', 'do_publish' => '1'];
                if($mixedInput !== null) {
                    $_POST['bx_signup_check'] = $mixedInput;
                }
                $oForm->initChecker();
                $this->assertSame($bValid, $oForm->isSubmittedAndValid());
                if(!$bValid) {
                    $this->assertStringContainsString(_t('_sys_spam_detected'), $oForm->getCode());
                }
            }
        } finally {
            $_POST = $aOldPost;
            $this->bxSetParamCache('sys_account_signup_honeypot', $sOld);
        }
    }
}
