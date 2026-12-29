<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class AccountTwoFactorTest extends BxDolIntegrationTestCase
{
    private const DISPLAY = 'sys_account_settings_two_factor';
    private const PHONE = '+15550150723';
    private const MODE = 'sys_account_activation_2fa_enable';
    private const SESSION = 'account_two_factor_settings';

    private array $accounts = [];
    private array $params;
    private BxBaseAccountTwoFactor $settings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->params = (new ReflectionProperty(BxDolDb::class, '_aParams'))->getValue();
        foreach (['user', 'admin'] as $kind) {
            $this->accounts[$kind] = BxDolDb::getInstance()->getRow(
                'SELECT `id`, `phone`, `phone_confirmed`, `two_factor` FROM `sys_accounts` WHERE `id` = :id',
                ['id' => $this->bxAccount($kind)->id()]
            );
        }
        $this->configure([self::MODE => 'account', 'sys_sms_default' => 'phpunit',
            'sys_account_activation_2fa_lifetime' => '0', 'sys_security_form_token_enable' => 'on']);
        $this->settings = new class extends BxBaseAccountTwoFactor {
            public string $code = '';
            public string $phone = '';
            protected function send(string $sPhone, string $sCode): bool
            {
                $this->phone = $sPhone;
                $this->code = $sCode;
                return true;
            }
        };
        $this->change('user', self::PHONE, 1, 0);
        $this->change('admin', '', 0, 0);
        $this->resetCounters();
        $this->bxLoginAsUser();
    }

    private function configure(array $changes): void
    {
        $cache = new ReflectionProperty(BxDolDb::class, '_aParams');
        $cache->setValue(null, array_replace($cache->getValue(), $changes));
    }

    private function resetCounters(): void
    {
        foreach (['account:' . $this->accounts['user']['id'], 'account:' . $this->accounts['admin']['id'], 'phone:15550150723', 'phone:15550150724'] as $key)
            (new BxDolKeyQuery())->remove(substr(hash_hmac('sha256', 'counter:sms:' . $key, BX_DOL_SECRET), 0, 32));
    }

    protected function tearDown(): void
    {
        unset($_GET['manage_id']);
        $_POST = [];
        BxDolForm::unSetObjectInstance('sys_account', self::DISPLAY);
        BxDolSession::getInstance()->unsetValue(self::SESSION);
        BxBaseServiceLogin::reset2faLogin();
        $this->bxBecomeGuest();
        if (count($this->accounts) === 2)
            $this->resetCounters();
        foreach ($this->accounts as $row)
            $this->write($row);
        if (isset($this->params))
            (new ReflectionProperty(BxDolDb::class, '_aParams'))->setValue(null, $this->params);
        parent::tearDown();
    }

    private function write(array $row): void
    {
        BxDolDb::getInstance()->query('UPDATE `sys_accounts` SET `phone` = :phone, `phone_confirmed` = :phone_confirmed, `two_factor` = :two_factor WHERE `id` = :id', $row);
        BxDolDb::getInstance()->cleanMemoryAll();
        BxDolAccount::getInstance((int)$row['id'], true);
    }

    private function change(string $kind, string $phone, int $confirmed, int $policy): void
    {
        $this->write(['id' => $this->accounts[$kind]['id'], 'phone' => $phone, 'phone_confirmed' => $confirmed, 'two_factor' => $policy]);
    }

    private function state(): int
    {
        return (int)BxDolDb::getInstance()->getOne('SELECT `two_factor` FROM `sys_accounts` WHERE `id` = :id', ['id' => $this->accounts['user']['id']]);
    }

    private function submit(array $post): string
    {
        BxDolForm::unSetObjectInstance('sys_account', self::DISPLAY);
        $_POST = $post + ['csrf_token' => BxDolForm::getCsrfToken()];
        try {
            return (string)$this->settings->getForm();
        } finally {
            $_POST = [];
        }
    }

    private function toggle(bool $enable, string $actor = 'user'): void
    {
        $post = ['do_submit' => '1', 'password_current' => $this->bxTestPassword($actor)];
        if ($enable)
            $post['use_two_factor'] = '1';
        $this->submit($post);
    }

    private function confirm(string $code): void
    {
        $this->submit(['verify_change' => '1', 'verification' => $code]);
    }

    public function testStudioModesAndLoginLifetime(): void
    {
        $id = (int)$this->accounts['user']['id'];
        $this->assertSame(['off', 'on', 'account'], array_keys((new BxTemplServiceAccount())->serviceGetTwoFactorModes()));
        $this->assertSame('', BxBaseServiceLogin::start2faLogin($id));
        $this->configure([self::MODE => 'on']);
        $this->assertNotSame('', BxBaseServiceLogin::start2faLogin($id));
        $this->assertFalse(BxBaseAccountTwoFactor::isAvailable());
        $this->change('user', self::PHONE, 1, 1);
        $this->configure([self::MODE => 'off']);
        $this->assertSame('', BxBaseServiceLogin::start2faLogin($id));
        $this->configure([self::MODE => 'account', 'sys_sms_default' => '']);
        $this->assertFalse(BxBaseAccountTwoFactor::isAvailable());
        $this->assertNotSame('', BxBaseServiceLogin::start2faLogin($id));
        $this->configure(['sys_account_activation_2fa_lifetime' => '3600']);
        $this->assertSame('', BxBaseServiceLogin::start2faLogin($id));
    }

    public function testMemberMustProveBothFactorsAndCannotReplay(): void
    {
        $this->submit(['do_submit' => '1', 'use_two_factor' => '1', 'password_current' => 'wrong']);
        $this->submit(['do_submit' => '1', 'use_two_factor' => '1', 'password_current' => $this->bxTestPassword('user'), 'csrf_token' => 'invalid']);
        $this->assertSame('', $this->settings->code);
        $this->toggle(true);
        $this->assertSame(self::PHONE, $this->settings->phone);
        $this->confirm('000000');
        $this->assertSame(0, $this->state());
        $code = $this->settings->code;
        $this->confirm($code);
        $this->assertSame(1, $this->state());
        $this->confirm($code);
        $this->assertSame(1, $this->state());
        $this->toggle(false);
        $this->assertSame(1, $this->state());
        $this->confirm($this->settings->code);
        $this->assertSame(0, $this->state());
    }

    public function testAdministratorCanRequireAndReleaseButMemberCannotChangeIt(): void
    {
        $this->bxBecomeGuest();
        $this->assertFalse(BxBaseAccountTwoFactor::isAvailable());
        $this->bxLoginAsAdmin();
        $_GET['manage_id'] = (string)$this->accounts['user']['id'];
        $menu = BxDolMenu::getObjectInstance('bx_accounts_menu_manage_tools');
        $menu->setContentId((int)$_GET['manage_id']);
        $this->assertStringContainsString('account-settings-two-factor', $menu->getCode());
        $this->assertStringContainsString('manage_id=' . $_GET['manage_id'], $menu->getCode());
        $this->toggle(true, 'admin');
        $this->assertSame(2, $this->state());
        $this->bxBecomeGuest();
        $this->bxLoginAsUser();
        $this->toggle(false);
        $this->assertSame('', $this->settings->code);
        $this->assertSame(2, $this->state());
        $this->bxBecomeGuest();
        $this->bxLoginAsAdmin();
        $this->toggle(false, 'admin');
        $this->assertSame(0, $this->state());
    }

    public function testManagerProvesOwnPhoneAndCannotUseCodeForAnotherAccount(): void
    {
        $_GET['manage_id'] = (string)$this->accounts['admin']['id'];
        $this->assertStringContainsString(_t('_sys_txt_access_denied'), $this->submit([]));
        $this->bxBecomeGuest();
        $this->change('admin', '+15550150724', 1, 1);
        $this->bxLoginAsAdmin();
        $_GET['manage_id'] = (string)$this->accounts['user']['id'];
        $this->toggle(true, 'admin');
        $this->assertSame('+15550150724', $this->settings->phone);
        unset($_GET['manage_id']);
        $this->confirm($this->settings->code);
        $this->assertSame(0, $this->state());
        $_GET['manage_id'] = (string)$this->accounts['user']['id'];
        $this->confirm($this->settings->code);
        $this->assertSame(2, $this->state());
    }

    public function testEnrollmentNeedsVerifiedPhoneAndRejectsChangedNumber(): void
    {
        $this->change('user', self::PHONE, 0, 0);
        $this->toggle(true);
        $this->assertSame('', $this->settings->code);
        $this->change('user', self::PHONE, 1, 0);
        $this->toggle(true);
        $this->assertNotEmpty($this->settings->code);
        $this->change('user', '+15550150724', 1, 0);
        $this->confirm($this->settings->code);
        $this->assertSame(0, $this->state());
    }

    public function testAccountChallengeCannotOverrideAdministratorOrStudioChanges(): void
    {
        $this->toggle(true);
        $this->assertNotEmpty($this->settings->code);
        $this->configure([self::MODE => 'off']);
        $this->confirm($this->settings->code);
        $this->assertSame(0, $this->state());
        $this->configure([self::MODE => 'account']);
        $before = BxDolAccountQuery::getInstance()->getInfoById($this->accounts['user']['id']);
        $this->change('user', self::PHONE, 1, 2);
        $this->confirm($this->settings->code);
        $this->assertFalse((bool)BxDolAccountQuery::getInstance()->setTwoFactor($before, 1));
        $this->assertSame(2, $this->state());
    }

    public function testExpiredAndExhaustedChallengesCannotBeUsed(): void
    {
        $this->toggle(true);
        $session = BxDolSession::getInstance();
        $pending = $session->getValue(self::SESSION);
        $this->assertIsArray($pending);
        $pending['expires'] = time() - 1;
        $session->setValue(self::SESSION, $pending);
        $this->confirm($this->settings->code);
        $this->assertSame(0, $this->state());
        $this->toggle(true);
        for ($i = 0; $i < BX_ACCOUNT_2FA_LOGIN_CODE_ATTEMPTS; $i++)
            $this->confirm('000000');
        $this->confirm($this->settings->code);
        $this->assertSame(0, $this->state());
    }
}
