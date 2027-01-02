<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PasskeysTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_passkeys'))
            $this->markTestSkipped('Passkeys is not installed or enabled.');

        $this->bxBecomeGuest();
    }

    public function testAuthAvailabilityAndAppHandoff(): void
    {
        $aMethods = array_column((new BxTemplServiceLogin())->serviceGetAuthsApi(), null, 'name');
        $bSecure = parse_url(BX_DOL_URL_ROOT, PHP_URL_SCHEME) === 'https' || parse_url(BX_DOL_URL_ROOT, PHP_URL_HOST) === 'localhost';
        $this->assertSame($bSecure, isset($aMethods['bx_passkeys']));
        $sVisibility = BxDolDb::getInstance()->getOne("SELECT `visibility_custom` FROM `sys_menu_items`
            WHERE `set_name` = 'sys_account_settings' AND `module` = 'bx_passkeys' AND `name` = 'passkeys'");
        $this->assertNotEmpty($sVisibility);
        $this->assertSame($bSecure, BxDolService::callSerialized($sVisibility));
        if ($bSecure) {
            $aApp = $aMethods['bx_passkeys']['app'];
            $this->assertSame('redirect', $aApp['type']);
            $this->assertStringStartsWith(BX_DOL_URL_ROOT, $aApp['start_url']);
            $this->assertStringEndsWith('/app_start', $aApp['start_url']);
        }
    }

    public function testOnlyAnInvalidatedPasskeyCanBeReplaced(): void
    {
        $oDb = BxDolModule::getInstance('bx_passkeys')->_oDb;
        $iAccount = random_int(3000000000, 4000000000);
        $sOld = random_bytes(32);
        $sNew = random_bytes(32);
        $sOther = random_bytes(32);
        $this->assertTrue($oDb->enroll($iAccount, 10, $sOld, 'old'));
        try {
            $this->assertTrue($oDb->enroll($iAccount + 1, 10, $sOther, 'other'));
            try {
                $this->assertFalse($oDb->replaceInvalidated($iAccount, 10, 10, $sNew, 'active'));
                $this->assertFalse($oDb->replaceInvalidated($iAccount, 10, 20, $sOther, 'duplicate'));
                $this->assertTrue($oDb->replaceInvalidated($iAccount, 10, 20, $sNew, 'new'));
                $this->assertFalse($oDb->replaceInvalidated($iAccount, 10, 20, $sOld, 'late'));
                $this->assertSame([], $oDb->byCredential($sOld));
                $this->assertSame('new', $oDb->byCredential($sNew)['record']);
                $this->assertSame('other', $oDb->byCredential($sOther)['record']);
            } finally {
                $oDb->revoke($iAccount + 1);
            }
        } finally {
            $oDb->revoke($iAccount);
        }
    }

    public function testUniqueEnrollmentAndConcurrentRevocation(): void
    {
        $oDb = BxDolModule::getInstance('bx_passkeys')->_oDb;
        $iAccount = random_int(3000000000, 4000000000);
        $sId = random_bytes(32);
        $this->assertTrue($oDb->enroll($iAccount, 1, $sId, 'first'));
        try {
            $this->assertFalse($oDb->enroll($iAccount, 2, random_bytes(32), 'second'));
            $this->assertFalse($oDb->enroll($iAccount + 1, 2, $sId, 'second'));
            $aRow = $oDb->byCredential($sId);
            $this->assertSame($oDb->byAccount($iAccount), $aRow);
            $this->assertTrue($oDb->advance($aRow, 'new'));
            $this->assertFalse($oDb->advance($aRow, 'stale'));
            $aNew = $oDb->byCredential($sId);
            $this->assertSame('new', $aNew['record']);
            $this->assertTrue($oDb->revoke($iAccount));
            $this->assertFalse($oDb->advance($aNew, 'late'));
            $this->assertSame([], $oDb->byCredential($sId));
        } finally {
            $oDb->revoke($iAccount);
        }
    }
}
