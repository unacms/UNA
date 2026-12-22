<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Members' home: the site and the apps show one left block, Profile stats. The apps get it as one `profile_menu` item
 * (the member menu older apps already draw) with the member in `profile`, so they draw the picture, name and
 * membership above the menu as the site does, and no profile row of their own.
 */
#[Group('integration')]
class HomeLeftBlockApiTest extends BxDolIntegrationTestCase
{
    private $_mApiBackup;
    /** Puts the home page back after a test changed it, whether the test passed or not. */
    private array $_aRestore = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->_mApiBackup = $_GET['api'] ?? null;
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->_aRestore) as $f)
            $f();
        $this->_aRestore = [];

        if ($this->_mApiBackup === null)
            unset($_GET['api']);
        else
            $_GET['api'] = $this->_mApiBackup;

        parent::tearDown();
    }

    public function testAppsGetTheMenuWithTheProfile(): void
    {
        $this->bxLoginAsUser();
        $iProfileId = (int)bx_get_logged_profile_id();
        if (!$iProfileId)
            $this->markTestSkipped('The test account has no profile.');

        $_GET['api'] = 1;
        $a = (new BxTemplServiceProfiles())->serviceProfileStats();

        $this->assertIsArray($a, 'The active template answers the apps with data, not its markup.');
        $this->assertCount(1, $a, 'One item: an app that knows no profile row draws the menu as before.');
        $this->assertSame('profile_menu', $a[0]['type']);

        $aData = $a[0]['data'];
        $this->assertSame('sys_profile_stats', $aData['object']);
        $this->assertNotEmpty($aData['items']);

        $this->assertSame($iProfileId, (int)$aData['profile']['id']);
        $this->assertSame(BxDolProfile::getInstance($iProfileId)->getDisplayName(), $aData['profile']['display_name']);
        $this->assertArrayHasKey('url_avatar', $aData['profile']);
        $this->assertArrayHasKey('online', $aData['profile']);

        $oAcl = BxDolAcl::getInstance();
        $aAclInfo = $oAcl->getMembershipInfo($oAcl->getMemberMembershipInfo($iProfileId)['id']);
        $this->assertSame(_t($aAclInfo['name']), $aData['profile']['membership_name']);
        $this->assertNotSame('', $aData['profile']['membership_icon']);
    }

    public function testTheSiteKeepsItsMarkup(): void
    {
        $this->bxLoginAsUser();
        if (!bx_get_logged_profile_id())
            $this->markTestSkipped('The test account has no profile.');

        unset($_GET['api']);
        $s = (new BxTemplServiceProfiles())->serviceProfileStats();

        $this->assertIsString($s);
        $this->assertStringContainsString('bx-profile-stats', $s);
    }

    /** Runs a migration file's statements as BxDolMigrations does (empty sql_mode, one by one). */
    private function runMigration(string $sFile): void
    {
        $oDb = BxDolDb::getInstance();
        $sSql = file_get_contents(__DIR__ . '/../../../tests/fixtures/rc5/migrations/' . $sFile);
        $this->assertIsString($sSql, $sFile);

        $sMode = $oDb->getOne("SELECT @@SESSION.sql_mode");
        $oDb->query("SET SESSION sql_mode = ''");
        try {
            foreach (BxDolMigrations::splitSql($sSql) as $sStatement)
                $oDb->query($sStatement);
        }
        finally {
            $oDb->query("SET SESSION sql_mode = :mode", ['mode' => $sMode]);
        }
    }

    private function layoutId(string $sName): int
    {
        return (int)BxDolDb::getInstance()->getOne("SELECT `id` FROM `sys_pages_layouts` WHERE `name` = :name", ['name' => $sName]);
    }

    private function addBlock(array $a): int
    {
        $oDb = BxDolDb::getInstance();
        $a = array_merge(['object' => 'sys_home', 'module' => 'system', 'title_system' => '', 'title' => '', 'designbox_id' => 0, 'type' => 'raw', 'content' => '', 'config_api' => '', 'active' => 0, 'active_api' => 0, 'order' => 0], $a);
        $oDb->query("INSERT INTO `sys_pages_blocks` SET " . $oDb->arrayToSQL($a));
        return (int)$oDb->lastId();
    }

    /**
     * A home on the old layout, as an installed site has it: Profile stats on the left for the site, the apps-only
     * profile menu for the apps, and a block in the bottom area. Each test puts the page back as it was.
     */
    private function oldHome(bool $bBottomBlockShows): array
    {
        $oDb = BxDolDb::getInstance();
        $iOld = $this->layoutId('topbottom_area_col2_col5_col3');
        $iNew = $this->layoutId('top_area_bar_content_bar');
        $this->assertGreaterThan(0, $iOld);
        $this->assertGreaterThan(0, $iNew);

        $aPage = $oDb->getRow("SELECT `layout_id` FROM `sys_objects_page` WHERE `object` = 'sys_home'");
        $aBlocks = $oDb->getAll("SELECT `id`, `cell_id`, `active`, `active_api`, `config_api` FROM `sys_pages_blocks` WHERE `object` = 'sys_home'");
        $this->_aRestore[] = function () use ($oDb, $aPage, $aBlocks) {
            $oDb->query("UPDATE `sys_objects_page` SET `layout_id` = :layout WHERE `object` = 'sys_home'", ['layout' => $aPage['layout_id']]);
            $aIds = array_map('intval', array_column($aBlocks, 'id'));
            $oDb->query("DELETE FROM `sys_pages_blocks` WHERE `object` = 'sys_home'" . ($aIds ? " AND `id` NOT IN (" . implode(',', $aIds) . ")" : ''));
            foreach ($aBlocks as $a)
                $oDb->query("UPDATE `sys_pages_blocks` SET `cell_id` = :cell, `active` = :active, `active_api` = :active_api, `config_api` = :config WHERE `id` = :id", [
                    'cell' => $a['cell_id'], 'active' => $a['active'], 'active_api' => $a['active_api'], 'config' => $a['config_api'], 'id' => $a['id'],
                ]);
        };

        $oDb->query("UPDATE `sys_objects_page` SET `layout_id` = :layout WHERE `object` = 'sys_home'", ['layout' => $iOld]);
        // Nothing else on the left, nothing else showing below.
        $oDb->query("UPDATE `sys_pages_blocks` SET `active` = 0, `active_api` = 0 WHERE `object` = 'sys_home' AND (`cell_id` = 2 OR `cell_id` > 4)");

        return [
            'old' => $iOld,
            'new' => $iNew,
            'stats' => $this->addBlock(['cell_id' => 2, 'title' => '_sys_page_block_title_profile_stats', 'designbox_id' => 3, 'type' => 'service', 'content' => serialize(['module' => 'system', 'method' => 'profile_stats', 'params' => [], 'class' => 'TemplServiceProfiles']), 'active' => 1]),
            'apps' => $this->addBlock(['cell_id' => 2, 'title_system' => '_sys_page_block_title_system_profile_menu_apps', 'title' => '_sys_page_block_title_profile_menu', 'type' => 'service', 'content' => serialize(['module' => 'system', 'method' => 'profile_menu', 'params' => [], 'class' => 'TemplServiceProfiles']), 'active_api' => 1]),
            'bottom' => $this->addBlock(['cell_id' => 5, 'title' => '_sys_page_block_title_homepage_menu', 'active' => $bBottomBlockShows ? 1 : 0]),
        ];
    }

    private function block(int $iId): array
    {
        return BxDolDb::getInstance()->getRow("SELECT `cell_id`, `active`, `active_api`, `config_api` FROM `sys_pages_blocks` WHERE `id` = :id", ['id' => $iId]);
    }

    public function testMigrationsGiveTheHomeEqualSidesAndOneLeftBlock(): void
    {
        $a = $this->oldHome(false);

        $this->runMigration('2026120450_install_home_equal_columns.sql');
        $this->runMigration('2026120460_app_home_profile_stats.sql');

        $oDb = BxDolDb::getInstance();
        $this->assertSame($a['new'], (int)$oDb->getOne("SELECT `layout_id` FROM `sys_objects_page` WHERE `object` = 'sys_home'"));
        $this->assertSame(0, (int)$this->block($a['bottom'])['cell_id'], 'The bottom area\'s block goes unplaced, as Studio does.');

        $aStats = $this->block($a['stats']);
        $this->assertSame([2, 1, 1], [(int)$aStats['cell_id'], (int)$aStats['active'], (int)$aStats['active_api']], 'Profile stats is on for the site and the apps.');
        $this->assertSame(['bg' => true, 'padding' => true, 'title' => false], json_decode($aStats['config_api'], true)['designbox']);
        $this->assertSame(0, (int)$this->block($a['apps'])['active_api'], 'No apps-only profile menu beside it.');

        $aWidths = $oDb->getPairs("SELECT `name`, `width` FROM `sys_pages_layout_columns` WHERE `layout_id` = :layout", 'name', 'width', ['layout' => $a['new']]);
        $this->assertSame(['1/4', '1/2', '1/4'], [$aWidths['left'], $aWidths['center'], $aWidths['right']]);

        // Run again: nothing changes.
        $this->runMigration('2026120450_install_home_equal_columns.sql');
        $this->runMigration('2026120460_app_home_profile_stats.sql');
        $this->assertSame($aStats, $this->block($a['stats']));
    }

    public function testAHomeShowingABottomBlockKeepsItsLayout(): void
    {
        $a = $this->oldHome(true);

        $this->runMigration('2026120450_install_home_equal_columns.sql');

        $this->assertSame($a['old'], (int)BxDolDb::getInstance()->getOne("SELECT `layout_id` FROM `sys_objects_page` WHERE `object` = 'sys_home'"));
        $this->assertSame(5, (int)$this->block($a['bottom'])['cell_id']);
    }

    public function testAppsKeepTheirMenuWhereTheSiteShowsNoProfileStats(): void
    {
        $a = $this->oldHome(false);
        BxDolDb::getInstance()->query("UPDATE `sys_pages_blocks` SET `active` = 0 WHERE `id` = :id", ['id' => $a['stats']]);

        $this->runMigration('2026120460_app_home_profile_stats.sql');

        $this->assertSame(0, (int)$this->block($a['stats'])['active_api']);
        $this->assertSame(1, (int)$this->block($a['apps'])['active_api']);
    }
}
