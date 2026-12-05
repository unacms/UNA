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
        $this->assertStringContainsString("('bx_forum_submenu', @sName, 'discussions-overview',", $sSql);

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
        $aMigEn = BxDolMigrations::readLanguageFile(self::read('modules/boonex/forum/migrations/2026120598_install_discussions_overview_en.xml'));
        $aMigRu = BxDolMigrations::readLanguageFile(self::read('modules/boonex/russian/migrations/2026120598_install_discussions_overview_ru.xml'));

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
    }
}
