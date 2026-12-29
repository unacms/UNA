<?php

class BxDolAclQueryQueuedTestDouble extends BxDolAclQuery
{
    public $aDeleted = [];
    public $aCleaned = [];
    public $bResult = true;

    public function __construct()
    {
    }

    public function deleteQueuedLevelsByProfileId($iProfileId, $mixedTransactionId = '')
    {
        $this->aDeleted[] = [$iProfileId, $mixedTransactionId];

        return $this->bResult;
    }

    public function cleanLevelCurrentMemory($iProfileId)
    {
        $this->aCleaned[] = $iProfileId;
    }
}

/**
 * What is deleted when a subscription is changed: the memberships queued by the transactions given
 * only, and what was read about the levels of the profile is forgotten.
 */
class BxDolAclQueuedTest extends BxDolTestCase
{
    public function testUnsetQueuedMembershipsPassesTheTransactions(): void
    {
        $oDb = new BxDolAclQueryQueuedTestDouble();
        $oAcl = $this->bxAcl($oDb);

        $this->assertTrue($oAcl->unsetQueuedMemberships(7, ['lic_1', 'lic_2']));
        $this->assertSame([[7, ['lic_1', 'lic_2']]], $oDb->aDeleted);
        $this->assertSame([7], $oDb->aCleaned);

        $this->assertTrue($oAcl->unsetQueuedMemberships(8, 'lic_1'));
        $this->assertSame([8, 'lic_1'], $oDb->aDeleted[1]);

        $this->assertTrue($oAcl->unsetQueuedMemberships(9));
        $this->assertSame([9, ''], $oDb->aDeleted[2]);

        $oDb->bResult = false;
        $this->assertFalse($oAcl->unsetQueuedMemberships(10, []));
        $this->assertSame([10, []], $oDb->aDeleted[3]);
        $this->assertSame([7, 8, 9, 10], $oDb->aCleaned);
    }

    public function testUnsetQueuedMembershipsForgetsWhatWasRead(): void
    {
        $oProperty = new ReflectionProperty(BxDolAcl::class, '_aCacheData');
        $aBackup = $oProperty->getValue();

        try {
            $oProperty->setValue(null, [
                '1_0' => ['id' => 1],
                '1_1700000000' => ['id' => 1],
                '11_0' => ['id' => 11],
                '2_0' => ['id' => 2],
            ]);

            $oAcl = $this->bxAcl(new BxDolAclQueryQueuedTestDouble());
            $oAcl->unsetQueuedMemberships(1);

            $aCache = $oProperty->getValue();
            $this->assertArrayNotHasKey('1_0', $aCache);
            $this->assertArrayNotHasKey('1_1700000000', $aCache);
            $this->assertArrayHasKey('11_0', $aCache);
            $this->assertArrayHasKey('2_0', $aCache);
        }
        finally {
            $oProperty->setValue(null, $aBackup);
        }
    }

    private function bxAcl($oDb)
    {
        $oAcl = (new ReflectionClass(BxDolAcl::class))->newInstanceWithoutConstructor();
        $this->bxSetProtected($oAcl, 'oDb', $oDb);

        return $oAcl;
    }
}
