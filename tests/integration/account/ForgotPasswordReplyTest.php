<?php

use PHPUnit\Framework\Attributes\Group;

require_once __DIR__ . '/BxDolAccountMailTestCase.php';

/**
 * Forgot password replies the same whether an account uses the email or not, so nobody can test
 * which addresses have accounts. Only an account's own address gets the letter.
 */
#[Group('integration')]
class ForgotPasswordReplyTest extends BxDolAccountMailTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->bxSetParamCache('sys_account_confirmation_type', BX_ACCOUNT_CONFIRMATION_EMAIL);
        $this->bxBecomeGuest();
    }

    protected function tearDown(): void
    {
        unset($_GET['key']);
        BxDolForm::unSetObjectInstance('sys_forgot_password', 'sys_forgot_password');
        BxDolForm::unSetObjectInstance('sys_forgot_password', 'sys_forgot_password_reset');
        parent::tearDown();
    }

    private function bxSubmitForgot(string $sEmail): string
    {
        BxDolForm::unSetObjectInstance('sys_forgot_password', 'sys_forgot_password');
        $oForm = BxDolForm::getObjectInstance('sys_forgot_password', 'sys_forgot_password');
        $this->assertInstanceOf(BxDolForm::class, $oForm);
        $oForm->aParams['csrf']['disable'] = true;
        unset($oForm->aInputs['captcha']);

        $_POST = ['email' => $sEmail, 'do_submit' => '1'];
        $mixed = (new BxTemplServiceAccount())->serviceForgotPassword();
        $this->assertIsString($mixed);

        return $mixed;
    }

    public function testUnknownAndKnownEmailsGetTheSameReply(): void
    {
        $a = $this->bxCreateLifecycleAccount('Forgot Password');
        $this->bxBecomeGuest();
        BxTestRecordMailAlertsResponse::$aSent = [];

        $sUnknown = 'nobody-' . bin2hex(random_bytes(4)) . '@example.com';
        $sReplyUnknown = $this->bxSubmitForgot($sUnknown);
        $sReplyKnown = $this->bxSubmitForgot($a['email']);

        $sNeutral = _t('_sys_txt_forgot_pasword_check_email');
        $this->assertStringContainsString($sNeutral, $sReplyUnknown);
        $this->assertStringContainsString($sNeutral, $sReplyKnown);
        $this->assertStringNotContainsString(_t('_sys_form_forgot_password_email_not_recognized'), $sReplyUnknown);

        $this->assertCount(0, $this->bxMailsTo($sUnknown));
        $aToAccount = $this->bxMailsTo($a['email']);
        $this->assertCount(1, $aToAccount, 'The account gets the reset link.');
        $this->assertSame($this->bxTemplateSubject('t_Forgot'), $aToAccount[0]['subject']);
    }

    public function testMalformedEmailIsStillRejected(): void
    {
        $sReply = $this->bxSubmitForgot('not an email');
        $this->assertStringNotContainsString(_t('_sys_txt_forgot_pasword_check_email'), $sReply);
        $this->assertCount(0, BxTestRecordMailAlertsResponse::$aSent);
    }

    public function testPendingEmailDoesNotRecoverThePassword(): void
    {
        $a = $this->bxCreateLifecycleAccount('Forgot Password');
        $a['account']->updateEmailConfirmed(true, false);
        $sNew = 'lifecycle-' . bin2hex(random_bytes(4)) . '-new@example.com';
        $this->_aCreatedEmails[] = $sNew;
        $this->assertTrue(BxDolAccount::getInstance($a['id'], true)->requestEmailChange($sNew));
        $this->bxBecomeGuest();
        BxTestRecordMailAlertsResponse::$aSent = [];

        $this->bxSubmitForgot($sNew);

        $this->assertCount(0, BxTestRecordMailAlertsResponse::$aSent, 'An address waiting for its confirmation gets no reset link.');
    }

    private function bxSubmitReset(string $sEmail, string $sPassword): string
    {
        $sKey = bx_get_reset_password_key($sEmail);
        $this->assertNotEmpty($sKey);

        BxDolForm::unSetObjectInstance('sys_forgot_password', 'sys_forgot_password_reset');
        $oForm = BxDolForm::getObjectInstance('sys_forgot_password', 'sys_forgot_password_reset');
        $this->assertInstanceOf(BxDolForm::class, $oForm);
        $oForm->aParams['csrf']['disable'] = true;

        $_GET['key'] = $sKey;
        $_POST = ['key' => $sKey, 'password' => $sPassword, 'do_submit' => '1'];
        $mixed = (new BxTemplServiceAccount())->serviceForgotPassword();
        $this->assertIsString($mixed);

        return $mixed;
    }

    private function bxAssertPasswordWorks(string $sEmail, string $sPassword): void
    {
        BxDolAccount::getInstance($sEmail, true); // read the account again: the object keeps the old password
        $this->assertSame('', bx_check_password($sEmail, $sPassword));
    }

    public function testNewPasswordIsSavedAndOnlyAGuestGetsTheSignInForm(): void
    {
        $a = $this->bxCreateLifecycleAccount('Forgot Password');
        $this->assertTrue(isLogged());

        $sReply = $this->bxSubmitReset($a['email'], 'UnaTest2b');
        $this->assertStringContainsString(_t('_sys_txt_reset_pasword_success'), $sReply);
        $this->assertStringNotContainsString('name="Password"', $sReply, 'A signed-in member gets no sign-in form.');
        $this->assertStringNotContainsString('setTimeout', $sReply, 'The message stays: nothing is under it.');
        $this->bxAssertPasswordWorks($a['email'], 'UnaTest2b');

        $this->bxBecomeGuest();
        $sReply = $this->bxSubmitReset($a['email'], 'UnaTest3c');
        $this->assertStringContainsString(_t('_sys_txt_reset_pasword_success'), $sReply);
        $this->assertStringContainsString('name="Password"', $sReply);
        $this->bxAssertPasswordWorks($a['email'], 'UnaTest3c');
    }
}
