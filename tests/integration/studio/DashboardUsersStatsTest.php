<?php

use PHPUnit\Framework\Attributes\Group;

class DashboardUsersStatsTestProxy extends BxTemplStudioDashboard
{
    public function buckets($sUnit, $iCount, $sLabel, $sTitle, $aDays)
    {
        return $this->getUsersChartBuckets($sUnit, $iCount, $sLabel, $sTitle, $aDays);
    }
}

/**
 * Studio > Dashboard > Users: the page opens without the block's figures, which come with a request of their own, from one cached set of
 * daily counts that every period of the chart is summed from.
 */
#[Group('integration')]
class DashboardUsersStatsTest extends BxDolIntegrationTestCase
{
    private int $_iProfile = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->_clearCache();
    }

    protected function tearDown(): void
    {
        if ($this->_iProfile)
            BxDolDb::getInstance()->query("DELETE FROM `sys_profiles` WHERE `id` = :id", ['id' => $this->_iProfile]);
        $this->_clearCache();

        parent::tearDown();
    }

    public function testThePageHasTheTabsAndALoaderOnly(): void
    {
        $aBlock = (new BxTemplStudioDashboard())->serviceGetBlockUsers();

        $this->assertStringContainsString('.loadUsers()', $aBlock['content']);
        $this->assertStringNotContainsString('initUsersChart', $aBlock['content']);
        foreach (['all', '7d', '30d', '1y'] as $sPeriod)
            $this->assertStringContainsString('data-period="' . $sPeriod . '"', $aBlock['menu']);
    }

    public function testTheRequestBringsTheChart(): void
    {
        $sContent = (new BxTemplStudioDashboard())->serviceGetBlockUsers(true)['content'];

        $this->assertStringContainsString('initUsersChart(', $sContent);
        $this->assertStringContainsString('data-series="accounts"', $sContent);
        $this->assertStringNotContainsString('.loadUsers()', $sContent);
        $this->assertStringNotContainsString('__chart_data__', $sContent);
    }

    public function testFiguresAreKeptInTheCache(): void
    {
        if (!getParam('sys_db_cache_enable'))
            $this->markTestSkipped('The DB cache is off.');

        $aApps = array_column(BxDolModuleQuery::getInstance()->getModulesBy(['type' => 'modules_subtypes', 'value' => BX_DOL_MODULE_SUBTYPE_PROFILE, 'active' => 1]), 'name');
        $oDb = BxDolDb::getInstance();
        $iAccount = (int)$oDb->getOne("SELECT `id` FROM `sys_accounts` ORDER BY `id` ASC LIMIT 1");
        if (empty($aApps) || !$iAccount)
            $this->markTestSkipped('No profile app is enabled or the site has no account.');

        $sLevel = 'level_' . MEMBERSHIP_ID_STANDARD;
        $oQuery = new BxDolStudioDashboardQuery();
        $iBefore = array_sum($oQuery->getUsersStats([])['days'][$sLevel] ?? []);

        $oDb->query("INSERT INTO `sys_profiles` SET `account_id` = :account, `type` = :type, `content_id` = 0, `status` = 'active'", ['account' => $iAccount, 'type' => $aApps[0]]);
        $this->_iProfile = (int)$oDb->lastId();

        $this->assertSame($iBefore, array_sum($oQuery->getUsersStats([])['days'][$sLevel] ?? []), 'The second call takes the figures from the cache.');

        $this->_clearCache();
        $this->assertSame($iBefore + 1, array_sum($oQuery->getUsersStats([])['days'][$sLevel] ?? []), 'Clearing the DB cache counts them again.');
    }

    public function testDaysAreSummedIntoTheBucketsOfAPeriod(): void
    {
        $oDashboard = new DashboardUsersStatsTestProxy();
        $iYear = (int)date('Y');
        $aDays = [
            ($iYear - 2) . '-06-15' => 100, // before both axes
            ($iYear - 1) . '-01-01' => 1,
            ($iYear - 1) . '-12-31' => 2,
            $iYear . '-01-01' => 4,
        ];

        $this->assertSame([3, 4], array_column($oDashboard->buckets('year', 2, 'Y', 'Y', $aDays), 'count'));

        $aToday = [date('Y-m-d') => 5];
        $this->assertSame([0, 0, 0, 0, 0, 0, 5], array_column($oDashboard->buckets('day', 7, 'D', 'j M Y', $aToday), 'count'));
        $this->assertSame(5, array_column($oDashboard->buckets('month', 12, 'M', 'M Y', $aToday), 'count')[11]);
    }

    private function _clearCache(): void
    {
        BxDolDb::getInstance()->getDbCacheObject()->removeAllByPrefix('db_studio_dashboard_users_');
    }
}
