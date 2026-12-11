<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * A member's notification settings keep their order when one is turned off: settings with the same order number
 * (New comments and Mentions are both 1) go by their group, not in whatever order MySQL returns them.
 */
#[Group('integration')]
class NotificationsSettingsOrderTest extends BxDolIntegrationTestCase
{
    protected $oModule;
    protected int $iUserId = 0;
    protected array $aActiveBackup = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_notifications'))
            $this->markTestSkipped('Notifications is not installed.');

        $this->oModule = BxDolModule::getInstance('bx_notifications');
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach ($this->aActiveBackup as $iSettingId => $iActive)
            $oDb->query("UPDATE `bx_notifications_settings2users` SET `active`=:active WHERE `user_id`=:user_id AND `setting_id`=:setting_id", [
                'active' => $iActive,
                'user_id' => $this->iUserId,
                'setting_id' => $iSettingId,
            ]);

        parent::tearDown();
    }

    protected function grid(bool $bGrouped): BxNtfsGridSettingsCommon
    {
        $aObject = BxDolGridQuery::getGridObject('bx_notifications_settings_common');
        if (empty($aObject))
            $this->markTestSkipped('No settings grid.');

        require_once(BX_DIRECTORY_PATH_ROOT . $aObject['override_class_file']);

        // A new grid each time: its query takes the user and delivery conditions once.
        $oGrid = new BxNtfsGridSettingsCommon($aObject);
        $oGrid->setGrouped($bGrouped);
        $oGrid->setDeliveryType(BX_BASE_MOD_NTFS_DTYPE_SITE);
        $oGrid->setUserId($this->iUserId);

        return $oGrid;
    }

    /**
     * The rows the grid shows, as "type:group" in grouped mode and setting ids otherwise; section headers skipped.
     */
    protected function rows(bool $bGrouped): array
    {
        $oGrid = $this->grid($bGrouped);
        $oMethod = new ReflectionMethod($oGrid, '_getDataSql');
        $oMethod->setAccessible(true);

        $aRows = [];
        foreach ($oMethod->invoke($oGrid, '', '', '', 0, 1000) as $mixedRow)
            if (is_array($mixedRow))
                $aRows[] = $bGrouped ? $mixedRow['type'] . ':' . $mixedRow['group'] : (int)$mixedRow['setting_id'];

        return $aRows;
    }

    protected function userWithSettings(): void
    {
        $aAccount = $this->bxLoginAsAdmin();
        $this->iUserId = (int)bx_get_logged_profile_id();
        if (!$this->iUserId)
            $this->markTestSkipped('No admin profile.');

        $this->oModule->_oDb->initSettingUser($this->iUserId);
    }

    public function testOrderClauseBreaksTies(): void
    {
        $this->userWithSettings();

        $oGrouped = $this->grid(true);
        $oMethod = new ReflectionMethod(BxNtfsGridSettingsCommon::class, '_getDataSqlOrderClause');
        $oMethod->setAccessible(true);

        $this->assertSame(' ORDER BY MIN(`ts`.`order`) ASC, `ts`.`group` ASC', $oMethod->invoke($oGrouped, '', '', ''));
        $this->assertSame(' ORDER BY `ts`.`order` ASC, `ts`.`group` ASC, `ts`.`id` ASC', $oMethod->invoke($this->grid(false), '', '', ''));
    }

    public function testGroupsAreSortedByOrderThenGroup(): void
    {
        $this->userWithSettings();

        $aRows = $this->rows(true);
        if (count($aRows) < 2)
            $this->markTestSkipped('Not enough settings.');

        $oDb = BxDolDb::getInstance();
        $aKeys = [];
        foreach ($aRows as $sRow) {
            [$sType, $sGroup] = explode(':', $sRow, 2);
            $iOrder = (int)$oDb->getOne("SELECT MIN(`order`) FROM `bx_notifications_settings` WHERE `delivery`='site' AND `active`=1 AND `type`=:type AND `group`=:group", [
                'type' => $sType,
                'group' => $sGroup,
            ]);
            $aKeys[$sType][] = [$iOrder, $sGroup];
        }

        foreach ($aKeys as $sType => $aTypeKeys) {
            $aSorted = $aTypeKeys;
            usort($aSorted, fn($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
            $this->assertSame($aSorted, $aTypeKeys, "Settings of type $sType are out of order.");
        }
    }

    public function testTurningASettingOffKeepsTheOrder(): void
    {
        $this->userWithSettings();

        $oDb = BxDolDb::getInstance();
        $aSettingIds = $oDb->getColumn("SELECT `ts`.`id` FROM `bx_notifications_settings` AS `ts` INNER JOIN `bx_notifications_settings2users` AS `tsu` ON `ts`.`id`=`tsu`.`setting_id` AND `tsu`.`user_id`=:user_id WHERE `ts`.`delivery`='site' AND `ts`.`type`='personal' AND `ts`.`group`='comment' AND `ts`.`active`=1", [
            'user_id' => $this->iUserId,
        ]);
        if (empty($aSettingIds))
            $this->markTestSkipped('No New comments setting.');

        foreach ($aSettingIds as $iSettingId)
            $this->aActiveBackup[(int)$iSettingId] = (int)$oDb->getOne("SELECT `active` FROM `bx_notifications_settings2users` WHERE `user_id`=:user_id AND `setting_id`=:setting_id", [
                'user_id' => $this->iUserId,
                'setting_id' => $iSettingId,
            ]);

        foreach ([true, false] as $bGrouped) {
            $aBefore = $this->rows($bGrouped);

            $this->oModule->_oDb->activateSettingByIdUser(false, $this->iUserId, $aSettingIds);
            $aOff = $this->rows($bGrouped);

            $this->oModule->_oDb->activateSettingByIdUser(true, $this->iUserId, $aSettingIds);
            $aOn = $this->rows($bGrouped);

            $this->assertSame($aBefore, $aOff, 'The order changed after New comments was turned off.');
            $this->assertSame($aBefore, $aOn, 'The order changed after New comments was turned on.');
        }
    }
}
