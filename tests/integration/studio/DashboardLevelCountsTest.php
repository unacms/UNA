<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Studio > Dashboard > Memberships counts only the profiles of enabled profile apps (people, organizations): a context
 * (group, event, space, channel) holds no level and would otherwise be counted as Standard.
 */
#[Group('integration')]
class DashboardLevelCountsTest extends BxDolIntegrationTestCase
{
    private array $_aProfiles = [];

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($this->_aProfiles as $iId)
            $oDb->query("DELETE FROM `sys_profiles` WHERE `id` = :id", ['id' => $iId]);

        parent::tearDown();
    }

    public function testContextsAreLeftOutAndPeopleCounted(): void
    {
        $aApps = array_column(BxDolModuleQuery::getInstance()->getModulesBy(['type' => 'modules_subtypes', 'value' => BX_DOL_MODULE_SUBTYPE_PROFILE, 'active' => 1]), 'name');
        if (empty($aApps))
            $this->markTestSkipped('No profile app is enabled.');

        $iAccount = (int)BxDolDb::getInstance()->getOne("SELECT `id` FROM `sys_accounts` ORDER BY `id` ASC LIMIT 1");
        if (!$iAccount)
            $this->markTestSkipped('The site has no account.');

        $oQuery = new BxDolStudioDashboardQuery();
        $iStandard = MEMBERSHIP_ID_STANDARD;
        $iBefore = (int)($oQuery->getLevelsMembersCount()[$iStandard] ?? 0);

        // A profile of a type no profile app has, like a group's.
        $this->_addProfile($iAccount, 'bx_dashboard_test_context');
        $this->assertSame($iBefore, (int)($oQuery->getLevelsMembersCount()[$iStandard] ?? 0), 'A context is not counted as Standard.');

        $this->_addProfile($iAccount, $aApps[0]);
        $this->assertSame($iBefore + 1, (int)($oQuery->getLevelsMembersCount()[$iStandard] ?? 0), 'A profile of a profile app is counted.');

        $aSince = $oQuery->getLevelMembersSinceBy($iStandard, '%Y', 0);
        $this->assertSame($iBefore + 1, (int)array_sum($aSince), 'The chart counts the same profiles.');
    }

    private function _addProfile(int $iAccount, string $sType): void
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `sys_profiles` SET `account_id` = :account, `type` = :type, `content_id` = 0, `status` = 'active'", ['account' => $iAccount, 'type' => $sType]);
        $this->_aProfiles[] = (int)$oDb->lastId();
    }
}
