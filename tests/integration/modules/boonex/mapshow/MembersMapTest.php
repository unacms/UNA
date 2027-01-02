<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class MembersMapTest extends BxDolIntegrationTestCase
{
    private $module;
    private array $previous = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_mapshow'))
            $this->markTestSkipped('Members Map is not installed.');

        $this->module = BxDolModule::getInstance('bx_mapshow');
        bx_import('AlertsResponse', $this->module->_aModule);
    }

    protected function tearDown(): void
    {
        foreach ($this->previous as $iId => $aRow) {
            $this->module->_oDb->withdraw($iId);
            if ($aRow)
                MembersMapTestDb::restore($aRow);
        }
        parent::tearDown();
    }

    private function rememberProfile(): int
    {
        $iProfile = (int)bx_get_logged_profile_id();
        $this->assertGreaterThan(0, $iProfile);
        $this->previous[$iProfile] = MembersMapTestDb::stored($iProfile);
        return $iProfile;
    }

    public function testOnlyRoundedAreasFromValidCitiesCanBeShared(): void
    {
        $aPlace = ['city' => 'Sydney', 'lat' => -33.8617, 'lng' => 151.2079, 'street' => 'Sample street', 'zip' => '2000'];
        $this->assertSame(['lat' => -33.75, 'lng' => 151.25], BxMapShowModule::approximateArea($aPlace));
        foreach ([['city' => ' '], ['lat' => null], ['lng' => 'bad'], ['lat' => INF], ['lat' => 91], ['lng' => -181], ['lat' => 0, 'lng' => 0]] as $aInvalid)
            $this->assertSame([], BxMapShowModule::approximateArea($aInvalid + $aPlace));

        $this->assertNotEmpty(BxMapShowModule::approximateArea(['lng' => 0] + $aPlace));
        $this->assertNotEmpty(BxMapShowModule::approximateArea(['lat' => 0] + $aPlace));
    }

    public function testGuestSeesNoSharingControlAndCannotSubmit(): void
    {
        $this->bxBecomeGuest();
        $_POST = ['map_submit' => '1', 'map_action' => 'share'];
        $sHtml = $this->module->serviceGetMap();
        $this->assertStringNotContainsString('map_submit', $sHtml);
        $this->assertStringNotContainsString('freegeoip', $sHtml);
        $this->assertStringNotContainsString('OpenLayers', $sHtml);
    }

    public function testSharesExpireAndProfileChangesWithdrawOnlyTheAffectedMember(): void
    {
        $this->bxLoginAsUser();
        $iFirst = $this->rememberProfile();
        $this->bxLoginAsAdmin();
        $iSecond = $this->rememberProfile();
        $this->assertNotSame($iFirst, $iSecond);

        $oDb = $this->module->_oDb;
        $oHandler = new BxMapShowAlertsResponse();
        $iNow = time();
        $aArea = ['lat' => 12.25, 'lng' => -71.75];
        $this->assertTrue($oDb->share($iFirst, $aArea, $iNow + 300));
        $this->assertTrue($oDb->share($iFirst, $aArea, $iNow + 300));
        $this->assertTrue($oDb->share($iSecond, $aArea, $iNow + 500));
        $aRows = array_values(array_filter($oDb->getAreas($iNow), fn($a) => $a['lat'] == $aArea['lat'] && $a['lng'] == $aArea['lng']));
        $this->assertCount(1, $aRows);
        $this->assertSame(['lat', 'lng', 'members'], array_keys($aRows[0]));
        $this->assertSame(2, (int)$aRows[0]['members']);
        $this->assertFalse($oDb->isSharing($iFirst, $iNow + 300));
        $this->assertTrue($oDb->isSharing($iSecond, $iNow + 300));

        $oHandler->response(new BxDolAlerts('account', 'added', $iSecond));
        $this->assertTrue($oDb->isSharing($iSecond, $iNow));
        $oHandler->response(new BxDolAlerts('profile', 'edit', $iFirst));
        $this->assertFalse($oDb->isSharing($iFirst, $iNow));
        $this->assertTrue($oDb->isSharing($iSecond, $iNow));
        $oHandler->response(new BxDolAlerts('profile', 'delete', $iSecond));
        $this->assertFalse($oDb->isSharing($iSecond, $iNow));
    }

    public function testTitleMigrationUpdatesOnlyTheOriginalName(): void
    {
        $this->assertSame(['Members Map', 'Local map', 'map', 'Map'], MembersMapTestDb::migratedTitles());
    }

    public function testTheInstalledHandlerIgnoresAccountCreation(): void
    {
        $this->assertSame(['profile.delete', 'profile.edit'], MembersMapTestDb::subscriptions());
    }
}

class MembersMapTestDb
{
    public static function migratedTitles(): array
    {
        $oDb = BxDolDb::getInstance();
        $sMigration = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/mapshow/migrations/2026122905_install_members_map_title.sql');
        $oDb->query("CREATE TEMPORARY TABLE `test_members_map_titles` (`id` INT, `name` VARCHAR(64), `title` VARCHAR(64))");
        try {
            $oDb->query("INSERT INTO `test_members_map_titles` VALUES (1,'bx_mapshow','Map'), (2,'bx_mapshow','Local map'), (3,'bx_mapshow','map'), (4,'other','Map')");
            $sSql = str_replace('`sys_modules`', '`test_members_map_titles`', $sMigration);
            $oDb->query($sSql);
            $oDb->query($sSql);
            return $oDb->getColumn("SELECT `title` FROM `test_members_map_titles` ORDER BY `id`");
        } finally {
            $oDb->query("DROP TEMPORARY TABLE `test_members_map_titles`");
        }
    }

    public static function subscriptions(): array
    {
        return BxDolDb::getInstance()->getColumn("SELECT CONCAT(`a`.`unit`, '.', `a`.`action`) FROM `sys_alerts` AS `a`
            INNER JOIN `sys_alerts_handlers` AS `h` ON `h`.`id` = `a`.`handler_id`
            WHERE `h`.`name` = 'bx_mapshow' ORDER BY `a`.`action`");
    }

    public static function stored(int $iId): array
    {
        return BxDolDb::getInstance()->getRow("SELECT * FROM `bx_mapshow_shares` WHERE `profile_id` = :id", ['id' => $iId]) ?: [];
    }

    public static function restore(array $aRow): void
    {
        BxDolDb::getInstance()->query("INSERT INTO `bx_mapshow_shares` VALUES (:profile_id, :lat, :lng, :expires)", $aRow);
    }
}
