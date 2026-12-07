<?php

/**
 * Verifies BxDolProfileQuery::isOnlineBatch() / isOnline() batching and in-request caching,
 * plus Timeline API and Profile SearchResult wiring that eliminates N+1 online status queries.
 */
class BxDolProfileQueryOnlineBatchTest extends BxDolTestCase
{
    public function testIsOnlineBatchReturnsEmptyWithoutQueryForEmptyOrInvalidIds(): void
    {
        $oQuery = new class extends BxDolProfileQuery {
            public int $iQueries = 0;

            public function __construct()
            {
            }

            public function getColumn($sQuery, $aBindings = [], $iColumn = 0)
            {
                $this->iQueries++;
                return [];
            }

            public function getOne($sQuery, $aBindings = [], $iIndex = 0)
            {
                $this->iQueries++;
                return 0;
            }
        };

        $this->assertSame([], $oQuery->isOnlineBatch([]));
        $this->assertSame([], $oQuery->isOnlineBatch([0, -5, '', null]));
        $this->assertFalse($oQuery->isOnline(0));
        $this->assertFalse($oQuery->isOnline(-1));
        $this->assertSame(0, $oQuery->iQueries, 'Empty or non-positive profile IDs must not hit the database.');
    }

    public function testIsOnlineBatchQueriesOnceAndPrimesIsOnlineCache(): void
    {
        $aIds = [900001, 900002, 900003];

        $oQuery = new class extends BxDolProfileQuery {
            public int $iBatchQueries = 0;
            public int $iSingleQueries = 0;
            public string $sLastSql = '';

            public function __construct()
            {
            }

            public function implode_escape($aValues, $sGlue = ',')
            {
                return implode($sGlue, array_map('intval', $aValues));
            }

            public function prepare($sQuery, ...$aArgs)
            {
                return $sQuery;
            }

            public function getColumn($sQuery, $aBindings = [], $iColumn = 0)
            {
                $this->iBatchQueries++;
                $this->sLastSql = $sQuery;
                return [900001, '900003'];
            }

            public function getOne($sQuery, $aBindings = [], $iIndex = 0)
            {
                $this->iSingleQueries++;
                return 0;
            }

            public function clearOnlineCache(array $aProfileIds): void
            {
                foreach ($aProfileIds as $iId)
                    unset(self::$_aDbCacheData['BxDolProfileQuery::isOnline' . (int)$iId]);
            }
        };

        $oQuery->clearOnlineCache($aIds);
        try {
            $aStatus = $oQuery->isOnlineBatch(['900001', 900001, 900002, 900003, 0]);

            $this->assertSame([
                900001 => true,
                900002 => false,
                900003 => true,
            ], $aStatus);
            $this->assertSame(1, $oQuery->iBatchQueries, 'Batch lookup executes a single SQL query for all uncached IDs.');
            $this->assertStringContainsString('900001,900002,900003', $oQuery->sLastSql);

            // Subsequent single and batch lookups must hit the in-memory cache with zero queries.
            $this->assertTrue($oQuery->isOnline(900001));
            $this->assertFalse($oQuery->isOnline(900002));
            $this->assertTrue($oQuery->isOnline(900003));
            $this->assertSame([900001 => true, 900002 => false], $oQuery->isOnlineBatch([900001, 900002]));
            $this->assertSame(1, $oQuery->iBatchQueries, 'Cached batch lookup does not query the database again.');
            $this->assertSame(0, $oQuery->iSingleQueries, 'Primed isOnline() calls execute zero extra queries.');
        }
        finally {
            $oQuery->clearOnlineCache($aIds);
        }
    }

    public function testTimelineAndProfileApisUseBatchOnlinePriming(): void
    {
        $sTimeline = file_get_contents(__DIR__ . '/../../../../modules/boonex/timeline/classes/BxTimelineTemplate.php');
        $this->assertIsString($sTimeline);
        $this->assertStringContainsString('$oProfileQuery->isOnlineBatch($aProfileIds);', $sTimeline);
        $this->assertStringContainsString("BxDolProfile::getData(\$iAuthorId, ['with_online' => true])", $sTimeline);

        $sSearchResult = file_get_contents(__DIR__ . '/../../../../modules/base/profile/classes/BxBaseModProfileSearchResult.php');
        $this->assertIsString($sSearchResult);
        $this->assertStringContainsString('$oProfileQuery->isOnlineBatch(array_values($aProfileMap));', $sSearchResult);

        $sProfileModule = file_get_contents(__DIR__ . '/../../../../modules/base/profile/classes/BxBaseModProfileModule.php');
        $this->assertIsString($sProfileModule);
        $this->assertStringContainsString("'online' => \$oProfile !== false ? \$oProfile->isOnline() : false,", $sProfileModule);
    }
}
