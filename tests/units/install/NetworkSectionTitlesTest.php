<?php

/**
 * The `/network` section, its links and menu are titled "Network" (was "Connections") and its friends tab is titled
 * "Friends" (was "All friends"). Verified from the install language files, guarded XML migrations and install SQL,
 * keeping all internal object names, language keys and page URIs intact.
 */
class NetworkSectionTitlesTest extends \PHPUnit\Framework\TestCase
{
    private const ROOT = __DIR__ . '/../../../';

    /** key => [old English, new English] */
    private const KEYS = [
        '_sys_menu_item_title_connections' => ['Connections', 'Network'],
        '_sys_menu_item_title_system_connections' => ['Connections', 'Network'],
        '_sys_menu_title_con_submenu' => ['Connections', 'Network'],
        '_sys_menu_title_public_con_submenu' => ['Connections', 'Network'],
        '_sys_menu_set_title_con_submenu' => ['Connections', 'Network'],
        '_sys_menu_item_title_con_friends' => ['All friends', 'Friends'],
        '_sys_page_title_con_network' => ['Connections', 'Network'],
        '_sys_page_title_system_con_network' => ['Connections overview', 'Network overview'],
        '_sys_page_title_system_con_friends' => ['Connections - friends', 'Network - friends'],
        '_sys_page_title_system_con_friend_requests' => ['Connections - friend requests', 'Network - friend requests'],
        '_sys_page_title_system_con_friend_requested' => ['Connections - sent friend requests', 'Network - sent friend requests'],
        '_sys_page_title_system_con_following' => ['Connections - following', 'Network - following'],
        '_sys_page_title_system_con_followers' => ['Connections - followers', 'Network - followers'],
    ];

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r", '', $s);
    }

    /** A language file's strings by key. */
    private static function strings(string $sPath): array
    {
        preg_match_all('/<string name="([^"]+)"><!\[CDATA\[(.*?)\]\]><\/string>/s', self::read($sPath), $aMatches);
        return array_combine($aMatches[1], $aMatches[2]);
    }

    public function testEnglishLanguageFileHasNetworkAndFriendsTitles(): void
    {
        $aEn = self::strings('modules/boonex/english/data/langs/system/en.xml');

        foreach (self::KEYS as $sKey => [, $sNew])
            $this->assertSame($sNew, $aEn[$sKey] ?? null, $sKey . ' in en.xml');

        // Privacy audience picker option contrasts "All friends" with "Selected friends" and stays as it is.
        $this->assertSame('All friends', $aEn['_sys_ps_all_friends'] ?? null);
    }

    public function testEnglishMigrationGuardsEveryUpdatedKey(): void
    {
        $aEn = BxDolMigrations::readLanguageFile(self::read('tests/fixtures/rc5/migrations/2026120595_install_network_section_titles_en.xml'));

        $this->assertSame('en', $aEn['name']);
        $this->assertSame('', $aEn['category']);
        $this->assertSame([], $aEn['add']);
        $this->assertSame([], $aEn['del']);
        $this->assertSame(array_keys(self::KEYS), array_keys($aEn['upd']));

        foreach (self::KEYS as $sKey => [$sOld, $sNew]) {
            $this->assertSame($sNew, $aEn['upd'][$sKey], $sKey . ' new text');
            $this->assertSame([md5($sOld)], $aEn['old'][$sKey] ?? null, $sKey . ' old guard');
        }
    }

    public function testRussianLanguageFileAndMigrationMatch(): void
    {
        $aRu = self::strings('modules/boonex/russian/data/langs/system/ru.xml');
        $aMig = BxDolMigrations::readLanguageFile(self::read('tests/fixtures/rc5/modules/boonex/russian/migrations/2026120595_install_network_section_titles_ru.xml'));

        $this->assertSame('ru', $aMig['name']);
        $this->assertSame('System', $aMig['category']);
        $this->assertSame([], $aMig['add']);
        $this->assertSame([], $aMig['del']);
        $this->assertSame(array_keys(self::KEYS), array_keys($aMig['upd']));

        foreach (array_keys(self::KEYS) as $sKey) {
            $this->assertNotEmpty($aRu[$sKey] ?? '', $sKey . ' in ru.xml');
            $this->assertSame($aRu[$sKey], $aMig['upd'][$sKey], $sKey . ' migration matches ru.xml');
            $this->assertCount(1, $aMig['old'][$sKey] ?? [], $sKey . ' has an old guard');
            $this->assertNotSame(md5($aMig['upd'][$sKey]), $aMig['old'][$sKey][0], $sKey . ' old guard differs from new text');
        }
    }

    public function testInstallSqlKeepsInternalNamesAndWiresTheKeys(): void
    {
        $sSql = self::read('install/sql/system.sql');

        $this->assertStringContainsString("('sys_con_submenu', '_sys_menu_title_con_submenu', '_sys_menu_title_public_con_submenu', 'sys_con_submenu',", $sSql);
        $this->assertStringContainsString("('sys_con_submenu', 'system', '_sys_menu_set_title_con_submenu',", $sSql);
        $this->assertStringContainsString("('sys_con_submenu', 'system', 'friends', '', '_sys_menu_item_title_con_friends', 'page.php?i=friends',", $sSql);
        $this->assertStringContainsString("('sys_con_network', 'network', '_sys_page_title_system_con_network', '_sys_page_title_con_network',", $sSql);
        $this->assertStringContainsString("('sys_profile_stats', 'system', 'friend-suggestions', '_sys_menu_item_title_system_connections', '_sys_menu_item_title_connections', 'page.php?i=network',", $sSql);
        $this->assertStringContainsString("('sys_apps_menu', 'system', 'connections', '_sys_menu_item_title_system_connections', '_sys_menu_item_title_connections', 'page.php?i=network',", $sSql);
    }

    public function testNeoTranslationsHaveNetworkAndFriends(): void
    {
        foreach (['de', 'es', 'fr', 'ru'] as $sLang) {
            $aDict = json_decode(self::read('neo/packages/app/default/translations/' . $sLang . '.json'), true);
            $this->assertIsArray($aDict, $sLang . '.json must be valid JSON');
            $this->assertNotEmpty($aDict['Network'] ?? '', $sLang . '.json: Network');
            $this->assertNotEmpty($aDict['Friends'] ?? '', $sLang . '.json: Friends');
        }
    }
}
