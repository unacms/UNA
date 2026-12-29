<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StudioActionLevelsTest extends BxDolIntegrationTestCase
{
    private int $iAction = 0;
    private BxDolStudioPermissionsQuery $oQuery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bxLoginAsAdmin();
        $this->oQuery = new BxDolStudioPermissionsQuery();
        $this->oQuery->query("INSERT INTO `sys_acl_actions` SET `Name` = 'test membership selection', `Module` = 'system',
            `Title` = '_sys_acl_action_report_view', `Desc` = '', `DisabledForLevels` = 3");
        $this->iAction = (int)$this->oQuery->lastId();
        $this->assertGreaterThan(0, $this->iAction);
        $this->assertTrue($this->oQuery->switchAction(MEMBERSHIP_ID_ADMINISTRATOR, $this->iAction, true,
            ['AllowedCount' => 12, 'AllowedPeriodLen' => 24, 'AdditionalParamValue' => 'keep']));
        $this->assertTrue($this->oQuery->switchAction(MEMBERSHIP_ID_STANDARD, $this->iAction, true));
    }

    protected function tearDown(): void
    {
        if($this->iAction) {
            $this->oQuery->query("DELETE FROM `sys_acl_matrix` WHERE `IDAction` = :id", ['id' => $this->iAction]);
            $this->oQuery->query("DELETE FROM `sys_acl_actions` WHERE `ID` = :id", ['id' => $this->iAction]);
        }
        parent::tearDown();
    }

    public function testRestrictionAndAdditionLeaveExistingLimitsAndProtectedRowsAlone(): void
    {
        $oQuery = $this->oQuery;
        $iId = $this->iAction;
        $this->assertTrue($oQuery->switchAction(1, $iId, true));
        $aLevels = $oQuery->getActionLevels($iId);
        $this->assertArrayNotHasKey(1, $aLevels);
        $this->assertArrayNotHasKey(2, $aLevels);
        $sRevision = $oQuery->getActionLevelsRevision($iId, $aLevels);
        $this->assertTrue($oQuery->saveActionLevels($iId, [(string)MEMBERSHIP_ID_ADMINISTRATOR], $sRevision));
        $aAfter = $oQuery->getActionLevels($iId);
        $this->assertSame($aLevels[MEMBERSHIP_ID_ADMINISTRATOR], $aAfter[MEMBERSHIP_ID_ADMINISTRATOR]);
        $this->assertNull($aAfter[MEMBERSHIP_ID_STANDARD]['IDLevel']);
        $this->assertEquals(1, $oQuery->getOne("SELECT COUNT(*) FROM `sys_acl_matrix` WHERE `IDAction` = :id AND `IDLevel` = 1", ['id' => $iId]));
        $this->assertFalse($oQuery->saveActionLevels($iId, [MEMBERSHIP_ID_STANDARD], $sRevision), 'An old popup cannot undo a newer change');

        $sRevision = $oQuery->getActionLevelsRevision($iId, $aAfter);
        $this->assertTrue($oQuery->saveActionLevels($iId, [MEMBERSHIP_ID_STANDARD, MEMBERSHIP_ID_ADMINISTRATOR], $sRevision));
        $this->assertSame($aLevels, $oQuery->getActionLevels($iId));
    }

    public function testInvalidSelectionAndConcurrentLimitChangeAreRejected(): void
    {
        $oQuery = $this->oQuery;
        $iId = $this->iAction;
        $aLevels = $oQuery->getActionLevels($iId);
        $sRevision = $oQuery->getActionLevelsRevision($iId, $aLevels);
        foreach([[], [1], [2], ['3.1'], ['999999'], [3, []], '3', null] as $aSelected)
            $this->assertFalse($oQuery->saveActionLevels($iId, $aSelected, $sRevision));
        $this->assertSame($aLevels, $oQuery->getActionLevels($iId));
        $oQuery->updateOptions(MEMBERSHIP_ID_STANDARD, $iId, ['AllowedCount' => 23]);
        $this->assertFalse($oQuery->saveActionLevels($iId, [MEMBERSHIP_ID_ADMINISTRATOR], $sRevision));
        $this->assertEquals(23, $oQuery->getActionLevels($iId)[MEMBERSHIP_ID_STANDARD]['AllowedCount']);
    }
}
