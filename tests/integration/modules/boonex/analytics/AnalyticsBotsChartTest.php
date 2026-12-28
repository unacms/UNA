<?php

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The Bots and agents chart against bot rows, which are stored per UTC day. A period in a
 * timezone east or west of UTC touches one more UTC day than it has local days, and the
 * chart must have exactly the UTC days the table reads, today's included.
 * Rows are dated 2001, far from real traffic, and deleted afterwards.
 */
class AnalyticsBotsChartTest extends BxDolIntegrationTestCase
{
    // 2001-09-09 05:30 UTC: 15:30 in Sydney (UTC+10), 22:30 on 2001-09-08 in Los Angeles (UTC-7)
    const NOW_SEPTEMBER = 1000013400;

    // 2001-10-30 05:30 UTC: 16:30 in Sydney (UTC+11 since 2001-10-28), 21:30 on 2001-10-29
    // in Los Angeles (UTC-8 since 2001-10-28); the week before crosses both changes
    const NOW_OCTOBER = 1004419800;

    // hits on the UTC day of "now", told apart from the 1 hit of every other day
    const TODAY_HITS = 7;

    protected $_oModule;
    protected $_aOptions = [];
    protected $_aCnf = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_analytics'))
            $this->markTestSkipped('bx_analytics is not installed');

        $this->_oModule = BxDolModule::getInstance('bx_analytics');
        $this->_oModule->getFilter([]); // loads the filter class

