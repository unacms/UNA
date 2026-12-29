<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The forgot-password block in the API: on the page it carries the hint the site shows above
 * the form as its description; the form's own request url gets the blocks alone.
 */
#[Group('integration')]
class ForgotPasswordApiTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $_GET['api'] = 1;
    }

    protected function tearDown(): void
    {
        BxDolPage::unsetBlockProcessing();
        unset($_GET['api'], $_GET['i'], $_GET['key']);
        BxDolForm::unSetObjectInstance('sys_forgot_password', 'sys_forgot_password');
        BxDolForm::unSetObjectInstance('sys_forgot_password', 'sys_forgot_password_reset');

        parent::tearDown();
    }

    public function testPageBlockCarriesTheHintAsDescription(): void
    {
        BxDolPage::setBlockProcessing(['id' => 1, 'object' => 'sys_forgot_password']);

        $aResult = (new BxTemplServiceAccount())->serviceForgotPassword();

        $this->assertIsArray($aResult);
        $this->assertSame(_t($this->bxHintKey()), $aResult['description'] ?? null);
        $this->assertSame('form', $aResult['content'][0]['type'] ?? null);
    }

    public function testRequestUrlGetsTheBlocksAlone(): void
    {
        $aResult = (new BxTemplServiceAccount())->serviceForgotPassword();

        $this->assertIsArray($aResult);
        $this->assertArrayNotHasKey('description', $aResult);
        $this->assertSame('form', $aResult[0]['type'] ?? null, 'A form posted to its request url reads the blocks as before.');
    }

    public function testEmptyResetKeyShowsForgotPasswordForm(): void
    {
        foreach (['', '   '] as $sEmptyKey) {
            $_GET['key'] = $sEmptyKey;
            BxDolForm::unSetObjectInstance('sys_forgot_password', 'sys_forgot_password');

            $aResult = (new BxTemplServiceAccount())->serviceForgotPassword();

            $this->assertIsArray($aResult);
            $this->assertSame('form', $aResult[0]['type'] ?? null);
            $this->assertSame('sys_forgot_password', $aResult[0]['data']['params']['display'] ?? null);
        }
        unset($_GET['key']);
    }

    public function testResetLinkWorksForASignedInMember(): void
    {
        $this->bxLoginAsUser();
        $_GET['i'] = 'forgot-password';
        $_GET['key'] = 'a-key-from-the-letter';

        $aResult = (new BxTemplServiceAccount())->serviceForgotPassword();

        $this->assertIsArray($aResult);
        $this->assertSame('form', $aResult[0]['type'] ?? null, 'The link opens the new password form, not the home page.');
        $this->assertSame('sys_forgot_password_reset', $aResult[0]['data']['params']['display'] ?? null);
    }

    public function testSignedInMemberWithoutAKeyGoesToTheHomePage(): void
    {
        $this->bxLoginAsUser();
        $_GET['i'] = 'forgot-password';

        $aResult = (new BxTemplServiceAccount())->serviceForgotPassword();

        $this->assertIsArray($aResult);
        $this->assertSame('redirect', $aResult[0]['type'] ?? null);
        $this->assertSame('/', $aResult[0]['data']['uri'] ?? null);
    }

    /**
     * The same choice the service makes from the email and phone confirmation settings.
     */
    private function bxHintKey(): string
    {
        if (!BxDolAccount::isNeedConfirmPhone())
            return '_sys_txt_forgot_pasword_desc';

        return BxDolAccount::isNeedConfirmEmail() ? '_sys_txt_forgot_pasword_by_both_desc' : '_sys_txt_forgot_pasword_by_phone_desc';
    }
}
