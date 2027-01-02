<?php

class BxDolAclQueryQueuedSqlTestDouble extends BxDolAclQuery
{
    public $aQueries = [];
    public $iResult = 1;

    public function __construct()
    {
    }

    public function query($oStatement, $aBindings = array(), $bVerbose = null)
    {
        $this->aQueries[] = [$oStatement, $aBindings];

        return $this->iResult;
    }
}

/**
 * Which queued memberships are deleted: the ones of the transactions given, and nothing when there
 * is no transaction to delete by.
 */
class BxDolAclQueryQueuedTest extends \PHPUnit\Framework\TestCase
{
    public function testExplicitExpiryOverridesPeriodAndReserveWithoutLeavingBindings(): void
    {
        BxDolDb::getInstance();
        $o = new BxDolAclQueryQueuedSqlTestDouble();
        $aPeriod = ['period' => 2, 'period_unit' => MEMBERSHIP_PERIOD_UNIT_WEEK, 'period_reserve' => 3, 'period_trial' => true];
        $this->assertTrue($o->insertLevelByProfileId(5, 3, 1000, $aPeriod, 'renewal', 2000));
        [$sQuery, $aBindings] = $o->aQueries[0];
        $this->assertStringContainsString('FROM_UNIXTIME(:date_expires)', $sQuery->queryString);
        $this->assertSame(2000, $aBindings['date_expires']);
        $this->assertSame('trial', $aBindings['state']);
        $this->assertArrayNotHasKey('period', $aBindings);
        $this->assertArrayNotHasKey('reserve', $aBindings);

        $this->assertTrue($o->insertLevelByProfileId(5, 3, 1000, $aPeriod, 'initial'));
        [$sQuery, $aBindings] = $o->aQueries[1];
        $this->assertStringContainsString('INTERVAL :period DAY', $sQuery->queryString);
        $this->assertStringContainsString('INTERVAL :reserve DAY', $sQuery->queryString);
        $this->assertSame(14, $aBindings['period']);
        $this->assertSame(3, $aBindings['reserve']);
        $this->assertSame('trial', $aBindings['state']);
    }

    public function testDeleteQueuedLevelsByProfileIdWithTransactions(): void
    {
        BxDolDb::getInstance();

        $oQuery = new BxDolAclQueryQueuedSqlTestDouble();

        $this->assertTrue($oQuery->deleteQueuedLevelsByProfileId(5, ['', 'NULL', 'lic_1', 'lic_1', 'lic_2']));
        $this->assertCount(1, $oQuery->aQueries);
        $this->assertStringContainsString("`IDMember`=:member_id AND `DateStarts`>NOW()", $oQuery->aQueries[0][0]);
        $this->assertStringContainsString("AND `TransactionID` IN ('lic_1','lic_2')", $oQuery->aQueries[0][0]);
        $this->assertSame(['member_id' => 5], $oQuery->aQueries[0][1]);
    }

    public function testDeleteQueuedLevelsByProfileIdWithoutTransactions(): void
    {
        BxDolDb::getInstance();

        $oQuery = new BxDolAclQueryQueuedSqlTestDouble();

        $this->assertFalse($oQuery->deleteQueuedLevelsByProfileId(5, []));
        $this->assertFalse($oQuery->deleteQueuedLevelsByProfileId(5, ['', 'NULL']));
        $this->assertSame([], $oQuery->aQueries);
    }

    public function testDeleteQueuedLevelsByProfileIdWithOneTransaction(): void
    {
        BxDolDb::getInstance();

        $oQuery = new BxDolAclQueryQueuedSqlTestDouble();

        $this->assertTrue($oQuery->deleteQueuedLevelsByProfileId(5, 'lic_1'));
        $this->assertStringContainsString("AND `TransactionID`=:transaction_id", $oQuery->aQueries[0][0]);
        $this->assertSame(['member_id' => 5, 'transaction_id' => 'lic_1'], $oQuery->aQueries[0][1]);

        $oQuery->aQueries = [];
        $oQuery->iResult = 0;
        $this->assertFalse($oQuery->deleteQueuedLevelsByProfileId(5));
        $this->assertStringNotContainsString('TransactionID', $oQuery->aQueries[0][0]);
        $this->assertSame(['member_id' => 5], $oQuery->aQueries[0][1]);
    }
}