        $this->_cleanup();
    }

    protected function tearDown(): void
    {
        if ($this->_oModule) {
            $this->_cleanup();
            foreach ($this->_aOptions as $sName => $sValue)
                setParam($sName, $sValue);
            foreach ($this->_aCnf as $sName => $mixedValue)
                $this->_oModule->_oConfig->CNF[$sName] = $mixedValue;
        }

        parent::tearDown();
    }

    public static function periods()
    {
        return [
            'UTC, a week' => ['UTC', self::NOW_SEPTEMBER, '7d', '2001-09-03', '2001-09-09', 7],
            'Sydney +10, a week' => ['Australia/Sydney', self::NOW_SEPTEMBER, '7d', '2001-09-02', '2001-09-09', 8],
            'Sydney +10, today' => ['Australia/Sydney', self::NOW_SEPTEMBER, 'today', '2001-09-08', '2001-09-09', 2],
            'Sydney +10 to +11, a week' => ['Australia/Sydney', self::NOW_OCTOBER, '7d', '2001-10-23', '2001-10-30', 8],
            'Los Angeles -7, a week' => ['America/Los_Angeles', self::NOW_SEPTEMBER, '7d', '2001-09-02', '2001-09-09', 8],
            'Los Angeles -7, today' => ['America/Los_Angeles', self::NOW_SEPTEMBER, 'today', '2001-09-08', '2001-09-09', 2],
            'Los Angeles -7 to -8, a week' => ['America/Los_Angeles', self::NOW_OCTOBER, '7d', '2001-10-23', '2001-10-30', 8],
        ];
    }

    #[DataProvider('periods')]
    public function testChartHasTheUtcDaysOfThePeriod($sTz, $iNow, $sRange, $sFirst, $sLast, $iDays)
    {
        $this->_addHits($iNow);

        $oFilter = new BxAnalyticsFilter($this->_oModule, ['range' => $sRange, 'tz' => $sTz], $iNow);
        $aReport = $this->_oModule->getReports()->getBots($oFilter, []);
        $aChart = $aReport['chart'];

        $aLabels = array_map(function ($i) { return gmdate('Y-m-d H:i:s', $i); }, $aChart['labels']);
        $this->assertSame('UTC', $aChart['tz'], 'labels are UTC days, as the rows are');
        $this->assertCount($iDays, $aLabels);
        $this->assertSame($sFirst . ' 00:00:00', $aLabels[0]);
        $this->assertSame($sLast . ' 00:00:00', end($aLabels));
        $this->assertSame(array_values(array_unique($aLabels)), $aLabels, 'one bar per day');

        $this->assertCount(1, $aChart['datasets']);
        $aValues = $aChart['datasets'][0]['values'];
        $this->assertCount($iDays, $aValues);
        $this->assertSame(self::TODAY_HITS, end($aValues), "today's hits are the last bar");

        // the chart and the table read the same days
        $iTotal = (int)$this->_oModule->_oDb->getBotTotals($oFilter->get())['hits'];
        $this->assertSame($iTotal, array_sum($aValues));
        $this->assertSame($iTotal, array_sum(array_column(array_column($aReport['bots']['rows'], 'values'), 'hits')));
        $this->assertSame($iDays - 1 + self::TODAY_HITS, $iTotal, 'a hit on every other day of the chart, none outside it');
    }

    public function testSetupCleanupStopsAtTheUtcBoundaryAndCanResume()
    {
        $oDb = $this->_oModule->_oDb;
        $this->_setCnf('PRUNING_BATCH', 2);
        foreach (['2001-09-01', '2001-09-02', '2001-09-03'] as $sDay)
            foreach (['/a', '/b', '/c'] as $sPath)
                $oDb->addBotHit($sDay, 'Googlebot', 'search', 'core-web', $sPath, self::NOW_SEPTEMBER);

        $iBefore = strtotime('2001-09-02 23:59:59 UTC');
        $this->assertSame(['deleted' => 3, 'more' => true], $oDb->purgeBotBatch($iBefore));
        $this->assertSame(['deleted' => 1, 'more' => false], $oDb->purgeBotBatch($iBefore));
        $this->assertSame(['deleted' => 0, 'more' => false], $oDb->purgeBotBatch($iBefore));
        $this->assertSame(6, $this->_pagesCount());
        $this->assertSame(['2001-09-02', '2001-09-03'], $this->_column("SELECT DISTINCT `day` FROM `bx_analytics_bots` WHERE `day` < '2002-01-01' ORDER BY `day`"));
        $this->assertSame(['records', 'bytes'], array_keys($oDb->getBotStorage()));
    }

    public function testCleanupDoesNotReportADeleteErrorAsAnEmptyTable()
    {
        $oDb = $this->getMockBuilder(get_class($this->_oModule->_oDb))
            ->setConstructorArgs([&$this->_oModule->_oConfig])
            ->onlyMethods(['deleteBotPagesBefore', 'deleteBotDaysBefore'])
            ->getMock();
        $oDb->expects($this->once())->method('deleteBotPagesBefore')->willReturn(false);
        $oDb->expects($this->once())->method('deleteBotDaysBefore')->willReturn(0);
        $this->assertFalse($oDb->purgeBotBatch(self::NOW_SEPTEMBER));
    }

    public function testBotRetentionDoesNotShortenVisitorHistory()
    {
        $this->_setOption('bx_analytics_retention_days', '90');
        $this->_setOption('bx_analytics_bot_retention_days', '14');
        $this->_setOption('bx_analytics_bot_pages_retention_days', '30');
        $iNow = self::NOW_SEPTEMBER;
        $aCutoffs = $this->_oModule->getPruningCutoffs($iNow);
        $this->assertSame($iNow - 90 * 86400, $aCutoffs['deleteSessionsBefore']);
        $this->assertSame($iNow - 14 * 86400, $aCutoffs['deleteBotDaysBefore']);
        $this->assertSame($aCutoffs['deleteBotDaysBefore'], $aCutoffs['deleteBotPagesBefore']);

        $this->_setOption('bx_analytics_bot_pages_retention_days', '7');
        $this->assertSame($iNow - 7 * 86400, $this->_oModule->getPruningCutoffs($iNow)['deleteBotPagesBefore']);
        foreach (['0', '400'] as $sDays) {
            $this->_setOption('bx_analytics_bot_retention_days', $sDays);
            $this->assertSame($iNow - 90 * 86400, $this->_oModule->getPruningCutoffs($iNow)['deleteBotDaysBefore']);
        }
    }

    public function testOldBotDaysAreDeletedInBatches()
    {
        $oDb = $this->_oModule->_oDb;
        foreach (['2001-09-01', '2001-09-02', '2001-09-03'] as $sDay)
            foreach (['/a', '/b', '/c'] as $sPath)
                $oDb->addBotHit($sDay, 'Googlebot', 'search', 'core-web', $sPath, self::NOW_SEPTEMBER);

        $iBefore = strtotime('2001-09-03 12:00:00 UTC');
        $this->assertSame(2, $oDb->deleteBotPagesBefore($iBefore, 2), 'no more than the batch');
        $this->assertSame(4, $oDb->deleteBotPagesBefore($iBefore, 100));
        $this->assertSame(0, $oDb->deleteBotPagesBefore($iBefore, 100), 'the day of the time stays');
        $this->assertSame(1, $oDb->deleteBotDaysBefore($iBefore, 1));
        $this->assertSame(1, $oDb->deleteBotDaysBefore($iBefore, 100));
        $this->assertSame(['2001-09-03'], $this->_column("SELECT DISTINCT `day` FROM `bx_analytics_bot_pages` WHERE `day` < '2002-01-01'"));
        $this->assertSame(['2001-09-03'], $this->_column("SELECT DISTINCT `day` FROM `bx_analytics_bots` WHERE `day` < '2002-01-01'"));

        // the old method still deletes everything before a day
        $this->_setCnf('PRUNING_BATCH', 2);
        $this->assertSame(4, $oDb->deleteBotsBefore('2001-09-04'));
        $this->assertSame(0, $this->_pagesCount());
    }

    public function testNewPagesPerHourAreLimited()
    {
        $this->_setCnf('BOT_PAGES_NEW_PER_HOUR', 3);
        $oDb = $this->_oModule->_oDb;
        $sDay = gmdate('Y-m-d', self::NOW_SEPTEMBER);

        foreach (['/a', '/b', '/c', '/d', '/e'] as $sPath)
            $this->assertTrue($oDb->addBotPageHit($sDay, 'search', $sPath, self::NOW_SEPTEMBER));
        $this->assertTrue($oDb->addBotPageHit($sDay, 'search', '/a', self::NOW_SEPTEMBER), 'a page already recorded is counted past the limit');
        $this->assertTrue($oDb->addBotPageHit($sDay, 'ai', '/x', self::NOW_SEPTEMBER), 'every category has its own limit');

        $this->assertEquals(['/a' => 2, '/b' => 1, '/c' => 1, '' => 2], $this->_pages($sDay, 'search'), 'the 4th and 5th new pages of the hour went to other pages');
        $this->assertEquals(['/x' => 1], $this->_pages($sDay, 'ai'));

        $this->assertTrue($oDb->addBotPageHit($sDay, 'search', '/f', self::NOW_SEPTEMBER + 3600), 'the next hour records new pages again');
        $this->assertArrayHasKey('/f', $this->_pages($sDay, 'search'));
    }

    public function testPastDaysKeepTheirBusiestPages()
    {
        $this->_setCnf('BOT_PAGES_PER_DAY', 3);
        $this->_setCnf('PRUNING_BATCH', 2);
        $this->_setOption('bx_analytics_bot_pages_compacted', '');
        $oDb = $this->_oModule->_oDb;
        $sToday = gmdate('Y-m-d', self::NOW_SEPTEMBER);
        $aDays = ['2001-09-07', '2001-09-08', $sToday];

        // 8 pages a day with 1 hit, one of them with 5 more, and 2 "ai" pages under the limit
        foreach ($aDays as $sDay) {
            foreach (range(1, 8) as $i)
                $oDb->addBotPageHit($sDay, 'search', '/p' . $i, self::NOW_SEPTEMBER);
            for ($i = 0; $i < 5; $i++)
                $oDb->addBotPageHit($sDay, 'search', '/p8', self::NOW_SEPTEMBER);
            $oDb->addBotPageHit($sDay, 'ai', '/a1', self::NOW_SEPTEMBER);
            $oDb->addBotPageHit($sDay, 'ai', '/a2', self::NOW_SEPTEMBER);
        }
        $iHits = $this->_hits();

        // pages with the same hits are kept by their hash: the same ones on every run
        $aHashes = [];
        foreach (range(1, 7) as $i)
            $aHashes['/p' . $i] = bin2hex(substr(hash('sha256', '/p' . $i, true), 0, 8));
        asort($aHashes);
        $aKept = array_merge(['/p8'], array_slice(array_keys($aHashes), 0, 2));
        sort($aKept);

        $this->assertSame(10, $this->_oModule->compactBotPages(self::NOW_SEPTEMBER, time() + 60), '5 pages of each past day');
        foreach (['2001-09-07', '2001-09-08'] as $sDay) {
            $aPages = $this->_pages($sDay, 'search');
            $this->assertSame(5, $aPages[''], 'their hits are in other pages');
            unset($aPages['']);
            $aPaths = array_keys($aPages);
            sort($aPaths);
            $this->assertSame($aKept, $aPaths, $sDay);
            $this->assertSame(6, $aPages['/p8']);
            $this->assertEquals(['/a1' => 1, '/a2' => 1], $this->_pages($sDay, 'ai'), 'a category under the limit stays as it is');
        }
        $this->assertCount(8, $this->_pages($sToday, 'search'), 'today is still being written');
        $this->assertSame($iHits, $this->_hits(), 'no hit is lost');
        $this->assertSame('2001-09-08', getParam('bx_analytics_bot_pages_compacted'));

        $this->assertSame(0, $this->_oModule->compactBotPages(self::NOW_SEPTEMBER, time() + 60), 'the days done are not read again');
        $this->assertSame(5, $this->_oModule->compactBotPages(self::NOW_SEPTEMBER + 86400, time() + 60), "the next day, today's pages are compacted too");
        $this->assertSame($sToday, getParam('bx_analytics_bot_pages_compacted'));

        // the report lists pages, other pages are a total of their own
        $oFilter = new BxAnalyticsFilter($this->_oModule, ['range' => 'custom', 'from' => '2001-09-07', 'to' => '2001-09-09', 'tz' => 'UTC'], self::NOW_SEPTEMBER);
        $aReport = $this->_oModule->getReports()->getBots($oFilter, ['tab_bots' => 'search']);
        $this->assertNotContains('', array_column($aReport['pages']['rows'], 'label'));
        $this->assertSame(15, $aReport['pages']['other']);
        $this->assertSame($iHits, $aReport['pages']['other'] + array_sum(array_column(array_column($aReport['pages']['rows'], 'values'), 'hits')) + 6, 'the pages of the AI tab and other pages add up to every hit');
    }

    public function testCompactionStopsAtTheDeadline()
    {
        $this->_setCnf('BOT_PAGES_PER_DAY', 1);
        $this->_setCnf('PRUNING_BATCH', 1);
        $this->_setOption('bx_analytics_bot_pages_compacted', '');
        $oDb = $this->_oModule->_oDb;
        foreach (['/a', '/b', '/c'] as $sPath)
            $oDb->addBotPageHit('2001-09-07', 'search', $sPath, self::NOW_SEPTEMBER);

        $this->assertSame(1, $this->_oModule->compactBotPages(self::NOW_SEPTEMBER, time()), 'one batch past the deadline');
        $this->assertSame('', getParam('bx_analytics_bot_pages_compacted'), 'a day half done is not marked done');
        $this->assertSame(1, $this->_oModule->compactBotPages(self::NOW_SEPTEMBER, time() + 60), 'the next run finishes it');
        $this->assertSame('2001-09-07', getParam('bx_analytics_bot_pages_compacted'));
        $this->assertSame(3, $this->_hits());
    }

    /**
     * A hit on each UTC day from 10 days before "now" to 2 days after, and more on the day of "now".
     */
    protected function _addHits($iNow)
    {
        $oDb = $this->_oModule->_oDb;
        $sToday = gmdate('Y-m-d', $iNow);
        for ($i = -10; $i <= 2; $i++) {
            $sDay = gmdate('Y-m-d', $iNow + $i * 86400);
            for ($j = $sDay == $sToday ? self::TODAY_HITS : 1; $j > 0; $j--)
                $this->assertTrue($oDb->addBotHit($sDay, 'Googlebot', 'search', 'core-web', '/', $iNow + $i * 86400));
        }
    }

    protected function _cleanup()
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM `bx_analytics_bots` WHERE `day` < '2002-01-01'");
        $oDb->query("DELETE FROM `bx_analytics_bot_pages` WHERE `day` < '2002-01-01'");
        $oDb->query("DELETE FROM `bx_analytics_limits` WHERE `bucket` < 1009843200");
    }

    protected function _setOption($sName, $sValue)
    {
        if (!array_key_exists($sName, $this->_aOptions))
            $this->_aOptions[$sName] = getParam($sName);

        setParam($sName, $sValue);
    }

    protected function _setCnf($sName, $mixedValue)
    {
        if (!array_key_exists($sName, $this->_aCnf))
            $this->_aCnf[$sName] = $this->_oModule->_oConfig->CNF[$sName];

        $this->_oModule->_oConfig->CNF[$sName] = $mixedValue;
    }

    /**
     * Pages of a day and category as path => hits; '' is other pages.
     */
    protected function _pages($sDay, $sCategory)
    {
        return array_map('intval', BxDolDb::getInstance()->getPairs("SELECT `path`, `hits` FROM `bx_analytics_bot_pages` WHERE `day` = :day AND `category` = :category", 'path', 'hits', ['day' => $sDay, 'category' => $sCategory]));
    }

    protected function _pagesCount()
    {
        return (int)BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `bx_analytics_bot_pages` WHERE `day` < '2002-01-01'");
    }

    protected function _hits()
    {
        return (int)BxDolDb::getInstance()->getOne("SELECT IFNULL(SUM(`hits`), 0) FROM `bx_analytics_bot_pages` WHERE `day` < '2002-01-01'");
    }

    protected function _column($sQuery)
    {
        return BxDolDb::getInstance()->getColumn($sQuery);
    }
}
