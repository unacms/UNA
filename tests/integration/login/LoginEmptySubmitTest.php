<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Submitting the login form with empty email and/or password returns clear
 * required-field errors instead of the generic `_sys_txt_error_occured` message.
 */
#[Group('integration')]
class LoginEmptySubmitTest extends BxDolIntegrationTestCase
{
    protected array $_aGetBackup = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->_aGetBackup = $_GET;
        $this->bxBecomeGuest();
    }

    protected function tearDown(): void
    {
        BxDolForm::unSetObjectInstance('sys_login', 'sys_login');
        $_GET = $this->_aGetBackup;

        parent::tearDown();
    }

    public function testEmptyEmailAndPasswordShowRequiredFieldErrors(): void
    {
        $oForm = $this->bxSubmitLoginForm('', '');

        $this->assertTrue($oForm->isSubmitted());
        $this->assertFalse($oForm->isSubmittedAndValid());
        $this->assertSame(_t('_sys_form_login_input_email_error_empty'), $oForm->aInputs['ID']['error'] ?? '');
        $this->assertSame(_t('_sys_form_login_input_password_error_empty'), $oForm->aInputs['Password']['error'] ?? '');
        $this->assertNotSame(_t('_sys_txt_error_occured'), $oForm->aInputs['ID']['error'] ?? '');
        $this->assertSame(_t('_sys_form_login_input_email_error_empty'), $oForm->getLoginError());
    }

    public function testWhitespaceEmailAndPasswordShowRequiredFieldErrors(): void
    {
        $oForm = $this->bxSubmitLoginForm('   ', " \t ");

        $this->assertTrue($oForm->isSubmitted());
        $this->assertFalse($oForm->isSubmittedAndValid());
        $this->assertSame(_t('_sys_form_login_input_email_error_empty'), $oForm->aInputs['ID']['error'] ?? '');
        $this->assertSame(_t('_sys_form_login_input_password_error_empty'), $oForm->aInputs['Password']['error'] ?? '');
    }

    public function testEmptyEmailOnlySetsEmailError(): void
    {
        $oForm = $this->bxSubmitLoginForm('', 'some-password');

        $this->assertTrue($oForm->isSubmitted());
        $this->assertFalse($oForm->isSubmittedAndValid());
        $this->assertSame(_t('_sys_form_login_input_email_error_empty'), $oForm->aInputs['ID']['error'] ?? '');
        $this->assertEmpty($oForm->aInputs['Password']['error'] ?? '');
    }

    public function testEmptyPasswordOnlySetsPasswordError(): void
    {
        $oForm = $this->bxSubmitLoginForm('user@example.com', '');

        $this->assertTrue($oForm->isSubmitted());
        $this->assertFalse($oForm->isSubmittedAndValid());
        $this->assertEmpty($oForm->aInputs['ID']['error'] ?? '');
        $this->assertSame(_t('_sys_form_login_input_password_error_empty'), $oForm->aInputs['Password']['error'] ?? '');
        $this->assertSame(_t('_sys_form_login_input_password_error_empty'), $oForm->getLoginError());
    }

    public function testApiEmptyLoginSubmitReturnsClearFieldErrors(): void
    {
        $_GET['api'] = 1;
        BxDolForm::unSetObjectInstance('sys_login', 'sys_login');
        $aInitial = BxDolService::call('system', 'login_form', [], 'TemplServiceLogin', true);
        $sCsrf = $aInitial[0]['data']['inputs']['csrf_token']['value'] ?? '';

        $_POST = [
            'role' => '1',
            'ID' => '',
            'Password' => '',
            'rememberMe' => '1',
            'login' => 'Sign in',
            'csrf_token' => $sCsrf,
        ];
        BxDolForm::unSetObjectInstance('sys_login', 'sys_login');

        $aReply = BxDolService::call('system', 'login_form', [], 'TemplServiceLogin', true);
        $this->assertIsArray($aReply);
        $this->assertSame('form', $aReply[0]['type'] ?? null);

        $aInputs = $aReply[0]['data']['inputs'] ?? [];
        $this->assertSame(_t('_sys_form_login_input_email_error_empty'), $aInputs['ID']['error'] ?? '');
        $this->assertSame(_t('_sys_form_login_input_password_error_empty'), $aInputs['Password']['error'] ?? '');
        $this->assertNotSame(_t('_sys_txt_error_occured'), $aInputs['ID']['error'] ?? '');
    }
}
