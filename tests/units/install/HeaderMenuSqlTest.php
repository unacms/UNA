<?php

/**
 * The Standard header's main menu is Designer's choice per audience, and visitors can have Site menu, a menu of their
 * own (`sys_site_visitor`) with a list for the sidebar and a small-screen menu in Artificer. Read from the install SQL,
 * the templates and the migrations themselves.
 */
class HeaderMenuSqlTest extends \PHPUnit\Framework\TestCase
{
    private const ROOT = __DIR__ . '/../../../';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r", '', $s);
    }

    /** A new site gives visitors Site menu (a few links) and members Main menu (the sections). */
    public function testANewSiteGivesVisitorsSiteMenuAndMembersMainMenu(): void
    {
        $sSystem = self::read('install/sql/system.sql');

        foreach (['visitor' => 'site', 'member' => 'main'] as $sWho => $sMenu)
            $this->assertStringContainsString("'sys_header_menu_standard_" . $sWho . "', '_adm_stg_cpt_option_sys_header_menu_standard_" . $sWho . "', '" . $sMenu . "', 'select', 'main,site,none'", $sSystem);
    }

    /** A site installed before keeps Main menu for both: its migration adds the options as they were. */
    public function testAnInstalledSiteKeepsMainMenu(): void
    {
        $s = self::read('tests/fixtures/rc5/migrations/2026120260_install_header_menu.sql');

        foreach (['visitor', 'member'] as $sWho)
            $this->assertStringContainsString("'sys_header_menu_standard_" . $sWho . "', '_adm_stg_cpt_option_sys_header_menu_standard_" . $sWho . "', 'main', 'select', 'main,site,none'", $s);
    }

    public function testSiteMenuIsInstalledWithItsListAndTextLinks(): void
    {
        $sSystem = self::read('install/sql/system.sql');

        $this->assertStringContainsString("('sys_site_visitor', '_sys_menu_title_site_visitor', '', 'sys_site_visitor', 'system', 28, 0, 1, 'BxTemplMenuSite', '')", $sSystem);
        $this->assertStringContainsString("('sys_site_visitor_in_panel', '_sys_menu_title_site_visitor_in_panel', '', 'sys_site_visitor', 'system', 31, 0, 1, 'BxTemplMenuSite', '')", $sSystem);
        $this->assertStringContainsString("('sys_site_visitor', 'system', '_sys_menu_set_title_site_visitor', 0)", $sSystem);

        // Home and About without icons; Sign in and Sign up as Main menu has them, for guests on phones
        $this->assertStringContainsString("('sys_site_visitor', 'system', 'home', '_sys_menu_item_title_system_home', '_sys_menu_item_title_home', '', '', '', '', '', 2147483647, 0, 1, 1)", $sSystem, 'Home is off: the logo goes home.');
        $this->assertStringNotContainsString("`set_name`='sys_site_visitor' AND `module`='system' AND `name`='home'", self::read('modules/system/install/sql/enable-app-menus.sql'));
        $this->assertStringContainsString("'sys_header_align_standard_visitor', '_adm_stg_cpt_option_sys_header_align_standard_visitor', 'start',", $sSystem, 'Site menu sits next to the logo.');
        $this->assertStringContainsString("('sys_site_visitor', 'system', 'about', '_sys_menu_item_title_system_about', '_sys_menu_item_title_about', 'page.php?i=about', '', '', '', '', 2147483647, 1, 1, 2)", $sSystem);
        $this->assertStringContainsString("('sys_site_visitor', 'system', 'login', '_sys_menu_item_title_system_login', '_sys_menu_item_title_login', 'page.php?i=login', '', '', 'log-in', '', 1, '6', 0, 0, 1)", $sSystem);
        $this->assertStringContainsString("('sys_site_visitor', 'system', 'create-account', '_sys_menu_item_title_system_join', '_sys_menu_item_title_join', 'page.php?i=create-account', '', '', 'user-round-plus', '', 1, '6', 0, 1, 2)", $sSystem);

        // a visitor's sidebar on the Application layout: Site menu as a list, for guests only, on the site only
        $this->assertStringContainsString("('sys_site_panel', 'system', 'site-menu', '_sys_menu_item_title_system_site_menu', '', '', '', '', '', 'sys_site_visitor_in_panel', 1, 1, 0, 2)", $sSystem);
        $this->assertStringNotContainsString("`set_name`='sys_site_panel' AND `module`='system' AND `name`='site-menu'", self::read('modules/system/install/sql/enable-app-menus.sql'));
    }

    public function testTheAppsGetSiteMenuFromTheAppSql(): void
    {
        $sApp = self::read('modules/system/install/sql/enable-app-menus.sql');
        $this->assertStringContainsString("SET `config_api`='{\"button\":true}' WHERE `set_name`='sys_site_visitor' AND `module`='system' AND `name` IN ('login', 'create-account');", $sApp);
        foreach (['about', 'login', 'create-account'] as $sName)
            $this->assertStringContainsString("SET `active_api`=1 WHERE `set_name`='sys_site_visitor' AND `module`='system' AND `name`='" . $sName . "';", $sApp);

        // install SQL sets neither
        $this->assertStringNotContainsString("active_api", implode("\n", preg_grep("/sys_site_visitor/", explode("\n", self::read('install/sql/system.sql')))));
    }

    public function testTheHeadersDrawTheChosenMenu(): void
    {
        foreach (['template/_page_toolbar.html', 'modules/boonex/artificer/template/header.html'] as $sPath) {
            $s = self::read($sPath);
            $this->assertStringContainsString('__sys_header_menu__', $s, $sPath);
            $this->assertStringNotContainsString('<bx_menu:sys_site />', $s, $sPath);
        }

        // Lucid and Decorous have a header, a menu class and a small-screen menu of their own, all for Main menu: they keep it,
        // as a whole, until they have Site menu's variants too
        foreach (['modules/boonex/lucid/data/template/system/_sub_header.html', 'modules/boonex/decorous/data/template/system/_sub_header.html'] as $sPath)
            $this->assertStringContainsString('<bx_menu:sys_site />', self::read($sPath), $sPath);

        // the small screens' menu follows it, with Main menu where the header shows none
        $this->assertStringContainsString("getMenu ($" . "this->getHeaderMenuCompact())", self::read('template/scripts/BxBaseFunctions.php'));
        $this->assertStringContainsString('__menu__', self::read('modules/boonex/artificer/data/template/system/sidebar_site.html'));
        $this->assertStringContainsString("'bx_artificer_sidebar_site_visitor'", self::read('modules/boonex/artificer/data/template/system/scripts/BxTemplFunctions.php'));
    }

    public function testArtificerInstallsAndRemovesTheCompactSiteMenu(): void
    {
        $this->assertStringContainsString("('bx_artificer_sidebar_site_visitor', '_bx_artificer_menu_title_sidebar_site_visitor', 'sys_site_visitor', @sName, @iTemplId, 'per_acl', 0, 1, 'BxTemplMenuSidebarSite', '')", self::read('modules/boonex/artificer/install/sql/enable.sql'));
        $this->assertStringContainsString("'bx_artificer_sidebar_site_visitor'", self::read('modules/boonex/artificer/install/sql/disable.sql'));
    }

    /** Installed sites get the same, and a second run adds nothing. */
    public function testMigrationsAddOnlyWhatIsMissing(): void
    {
        $s = self::read('tests/fixtures/rc5/migrations/2026120260_install_header_menu.sql');

        $this->assertSame(2, substr_count($s, "NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_header_menu_standard_"));
        $this->assertStringContainsString('INSERT IGNORE INTO `sys_menu_sets`', $s);
        $this->assertStringContainsString('INSERT IGNORE INTO `sys_objects_menu`', $s);
        // sys_menu_items has no unique key: six items, each only where missing
        $this->assertSame(6, substr_count($s, 'INSERT INTO `sys_menu_items`'));
        $this->assertSame(6, substr_count($s, 'WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = '));

        $this->assertStringContainsString('UNA-Migration-Scope: app', self::read('tests/fixtures/rc5/migrations/2026120261_app_header_menu.sql'));
        $this->assertStringContainsString('UNA-Migration-Scope: enable', self::read('tests/fixtures/rc5/modules/boonex/artificer/migrations/2026120260_enable_compact_site_menu.sql'));
    }

    /** The menu button, the styles and templates' scripts find the header's menu by Main menu's id, whichever menu it is. */
    public function testSiteMenuHasMainMenusId(): void
    {
        foreach (['template/scripts/BxBaseMenuSite.php', 'modules/boonex/artificer/data/template/system/scripts/BxTemplMenuSite.php'] as $sPath)
            $this->assertStringContainsString("($" . "this->_sObject == 'sys_site_visitor' ? 'sys_site' : $" . "this->_sObject)", self::read($sPath), $sPath);

        $this->assertStringContainsString("bx_menu_slide_inline(\\'#bx-sliding-menu-sys_site\\', this, \\'site\\');", self::read('install/sql/system.sql'));
        $this->assertStringContainsString('#bx-sliding-menu-sys_site ul.bx-menu-object-sys_site_visitor li.bx-menu-item-more-auto', self::read('template/css/menu.css'));
    }

    /** The apps draw the same menu: its name goes with each page, and NEO takes Main menu or Site menu, or none. */
    public function testTheAppsGetTheMenuWithThePage(): void
    {
        $sPage = self::read('template/scripts/BxBasePage.php');
        $this->assertStringContainsString("'header' => $" . "this->_getHeaderAPI(),", $sPage);
        $this->assertStringContainsString("return BxDolTemplate::getHeaderLayout($" . "iType) + [\n            'menu' => $" . "sMenu,", $sPage);

        $sNeo = self::read('neo/packages/app/lib/header-layout.ts');
        $this->assertStringContainsString('export function resolveHeaderMenu(', $sNeo);
        $this->assertStringContainsString("site_visitor: 'sys_site_visitor',", self::read('neo/packages/app/settings/menus.js'));
        // a guest's first page has Site menu from the server, as it has Main menu
        $this->assertStringContainsString("'site_visitor'", self::read('neo/apps/next/lib/una-shared-data.ts'));
    }

    public function testTheSitemapListsSiteMenusLinks(): void
    {
        $this->assertStringContainsString("'sys_site_visitor'", self::read('inc/classes/BxDolSitemap.php'));
    }

    /** Designer's cell names the alignment control as the menu's, right after the Menu control. */
    public function testDesignerShowsMenuAlignmentAfterMenu(): void
    {
        $this->assertStringContainsString('<string name="_adm_dsg_txt_settings_header_align"><![CDATA[Menu alignment]]></string>', self::read('modules/boonex/english/data/langs/system/en.xml'));

        $s = self::read('studio/template/scripts/BxBaseStudioDesigner.php');
        $iMenu = strpos($s, "getSettingsHeaderControl('sys_header_menu_' . $" . "sSuffix");
        $iAlign = strpos($s, "foreach(['align' => BxDolTemplate::HEADER_ALIGNS, 'width' => BxDolTemplate::HEADER_WIDTHS]");
        $this->assertNotFalse($iMenu);
        $this->assertNotFalse($iAlign);
        $this->assertLessThan($iAlign, $iMenu, 'Menu, then its alignment, then the header width.');

        $this->assertStringContainsString("SET `s`.`String` = 'Menu alignment' WHERE `k`.`Key` = '_adm_dsg_txt_settings_header_align' AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Main menu';", self::read('tests/fixtures/rc5/migrations/2026120340_install_designer_menu_alignment.sql'));
    }
}
