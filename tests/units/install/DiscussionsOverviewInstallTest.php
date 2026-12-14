<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Discussions overview (`/discussions`): verifies install SQL, app SQL, EN/RU language files, and migrations stay in
 * sync and follow UNA rules (no active_api in enable.sql, valid serialized block params, matching EN/RU keys).
 */
#[Group('units')]
class DiscussionsOverviewInstallTest extends PHPUnit\Framework\TestCase
{
    private const ROOT = __DIR__ . '/../../../';

    private const KEYS = [
        '_bx_forum_page_title_sys_overview' => 'Discussions overview',
        '_bx_forum_page_title_overview' => 'Discussions',
        '_bx_forum_page_block_title_my_discussions' => 'My discussions',
        '_bx_forum_page_block_title_recently_updated_entries' => 'Recently updated discussions',
        '_bx_forum_menu_item_title_system_entries_overview' => 'Overview',
        '_bx_forum_menu_item_title_entries_overview' => 'Overview',
        '_bx_forum_tab_my_created' => 'Created',
        '_bx_forum_tab_my_commented' => 'Commented',
    ];

    private const HOR_CATS_KEYS = [
        '_bx_forum_page_block_title_sys_cats_hor' => 'Categories (horizontal)',
        '_bx_forum_menu_title_categories_hor' => 'Categories (horizontal)',
    ];

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r", '', $s);
    }

    private static function strings(string $sPath): array
    {
        preg_match_all('/<string name="([^"]+)"><!\[CDATA\[(.*?)\]\]><\/string>/s', self::read($sPath), $aMatches);
        return array_combine($aMatches[1], $aMatches[2]);
    }

    public function testEnableSqlHasNoActiveApiAndValidSerializedBlocks(): void
    {
        $sSql = self::read('modules/boonex/forum/install/sql/enable.sql');
        $this->assertStringNotContainsString('active_api', $sSql, 'enable.sql must never set active_api.');
        $this->assertStringContainsString("('bx_forum_overview', 'discussions',", $sSql);
        $this->assertStringContainsString("('bx_forum_submenu', @sName, 'discussions',", $sSql);
        $this->assertStringNotContainsString("('bx_forum_submenu', @sName, 'discussions-overview',", $sSql);
        $this->assertStringContainsString("('bx_forum_categories_hor', '_bx_forum_menu_title_categories_hor', '', 'bx_forum', 3, 0, 1, 'BxForumMenuCategories', 'modules/boonex/forum/classes/BxForumMenuCategories.php')", $sSql);

        // Vertical Categories is hidden on phone only ('1'); horizontal Categories is hidden on tablet & desktop ('6').
        $this->assertStringContainsString("('bx_forum_category', 1, @sName, '', '_bx_forum_page_block_title_cats', 13, '1', 2147483647, 'menu', 'bx_forum_categories',", $sSql);
        $this->assertStringContainsString("('bx_forum_category', 2, @sName, '_bx_forum_page_block_title_sys_cats_hor', '_bx_forum_page_block_title_cats', 13, '6', 2147483647, 'menu', 'bx_forum_categories_hor',", $sSql);
        $this->assertStringContainsString("('bx_forum_overview', 2, @sName, '', '_bx_forum_page_block_title_cats', 13, 0, NULL, '', 0, '1', 2147483647, 'menu', 'bx_forum_categories',", $sSql);
        $this->assertStringContainsString("('bx_forum_overview', 3, @sName, '_bx_forum_page_block_title_sys_cats_hor', '_bx_forum_page_block_title_cats', 13, 0, NULL, '', 0, '6', 2147483647, 'menu', 'bx_forum_categories_hor',", $sSql);
        $this->assertStringContainsString("('bx_forum_home', 2, @sName, '', '_bx_forum_page_block_title_cats', 13, 0, NULL, '', 0, '1', 2147483647, 'menu', 'bx_forum_categories',", $sSql);
        $this->assertStringContainsString("('bx_forum_home', 3, @sName, '_bx_forum_page_block_title_sys_cats_hor', '_bx_forum_page_block_title_cats', 13, 0, NULL, '', 0, '6', 2147483647, 'menu', 'bx_forum_categories_hor',", $sSql);

        $sBreakpointsMigration = self::read('tests/fixtures/rc5/modules/boonex/forum/migrations/2026120611_enable_discussions_categories_breakpoints.sql');
        $this->assertStringContainsString("SET `hidden_on` = '1'", $sBreakpointsMigration);
        $this->assertStringContainsString("SET `hidden_on` = '6'", $sBreakpointsMigration);

        $sAppSql = self::read('modules/boonex/forum/install/sql/enable-app.sql');
        $this->assertStringContainsString("UPDATE `sys_objects_menu` SET `config_api`='{\"view\":\"horizontal\"}' WHERE `object`='bx_forum_categories_hor';", $sAppSql);
        $this->assertStringContainsString("UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_forum_submenu' AND `module`='bx_forum' AND `name`='discussions';", $sAppSql);
        $this->assertStringNotContainsString('"use_as_menu": true', $sAppSql);

        preg_match_all("/'bx_forum_overview'.*?'service', '([^']+)'/", $sSql, $aMatches);
        $this->assertCount(3, $aMatches[1], 'Three service blocks on bx_forum_overview.');
        foreach ($aMatches[1] as $sSerialized) {
            $aParsed = unserialize($sSerialized, ['allowed_classes' => false]);
            $this->assertIsArray($aParsed, 'Valid serialized service call: ' . $sSerialized);
            $this->assertSame('bx_forum', $aParsed['module'] ?? null);
        }
    }

    public function testEnglishAndRussianLanguageFilesAndMigrationsMatch(): void
    {
        $aEn = self::strings('modules/boonex/forum/install/langs/en.xml');
        $aRu = self::strings('modules/boonex/russian/data/langs/bx_forum/ru.xml');
        $aMigEn = BxDolMigrations::readLanguageFile(self::read('tests/fixtures/rc5/modules/boonex/forum/migrations/2026120598_install_discussions_overview_en.xml'));
        $aMigRu = BxDolMigrations::readLanguageFile(self::read('tests/fixtures/rc5/modules/boonex/russian/migrations/2026120598_install_discussions_overview_ru.xml'));

        $this->assertSame('en', $aMigEn['name']);
        $this->assertSame('ru', $aMigRu['name']);
        $this->assertSame('Discussions', $aMigRu['category']);
        $this->assertSame(array_keys(self::KEYS), array_keys($aMigEn['add']));
        $this->assertSame(array_keys(self::KEYS), array_keys($aMigRu['add']));

        foreach (self::KEYS as $sKey => $sExpectedEn) {
            $this->assertSame($sExpectedEn, $aEn[$sKey] ?? null, $sKey . ' in en.xml');
            $this->assertSame($sExpectedEn, $aMigEn['add'][$sKey] ?? null, $sKey . ' in EN migration');
            $this->assertNotEmpty($aRu[$sKey] ?? '', $sKey . ' in ru.xml');
            $this->assertSame($aRu[$sKey], $aMigRu['add'][$sKey] ?? null, $sKey . ' in RU migration');
        }

        $aHorEn = BxDolMigrations::readLanguageFile(self::read('tests/fixtures/rc5/modules/boonex/forum/migrations/2026120603_install_categories_hor_en.xml'));
        $aHorRu = BxDolMigrations::readLanguageFile(self::read('tests/fixtures/rc5/modules/boonex/russian/migrations/2026120603_install_categories_hor_ru.xml'));
        $this->assertSame('en', $aHorEn['name']);
        $this->assertSame('ru', $aHorRu['name']);
        $this->assertSame('Discussions', $aHorRu['category']);
        $this->assertSame(array_keys(self::HOR_CATS_KEYS), array_keys($aHorEn['add']));
        $this->assertSame(array_keys(self::HOR_CATS_KEYS), array_keys($aHorRu['add']));

        foreach (self::HOR_CATS_KEYS as $sKey => $sExpectedEn) {
            $this->assertSame($sExpectedEn, $aEn[$sKey] ?? null, $sKey . ' in en.xml');
            $this->assertSame($sExpectedEn, $aHorEn['add'][$sKey] ?? null, $sKey . ' in hor EN migration');
            $this->assertNotEmpty($aRu[$sKey] ?? '', $sKey . ' in ru.xml');
            $this->assertSame($aRu[$sKey], $aHorRu['add'][$sKey] ?? null, $sKey . ' in hor RU migration');
        }
    }
}
