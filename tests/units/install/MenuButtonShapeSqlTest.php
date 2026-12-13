<?php

/**
 * A menu's button shape (Studio > Navigation > a menu > Button shape, `sys_objects_menu`.`button_shape`) and the look
 * Site menu ships with: small capsules. Read from the install SQL, the migrations, the stylesheet and the language files.
 */
class MenuButtonShapeSqlTest extends \PHPUnit\Framework\TestCase
{
    private const ROOT = __DIR__ . '/../../../';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r", '', $s);
    }

    public function testInstallSqlHasTheColumnAndSiteMenusLook(): void
    {
        $s = self::read('install/sql/system.sql');

        $this->assertSame(1, preg_match("/CREATE TABLE IF NOT EXISTS `sys_objects_menu` \\([^;]*`button_size` varchar\\(16\\) NOT NULL DEFAULT '',\\n  `button_shape` varchar\\(16\\) NOT NULL DEFAULT ''/", $s));
        $this->assertStringContainsString("UPDATE `sys_objects_menu` SET `button_size` = 'small', `button_shape` = 'capsule' WHERE `object` = 'sys_site_visitor';", $s);
    }

    public function testInstalledSitesGetTheColumnAndKeepTheirOwnLook(): void
    {
        $this->assertStringContainsString("BxDolMigrationsHelper::addColumn('sys_objects_menu', 'button_shape',", self::read('tests/fixtures/rc5/migrations/2026120320_install_menus_button_shape.php'));
        $this->assertStringContainsString("WHERE `object` = 'sys_site_visitor' AND `button_size` = '' AND `button_shape` = '';", self::read('tests/fixtures/rc5/migrations/2026120321_install_site_menu_capsules.sql'));
    }

    public function testStudioOffersTheShapeAndReadsIt(): void
    {
        $this->assertStringContainsString("'name' => 'button_shape',", self::read('studio/template/scripts/BxBaseStudioNavigationMenus.php'));
        $this->assertStringContainsString('`tm`.`button_shape` AS `button_shape`,', self::read('studio/classes/BxDolStudioNavigationQuery.php'));

        foreach (['english/data/langs/system/en.xml', 'russian/data/langs/system/ru.xml'] as $sFile) {
            $sLang = self::read('modules/boonex/' . $sFile);
            foreach (['_adm_nav_txt_menus_button_shape', '_adm_nav_dsc_menus_button_shape', '_adm_nav_txt_menus_button_shape_rounded', '_adm_nav_txt_menus_button_shape_capsule'] as $sKey)
                $this->assertStringContainsString('<string name="' . $sKey . '">', $sLang, $sFile . ' ' . $sKey);
        }
    }

    /** The header's tabs follow the size and the shape; Automatic leaves the 44px tabs as they are. */
    public function testHeaderTabsFollowSizeAndShape(): void
    {
        $s = self::read('template/css/tailwind.css');

        foreach (['mini', 'small', 'large'] as $sSize)
            $this->assertStringContainsString('#bx-toolbar .bx-menu-main > .bx-menu-item.bx-menu-btn-size-' . $sSize . ' > .bx-stl-mil {', $s);
        $this->assertStringContainsString('#bx-toolbar .bx-menu-main > .bx-menu-item.bx-menu-btn-shape-capsule > .bx-stl-mil {', $s);
        $this->assertStringNotContainsString('bx-menu-btn-size-regular > .bx-stl-mil', $s, 'Regular is the tabs as they are.');

        $this->assertStringContainsString('#bx-toolbar .bx-menu-main.bx-menu-highlight-list:has(> .bx-menu-btn-shape-capsule)::before', self::read('modules/boonex/artificer/data/template/system/css/general.css'));
        // smooth corners leave a capsule round
        $this->assertStringContainsString('.bx-menu-btn-shape-capsule,', self::read('template/design_radius.html'));
    }

    /** The header's tabs are 8px apart as a flex gap, as NEO's bar (`gap-2`). */
    public function testHeaderTabsHaveAGap(): void
    {
        $s = self::read('modules/boonex/artificer/data/template/system/menu_main.html');
        $this->assertStringContainsString(' flex flex-nowrap gap-2"', $s);
        $this->assertStringNotContainsString('space-x-2', $s);
    }

    /**
     * The current tab's fill is one pill that slides to the next current tab (functions.js, Artificer's general.css), as NEO's
     * tabs: it follows the tab, not the list's own style, and the tab draws no fill of its own while it shows.
     */
    public function testCurrentTabPillSlides(): void
    {
        $sJs = self::read('inc/js/functions.js');
        $this->assertStringContainsString('function bx_menu_current_pill(eList)', $sJs);
        $this->assertStringContainsString("new MutationObserver(fSchedule).observe(eList, {attributes: true, attributeFilter: ['class'], subtree: true});", $sJs);
        $this->assertStringContainsString("$(document).on('htmx:afterSettle', fSchedule);", $sJs);

        $sCss = self::read('modules/boonex/artificer/data/template/system/css/general.css');
        $this->assertStringContainsString('#bx-toolbar .bx-menu-main.bx-menu-current-pill::after {', $sCss);
        $this->assertStringContainsString('#bx-toolbar .bx-menu-main.bx-menu-current-pill:has(> .bx-menu-btn-shape-capsule)::after {', $sCss);
        $this->assertStringContainsString('#bx-toolbar .bx-menu-main.bx-menu-current-pill.bx-menu-current-on > .bx-menu-item.bx-menu-tab-active > .bx-stl-mil {', $sCss);
        $this->assertStringContainsString("html[data-motion=\"reduce\"] #bx-toolbar .bx-menu-main.bx-menu-current-pill::after {", $sCss);
    }

    /** Contact is in the installer's starter set and adds itself to Site menu after About, on the site and in the apps. */
    public function testContactIsInSiteMenu(): void
    {
        preg_match('/\$aStarterModules = array\((.*?)\);/s', self::read('install/classes/BxDolInstallSiteConfig.php'), $aMatch);
        $this->assertStringContainsString("'contact'", $aMatch[1] ?? '', 'Contact is in the starter set.');

        $this->assertStringContainsString("('sys_site_visitor', @sName, 'contact', '_bx_contact_menu_item_title_system_contact', '_bx_contact_menu_item_title_contact', 'page.php?i=contact', '', '', '', '', 2147483647, 1, 1, 3);", self::read('modules/boonex/contact/install/sql/enable.sql'));
        $this->assertStringContainsString("SET `active_api`=1 WHERE `set_name`='sys_site_visitor' AND `module`='bx_contact' AND `name`='contact';", self::read('modules/boonex/contact/install/sql/enable-app.sql'));

        $sMigration = self::read('tests/fixtures/rc5/modules/boonex/contact/migrations/2026120330_enable_site_menu_contact.sql');
        $this->assertStringContainsString('UNA-Migration-Scope: enable', $sMigration);
        $this->assertStringContainsString("WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_site_visitor' AND `module` = 'bx_contact' AND `name` = 'contact');", $sMigration);
        $this->assertStringContainsString('UNA-Migration-Scope: app', self::read('tests/fixtures/rc5/modules/boonex/contact/migrations/2026120331_app_site_menu_contact.sql'));
    }
}
