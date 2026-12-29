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
