<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

#[Group('integration')]
class ReputationHomeTest extends BxDolIntegrationTestCase
{
    private $oModule;

    protected function setUp(): void
    {
        parent::setUp();
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_reputation'))
            $this->markTestSkipped('Reputation is not installed.');

        $this->oModule = BxDolModule::getInstance('bx_reputation');
        bx_import('Config', $this->oModule->_aModule);
        bx_import('Db', $this->oModule->_aModule);
    }

    public function testLevelBadgesShareMetalsAcrossDuplicateThresholds(): void
    {
        $aLevels = array_map(fn($iStart) => ['points_in' => $iStart], [500, 1, 100, 1]);
        $this->assertSame([1 => 'bronze', 100 => 'silver', 500 => 'gold'], BxReputationConfig::levelMetals($aLevels));
        $this->assertSame([], BxReputationConfig::levelMetals([]));
    }

    public function testLevelProgress(): void
    {
        $aLevels = [
            ['id' => 2, 'points_in' => 100],
            ['id' => 1, 'points_in' => 1],
            ['id' => 3, 'points_in' => 500],
        ];
        $aResult = BxReputationConfig::homeProgress(343, $aLevels, [1, 2]);
        $this->assertSame(2, $aResult['level']['id']);
        $this->assertSame('silver', $aResult['metal']);
        $this->assertSame('bronze', BxReputationConfig::homeProgress(5, $aLevels, [1])['metal']);
        $this->assertSame('gold', BxReputationConfig::homeProgress(500, $aLevels, [3])['metal']);
        $this->assertSame('neutral', BxReputationConfig::homeProgress(0, [], [])['metal']);
        $this->assertSame(157, $aResult['next']['points_in'] - 343);
        $this->assertSame(60, $aResult['percent']);
        $this->assertSame(0, BxReputationConfig::homeProgress(-1, $aLevels, [])['percent']);
        $this->assertSame(0, BxReputationConfig::homeProgress(100, $aLevels, [2])['percent']);
        $this->assertSame(100, BxReputationConfig::homeProgress(500, $aLevels, [3])['percent']);
        $this->assertNull(BxReputationConfig::homeProgress(500, $aLevels, [3])['next']);
        $this->assertNull(BxReputationConfig::homeProgress(0, [], [])['level']);
    }

    // The module singleton captures API mode when first constructed.
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testHomeLinksAndLeaderboardVisibility(): void
    {
        $this->bxLoginAsUser();
        $oTemplate = $this->oModule->_oTemplate;
        $this->assertFalse($oTemplate->getHomeScore(2147483647));
        $sScore = $oTemplate->getHomeScore(bx_get_logged_profile_id());
        foreach([$this->oModule->_oConfig->CNF['URL_HISTORY'], 'page.php?i=points-info'] as $sUrl)
            $this->assertStringContainsString(BX_DOL_URL_ROOT . BxDolPermalinks::getInstance()->permalink($sUrl), $sScore);

        $aPrevious = BxDolPage::getBlockProcessing();
        try {
            $aBlock = ['module' => $this->oModule->_oConfig->getName(), 'visible_for_levels' => 2147483647, 'hidden_on' => 1 << (BX_DB_HIDDEN_PHONE - 1)];
            BxDolPage::setBlockProcessing($aBlock);
            $aLeaders = $this->oModule->serviceGetHomeLeaders();
            $this->assertSame('bx-def-media-phone-hide', $aLeaders['class']);
            $this->assertStringStartsWith(BX_DOL_URL_ROOT, $aLeaders['buttons'][0]['href']);
            $aBlock['visible_for_levels'] = 0;
            BxDolPage::setBlockProcessing($aBlock);
            $this->assertFalse($this->oModule->serviceGetHomeLeaders());
        }
        finally {
            BxDolPage::setBlockProcessing($aPrevious);
        }
    }

    public function testRollingTotalsAndRanks(): void
    {
        $oConfig = clone $this->oModule->_oConfig;
        $oConfig->CNF['TABLE_EVENTS'] = 'test_rep_events';
        $oConfig->CNF['TABLE_PROFILES'] = 'test_rep_profiles';
        $oDb = new BxReputationDb($oConfig);
        $oPdo = BxDolDb::getLink();
        try {
            $oPdo->exec("CREATE TEMPORARY TABLE test_rep_events (owner_id INT, context_id INT, points INT, date INT)");
            $oPdo->exec("CREATE TEMPORARY TABLE test_rep_profiles (profile_id INT, context_id INT, points INT, visible INT)");
            $oPdo->exec("INSERT INTO test_rep_profiles VALUES (1,0,45,1),(2,0,45,1),(3,0,32,1),(4,0,10,1),(5,0,999,0),(6,0,0,1)");
            $oPdo->exec("INSERT INTO test_rep_events VALUES
                (1,0,45,UNIX_TIMESTAMP()),(2,0,45,UNIX_TIMESTAMP()),(3,0,32,UNIX_TIMESTAMP()),
                (4,0,5,UNIX_TIMESTAMP()),(4,0,-2,UNIX_TIMESTAMP()),(4,0,4,UNIX_TIMESTAMP()-9*86400),
                (4,0,3,UNIX_TIMESTAMP()-31*86400),(4,1,900,UNIX_TIMESTAMP()),(5,0,999,UNIX_TIMESTAMP())");
            $this->assertSame([7 => 3, 30 => 7], $oDb->getPeriodPoints(4));
            $this->assertSame([7 => 0, 30 => 0], $oDb->getPeriodPoints(6));
            foreach([7 => 3, 30 => 7, 0 => 10] as $iDays => $iPoints) {
                $aRows = $oDb->getHomeLeaders($iDays, 3, 4, $iPoints);
                $this->assertSame([1, 2, 3, 4], array_keys($aRows));
                $this->assertSame([1, 1, 2, 3], array_column($aRows, 'position'));
                $this->assertSame($iPoints, $aRows[4]['points']);
                $aShort = $oDb->getHomeLeaders($iDays, 1, 4, $iPoints);
                $this->assertSame([1, 4], array_keys($aShort));
                $this->assertTrue($aShort[4]['pinned']);
                $this->assertArrayNotHasKey('pinned', $aShort[1]);
                $this->assertArrayNotHasKey(5, $oDb->getHomeLeaders($iDays, 3, 5, 999));
                $this->assertCount(3, $oDb->getHomeLeaders($iDays, 3, 1, 45));

                $aBoard = $oDb->getStandings($iDays, 3, 4);
                $this->assertSame([1, 2, 3], array_keys($aBoard['rows']));
                $this->assertSame(3, (int)$aBoard['viewer']['position']);
                $this->assertSame($iPoints, (int)$aBoard['viewer']['points']);
                $this->assertSame(45, $aBoard['maximum']);
                $this->assertNull($oDb->getStandings($iDays, 3, 0)['viewer']);
                $this->assertNull($oDb->getStandings($iDays, 3, 5)['viewer']);
            }
        }
        finally {
            $oPdo->exec("DROP TEMPORARY TABLE IF EXISTS test_rep_events, test_rep_profiles");
        }
    }
}
