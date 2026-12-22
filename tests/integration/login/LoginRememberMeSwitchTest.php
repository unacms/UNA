<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * When a site shows the "Remember me" switch on the sign-in form, it starts on; a member who turns it off
 * keeps it off, also when the sign-in fails and the form comes back.
 */
#[Group('integration')]
class LoginRememberMeSwitchTest extends BxDolIntegrationTestCase
{
    private $_mActiveBackup = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bxBecomeGuest();

        $oDb = BxDolDb::getInstance();
        $this->_mActiveBackup = $oDb->getOne("SELECT `active` FROM `sys_form_display_inputs` WHERE `display_name` = 'sys_login' AND `input_name` = 'rememberMe'");
        if ($this->_mActiveBackup === false || $this->_mActiveBackup === null)
            $this->markTestSkipped('The sign-in form has no "Remember me" switch on this site.');

        $oDb->query("UPDATE `sys_form_display_inputs` SET `active` = 1 WHERE `display_name` = 'sys_login' AND `input_name` = 'rememberMe'");
    }

    protected function tearDown(): void
    {
        if ($this->_mActiveBackup !== false && $this->_mActiveBackup !== null)
            BxDolDb::getInstance()->query("UPDATE `sys_form_display_inputs` SET `active` = :active WHERE `display_name` = 'sys_login' AND `input_name` = 'rememberMe'", ['active' => (int)$this->_mActiveBackup]);

        BxDolForm::unSetObjectInstance('sys_login', 'sys_login');
        $_POST = [];

        parent::tearDown();
    }

    public function testSwitchStartsOn(): void
    {
        $_POST = [];
        BxDolForm::unSetObjectInstance('sys_login', 'sys_login');
        $oForm = BxDolForm::getObjectInstance('sys_login', 'sys_login');
        $oForm->initChecker();

        $this->assertFalse($oForm->isSubmitted());
        $this->assertArrayHasKey('rememberMe', $oForm->aInputs);
        $this->assertNotEmpty($oForm->aInputs['rememberMe']['checked'], 'The switch is on before the member touches it.');
    }

    public function testSwitchTurnedOffStaysOffAfterFailedSignIn(): void
    {
        // An unchecked switch sends nothing.
        $oForm = $this->bxSubmitLoginForm($this->bxTestEmail(), 'not-the-password-' . mt_rand());

        $this->assertTrue($oForm->isSubmitted());
        $this->assertFalse($oForm->isSubmittedAndValid());
        $this->assertEmpty($oForm->aInputs['rememberMe']['checked'], 'The form comes back with the switch off.');
        $this->assertFalse($oForm->getRememberMe());
    }

    public function testSwitchLeftOnIsRemembered(): void
    {
        BxDolForm::unSetObjectInstance('sys_login', 'sys_login');
        $_POST = [
            'ID' => $this->bxTestEmail(),
            'Password' => 'not-the-password-' . mt_rand(),
            'role' => (string)BX_DOL_ROLE_MEMBER,
            'rememberMe' => '1',
            'login' => '1',
        ];
        $oForm = BxDolForm::getObjectInstance('sys_login', 'sys_login');
        $oForm->aParams['csrf']['disable'] = true;
        $oForm->initChecker();

        $this->assertNotEmpty($oForm->aInputs['rememberMe']['checked']);
        $this->assertTrue($oForm->getRememberMe());
    }
}
