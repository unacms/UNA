<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The "Muted" block of the Manage Timeline page: a grid block for the apps (it was the site's HTML, which NEO printed as
 * text), and a grid that works with the mutes in its own callbacks too, where the profile comes with the request.
 */
#[Group('integration')]
class TimelineMutedGridTest extends BxDolIntegrationTestCase
{
    private const OBJECT = 'bx_timeline_mute';

    private array $_aGetBackup = [];
    private int $_iProfileId = 0;
    private int $_iMutedId = 0;
    private bool $_bAdded = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_aGetBackup = $_GET;

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $this->bxLoginAsAdmin();
        $this->_iProfileId = (int)bx_get_logged_profile_id();
        $this->_iMutedId = (int)BxDolDb::getInstance()->getOne(
            "SELECT `p`.`id` FROM `sys_profiles` AS `p` INNER JOIN `sys_accounts` AS `a` ON `a`.`id`=`p`.`account_id`
             WHERE `p`.`id`<>:id AND `p`.`status`='active' AND `p`.`type`<>'system'
               AND `p`.`id` NOT IN (SELECT `content` FROM `bx_timeline_mute` WHERE `initiator`=:id) ORDER BY `p`.`id` LIMIT 1",
            ['id' => $this->_iProfileId]
        );
        if (!$this->_iMutedId)
            $this->markTestSkipped('There is no other profile to mute.');

        $this->_bAdded = (bool)$this->mutes()->addConnection($this->_iProfileId, $this->_iMutedId);
        $this->assertTrue($this->_bAdded);
    }

    protected function tearDown(): void
    {
        if ($this->_bAdded)
            BxDolDb::getInstance()->query("DELETE FROM `bx_timeline_mute` WHERE `initiator`=:i AND `content`=:c", ['i' => $this->_iProfileId, 'c' => $this->_iMutedId]);

        $_GET = $this->_aGetBackup;
        unset($GLOBALS['bxDolClasses']['BxDolGrid!' . self::OBJECT]);
        parent::tearDown();
    }

    public function testAppsGetAGridBlock(): void
    {
        $oModule = BxDolModule::getInstance('bx_timeline');
        $oIsApi = new ReflectionProperty($oModule, '_bIsApi');
        $bBackup = $oIsApi->getValue($oModule);
        $oIsApi->setValue($oModule, true);
        try {
            $this->grid(0, true);
            $aBlocks = $oModule->serviceGetBlockMuted();
        }
        finally {
            $oIsApi->setValue($oModule, $bBackup);
        }

        $this->assertIsArray($aBlocks);
        $this->assertSame('grid', $aBlocks[0]['type']);
        $aGrid = $aBlocks[0]['data'];
        $this->assertSame(self::OBJECT, $aGrid['settings']['object']);
        $this->assertSame($this->_iProfileId, (int)$aGrid['settings']['query_append']['profile_id'], 'The callbacks get the profile.');
    }

    public function testRowsAreData(): void
    {
        $aRow = $this->mutedRow($this->grid($this->_iProfileId, true)->getCodeAPI(true));

        $this->assertNotNull($aRow);
        $this->assertSame('profile', $aRow['name']['type']);
        $this->assertSame('time', $aRow['info']['type']);
        $this->assertIsInt($aRow['info']['data']);
    }

    public function testDeleteUnmutes(): void
    {
        $oGrid = $this->grid($this->_iProfileId, true);
        $_GET['ids'] = [$this->_iMutedId];
        $oGrid->performActionDelete();

        $this->assertFalse((bool)$this->mutes()->isConnected($this->_iProfileId, $this->_iMutedId));
    }

    public function testOthersDontSeeWhomAMemberMuted(): void
    {
        $this->bxBecomeGuest();

        $this->assertSame([], $this->grid($this->_iProfileId, true)->getCodeAPI(true));
        $this->assertSame('', $this->grid($this->_iProfileId, false)->getCode());
    }

    private function mutes(): BxDolConnection
    {
        return BxDolConnection::getObjectInstance('bx_timeline_mute');
    }

    /** The grid as a callback makes it: a new object, with the profile in the request. */
    private function grid(int $iProfileId, bool $bIsApi): BxTimelineGridMute
    {
        unset($GLOBALS['bxDolClasses']['BxDolGrid!' . self::OBJECT], $_GET['profile_id']);
        if ($iProfileId)
            $_GET['profile_id'] = $iProfileId;

        $oGrid = BxDolGrid::getObjectInstance(self::OBJECT);
        (new ReflectionProperty($oGrid, '_bIsApi'))->setValue($oGrid, $bIsApi);

        return $oGrid;
    }

    private function mutedRow(array $aGrid): ?array
    {
        foreach ($aGrid['data'] ?? [] as $aRow)
            if ((int)$aRow['id'] === $this->_iMutedId)
                return $aRow;

        return null;
    }
}
