<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class PaidLevelCancellationTest extends BxDolIntegrationTestCase
{
    public function testStoppingRenewalKeepsPaidAccessUntilExpiry(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_acl'))
            $this->markTestSkipped('Paid Levels is not installed.');

        $oModule = BxDolModule::getInstance('bx_acl');
        $oDb = BxDolDb::getInstance();
        $oAcl = BxDolAcl::getInstance();
        $iAccount = (int)$this->bxAccount('admin')->id();
        $iLevel = (int)$oDb->getOne("SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = '_adm_prm_txt_level_premium'");
        $this->assertGreaterThan(0, $iLevel);
        $sLicense = bin2hex(random_bytes(8));
        $iEnd = time() + 86400;
        $iPrice = 0;
        $this->assertSame(1, (int)$oDb->query("INSERT INTO `sys_profiles` SET `account_id`=:account, `type`='bx_persons', `content_id`=0, `status`='active'", ['account' => $iAccount]));
        $iProfile = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iProfile);
        try {
            $this->assertSame(1, (int)$oDb->query("INSERT INTO `bx_acl_level_prices` SET `name`=:name, `level_id`=:level, `price`=20,
                `period_unit`='month', `description`='', `details`='', `order`=1", ['name' => $sLicense, 'level' => $iLevel]));
            $iPrice = (int)$oDb->lastId();
            $this->assertGreaterThan(0, $iPrice);
            $this->assertTrue($oModule->_oDb->insertLicense([
                'profile_id' => $iProfile, 'price_id' => $iPrice, 'type' => BX_ACL_LICENSE_TYPE_RECURRING,
                'order' => $sLicense, 'license' => $sLicense, 'added' => time(),
            ]));
            $this->assertTrue(BxDolAclQuery::getInstance()->insertLevelByProfileId($iProfile, $iLevel, time() - 60, [], $sLicense, $iEnd));
            foreach ([0, 7] as $iTrial) {
                $oDb->query("UPDATE `bx_acl_level_prices` SET `trial`=:trial WHERE `id`=:id", ['trial' => $iTrial, 'id' => $iPrice]);
                $bResult = $oModule->serviceCancelSubscriptionItem($iProfile, 0, $iPrice, 1, $sLicense);
                $aPaid = $oAcl->getMemberMembershipInfo($iProfile, $iEnd - 1, true);
                $this->assertSame($iLevel, (int)$aPaid['id']);
                $this->assertSame($sLicense, $aPaid['transaction_id']);
                $this->assertSame($iEnd, (int)$aPaid['date_expires']);
                $this->assertSame(MEMBERSHIP_ID_STANDARD, (int)$oAcl->getMemberMembershipInfo($iProfile, $iEnd, true)['id']);
                $this->assertTrue($bResult);
            }
            $this->assertFalse($oModule->serviceCancelSubscriptionItem($iProfile, 0, 0, 1, $sLicense));
        } finally {
            $oDb->query("DELETE FROM `sys_acl_levels_members` WHERE `IDMember`=:id", ['id' => $iProfile]);
            $oDb->query("DELETE FROM `bx_acl_licenses` WHERE `profile_id`=:id", ['id' => $iProfile]);
            $oDb->query("DELETE FROM `bx_acl_level_prices` WHERE `id`=:id AND `name`=:name", ['id' => $iPrice, 'name' => $sLicense]);
            $oDb->query("DELETE FROM `sys_profiles` WHERE `id`=:id", ['id' => $iProfile]);
        }
    }
}
