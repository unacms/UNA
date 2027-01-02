<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The notification settings grids with the AG Grid engine (Artificer: /notifications-settings, Studio > Notifications).
 * Their rows are built in API mode, but they are the rows of one delivery type, as in the classic grid, not the apps'
 * list of every delivery type; grouped settings keep their type titles; the switches send the row's id. A member
 * turns only their own settings on and off and does not change the site's defaults.
 */
#[Group('integration')]
class NotificationsSettingsAgGridTest extends BxDolIntegrationTestCase
{
    protected $oModule;
    protected int $iUserId = 0;
    protected array $aActiveBackup = [];
    protected array $aValueBackup = [];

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
        foreach ($this->aActiveBackup as $iTsuId => $iActive)
            $oDb->query("UPDATE `bx_notifications_settings2users` SET `active`=:active WHERE `id`=:id", ['active' => $iActive, 'id' => $iTsuId]);
        foreach ($this->aValueBackup as $iId => $iValue)
            $oDb->query("UPDATE `bx_notifications_settings` SET `value`=:value WHERE `id`=:id", ['value' => $iValue, 'id' => $iId]);

        unset($_GET['start'], $_GET['per_page'], $_GET['user_id'], $_GET['ids'], $_GET['checked']);

        parent::tearDown();
    }

    protected function grid(string $sObject, bool $bGrouped, string $sDelivery = BX_BASE_MOD_NTFS_DTYPE_SITE): BxNtfsGridSettingsAdministration
    {
        $aObject = BxDolGridQuery::getGridObject($sObject);
        if (empty($aObject))
            $this->markTestSkipped('No ' . $sObject . ' grid.');

        require_once(BX_DIRECTORY_PATH_ROOT . $aObject['override_class_file']);

        $sClass = $aObject['override_class_name'];
        $aObject['engine'] = 'ag';
        $oGrid = new $sClass($aObject);
        $oGrid->setGrouped($bGrouped);
        $oGrid->setDeliveryType($sDelivery);
        if ($oGrid instanceof BxNtfsGridSettingsCommon && $this->iUserId)
            $oGrid->setUserId($this->iUserId);

        return $oGrid;
    }

    protected function call($oGrid, string $sMethod, array $aArgs = [])
    {
        $oMethod = new ReflectionMethod($oGrid, $sMethod);
        $oMethod->setAccessible(true);

        return $oMethod->invokeArgs($oGrid, $aArgs);
    }

    protected function dataAg($oGrid): array
    {
        $_GET['start'] = '0';
        $_GET['per_page'] = '500';

        return $this->call($oGrid, '_getDataAg');
    }

    protected function loginAdmin(): void
    {
        $this->bxLoginAsAdmin();
        $this->iUserId = (int)bx_get_logged_profile_id();
        if (!$this->iUserId)
            $this->markTestSkipped('No admin profile.');

        $this->oModule->_oDb->initSettingUser($this->iUserId);
    }

    public function testMemberGridListsOneDeliveryTypeRowByRow(): void
    {
        $this->loginAdmin();

        foreach ([BX_BASE_MOD_NTFS_DTYPE_SITE, BX_BASE_MOD_NTFS_DTYPE_EMAIL] as $sDelivery) {
            $oGrid = $this->grid('bx_notifications_settings_common', false, $sDelivery);
            $aResult = $this->dataAg($oGrid);

            $iExpected = (int)BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `bx_notifications_settings` AS `ts` INNER JOIN `bx_notifications_settings2users` AS `tsu` ON `ts`.`id`=`tsu`.`setting_id` WHERE `ts`.`active`='1' AND `ts`.`delivery`=:delivery AND `tsu`.`user_id`=:user_id", [
                'delivery' => $sDelivery,
                'user_id' => $this->iUserId,
            ]);
            if (!$iExpected)
                $this->markTestSkipped('No settings.');

            $this->assertSame($iExpected, $aResult['total']);
            $this->assertCount(min($iExpected, 500), $aResult['data']);

            $aIds = array_column($aResult['data'], '_id');
            $this->assertNotContains('', $aIds, 'A row has no id: the switch would send an empty one.');
            $this->assertSame($aIds, array_unique($aIds));

            $aDeliveries = BxDolDb::getInstance()->getColumn("SELECT DISTINCT `ts`.`delivery` FROM `bx_notifications_settings2users` AS `tsu` INNER JOIN `bx_notifications_settings` AS `ts` ON `ts`.`id`=`tsu`.`setting_id` WHERE `tsu`.`user_id`=" . (int)$this->iUserId . " AND `tsu`.`id` IN (" . implode(',', array_map('intval', $aIds)) . ")");
            $this->assertSame([$sDelivery], $aDeliveries);

            foreach ($aResult['data'] as $aRow) {
                $this->assertSame('switcher', $aRow['switcher']['type']);
                $this->assertSame('enable', $aRow['switcher']['action']);
                $this->assertArrayNotHasKey('id', $aRow['switcher'], 'The switch acts on the row\'s own id.');
                $this->assertNotSame('_bx_ntfs_alert_action_', $aRow['title']['value']);
                $this->assertStringNotContainsString('_bx_ntfs_alert_action_', (string)$aRow['title']['value']);
            }

            $this->assertFalse($this->bxGetProtected($oGrid, '_bIsApi', BxDolGrid::class));
            $this->assertFalse($this->bxGetProtected($oGrid, '_bAgRows', BxBaseGrid::class));
        }
    }

    public function testGroupedGridKeepsTheTypeTitles(): void
    {
        $this->loginAdmin();

        $oGrid = $this->grid('bx_notifications_settings_common', true);
        $aResult = $this->dataAg($oGrid);
        if (empty($aResult['data']))
            $this->markTestSkipped('No settings.');

        $aGroups = array_values(array_filter($aResult['data'], fn($a) => isset($a['_group'])));
        $this->assertNotEmpty($aGroups, 'The titles of the types are gone.');
        $this->assertArrayHasKey('_group', $aResult['data'][0], 'The rows start with the title of their type.');

        $aTypes = [];
        foreach ($this->oModule->_oConfig->getSettingsTypes() as $sType)
            $aTypes[] = _t($this->oModule->_oConfig->CNF['T']['setting_' . $sType]);
        foreach ($aGroups as $aGroup)
            $this->assertContains($aGroup['_group'], $aTypes);

        $aIds = array_column($aResult['data'], '_id');
        $this->assertNotContains('', $aIds);
        $this->assertSame($aIds, array_unique($aIds));

        // All rows in one load: the client is told so and the total is what came.
        $this->assertSame(count($aResult['data']), $aResult['total']);
        $this->assertSame(['client' => 1], $this->call($oGrid, '_agExtraConfig'));
        $this->assertSame([], $this->call($this->grid('bx_notifications_settings_common', false), '_agExtraConfig'));
    }

    public function testMemberAppGridKeepsRowIdsWithoutSelectionColumn(): void
    {
        $this->loginAdmin();

        foreach ([true, false] as $bGrouped) {
            $oGrid = $this->grid('bx_notifications_settings_common', $bGrouped);
            $this->bxSetProtected($oGrid, '_bIsApi', true, BxDolGrid::class);
            $aGrid = $oGrid->getCodeAPI(true);

            $this->assertSame('id', $aGrid['settings']['field_id']);
            $aNames = array_column($aGrid['header'], 'name');
            $this->assertNotContains('checkbox', $aNames);
            if (!$bGrouped) {
                $this->assertContains('unit', $aNames);
                $this->assertContains('type', $aNames);
            }

            $aRows = array_filter($aGrid['data'][0]['items'], 'is_array');
            $this->assertNotEmpty($aRows);
            $aRow = reset($aRows);
            $this->assertGreaterThan(0, (int)$aRow['id']);
            $this->assertArrayHasKey('data', $aRow['switcher']);
            $this->assertArrayHasKey('value', $aRow['title']);
        }
    }

    public function testAppsStillGetEveryDeliveryType(): void
    {
        $this->loginAdmin();

        $oGrid = $this->grid('bx_notifications_settings_common', false);
        $this->bxSetProtected($oGrid, '_bIsApi', true, BxDolGrid::class);

        $aData = $this->call($oGrid, '_getData', ['', '', 'ASC', 0, 500]);

        $this->assertSame($this->oModule->_oConfig->getDeliveryTypes(), array_column($aData, 'delivery'));
        foreach ($aData as $aItem)
            $this->assertIsArray($aItem['items']);
    }

    public function testAdministrationGridSwitchesSendTheirActions(): void
    {
        $this->loginAdmin();

        $oGrid = $this->grid('bx_notifications_settings_administration', false, BX_BASE_MOD_NTFS_DTYPE_EMAIL);
        $aResult = $this->dataAg($oGrid);
        if (empty($aResult['data']))
            $this->markTestSkipped('No settings.');

        $aRow = $aResult['data'][0];
        $this->assertNotSame('', $aRow['_id']);
        $this->assertSame('switcher', $aRow['value']['type']);
        $this->assertSame('change_value', $aRow['value']['action']);
        if (isset($aRow['important'])) {
            $this->assertSame('switcher', $aRow['important']['type']);
            $this->assertSame('change_important', $aRow['important']['action']);
        }
    }

    public function testMemberTurnsOnlyTheirOwnSettings(): void
    {
        // The admin's row of a setting.
        $iAdminId = (int)BxDolProfile::getInstanceByAccount($this->bxAccount('admin')->id())->id();
        $this->oModule->_oDb->initSettingUser($iAdminId);
        $aAdminRow = BxDolDb::getInstance()->getRow("SELECT `tsu`.* FROM `bx_notifications_settings2users` AS `tsu` INNER JOIN `bx_notifications_settings` AS `ts` ON `ts`.`id`=`tsu`.`setting_id` WHERE `tsu`.`user_id`=:user_id AND `ts`.`delivery`='site' AND `ts`.`active`='1' LIMIT 1", ['user_id' => $iAdminId]);
        if (empty($aAdminRow))
            $this->markTestSkipped('No settings.');

        $this->bxLoginAsUser();
        $iMemberId = (int)bx_get_logged_profile_id();
        if (!$iMemberId || $iMemberId == $iAdminId)
            $this->markTestSkipped('No member profile.');
        $this->oModule->_oDb->initSettingUser($iMemberId);
        $aMemberRow = BxDolDb::getInstance()->getRow("SELECT * FROM `bx_notifications_settings2users` WHERE `user_id`=:user_id AND `setting_id`=:setting_id", ['user_id' => $iMemberId, 'setting_id' => $aAdminRow['setting_id']]);
        if (empty($aMemberRow))
            $this->markTestSkipped('No member settings.');

        $this->aActiveBackup[(int)$aAdminRow['id']] = (int)$aAdminRow['active'];
        $this->aActiveBackup[(int)$aMemberRow['id']] = (int)$aMemberRow['active'];
        BxDolDb::getInstance()->query("UPDATE `bx_notifications_settings2users` SET `active`=1 WHERE `id` IN (:a, :m)", ['a' => $aAdminRow['id'], 'm' => $aMemberRow['id']]);

        // The member asks for the admin's settings: they get their own.
        $_GET['user_id'] = (string)$iAdminId;
        $oGrid = $this->grid('bx_notifications_settings_common', false);
        $this->assertSame($iMemberId, $this->bxGetProtected($oGrid, '_iUserId', BxNtfsGridSettingsCommon::class));

        $this->call($oGrid, '_enable', [(int)$aAdminRow['id'], 0]);

        $this->assertSame(1, (int)BxDolDb::getInstance()->getOne("SELECT `active` FROM `bx_notifications_settings2users` WHERE `id`=:id", ['id' => $aAdminRow['id']]), 'A member turned off another member\'s setting.');
        $this->assertSame(0, (int)BxDolDb::getInstance()->getOne("SELECT `active` FROM `bx_notifications_settings2users` WHERE `id`=:id", ['id' => $aMemberRow['id']]));

        // Their own row, by its id, as the AG switch sends it.
        $this->call($oGrid, '_enable', [(int)$aMemberRow['id'], 1]);
        $this->assertSame(1, (int)BxDolDb::getInstance()->getOne("SELECT `active` FROM `bx_notifications_settings2users` WHERE `id`=:id", ['id' => $aMemberRow['id']]));
    }

    public function testAdminTurnsTheOpenedMembersGroupedSettings(): void
    {
        $oDb = BxDolDb::getInstance();

        $this->bxLoginAsUser();
        $iMemberId = (int)bx_get_logged_profile_id();
        $this->bxLoginAsAdmin();
        $iAdminId = (int)bx_get_logged_profile_id();
        if (!$iMemberId || !$iAdminId || $iMemberId == $iAdminId)
            $this->markTestSkipped('No member profile.');

        $this->oModule->_oDb->initSettingUser($iMemberId);
        $this->oModule->_oDb->initSettingUser($iAdminId);

        $sRow = "SELECT `tsu`.`id`, `tsu`.`active`, `ts`.`id` AS `setting_id` FROM `bx_notifications_settings2users` AS `tsu` INNER JOIN `bx_notifications_settings` AS `ts` ON `ts`.`id`=`tsu`.`setting_id` WHERE `tsu`.`user_id`=:user_id AND `ts`.`delivery`='site' AND `ts`.`active`='1'";
        $aMemberRow = $oDb->getRow($sRow . " LIMIT 1", ['user_id' => $iMemberId]);
        if (empty($aMemberRow))
            $this->markTestSkipped('No member settings.');
        $aAdminRow = $oDb->getRow($sRow . " AND `ts`.`id`=:setting_id", ['user_id' => $iAdminId, 'setting_id' => $aMemberRow['setting_id']]);
        if (empty($aAdminRow))
            $this->markTestSkipped('No admin settings.');

        // A group turns several rows: keep every site row of both to put back.
        foreach ([$iMemberId, $iAdminId] as $iUserId)
            foreach ($oDb->getAll($sRow, ['user_id' => $iUserId]) as $aRow)
                $this->aActiveBackup[(int)$aRow['id']] = (int)$aRow['active'];
        $oDb->query("UPDATE `bx_notifications_settings2users` SET `active`=1 WHERE `id` IN (:a, :m)", ['a' => $aAdminRow['id'], 'm' => $aMemberRow['id']]);

        // The admin opens the member's settings and turns one off.
        $_GET['user_id'] = (string)$iMemberId;
        $oGrid = $this->grid('bx_notifications_settings_common', true);
        $this->assertSame($iMemberId, $this->bxGetProtected($oGrid, '_iUserId', BxNtfsGridSettingsCommon::class));

        $this->call($oGrid, '_enable', [(int)$aMemberRow['id'], 0]);

        $this->assertSame(0, (int)$oDb->getOne("SELECT `active` FROM `bx_notifications_settings2users` WHERE `id`=:id", ['id' => $aMemberRow['id']]), 'The opened member\'s setting did not change.');
        $this->assertSame(1, (int)$oDb->getOne("SELECT `active` FROM `bx_notifications_settings2users` WHERE `id`=:id", ['id' => $aAdminRow['id']]), 'The admin\'s own setting changed.');
    }

    public function testMemberDoesNotChangeTheDefaults(): void
    {
        $this->bxLoginAsUser();
        $this->iUserId = (int)bx_get_logged_profile_id();
        if (!$this->iUserId)
            $this->markTestSkipped('No member profile.');

        $aSetting = BxDolDb::getInstance()->getRow("SELECT * FROM `bx_notifications_settings` WHERE `delivery`='site' AND `active`='1' LIMIT 1");
        if (empty($aSetting))
            $this->markTestSkipped('No settings.');
        $this->aValueBackup[(int)$aSetting['id']] = (int)$aSetting['value'];

        $_GET['ids'] = [(string)$aSetting['id']];
        $_GET['checked'] = (string)(1 - (int)$aSetting['value']);

        $oGrid = $this->grid('bx_notifications_settings_common', false);
        ob_start();
        $oGrid->performActionChangeValue();
        ob_end_clean();

        $this->assertSame((int)$aSetting['value'], (int)BxDolDb::getInstance()->getOne("SELECT `value` FROM `bx_notifications_settings` WHERE `id`=:id", ['id' => $aSetting['id']]));
    }
}
