<?php

use PHPUnit\Framework\Attributes\Group;

require_once __DIR__ . '/BxDolAccountMailTestCase.php';

#[Group('integration')]
class SignupPhoneProofTest extends BxDolAccountMailTestCase
{
    private $proof;
    private $phone;
    private $server;
    private $originalSms;
    private $counterNames = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->bxBecomeGuest();
        $this->server = $_SERVER;
        $_SERVER['REMOTE_ADDR'] = '2001:db8::' . dechex(random_int(1, 65535)) . ':' . dechex(random_int(1, 65535));
        $this->phone = '+1555' . random_int(1000000, 9999999);
        $this->counterNames = ['signup:claim:' . $this->phone, 'signup:ip:' . getVisitorIP(), 'sms:phone:' . preg_replace('/\D/', '', $this->phone)];
        $this->originalSms = getParam('sys_sms_default');
        $this->bxSetParamCache('sys_account_confirmation_type', BX_ACCOUNT_CONFIRMATION_EMAIL_OR_PHONE);
        $this->proof = new class extends BxDolSignupPhone {
            public $messages = [];
            protected function deliver($phone, $code)
            {
                $this->messages[] = [$phone, $code];
                return true;
            }
        };
    }

    protected function tearDown(): void
    {
        $session = BxDolSession::getInstance();
        $state = $session->getValue('sys_signup_phone');
        foreach (['attempts', 'proof'] as $field)
            if (!empty($state[$field]))
                BxDolKey::getInstance()->removeKey($state[$field]);
        $session->unsetValue('sys_signup_phone');
        foreach ($this->counterNames as $name)
            BxDolKey::getInstance()->removeKey(get_mb_substr(hash_hmac('sha256', 'counter:' . $name, BX_DOL_SECRET), 0, 32));
        unset($GLOBALS['bxDolClasses']['BxDolSms!signup_test']);
        $this->bxSetParamCache('sys_sms_default', $this->originalSms);
        $_SERVER = $this->server;
        parent::tearDown();
    }

    public function testStudioAndProviderMustAllowPhoneOnly(): void
    {
        $form = $this->bxAccountForm('sys_account_create');
        $form->aInputs['phone'] = ['name' => 'phone'];
        $form->aInputs['email']['required'] = false;
        $this->bxSetParamCache('sys_sms_default', '');
        $this->assertFalse($this->proof->available($form));
        $GLOBALS['bxDolClasses']['BxDolSms!signup_test'] = $this->proof;
        $this->bxSetParamCache('sys_sms_default', 'signup_test');
        $this->assertTrue($this->proof->available($form));
        $form->aInputs['email']['required'] = true;
        $this->assertFalse($this->proof->available($form));
        unset($form->aInputs['email']);
        $this->assertTrue($this->proof->available($form));
        $this->bxSetParamCache('sys_account_confirmation_type', BX_ACCOUNT_CONFIRMATION_EMAIL_PHONE);
        $this->assertFalse($this->proof->available($form));
        $this->bxSetParamCache('sys_account_confirmation_type', BX_ACCOUNT_CONFIRMATION_PHONE);
        $this->assertTrue($this->proof->available($form));
        unset($form->aInputs['phone']);
        $this->assertFalse($this->proof->available($form));
    }

    public function testOnlyVerifiedNumberCanBeClaimedAndOnlyOnce(): void
    {
        $this->assertFalse($this->proof->send('local 555'));
        $this->assertTrue($this->proof->send($this->phone));
        $this->assertTrue($this->proof->hasCode());
        $this->assertFalse($this->proof->claim($this->phone));
        $this->assertFalse($this->proof->verify('00000000'));
        $this->assertSame('', $this->proof->verifiedPhone());
        $this->assertTrue($this->proof->verify($this->proof->messages[0][1]));
        $this->assertFalse($this->proof->verify($this->proof->messages[0][1]));
        $this->assertSame($this->phone, $this->proof->verifiedPhone());
        $this->assertFalse($this->proof->claim($this->phone . '1'));
        $session = BxDolSession::getInstance();
        $state = $session->getValue('sys_signup_phone');
        $this->assertTrue($this->proof->claim($this->phone));
        $this->assertSame('', $this->proof->verifiedPhone());
        $session->setValue('sys_signup_phone', $state);
        $this->assertFalse($this->proof->claim($this->phone));
    }

    public function testExpiredAndExhaustedCodesCannotBeUsed(): void
    {
        $this->assertTrue($this->proof->send($this->phone));
        for ($i = 0; $i < BX_ACCOUNT_2FA_LOGIN_CODE_ATTEMPTS; $i++)
            $this->assertFalse($this->proof->verify('00000000'));
        $this->assertFalse($this->proof->verify($this->proof->messages[0][1]));
        $this->assertTrue($this->proof->send($this->phone));
        $session = BxDolSession::getInstance();
        $state = $session->getValue('sys_signup_phone');
        $state['expires'] = time() - 1;
        $session->setValue('sys_signup_phone', $state);
        $this->assertFalse($this->proof->verify($this->proof->messages[1][1]));
        $this->assertFalse($this->proof->hasCode());
    }

    public function testDestinationSharesTheExistingSmsBudget(): void
    {
        $this->assertTrue($this->proof->send($this->phone));
        for ($i = 1; $i < BX_ACCOUNT_SMS_SENDS_LIMIT; $i++) {
            $account = random_int(1800000000, 1900000000);
            $this->counterNames[] = 'sms:account:' . $account;
            $this->assertTrue(bx_sms_code_send_allowed($account, $this->phone));
        }
        $this->assertFalse($this->proof->send($this->phone));
        $this->assertCount(1, $this->proof->messages);
    }

    public function testCompetingVerifiedSessionsCannotBothClaimTheNumber(): void
    {
        $session = BxDolSession::getInstance();
        $this->assertTrue($this->proof->send($this->phone));
        $this->assertTrue($this->proof->verify($this->proof->messages[0][1]));
        $other = $session->getValue('sys_signup_phone');
        $this->assertTrue($this->proof->send($this->phone));
        $this->assertTrue($this->proof->verify($this->proof->messages[1][1]));
        $this->assertTrue($this->proof->claim($this->phone));
        $session->setValue('sys_signup_phone', $other);
        $this->assertFalse($this->proof->claim($this->phone));
    }
}
