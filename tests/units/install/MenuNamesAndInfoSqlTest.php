<?php

/**
 * The site's navigation menus are named by the place they have on the page (Main menu, Toolbar, Sidebar) and each has
 * a description, a language key in `sys_objects_menu`.`info`, which Studio > Navigation shows under the menu's name.
 * Read from the install SQL, the language files and the migrations themselves.
 */
class MenuNamesAndInfoSqlTest extends \PHPUnit\Framework\TestCase
{
    private const ROOT = __DIR__ . '/../../../';

    /** Each menu's description key and its Studio name. */
    private const MENUS = [
        'sys_site' => ['_sys_menu_info_main', '_sys_menu_title_main', 'Main menu'],
        'sys_site_in_panel' => ['_sys_menu_info_main_in_panel', '_sys_menu_title_main_in_panel', 'Main menu list'],
        'sys_homepage' => ['_sys_menu_info_homepage', '_sys_menu_title_homepage', 'Launcher'],
        'sys_site_submenu' => ['_sys_menu_info_submenu', '_sys_menu_title_submenu', 'Page tabs'],
        'sys_site_manage' => ['_sys_menu_info_manage', '_sys_menu_title_manage', 'Page actions'],
        'sys_site_panel' => ['_sys_menu_info_panel', '_sys_menu_title_panel', 'Sidebar'],
        'sys_footer' => ['_sys_menu_info_footer', '_sys_menu_title_footer', 'Footer'],
        'sys_tabbar' => ['_sys_menu_info_tabbar', '_sys_menu_title_tabbar', 'Tab bar'],
        'sys_toolbar_site' => ['_sys_menu_info_toolbar_site', '_sys_menu_title_toolbar_site', 'Menu button'],
        'sys_toolbar_member' => ['_sys_menu_info_toolbar_member', '_sys_menu_title_toolbar_member', 'Toolbar'],
        'sys_toolbar_application' => ['_sys_menu_info_toolbar_application', '_sys_menu_title_toolbar_application', 'Sidebar toolbar'],
        'sys_add_content' => ['_sys_menu_info_add_content', '_sys_menu_title_add_content', 'Add menu'],
        'sys_account_popup' => ['_sys_menu_info_account_popup', '_sys_menu_title_account_popup', 'Account popup'],
        'sys_account_notifications' => ['_sys_menu_info_account_notifications', '_sys_menu_title_account_notifications', 'Account menu'],
        'sys_profile_stats' => ['_sys_menu_info_profile_stats', '_sys_menu_title_profile_stats', 'Shortcuts'],
        'sys_profile_stats_tiles' => ['_sys_menu_info_profile_stats_tiles', '_sys_menu_title_profile_stats_tiles', 'Shortcut tiles'],
        'sys_profile_followings' => ['_sys_menu_info_profile_followings', '_sys_menu_title_profile_followings', 'Following'],
        'sys_profile_memberships' => ['_sys_menu_info_profile_memberships', '_sys_menu_title_profile_memberships', 'Memberships'],
        'sys_apps_sidebar' => ['_sys_menu_info_apps_sidebar', '_sys_menu_title_apps_sidebar', 'Desktop sidebar'],
        'sys_apps_menu' => ['_sys_menu_info_apps_menu', '_sys_menu_title_apps_menu', 'Desktop menu'],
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

    public function testInstallSqlHasTheColumnAndEachMenusDescription(): void
    {
        $sSystem = self::read('install/sql/system.sql');

        $this->assertSame(1, preg_match("/CREATE TABLE IF NOT EXISTS `sys_objects_menu` \\([^;]*`info` varchar\\(255\\) NOT NULL DEFAULT ''/", $sSystem), 'sys_objects_menu has no `info` column.');

        foreach (self::MENUS as $sObject => $a) {
            $this->assertStringContainsString("('" . $sObject . "', '" . $a[1] . "', ", $sSystem, $sObject . ' is not installed with the title key ' . $a[1] . '.');
            $this->assertStringContainsString("UPDATE `sys_objects_menu` SET `info` = '" . $a[0] . "' WHERE `object` = '" . $sObject . "';", $sSystem, $sObject . ' is installed without its description.');
        }
    }

    public function testEnglishAndRussianHaveTheNamesAndDescriptions(): void
    {
        $aEn = self::strings('modules/boonex/english/data/langs/system/en.xml');
        $aRu = self::strings('modules/boonex/russian/data/langs/system/ru.xml');

        foreach (self::MENUS as $sObject => $a) {
            $this->assertSame($a[2], $aEn[$a[1]] ?? null, $sObject . ' has another name in English.');
            $this->assertNotEmpty($aEn[$a[0]] ?? '', $sObject . ' has no description in English.');
            $this->assertNotEmpty($aRu[$a[0]] ?? '', $sObject . ' has no description in Russian.');
            // a sentence: Studio shows it under the name
            $this->assertStringEndsWith('.', $aEn[$a[0]]);
        }

        // the field in Studio > Navigation > a menu
        foreach ([$aEn, $aRu] as $aStrings) {
            $this->assertNotEmpty($aStrings['_adm_nav_txt_menus_info'] ?? '');
            $this->assertNotEmpty($aStrings['_adm_nav_dsc_menus_info'] ?? '');
        }
    }

    /** A menu's set is named as the menu, so Studio's two lists agree. */
    public function testASetIsNamedAsItsMenu(): void
    {
        $aEn = self::strings('modules/boonex/english/data/langs/system/en.xml');

        foreach ([
            '_sys_menu_set_title_site' => '_sys_menu_title_main',
            '_sys_menu_set_title_homepage' => '_sys_menu_title_homepage',
            '_sys_menu_set_title_panel' => '_sys_menu_title_panel',
            '_sys_menu_set_title_footer' => '_sys_menu_title_footer',
            '_sys_menu_set_title_tabbar' => '_sys_menu_title_tabbar',
            '_sys_menu_set_title_toolbar_site' => '_sys_menu_title_toolbar_site',
            '_sys_menu_set_title_toolbar_member' => '_sys_menu_title_toolbar_member',
            '_sys_menu_set_title_toolbar_application' => '_sys_menu_title_toolbar_application',
            '_sys_menu_set_title_add_content' => '_sys_menu_title_add_content',
            '_sys_menu_set_title_account_popup' => '_sys_menu_title_account_popup',
            '_sys_menu_set_title_account_notifications' => '_sys_menu_title_account_notifications',
            '_sys_menu_set_title_profile_stats' => '_sys_menu_title_profile_stats',
            '_sys_menu_set_title_profile_followings' => '_sys_menu_title_profile_followings',
            '_sys_menu_set_title_profile_memberships' => '_sys_menu_title_profile_memberships',
            '_sys_menu_set_title_apps_sidebar' => '_sys_menu_title_apps_sidebar',
            '_sys_menu_set_title_apps_menu' => '_sys_menu_title_apps_menu',
        ] as $sSet => $sMenu)
            $this->assertSame($aEn[$sMenu], $aEn[$sSet], $sSet . ' is named differently from its menu.');
    }

    /** Installed sites get the same through migrations, which leave an operator's own name or description alone. */
    public function testMigrationsCarryItToInstalledSites(): void
    {
        $this->assertStringContainsString("BxDolMigrationsHelper::addColumn('sys_objects_menu', 'info',", self::read('tests/fixtures/rc5/migrations/2026120250_install_menus_info.php'));

        $sKeys = self::read('tests/fixtures/rc5/migrations/2026120251_install_menus_info_keys.sql');
        $sNames = self::read('tests/fixtures/rc5/migrations/2026120252_install_menu_names.sql');
        $sStrings = self::read('tests/fixtures/rc5/migrations/2026120253_install_menus_info_en.xml');
        foreach (self::MENUS as $sObject => $a) {
            $this->assertStringContainsString("SET `info` = '" . $a[0] . "' WHERE `object` = '" . $sObject . "' AND `info` = '';", $sKeys);
            $this->assertStringContainsString('<string_add name="' . $a[0] . '">', $sStrings);
        }

        // every renamed string is changed only while it has its shipped text
        $this->assertGreaterThan(30, substr_count($sNames, 'UPDATE `sys_localization_strings`'));
        $this->assertSame(substr_count($sNames, 'UPDATE `sys_localization_strings`'), substr_count($sNames, 'AND BINARY `s`.`String` = '));
        $this->assertStringContainsString("SET `s`.`String` = 'Main menu' WHERE `k`.`Key` = '_sys_menu_title_main' AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Site Navigation';", $sNames);
    }

    public function testTheCompactMenuOfArtificerHasItsNameAndDescription(): void
    {
        $aEn = self::strings('modules/boonex/artificer/install/langs/en.xml');
        $this->assertSame('Compact menu', $aEn['_bx_artificer_menu_title_sidebar_site']);
        $this->assertNotEmpty($aEn['_bx_artificer_menu_info_sidebar_site'] ?? '');

        $this->assertStringContainsString("UPDATE `sys_objects_menu` SET `info` = '_bx_artificer_menu_info_sidebar_site' WHERE `object` = 'bx_artificer_sidebar_site';", self::read('modules/boonex/artificer/install/sql/enable.sql'));
        $this->assertStringContainsString("AND `info` = '';", self::read('tests/fixtures/rc5/modules/boonex/artificer/migrations/2026120254_enable_menu_info.sql'));
    }

    /** Studio draws the description from a template, under the menu's name, and the menu's form has the field. */
    public function testStudioShowsTheDescription(): void
    {
        $sGrid = self::read('studio/template/scripts/BxBaseStudioNavigationMenus.php');
        $this->assertStringContainsString("parseHtmlByName('nav_menu_title.html'", $sGrid);
        $this->assertStringContainsString("'name' => 'info',", $sGrid);
        // the form is filled from this query: without the column a save would empty the description
        $this->assertStringContainsString('`tm`.`info` AS `info`,', self::read('studio/classes/BxDolStudioNavigationQuery.php'));

        $sTemplate = self::read('studio/template/nav_menu_title.html');
        $this->assertStringContainsString('__title__', $sTemplate);
        $this->assertStringContainsString('__info__', $sTemplate);
    }
}
