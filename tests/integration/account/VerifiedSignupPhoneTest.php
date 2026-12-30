<?php

use PHPUnit\Framework\Attributes\Group;

require_once __DIR__ . '/BxDolAccountMailTestCase.php';

#[Group('integration')]
class VerifiedSignupPhoneTest extends BxDolAccountMailTestCase
{
    private string $sPhone;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bxBecomeGuest();
        $this->sPhone = '+1555' . random_int(1000000, 9999999);
        $this->bxSetParamCache('sys_account_confirmation_type', BX_ACCOUNT_CONFIRMATION_EMAIL_OR_PHONE);
    }

    private function form(string $sEmailField, string $sEmail = '', string $sVerified = ''): BxTemplFormAccount
    {
        $oForm = $this->bxAccountForm('sys_account_create');
        $oForm->aInputs['phone'] = [
            'name' => 'phone', 'type' => 'text', 'required' => true,
            'checker' => ['func' => 'PhoneExist'], 'db' => ['pass' => 'Xss'],
        ];
        if ($sEmailField === 'hidden')
            unset($oForm->aInputs['email']);
        else
            $oForm->aInputs['email']['required'] = $sEmailField === 'required';

        $oForm->setVerifiedSignupPhone($sVerified ?: $this->sPhone);
        $_POST = [
            'name' => 'Verified phone', 'email' => $sEmail, 'phone' => $this->sPhone,
            'password' => 'UnaTest1a', 'do_publish' => '1',
        ];
        $oForm->initChecker();
        return $oForm;
    }

    public function testHiddenEmailCannotBePostedAndNoEmailIsSent(): void
    {
        $oForm = $this->form('hidden', 'unselected@example.org');
        $this->assertTrue($oForm->isSubmittedAndValid());
        $this->_iCreatedAccountId = (int)$oForm->insert(['email_confirmed' => 0]);
        $this->assertGreaterThan(0, $this->_iCreatedAccountId);
        $oAccount = BxDolAccount::getInstance($this->_iCreatedAccountId, true);
        $this->assertNull($oAccount->getInfo()['email']);
        $this->assertSame('', $oAccount->getEmail());
        $this->assertSame(0, BxDolAccountQuery::getInstance()->getIdByEmail($oAccount->getEmail()));
        $this->assertSame(0, BxDolAccountQuery::getInstance()->getIdByEmail(null));
        $this->assertSame($this->sPhone, $oAccount->getInfo()['phone']);
        $this->assertFalse($oAccount->isConfirmedPhone(), 'Only the provider confirms the phone after comparing the stored contact.');
        $this->assertFalse($oAccount->sendConfirmationEmail());
        $this->assertFalse($oAccount->sendWelcomeEmail());
        $this->assertFalse($oAccount->sendResetPasswordEmail());
        $this->assertFalse($oAccount->sendAccountDeletedEmail());
        $this->assertSame([], BxTestRecordMailAlertsResponse::$aSent);
    }

    public function testPhoneOnlyAccountAppearsInAdministrationAndDigestWithoutEmptyMailLink(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_accounts'))
            $this->markTestSkipped('Accounts is not installed.');

        $oForm = $this->form('hidden');
        $this->assertTrue($oForm->isSubmittedAndValid());
        $this->_iCreatedAccountId = (int)$oForm->insert();
        $this->assertGreaterThan(0, $this->_iCreatedAccountId);
        $oAccount = BxDolAccount::getInstance($this->_iCreatedAccountId, true);
        $this->assertTrue($oAccount->updatePhoneConfirmed(true));
        $iProfile = BxDolProfile::add(BX_PROFILE_ACTION_MANUAL, $this->_iCreatedAccountId, $this->_iCreatedAccountId, BX_PROFILE_STATUS_ACTIVE, 'system');
        $this->assertGreaterThan(0, $iProfile);
        $oDb = BxDolDb::getInstance();
        $oDb->query('UPDATE `sys_accounts` SET `added` = :added, `profile_id` = :profile WHERE `id` = :id',
            ['added' => time() - 60, 'profile' => $iProfile, 'id' => $this->_iCreatedAccountId]);
        $oDb->cleanMemoryAll();
        $this->bxLoginAsAdmin();
        $oGrid = clone BxDolGrid::getObjectInstance('bx_accounts_administration');
        $aRows = (new ReflectionMethod($oGrid, '_getDataSql'))->invoke($oGrid, '', 'id', 'DESC', 0, 100);
        $this->assertContains($this->_iCreatedAccountId, array_map('intval', array_column($aRows, 'id')));
        $this->assertNotContains('', array_column($aRows, 'email'), 'The built-in robot stays hidden.');

        $oCron = new BxDolCronAccount();
        (new ReflectionMethod($oCron, 'processNewlyJoined'))->invoke($oCron);
        $aParams = (new ReflectionProperty($oCron, '_aParseParams'))->getValue($oCron);
        $sDigest = $aParams['account_output'] ?? '';
        $this->assertStringContainsString('Verified phone', $sDigest);
        $this->assertStringNotContainsString('href="mailto:"', $sDigest);
        $this->assertStringNotContainsString($this->sPhone, $sDigest);
    }

    public function testOptionalEmailMayBeOmitted(): void
    {
        $oForm = $this->form('optional');
        $this->assertTrue($oForm->isSubmittedAndValid());
        $this->_iCreatedAccountId = (int)$oForm->insert();
        $this->assertGreaterThan(0, $this->_iCreatedAccountId);
        $this->assertNull(BxDolAccountQuery::getInstance()->getInfoById($this->_iCreatedAccountId)['email']);
    }

    public function testRequiredAndMalformedEmailRemainInvalid(): void
    {
        $this->assertFalse($this->form('required')->isSubmittedAndValid());
        $this->assertFalse($this->form('optional', 'invalid')->isSubmittedAndValid());
    }

    public function testPhoneAndCurrentConfirmationPolicyMustStillMatch(): void
    {
        $this->assertFalse($this->form('hidden', '', $this->sPhone . '2')->insert());
        $oForm = $this->form('hidden');
        $this->bxSetParamCache('sys_account_confirmation_type', BX_ACCOUNT_CONFIRMATION_EMAIL_PHONE);
        $this->assertFalse($oForm->insert());
    }
}
