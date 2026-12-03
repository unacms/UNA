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
        $this->assertStringContainsString("BxDolMigrationsHelper::addColumn('sys_objects_menu', 'button_shape',", self::read('migrations/2026120320_install_menus_button_shape.php'));
        $this->assertStringContainsString("WHERE `object` = 'sys_site_visitor' AND `button_size` = '' AND `button_shape` = '';", self::read('migrations/2026120321_install_site_menu_capsules.sql'));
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
}
