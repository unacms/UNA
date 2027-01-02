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
        if ($bSecure) {
            $aApp = $aMethods['bx_passkeys']['app'];
            $this->assertSame('redirect', $aApp['type']);
            $this->assertStringStartsWith(BX_DOL_URL_ROOT, $aApp['start_url']);
            $this->assertStringEndsWith('/app_start', $aApp['start_url']);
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
