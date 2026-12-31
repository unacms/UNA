<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class AccountExportTest extends BxDolIntegrationTestCase
{
    private array $aRequestBackup;
    private $sCsrf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aRequestBackup = [$_SERVER, $_GET, $_POST, $_REQUEST];
        $this->sCsrf = getParam('sys_security_form_token_enable');
        setParam('sys_security_form_token_enable', 'on');
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = $_GET = $_REQUEST = [];
    }

    protected function tearDown(): void
    {
        [$_SERVER, $_GET, $_POST, $_REQUEST] = $this->aRequestBackup;
        setParam('sys_security_form_token_enable', $this->sCsrf);
        parent::tearDown();
    }

    private function prepareForm(string $sKind = 'user'): void
    {
        $_POST = [
            'export_token' => BxDolAccountExport::newToken(),
            'export_password' => $this->bxTestPassword($sKind),
            'csrf_token' => BxDolForm::getCsrfToken() ?: ''
        ];
    }

    public function testOnlyTheSignedInAccountCanDownload(): void
    {
        $this->bxBecomeGuest();
        $this->assertFalse(BxDolAccountExport::newToken());
        $this->assertSame('', (new BxTemplServiceAccount())->serviceAccountSettingsExport());
        $this->assertArrayHasKey('error', BxDolAccountExport::download());

        $this->bxLoginAsUser();
        $this->prepareForm();
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->assertArrayHasKey('error', BxDolAccountExport::download());
        $_SERVER['REQUEST_METHOD'] = 'POST';

        $this->bxBecomeGuest();
        $this->bxLoginAsAdmin();
        $_POST['export_password'] = $this->bxTestPassword('admin');
        $_POST['csrf_token'] = BxDolForm::getCsrfToken();
        $this->assertArrayHasKey('error', BxDolAccountExport::download());

        $this->prepareForm('admin');
        $_GET['account_id'] = $_REQUEST['account_id'] = $_POST['account_id'] = $this->bxAccount('user')->id();
        $aResult = BxDolAccountExport::download();
        $this->assertArrayNotHasKey('error', $aResult);
        $this->assertSame($this->bxTestEmail('admin'), $aResult['account']['email']);
        $this->assertSame(['account', 'profiles'], array_keys($aResult));
        $this->assertEqualsCanonicalizing(['name', 'email', 'phone', 'added', 'receive_news', 'receive_updates'], array_keys($aResult['account']));
        foreach ($aResult['profiles'] as $aProfile) {
            $this->assertSame([], array_diff(array_keys($aProfile['fields']), ['fullname', 'last_name', 'description', 'gender', 'birthday']));
        }

        $_POST['csrf_token'] = BxDolForm::getCsrfToken();
        $this->assertArrayHasKey('error', BxDolAccountExport::download(), 'A second form token does not make an export token reusable.');
    }

    public function testTokenAndPasswordChecksAreIndependent(): void
    {
        $this->bxLoginAsUser();
        $this->prepareForm();
        $_POST['csrf_token'] = '';
        $this->assertArrayHasKey('error', BxDolAccountExport::download());
        $_POST['csrf_token'] = BxDolForm::getCsrfToken();
        $_POST['export_password'] = ['unexpected'];
        $this->assertArrayHasKey('error', BxDolAccountExport::download());

        $this->prepareForm();
        $_POST['export_password'] = bin2hex(random_bytes(12));
        $this->assertSame(['error' => '_sys_form_account_input_password_current_error'], BxDolAccountExport::download());
        $_POST['export_password'] = $this->bxTestPassword('user');
        $_POST['csrf_token'] = BxDolForm::getCsrfToken();
        $this->assertArrayHasKey('error', BxDolAccountExport::download());

        setParam('sys_security_form_token_enable', '');
        $this->prepareForm();
        $sToken = $_POST['export_token'];
        unset($_POST['export_token']);
        $this->assertArrayHasKey('error', BxDolAccountExport::download());
        $_POST['export_token'] = $sToken;
        $this->assertArrayHasKey('account', BxDolAccountExport::download());
        $this->assertArrayHasKey('error', BxDolAccountExport::download());
    }

    public function testSuccessfulConfirmationClearsOnlyPriorAttempts(): void
    {
        $this->bxLoginAsUser();
        $oQuery = BxDolAccountQuery::getInstance();
        $iId = getLoggedId();
        $oQuery->updateAttemptsCounter($iId);
        $aBefore = BxDolAccount::getInstance($iId, true)->getInfo();
        $this->assertGreaterThan(0, $aBefore['login_attempts']);
        $this->prepareForm();
        $this->assertArrayHasKey('account', BxDolAccountExport::download());
        $aAfter = $oQuery->getInfoById($iId);
        $this->assertSame(0, (int)$aAfter['login_attempts']);
        $this->assertSame($aBefore['logged'], $aAfter['logged']);

        $oQuery->updateAttemptsCounter($iId);
        $oQuery->updateAttemptsCounter($iId);
        $oQuery->resetLoginAttempts($iId, 1);
        $this->assertSame(2, (int)$oQuery->getInfoById($iId)['login_attempts']);
    }

    public function testZeroLifetimeDoesNotIssueExpiredKeys(): void
    {
        $this->bxLoginAsUser();
        $sLifetime = getParam('sys_security_form_token_lifetime');
        try {
            setParam('sys_security_form_token_lifetime', '180');
            $this->assertSame(180, BxDolForm::getFormTokenLifetime());
            setParam('sys_security_form_token_lifetime', '0');
            $this->assertSame(BX_FORM_TOKEN_LIFETIME_DEFAULT, BxDolForm::getFormTokenLifetime());
            foreach (['on', ''] as $sEnabled) {
                setParam('sys_security_form_token_enable', $sEnabled);
                $this->prepareForm();
                $this->assertArrayHasKey('account', BxDolAccountExport::download());
                $this->assertArrayHasKey('error', BxDolAccountExport::download());
            }
        } finally {
            setParam('sys_security_form_token_lifetime', $sLifetime);
        }
    }

    public function testLockedAndImpersonatedSessionsCannotExport(): void
    {
        $this->bxLoginAsUser();
        $this->prepareForm();
        $oAccount = BxDolAccount::getInstance();
        $aInfo = $oAccount->getInfo();
        $iForced = $GLOBALS['glForceCurrentProfileId'] ?? null;
        try {
            $GLOBALS['glForceCurrentProfileId'] = 1;
            $this->assertFalse(BxDolAccountExport::newToken());
            $this->assertArrayHasKey('error', BxDolAccountExport::download());
            unset($GLOBALS['glForceCurrentProfileId']);
            $this->bxSetProtected($oAccount, '_aInfo', ['locked' => 1] + $aInfo);
            $this->assertSame(['error' => '_sys_txt_access_denied'], BxDolAccountExport::download());
        } finally {
            $this->bxSetProtected($oAccount, '_aInfo', $aInfo);
            if ($iForced !== null) {
                $GLOBALS['glForceCurrentProfileId'] = $iForced;
            } else {
                unset($GLOBALS['glForceCurrentProfileId']);
            }
        }
    }

    public function testOnlyExplicitEditableFieldsAreIncluded(): void
    {
        $this->bxLoginAsUser();
        $oForm = (object)['aInputs' => [
            ['name' => 'fullname', 'type' => 'text'],
            ['name' => 'birthday', 'type' => 'datepicker', 'attrs' => ['readonly' => '']],
            ['name' => 'gender', 'type' => 'select', 'attrs' => ['disabled' => true]],
            ['name' => 'description', 'type' => 'hidden'],
            ['name' => 'last_name', 'type' => 'text', 'visible_for_levels' => 0],
            ['name' => 'allow_contact_to', 'type' => 'select'],
            ['name' => 'password', 'type' => 'text'],
            ['name' => 'custom_private_field', 'type' => 'text']
        ]];
        $oExport = new BxDolAccountExport();
        $aAllowed = ['fullname', 'birthday', 'gender', 'description', 'last_name'];
        $this->assertSame(['fullname'], $this->bxCallProtected($oExport, 'editableFields', $oForm, $aAllowed));
        $this->assertSame([], $this->bxCallProtected($oExport, 'editableFields', $oForm, []));
        $aData = ['fullname' => 'João', 'gender' => ['nested'], 'salt' => 'excluded'];
        $this->assertSame(['fullname' => 'João'], $this->bxCallProtected($oExport, 'selectFields', $aData, ['fullname', 'gender']));
    }
}
