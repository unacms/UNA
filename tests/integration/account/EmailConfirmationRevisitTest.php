<?php

use PHPUnit\Framework\Attributes\Group;

require_once __DIR__ . '/BxDolAccountMailTestCase.php';

/**
 * Revisiting an email confirmation link or re-submitting a consumed code when the signed-in
 * account's email is already confirmed reports an info state rather than a generic error,
 * while guests, unconfirmed accounts, and pending email changes still receive the error.
 */
#[Group('integration')]
class EmailConfirmationRevisitTest extends BxDolAccountMailTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->bxSetParamCache('sys_account_confirmation_type', BX_ACCOUNT_CONFIRMATION_EMAIL);
    }

    protected function tearDown(): void
    {
        unset($_GET['code'], $_GET['api'], $_GET['resend']);
        parent::tearDown();
    }

    private function bxCodeFrom(array $aMail): string
    {
        $this->assertSame(1, preg_match('/[?&]code=(\d+)/', $aMail['body'], $m), 'The confirmation letter should have the link with the code.');

        return $m[1];
    }

    public function testLoggedInConfirmedAccountRevisitingConsumedCodeGetsAlreadyConfirmed(): void
    {
        $a = $this->bxCreateLifecycleAccount('Confirm Revisit');
        $aMails = $this->bxMailsTo($a['email']);
        $this->assertCount(1, $aMails);
        $sCode = $this->bxCodeFrom($aMails[0]);

        // First confirmation succeeds and consumes the key.
        $this->assertTrue((new BxTemplServiceAccount())->serviceConfirmEmail($sCode));
        $this->assertTrue(BxDolAccount::getInstance($a['id'], true)->isConfirmedEmail());

        // Classic site revisit of /confirm-email?code=<used> shows already-confirmed info, not an error.
        $_GET['code'] = $sCode;
        $sSiteHtml = (new BxTemplServiceAccount())->serviceEmailConfirmation();
        $this->assertIsString($sSiteHtml);
        $this->assertStringContainsString(_t('_sys_txt_confirm_email_already_confirmed'), $sSiteHtml);
        $this->assertStringNotContainsString(_t('_sys_txt_confirm_email_error_occured'), $sSiteHtml);

        // API revisit of /confirm-email?code=<used> returns an info msg block with already_confirmed.
        $_GET['api'] = 1;
        $aApiBlocks = (new BxTemplServiceAccount())->serviceEmailConfirmation();
        $this->assertIsArray($aApiBlocks);
        $this->assertSame('msg', $aApiBlocks[0]['type'] ?? null);
        $this->assertSame(_t('_sys_txt_confirm_email_already_confirmed'), $aApiBlocks[0]['data'] ?? null);
        $this->assertSame('info', $aApiBlocks[0]['msg_type'] ?? null);
        $this->assertTrue($aApiBlocks[0]['already_confirmed'] ?? false);

        // Direct API call to serviceConfirmEmail with the consumed code returns the same already-confirmed block.
        $aConfirmBlocks = (new BxTemplServiceAccount())->serviceConfirmEmail($sCode);
        $this->assertIsArray($aConfirmBlocks);
        $this->assertSame(_t('_sys_txt_confirm_email_already_confirmed'), $aConfirmBlocks[0]['data'] ?? null);
        $this->assertTrue($aConfirmBlocks[0]['already_confirmed'] ?? false);
    }

    public function testLoggedInConfirmedAccountClickingOlderResentLinkGetsAlreadyConfirmed(): void
    {
        $a = $this->bxCreateLifecycleAccount('Confirm Resent Link');
        $sFirstCode = $this->bxCodeFrom($this->bxMailsTo($a['email'])[0]);

        // Resend creates a second key while the first key still exists in sys_keys.
        $a['account']->sendConfirmationEmail();
        $aMails = $this->bxMailsTo($a['email']);
        $this->assertCount(2, $aMails);
        $sSecondCode = $this->bxCodeFrom($aMails[1]);
        $this->assertNotSame($sFirstCode, $sSecondCode);

        // Confirm using the second code, then click the older first link.
        $this->assertTrue((new BxTemplServiceAccount())->serviceConfirmEmail($sSecondCode));
        BxTestRecordMailAlertsResponse::$aSent = [];

        $_GET['api'] = 1;
        $_GET['code'] = $sFirstCode;
        $aApiBlocks = (new BxTemplServiceAccount())->serviceEmailConfirmation();
        $this->assertIsArray($aApiBlocks);
        $this->assertSame(_t('_sys_txt_confirm_email_already_confirmed'), $aApiBlocks[0]['data'] ?? null);
        $this->assertSame('info', $aApiBlocks[0]['msg_type'] ?? null);
        $this->assertTrue($aApiBlocks[0]['already_confirmed'] ?? false);
        $this->assertCount(0, $this->bxMailsTo($a['email']), 'Clicking an older link must not resend the welcome email.');

        $oKey = BxDolKey::getInstanceWithScope(BX_KEY_SCOPE_ACCOUNT_EMAIL_CONFIRM);
        $this->assertFalse($oKey->isKeyExists($sFirstCode), 'The stale key should be removed.');
    }

    public function testGuestWithConsumedOrInvalidCodeStillGetsErrorWithoutLeakingState(): void
    {
        $a = $this->bxCreateLifecycleAccount('Confirm Guest');
        $sCode = $this->bxCodeFrom($this->bxMailsTo($a['email'])[0]);
        $this->assertTrue((new BxTemplServiceAccount())->serviceConfirmEmail($sCode));

        // Sign out so the caller is an unauthenticated guest.
        $this->bxBecomeGuest();

        $_GET['code'] = $sCode;
        $sSiteHtml = (new BxTemplServiceAccount())->serviceEmailConfirmation();
        $this->assertIsString($sSiteHtml);
        $this->assertStringContainsString(_t('_sys_txt_confirm_email_error_occured'), $sSiteHtml);
        $this->assertStringNotContainsString(_t('_sys_txt_confirm_email_already_confirmed'), $sSiteHtml);

        $_GET['api'] = 1;
        $aApiBlocks = (new BxTemplServiceAccount())->serviceConfirmEmail($sCode);
        $this->assertIsArray($aApiBlocks);
        $this->assertSame(_t('_sys_txt_confirm_email_error_occured'), $aApiBlocks[0]['data'] ?? null);
        $this->assertArrayNotHasKey('already_confirmed', $aApiBlocks[0]);
    }

    public function testGuestClickingLeftoverKeyOfAlreadyConfirmedAccountDoesNotSignInOrLeak(): void
    {
        $a = $this->bxCreateLifecycleAccount('Confirm Guest Stale Key');
        $sFirstCode = $this->bxCodeFrom($this->bxMailsTo($a['email'])[0]);
        $a['account']->sendConfirmationEmail();
        $sSecondCode = $this->bxCodeFrom($this->bxMailsTo($a['email'])[1]);

        $this->assertTrue((new BxTemplServiceAccount())->serviceConfirmEmail($sSecondCode));
        $this->bxBecomeGuest();
        $this->assertFalse(isLogged());

        $_GET['api'] = 1;
        $aApiBlocks = (new BxTemplServiceAccount())->serviceConfirmEmail($sFirstCode);
        $this->assertIsArray($aApiBlocks);
        $this->assertSame(_t('_sys_txt_confirm_email_error_occured'), $aApiBlocks[0]['data'] ?? null);
        $this->assertArrayNotHasKey('already_confirmed', $aApiBlocks[0]);
        $this->assertFalse(isLogged(), 'A stale confirmation key must never auto-login a guest.');
    }

    public function testSignedInUnconfirmedAccountWithInvalidCodeGetsWrongCode(): void
    {
        $a = $this->bxCreateLifecycleAccount('Confirm Invalid');
        $this->assertFalse($a['account']->isConfirmedEmail());
        $this->assertTrue(isLogged());

        $_GET['api'] = 1;
        $aApiBlocks = (new BxTemplServiceAccount())->serviceConfirmEmail('000000');
        $this->assertIsArray($aApiBlocks);
        $this->assertSame(_t('_sys_txt_confirm_email_code_wrong'), $aApiBlocks[0]['data'] ?? null);
        $this->assertArrayNotHasKey('already_confirmed', $aApiBlocks[0]);
    }

    public function testConfirmedAccountWithPendingEmailChangeGetsWrongCodeForInvalidCode(): void
    {
        $a = $this->bxCreateLifecycleAccount('Confirm Pending Change');
        $a['account']->updateEmailConfirmed(true, false);
        $a['account'] = BxDolAccount::getInstance($a['id'], true);

        $sNewEmail = 'lifecycle-' . bin2hex(random_bytes(4)) . '-pending@example.com';
        $this->_aCreatedEmails[] = $sNewEmail;
        $this->bxSubmitEmailForm($a['id'], $sNewEmail, $a['password']);
        $this->assertSame($sNewEmail, BxDolAccount::getInstance($a['id'], true)->getEmailPending());

        $_GET['api'] = 1;
        $aApiBlocks = (new BxTemplServiceAccount())->serviceConfirmEmail('000000');
        $this->assertIsArray($aApiBlocks);
        $this->assertSame(_t('_sys_txt_confirm_email_code_wrong'), $aApiBlocks[0]['data'] ?? null);
        $this->assertArrayNotHasKey('already_confirmed', $aApiBlocks[0]);
    }

    public function testSignedInWrongCodeLinkShowsTheCodeFormAgain(): void
    {
        $a = $this->bxCreateLifecycleAccount('Confirm Wrong Link');
        $sFirstCode = $this->bxCodeFrom($this->bxMailsTo($a['email'])[0]);

        // a new letter invalidates the code of the first one
        $a['account']->sendConfirmationEmail();
        $oKey = BxDolKey::getInstanceWithScope(BX_KEY_SCOPE_ACCOUNT_EMAIL_CONFIRM);
        if ($oKey->isKeyExists($sFirstCode))
            $oKey->removeKey($sFirstCode);

        // the site: the message, the code field and the link to send it again, no "sign in" advice
        $_GET['code'] = $sFirstCode;
        $sSiteHtml = (new BxTemplServiceAccount())->serviceEmailConfirmation();
        $this->assertIsString($sSiteHtml);
        $this->assertStringContainsString(_t('_sys_txt_confirm_email_code_wrong'), $sSiteHtml);
        $this->assertStringNotContainsString(_t('_sys_txt_confirm_email_error_occured'), $sSiteHtml);
        $this->assertMatchesRegularExpression('/<input[^>]+name="code"/', $sSiteHtml);
        $this->assertStringContainsString('resend=1', $sSiteHtml);

        // the apps: the message, then the form
        $_GET['api'] = 1;
        $aApiBlocks = (new BxTemplServiceAccount())->serviceEmailConfirmation();
        $this->assertIsArray($aApiBlocks);
        $this->assertSame('msg', $aApiBlocks[0]['type'] ?? null);
        $this->assertSame(_t('_sys_txt_confirm_email_code_wrong'), $aApiBlocks[0]['data'] ?? null);
        $this->assertSame('form', $aApiBlocks[1]['type'] ?? null);

        $this->assertFalse(BxDolAccount::getInstance($a['id'], true)->isConfirmedEmail());
    }

    public function testTheNewCodeEnteredOnAWrongLinksPageConfirms(): void
    {
        $a = $this->bxCreateLifecycleAccount('Confirm After Wrong Link');
        $sFirstCode = $this->bxCodeFrom($this->bxMailsTo($a['email'])[0]);

        $a['account']->sendConfirmationEmail();
        $oKey = BxDolKey::getInstanceWithScope(BX_KEY_SCOPE_ACCOUNT_EMAIL_CONFIRM);
        if ($oKey->isKeyExists($sFirstCode))
            $oKey->removeKey($sFirstCode);
        $aMails = $this->bxMailsTo($a['email']);
        $sNewCode = $this->bxCodeFrom(end($aMails));
        $this->assertNotSame($sFirstCode, $sNewCode);

        // the wrong link's page posts its form to the page without the old code
        $_GET['code'] = $sFirstCode;
        $sSiteHtml = (new BxTemplServiceAccount())->serviceEmailConfirmation();
        $this->assertSame(1, preg_match('/<form[^>]+action="([^"]*)"/', $sSiteHtml, $m), 'The code form should be on the page.');
        $this->assertStringContainsString('confirm-email', $m[1]);
        $this->assertStringNotContainsString('code=', $m[1]);

        // posted where the old code is still in the address, the new code wins (the apps' answer: the site's ends the
        // request with its transition page)
        BxDolForm::unSetObjectInstance('sys_confirm_email', 'sys_confirm_email');
        $aPostBackup = $_POST;
        $_POST = ['code' => $sNewCode, 'do_submit' => '1'];
        $_GET['api'] = 1;
        try {
            $aApiBlocks = (new BxTemplServiceAccount())->serviceEmailConfirmation();
            $this->assertSame('redirect', $aApiBlocks[0]['type'] ?? null, json_encode($aApiBlocks));
        }
        finally {
            $_POST = $aPostBackup;
            BxDolForm::unSetObjectInstance('sys_confirm_email', 'sys_confirm_email');
        }

        $this->assertTrue(BxDolAccount::getInstance($a['id'], true)->isConfirmedEmail());
    }

    public function testSignedInWrongCodeInTheFormSaysWrongCode(): void
    {
        $this->bxCreateLifecycleAccount('Confirm Wrong Form');

        BxDolForm::unSetObjectInstance('sys_confirm_email', 'sys_confirm_email');
        $aPostBackup = $_POST;
        $_POST = ['code' => '000000', 'do_submit' => '1'];
        try {
            $sSiteHtml = (new BxTemplServiceAccount())->serviceEmailConfirmation();
        }
        finally {
            $_POST = $aPostBackup;
            BxDolForm::unSetObjectInstance('sys_confirm_email', 'sys_confirm_email');
        }

        $this->assertIsString($sSiteHtml);
        $this->assertStringContainsString(_t('_sys_txt_confirm_email_code_wrong'), $sSiteHtml);
        $this->assertStringNotContainsString('sign in', $sSiteHtml);
        $this->assertStringContainsString('resend=1', $sSiteHtml);
    }
}
