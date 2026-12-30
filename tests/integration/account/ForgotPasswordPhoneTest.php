<?php

use PHPUnit\Framework\Attributes\Group;

require_once __DIR__ . '/BxDolAccountMailTestCase.php';

class BxTestRecordRecoverySms extends BxDolAlertsResponse
{
    public static array $aSent = [];
    public static bool $bDelivered = true;

    public function response($oAlert)
    {
        self::$aSent[] = [$oAlert->aExtras['phone_number'], $oAlert->aExtras['sms_text']];
        $oAlert->aExtras['override_result'] = self::$bDelivered;
    }
}

#[Group('integration')]
class ForgotPasswordPhoneTest extends BxDolAccountMailTestCase
{
    private string $sPhone;
    private array $aKeys = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->sPhone = '+1555' . random_int(1000000, 9999999);
        BxTestRecordRecoverySms::$aSent = [];
        BxTestRecordRecoverySms::$bDelivered = true;
        $oProp = new ReflectionProperty(BxDolAlerts::class, '_aCacheData');
        $aCache = $oProp->getValue();
        $sId = 'phpunit_recovery_sms';
        $aCache['handlers'][$sId] = [
            'name' => $sId, 'class' => BxTestRecordRecoverySms::class,
            'file' => 'tests/integration/account/ForgotPasswordPhoneTest.php', 'service_call' => '', 'active' => 1,
        ];
        $aCache['alerts']['account']['before_forgot_password_send_sms'] = [$sId];
        $oProp->setValue(null, $aCache);
    }

    protected function tearDown(): void
    {
        foreach ($this->aKeys as $sKey)
            BxDolKey::getInstance()->removeKey($sKey);
        unset($_GET['key']);
        BxDolForm::unSetObjectInstance('sys_forgot_password', 'sys_forgot_password');
        BxDolForm::unSetObjectInstance('sys_forgot_password', 'sys_forgot_password_reset');
        parent::tearDown();
    }

    private function makeAccount(bool $bConfirmed = true): BxDolAccount
    {
        $a = $this->bxCreateLifecycleAccount();
        $this->assertTrue($a['account']->updatePhone($this->sPhone));
        if ($bConfirmed)
            $this->assertTrue($a['account']->updatePhoneConfirmed(true));
        $this->bxBecomeGuest();
        $this->bxSetParamCache('sys_account_confirmation_type', BX_ACCOUNT_CONFIRMATION_PHONE);
        return $a['account'];
    }

    private function submit(array $aPost): string
    {
        $sDisplay = isset($aPost['key']) ? 'sys_forgot_password_reset' : 'sys_forgot_password';
        BxDolForm::unSetObjectInstance('sys_forgot_password', $sDisplay);
        $oForm = BxDolForm::getObjectInstance('sys_forgot_password', $sDisplay);
        $oForm->aParams['csrf']['disable'] = true;
        unset($oForm->aInputs['captcha']);
        if (isset($aPost['key']))
            $_GET['key'] = $aPost['key'];

        $_POST = $aPost;
        return (new BxTemplServiceAccount())->serviceForgotPassword();
    }

    private function requestKey(): string
    {
        $sReply = $this->submit(['phone' => $this->sPhone, 'do_send' => '1']);
        $this->assertCount(1, BxTestRecordRecoverySms::$aSent);
        [$sPhone, $sText] = BxTestRecordRecoverySms::$aSent[0];
        $this->assertSame($this->sPhone, $sPhone);
        $this->assertSame(1, preg_match('/[?&]key=([a-zA-Z0-9]+)/', html_entity_decode($sText), $aMatches));
        $this->aKeys[] = $aMatches[1];
        $this->assertStringContainsString(_t('_sys_txt_forgot_pasword_check_phone'), $sReply);
        return $aMatches[1];
    }

    public function testConfirmedPhoneKeyIsIndependentOfEmailAndWorksOnlyOnce(): void
    {
        $oAccount = $this->makeAccount();
        $sKey = $this->requestKey();
        $aData = BxDolKey::getInstance()->getKeyData($sKey);
        $this->assertArrayNotHasKey('email', $aData);
        $this->assertSame($this->sPhone, $aData['phone']);
        $this->assertSame($oAccount->id(), $aData['reset_account_id']);
        $oQuery = BxDolAccountQuery::getInstance();
        $sNewEmail = 'recovery-' . bin2hex(random_bytes(5)) . '@example.com';
        $this->_aCreatedEmails[] = $sNewEmail;
        $this->assertNotFalse($oQuery->updateEmailPending($sNewEmail, $oAccount->id()));
        $this->assertTrue($oQuery->applyEmailPending($sNewEmail, $oAccount->id()));

        $aPost = ['key' => $sKey, 'password' => 'UnaTest2b', 'do_submit' => '1'];
        $this->assertStringContainsString(_t('_sys_txt_reset_pasword_success'), $this->submit($aPost));
        BxDolAccount::getInstance($oAccount->id(), true);
        $this->assertSame('', bx_check_password($this->sPhone, 'UnaTest2b'));
        $this->assertStringNotContainsString(_t('_sys_txt_reset_pasword_success'), $this->submit($aPost));
    }

    public function testUnconfirmedPhoneHasTheSameReplyAsUnknownAndGetsNoSms(): void
    {
        $this->makeAccount(false);
        $sReply = $this->submit(['phone' => $this->sPhone, 'do_send' => '1']);
        $this->assertStringContainsString(_t('_sys_txt_forgot_pasword_check_phone'), $sReply);
        $sUnknown = $this->submit(['phone' => $this->sPhone . '0', 'do_send' => '1']);
        $this->assertSame(trim(strip_tags($sReply)), trim(strip_tags($sUnknown)));
        $this->assertSame([], BxTestRecordRecoverySms::$aSent);
    }

    public function testApiResetEmailOpensTheWebFormAndGeneralCodesAreRejected(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_api'))
            $this->markTestSkipped('The API module is not installed.');

        $oApi = BxDolModule::getInstance('bx_api');
        $oAccount = $this->makeAccount();
        $sEmail = $oAccount->getEmail();
        $this->bxSetParamCache('sys_account_confirmation_type', BX_ACCOUNT_CONFIRMATION_EMAIL);
        $oAccount->updateEmailConfirmed(true);
        BxTestRecordMailAlertsResponse::$aSent = [];
        $_POST = ['email' => $sEmail];
        $this->assertSame(200, $oApi->serviceResetPasswordSendRequest()['code']);
        $aMail = $this->bxMailsTo($sEmail);
        $this->assertCount(1, $aMail);
        $this->assertSame(1, preg_match('/[?&]key=([a-zA-Z0-9]+)/', html_entity_decode($aMail[0]['body']), $aMatches));
        $this->aKeys[] = $sKey = $aMatches[1];
        $sReply = $this->submit(['key' => $sKey, 'password' => 'UnaTest2b', 'do_submit' => '1']);
        $this->assertStringContainsString(_t('_sys_txt_reset_pasword_success'), $sReply);
        $_POST = ['code' => $sKey, 'email' => $sEmail];
        $this->assertSame(404, $oApi->serviceResetPasswordCheckCode()['code']);

        $this->aKeys[] = $sOther = BxDolKey::getInstance()->getNewKey(['email' => $sEmail]);
        $_POST = ['code' => $sOther, 'email' => $sEmail];
        $this->assertSame(404, $oApi->serviceResetPasswordCheckCode()['code']);
        $this->assertTrue(BxDolKey::getInstance()->isKeyExists($sOther));

        $this->aKeys[] = $sScoped = bx_get_reset_password_key($sEmail);
        $_POST = ['code' => $sScoped, 'email' => $sEmail];
        $this->assertSame(200, $oApi->serviceResetPasswordCheckCode()['code']);
        $this->assertSame(404, $oApi->serviceResetPasswordCheckCode()['code']);
    }

    public function testReplacementInvalidatesThePreviouslyDeliveredLink(): void
    {
        $oAccount = $this->makeAccount();
        $sKey = $this->requestKey();
        $this->assertTrue($oAccount->updatePhone($this->sPhone . '1'));
        $this->assertTrue($oAccount->updatePhoneConfirmed(true));
        $sReply = $this->submit(['key' => $sKey, 'password' => 'UnaTest2b', 'do_submit' => '1']);
        $sUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=forgot-password'));
        $this->assertStringContainsString(_t('_sys_txt_reset_pasword_error_invalid_key', $sUrl), $sReply);
        $this->assertFalse(BxDolKey::getInstance()->isKeyExists($sKey));
    }

    public function testStudioCanTurnOffPhoneRecoveryBeforeTheLinkIsUsed(): void
    {
        $this->makeAccount();
        $this->bxSetParamCache('sys_account_confirmation_type', BX_ACCOUNT_CONFIRMATION_EMAIL_OR_PHONE);
        $sKey = $this->requestKey();
        $this->bxSetParamCache('sys_account_confirmation_type', BX_ACCOUNT_CONFIRMATION_EMAIL);
        $sReply = $this->submit(['key' => $sKey, 'password' => 'UnaTest2b', 'do_submit' => '1']);
        $sUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=forgot-password'));
        $this->assertStringContainsString(_t('_sys_txt_reset_pasword_error_invalid_key', $sUrl), $sReply);
        $this->assertFalse(BxDolKey::getInstance()->isKeyExists($sKey));
    }

    public function testFailedDeliveryDiscardsTheLink(): void
    {
        $this->makeAccount();
        BxTestRecordRecoverySms::$bDelivered = false;
        $sKey = $this->requestKey();
        $this->assertFalse(BxDolKey::getInstance()->isKeyExists($sKey));
    }

    public function testOnlyLatestLinkWorksWithinTheSendLimit(): void
    {
        $oAccount = $this->makeAccount();
        for ($i = 0; $i < BX_ACCOUNT_SMS_SENDS_LIMIT; ++$i) {
            BxTestRecordRecoverySms::$aSent = [];
            $sKey = $this->requestKey();
        }
        BxTestRecordRecoverySms::$aSent = [];
        $sReply = $this->submit(['phone' => $this->sPhone, 'do_send' => '1']);
        $this->assertStringContainsString(_t('_sys_txt_forgot_pasword_check_phone'), $sReply);
        $this->assertSame([], BxTestRecordRecoverySms::$aSent);
        $this->assertFalse(BxDolKey::getInstance()->isKeyExists($this->aKeys[0]));
        $this->assertTrue(BxDolKey::getInstance()->isKeyExists($sKey));
        $this->assertTrue(bx_sms_code_send_allowed($oAccount->id(), $this->sPhone), 'Sign-in can still send a code.');
    }
}
