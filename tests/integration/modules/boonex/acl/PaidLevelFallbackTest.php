<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PaidLevelFallbackTest extends BxDolIntegrationTestCase
{
    private int $iProfile = 0;
    private int $iFree = 0;
    private int $iPaid;
    private int $iPrice = 0;
    private string $sKey;
    private $oModule;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['bx_acl', 'bx_persons'] as $sModule) {
            if (!BxDolModuleQuery::getInstance()->isEnabledByName($sModule)) {
                $this->markTestSkipped($sModule . ' is not installed.');
            }
        }
        $this->oModule = BxDolModule::getInstance('bx_acl');
        $oDb = BxDolDb::getInstance();
        $this->sKey = bin2hex(random_bytes(8));
        $this->iPaid = (int)$oDb->getOne("SELECT `ID` FROM `sys_acl_levels` WHERE `Name`='_adm_prm_txt_level_premium'");
        $this->assertGreaterThan(0, $this->iPaid);
        $oDb->query("INSERT INTO `sys_profiles` SET `account_id`=:account, `type`='bx_persons', `content_id`=0, `status`='active'",
            ['account' => $this->bxAccount()->id()]);
        $this->iProfile = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $this->iProfile);
        $oDb->query("INSERT INTO `sys_acl_levels` SET `Name`=:name, `Active`='yes', `Purchasable`='no', `Removable`='yes', `UnavailableTo`=''",
            ['name' => $this->sKey]);
        $this->iFree = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $this->iFree);
        $oDb->query("INSERT INTO `bx_acl_level_prices` SET `name`=:name, `level_id`=:level, `price`=20, `period`=7,
            `period_unit`='day', `description`='', `details`='', `order`=1, `immediate`=1",
            ['name' => $this->sKey, 'level' => $this->iPaid]);
        $this->iPrice = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $this->iPrice);
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        if ($this->iProfile) {
            $oDb->query("DELETE FROM `sys_acl_levels_members` WHERE `IDMember`=:id", ['id' => $this->iProfile]);
            $oDb->query("DELETE FROM `bx_acl_licenses` WHERE `profile_id`=:id", ['id' => $this->iProfile]);
            $oDb->query("DELETE FROM `sys_profiles` WHERE `id`=:id", ['id' => $this->iProfile]);
        }
        if ($this->iPrice) {
            $oDb->query("DELETE FROM `bx_acl_level_prices` WHERE `id`=:id AND `name`=:name", ['id' => $this->iPrice, 'name' => $this->sKey]);
        }
        if ($this->iFree) {
            $oDb->query("DELETE FROM `sys_acl_levels` WHERE `ID`=:id AND `Name`=:name", ['id' => $this->iFree, 'name' => $this->sKey]);
        }
        parent::tearDown();
    }

    private function grant(int $iLevel, int $iEnd = 0): void
    {
        $this->assertTrue(BxDolAclQuery::getInstance()->insertLevelByProfileId($this->iProfile, $iLevel, time() - 60, ['period' => 0], 'NULL', $iEnd));
    }

    private function buy(string $sOrder, int $iDays = 7): int
    {
        $sLicense = bin2hex(random_bytes(8));
        BxDolDb::getInstance()->query("UPDATE `bx_acl_level_prices` SET `period`=:days WHERE `id`=:id", ['days' => $iDays, 'id' => $this->iPrice]);
        $this->assertNotEmpty($this->oModule->serviceRegisterSubscriptionItem($this->iProfile, 0, $this->iPrice, 1, $sOrder, $sLicense));
        $aCurrent = BxDolAcl::getInstance()->getMemberMembershipInfo($this->iProfile, 0, true);
        $this->assertSame($this->iPaid, (int)$aCurrent['id']);
        $this->assertSame($sLicense, $aCurrent['transaction_id']);
        return (int)$aCurrent['date_expires'];
    }

    private function levelAt(int $iWhen): int
    {
        return (int)BxDolAcl::getInstance()->getMemberMembershipInfo($this->iProfile, $iWhen, true)['id'];
    }

    public function testRenewalThenCancellationKeepsCustomLevelAfterReserve(): void
    {
        $this->grant($this->iFree);
        $iEnd = $this->buy($this->sKey);
        $iNext = $this->buy($this->sKey, 30);
        $this->assertGreaterThan($iEnd, $iNext);
        $this->assertTrue($this->oModule->serviceCancelSubscriptionItem($this->iProfile, 0, $this->iPrice, 1, $this->sKey));
        $this->assertSame($this->iPaid, $this->levelAt($iNext - 1));
        $this->assertSame($this->iFree, $this->levelAt($iNext));
        $this->assertSame(2, (int)BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `sys_acl_levels_members` WHERE `IDMember`=:profile", ['profile' => $this->iProfile]));
    }

    public function testOriginalEndIsNotExtended(): void
    {
        $iOriginalEnd = time() + 90 * 86400;
        $this->grant($this->iFree, $iOriginalEnd);
        $iEnd = $this->buy($this->sKey);
        $this->assertSame($this->iFree, $this->levelAt($iEnd));
        $this->assertSame(MEMBERSHIP_ID_STANDARD, $this->levelAt($iOriginalEnd));
    }

    public function testExpiredFreeLevelDoesNotComeBack(): void
    {
        $this->grant($this->iFree, time() + 60);
        $this->assertSame(MEMBERSHIP_ID_STANDARD, $this->levelAt($this->buy($this->sKey)));
    }

    public function testNoRestorationOfBuiltInRoles(): void
    {
        $this->grant(MEMBERSHIP_ID_MODERATOR);
        $this->assertSame(MEMBERSHIP_ID_STANDARD, $this->levelAt($this->buy($this->sKey)));
    }

    public function testLevelDisabledBeforeExpiryIsNotGranted(): void
    {
        $this->grant($this->iFree);
        $iEnd = $this->buy($this->sKey);
        BxDolDb::getInstance()->query("UPDATE `sys_acl_levels` SET `Active`='no' WHERE `ID`=:level", ['level' => $this->iFree]);
        BxDolAcl::getInstance()->clearMembershipCache($this->iProfile);
        $this->assertSame(MEMBERSHIP_ID_STANDARD, $this->levelAt($iEnd));
    }

    public function testExplicitReassignmentSupersedesTheQueue(): void
    {
        $this->grant($this->iFree);
        $iEnd = $this->buy($this->sKey);
        $this->assertTrue(BxDolAcl::getInstance()->setMembership($this->iProfile, MEMBERSHIP_ID_STANDARD, 0, true, '', false));
        $this->assertSame(MEMBERSHIP_ID_STANDARD, $this->levelAt($iEnd));
    }

    public function testExplicitStandardPlanWinsAfterBothPaidOrders(): void
    {
        $this->grant($this->iFree);
        $iEnd = $this->buy($this->sKey, 30);
        $sSecond = bin2hex(random_bytes(8));
        $this->buy($sSecond);
        $oDb = BxDolDb::getInstance();
        $iStandard = (int)$oDb->getOne("SELECT `id` FROM `bx_acl_level_prices` WHERE `level_id`=:level AND `price`=0 LIMIT 1",
            ['level' => MEMBERSHIP_ID_STANDARD]);
        $this->assertGreaterThan(0, $iStandard);
        $this->assertNotEmpty($this->oModule->serviceReregisterSubscriptionItem($this->iProfile, 0, $this->iPrice, $iStandard,
            $sSecond, ['date_next' => time() + 86400]));
        $this->assertSame($this->iPaid, $this->levelAt($iEnd - 1));
        $this->assertSame(MEMBERSHIP_ID_STANDARD, $this->levelAt($iEnd));
    }

    public function testSecondPaidOrderDoesNotDiscardTheLongerOne(): void
    {
        $this->grant($this->iFree);
        $iEnd = $this->buy($this->sKey, 30);
        $iNext = $this->buy(bin2hex(random_bytes(8)));
        $this->assertSame($iEnd, $iNext);
        $this->assertSame($this->iPaid, $this->levelAt($iEnd - 1));
        $this->assertSame($this->iFree, $this->levelAt($iEnd));
    }
}
