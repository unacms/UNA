<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class CreditsProfilesSummaryTest extends BxDolIntegrationTestCase
{
    private $oCredits;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_credits'))
            $this->markTestSkipped('Credits is not installed.');

        $oModule = BxDolModule::getInstance('bx_credits');
        bx_import('Db', $oModule->_aModule);
        $this->oCredits = new class($oModule) extends BxCreditsModule {
            public $_oConfig;
            public $_oDb;
            public $_oTemplate;

            public function __construct($oModule)
            {
                $this->_oConfig = clone $oModule->_oConfig;
                $this->_oConfig->CNF['TABLE_PROFILES'] = 'test_credits_profiles';
                $this->_oConfig->CNF['TABLE_HISTORY'] = 'test_credits_history';
                $this->_oDb = new BxCreditsDb($this->_oConfig);
                $this->_oTemplate = $oModule->_oTemplate;
            }

            protected function _getBlockGrid($sGrid)
            {
                return ['menu' => 'unchanged', 'content' => $this->_bIsApi ? [bx_api_get_block('grid', [])] : 'grid'];
            }

            public function render(bool $bApi)
            {
                $this->_bIsApi = $bApi;
                return $this->serviceGetBlockProfiles('administration');
            }

            public function summary(int $iNow)
            {
                return $this->getProfilesSummary($iNow);
            }
        };

        $oPdo = BxDolDb::getLink();
        $oPdo->exec("CREATE TEMPORARY TABLE test_credits_profiles LIKE bx_credits_profiles");
        $oPdo->exec("CREATE TEMPORARY TABLE test_credits_history LIKE bx_credits_history");
    }

    protected function tearDown(): void
    {
        BxDolDb::getLink()->exec('DROP TEMPORARY TABLE IF EXISTS test_credits_profiles, test_credits_history');
        parent::tearDown();
    }

    private function expected(float $fTotal, float $fChange): string
    {
        return _t('_bx_credits_profiles_totals', $this->oCredits->convertC2S($fTotal, false),
            ($fChange > 0 ? '+' : '') . $this->oCredits->convertC2S($fChange, false));
    }

    public function testSiteWideBalanceAndRollingWindow(): void
    {
        $this->assertSame($this->expected(0, 0), $this->oCredits->summary(100000));
        $oPdo = BxDolDb::getLink();
        $oPdo->exec("INSERT INTO test_credits_profiles (id, balance) VALUES (1, 50.25), (2, 9.75)");
        $oPdo->exec("INSERT INTO test_credits_history (first_pid, direction, type, amount, date) VALUES
            (1,'in','grant',500,13600), (2,'in','grant',12.25,13601),
            (1,'out','send',20,90000), (2,'in','send',20,90000),
            (2,'out','withdraw',5,100000), (2,'in','grant',500,100002)");
        $this->assertSame($this->expected(60, 7.25), $this->oCredits->summary(100000));
        $this->assertSame($this->expected(60, -5), $this->oCredits->summary(100001));
    }

    public function testOnlyAdminsGetTheSummary(): void
    {
        $this->bxBecomeGuest();
        $this->assertSame('grid', $this->oCredits->render(false)['content']);
        $this->assertCount(1, $this->oCredits->render(true)['content']);
        $this->bxLoginAsUser();
        $this->assertSame('grid', $this->oCredits->render(false)['content']);
        $this->assertCount(1, $this->oCredits->render(true)['content']);
        $this->bxLoginAsAdmin();
        $aBlock = $this->oCredits->render(false);
        $this->assertSame('unchanged', $aBlock['menu']);
        $this->assertStringContainsString($this->expected(0, 0), $aBlock['content']);
        $this->assertStringEndsWith('grid', $aBlock['content']);
        $aContent = $this->oCredits->render(true)['content'];
        $this->assertSame(['msg', 'grid'], array_column($aContent, 'type'));
        $this->assertSame($this->expected(0, 0), $aContent[0]['data']);
        $this->assertNotSame($aContent[0]['id'], $aContent[1]['id']);
    }
}
