<?php

/**
 * The memory keys getLevelCurrent keeps a profile's level under, for any moment of time.
 */
class BxDolAclQueryMemoryTest extends \PHPUnit\Framework\TestCase
{
    public function testGetLevelCurrentKey(): void
    {
        $this->assertSame('BxDolAclQuery::getLevelCurrent5_0', BxDolAclQuery::getLevelCurrentKey(5, 0));
        $this->assertSame('BxDolAclQuery::getLevelCurrent5_1700000000', BxDolAclQuery::getLevelCurrentKey('5', '1700000000'));
    }

    public function testKeysOfDifferentProfilesDoNotOverlap(): void
    {
        $sPrefix = 'BxDolAclQuery::getLevelCurrent1_';

        $this->assertStringStartsWith($sPrefix, BxDolAclQuery::getLevelCurrentKey(1, 0));
        $this->assertStringStartsNotWith($sPrefix, BxDolAclQuery::getLevelCurrentKey(11, 0));
        $this->assertStringStartsNotWith($sPrefix, BxDolAclQuery::getLevelCurrentKey(111, 0));
    }

    public function testCleanLevelCurrentMemory(): void
    {
        $oProperty = new ReflectionProperty(BxDolDb::class, '_aDbCacheData');
        $aBackup = $oProperty->getValue();

        try {
            $oProperty->setValue(null, [
                'BxDolAclQuery::getLevelCurrent1_0' => ['id' => 1],
                'BxDolAclQuery::getLevelCurrent1_1700000000' => ['id' => 1],
                'BxDolAclQuery::getLevelCurrent11_0' => ['id' => 11],
                'BxDolAclQuery::getLevelCurrent2_0' => ['id' => 2],
                'BxDolAclQuery::getLevelByIdCached3' => ['id' => 3],
            ]);

            $oQuery = (new ReflectionClass(BxDolAclQuery::class))->newInstanceWithoutConstructor();
            $oQuery->cleanLevelCurrentMemory(1);

            $aCache = $oProperty->getValue();
            $this->assertArrayNotHasKey('BxDolAclQuery::getLevelCurrent1_0', $aCache);
            $this->assertArrayNotHasKey('BxDolAclQuery::getLevelCurrent1_1700000000', $aCache);
            $this->assertArrayHasKey('BxDolAclQuery::getLevelCurrent11_0', $aCache);
            $this->assertArrayHasKey('BxDolAclQuery::getLevelCurrent2_0', $aCache);
            $this->assertArrayHasKey('BxDolAclQuery::getLevelByIdCached3', $aCache);
        }
        finally {
            $oProperty->setValue(null, $aBackup);
        }
    }
}
