<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StopForumSpamReportTest extends BxDolIntegrationTestCase
{
    protected $oProvider;
    protected $oReport;
    protected $aServer;
    protected $aOptions = [];
    protected $iTarget;
    protected $sEmail;
    protected $iOperator;
    protected $aRole;
    protected $aKeys = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->aServer = $_SERVER;
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_antispam'))
            $this->markTestSkipped('Antispam is not installed.');

        bx_import('StopForumSpam', 'bx_antispam');
        bx_import('StudioReport', 'bx_antispam');
        $this->oProvider = new class extends BxAntispamStopForumSpam {
            public $aRequests = [];
            public $iStatus = 200;
            public $sBody = '';

            protected function postReport($aFields, &$iStatus)
            {
                $this->aRequests[] = $aFields;
                $iStatus = $this->iStatus;
                return $this->sBody;
            }
        };
        $this->oReport = new BxAntispamStudioReport($this->oProvider);

        $oDb = BxDolDb::getInstance();
        $this->bxLoginAsAdmin();
        $this->iOperator = getLoggedId();
        $this->aRole = $oDb->getRow("SELECT * FROM `sys_std_roles_members` WHERE `account_id` = :id", ['id' => $this->iOperator]);
        BxDolStudioRolesUtils::getInstance()->setRole($this->iOperator, [BX_DOL_STUDIO_ROLE_MASTER]);
        foreach(['sys_security_form_token_enable' => 'on', 'bx_antispam_stopforumspam_enable' => 'on', 'bx_antispam_stopforumspam_api_key' => 'test-only'] as $sName => $sValue) {
            $this->aOptions[$sName] = getParam($sName);
            setParam($sName, $sValue);
        }

        $this->sEmail = 'report-' . bin2hex(random_bytes(6)) . '@example.test';
        $oDb->query("INSERT INTO `sys_accounts` SET `name` = :name, `role` = :role, `email` = :email, `email_confirmed` = 1, `ip` = :ip", [
            'name' => 'A & <B>', 'role' => BX_DOL_ROLE_MEMBER, 'email' => $this->sEmail, 'ip' => '2001:4860:4860::8888',
        ]);
        $this->iTarget = (int)$oDb->lastId();
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        if($this->iTarget)
            $oDb->query("DELETE FROM `sys_accounts` WHERE `id` = :id AND `email` = :email", ['id' => $this->iTarget, 'email' => $this->sEmail]);
        if($this->iOperator) {
            $oDb->query("DELETE FROM `sys_std_roles_members` WHERE `account_id` = :id", ['id' => $this->iOperator]);
            if($this->aRole)
                $oDb->query("INSERT INTO `sys_std_roles_members` SET " . $oDb->arrayToSQL($this->aRole));
        }
        foreach($this->aKeys as $sKey)
            BxDolKey::getInstance()->removeKey($sKey);
        foreach($this->aOptions as $sName => $sValue)
            setParam($sName, $sValue);
        $_SERVER = $this->aServer;
        parent::tearDown();
    }

    protected function submit(array $aPost): string
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = $aPost + ['sfs_account' => $this->iTarget, 'csrf_token' => BxDolForm::getCsrfToken()];
        return $this->oReport->getCode('module.php?name=bx_antispam&page=report');
    }

    protected function review(&$sHtml = null): string
    {
        $sHtml = $this->submit(['sfs_review' => '1']);
        $this->assertStringContainsString('A &amp; &lt;B&gt;', $sHtml);
        $this->assertStringContainsString($this->sEmail, $sHtml);
        $this->assertStringContainsString('2001:4860:4860::8888', $sHtml);
        $this->assertStringNotContainsString('test-only', $sHtml);
        $this->assertSame(1, preg_match('/name="sfs_key"[^>]*value="([^"]+)"/', $sHtml, $aMatches));
        return $this->aKeys[] = $aMatches[1];
    }

    public function testAccountEntryAttributesOnlyApplyToTheEditableField(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $sInput = '/<input\b[^>]*\bname="sfs_account"[^>]*>/i';
        $this->assertSame(1, preg_match($sInput, $this->oReport->getCode('module.php?name=bx_antispam&page=report'), $aMatches));
        $this->assertStringContainsString('inputmode="numeric"', $aMatches[0]);
        $this->assertStringContainsString('required', $aMatches[0]);

        $this->review($sHtml);
        $this->assertSame(1, preg_match($sInput, $sHtml, $aMatches));
        $this->assertStringContainsString('type="hidden"', $aMatches[0]);
        $this->assertStringNotContainsString('required', $aMatches[0]);
        $this->assertStringNotContainsString('inputmode', $aMatches[0]);
    }

    public function testReviewIsBoundToOneAccountAndOneSubmission(): void
    {
        $aConfirm = ['sfs_send' => '1', 'sfs_key' => $this->review(), 'email' => 'other@example.test'];
        $this->assertEmpty($this->oProvider->aRequests);
        $this->assertStringContainsString(_t('_bx_antispam_sfs_expired'), $this->submit($aConfirm + ['csrf_token' => 'invalid']));
        $this->assertEmpty($this->oProvider->aRequests);
        $this->assertStringContainsString(_t('_bx_antispam_sfs_sent'), $this->submit($aConfirm));
        $this->assertSame([[
            'username' => 'A & <B>', 'email' => $this->sEmail, 'ip_addr' => '2001:4860:4860::8888',
            'evidence' => '', 'api_key' => 'test-only',
        ]], $this->oProvider->aRequests);
        $this->assertStringContainsString(_t('_bx_antispam_sfs_expired'), $this->submit($aConfirm));
        $this->assertCount(1, $this->oProvider->aRequests);
    }

    public function testCancelledAndExpiredConfirmationsCannotBeUsed(): void
    {
        $sKey = $this->review();
        $sHtml = $this->submit(['sfs_cancel' => '1', 'sfs_key' => $sKey]);
        $this->assertStringContainsString('sfs_review', $sHtml);
        $this->assertStringNotContainsString($this->sEmail, $sHtml);
        $this->assertStringContainsString(_t('_bx_antispam_sfs_expired'), $this->submit(['sfs_send' => '1', 'sfs_key' => $sKey]));

        $sKey = $this->review();
        BxDolDb::getInstance()->query("UPDATE `sys_keys` SET `expire` = 1 WHERE `key` = :key", ['key' => $sKey]);
        $this->assertStringContainsString(_t('_bx_antispam_sfs_expired'), $this->submit(['sfs_send' => '1', 'sfs_key' => $sKey]));
        $this->assertEmpty($this->oProvider->aRequests);
    }

    public function testChangedDetailsAndUnauthorizedRequestsStayLocal(): void
    {
        $aConfirm = ['sfs_send' => '1', 'sfs_key' => $this->review()];
        $oDb = BxDolDb::getInstance();
        $aId = ['id' => $this->iTarget];
        $oDb->query("UPDATE `sys_accounts` SET `ip` = '8.8.8.8' WHERE `id` = :id", $aId);
        $this->assertStringContainsString(_t('_bx_antispam_sfs_expired'), $this->submit($aConfirm));
        foreach(["`ip` = '127.0.0.1'", "`ip` = '8.8.8.8', `email_confirmed` = 0", "`email_confirmed` = 1, `role` = " . BX_DOL_ROLE_ADMIN] as $sSet) {
            $oDb->query("UPDATE `sys_accounts` SET $sSet WHERE `id` = :id", $aId);
            $this->assertStringContainsString(_t('_bx_antispam_sfs_ineligible'), $this->submit(['sfs_review' => '1']));
        }
        $this->assertStringContainsString(_t('_bx_antispam_sfs_ineligible'), $this->submit(['sfs_review' => '1', 'sfs_account' => $this->iOperator]));
        BxDolStudioRolesUtils::getInstance()->setRole($this->iOperator, [BX_DOL_STUDIO_ROLE_OPERATOR]);
        $this->assertStringNotContainsString('sfs_account', $this->submit($aConfirm));
        $this->bxBecomeGuest();
        $this->assertFalse(BxAntispamStudioReport::isAllowed());
        $this->assertEmpty($this->oProvider->aRequests);
    }

    public function testFailureIsNotSuccessAndRequiresAnotherReview(): void
    {
        $aConfirm = ['sfs_send' => '1', 'sfs_key' => $this->review()];
        $this->oProvider->iStatus = 403;
        $this->assertStringContainsString(_t('_bx_antispam_sfs_failed'), $this->submit($aConfirm));
        $this->assertStringContainsString(_t('_bx_antispam_sfs_expired'), $this->submit($aConfirm));
        $this->assertCount(1, $this->oProvider->aRequests);
        $aValues = ['ip' => '8.8.8.8', 'username' => 'Test', 'email' => $this->sEmail];
        foreach([[200, false], [200, 'error'], [301, ''], [500, ''], [0, false]] as [$iStatus, $sBody]) {
            $this->oProvider->iStatus = $iStatus;
            $this->oProvider->sBody = $sBody;
            $this->assertFalse($this->oProvider->submitSpammer($aValues));
        }
        setParam('bx_antispam_stopforumspam_api_key', '');
        $this->assertStringContainsString(_t('_bx_antispam_sfs_setup'), $this->submit(['sfs_review' => '1']));
        $this->assertFalse($this->oProvider->submitSpammer($aValues));
        $this->assertCount(6, $this->oProvider->aRequests);
    }
}
