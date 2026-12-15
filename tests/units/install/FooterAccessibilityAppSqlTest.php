<?php

/**
 * The footer's Accessibility item goes to the apps too, where NEO draws its own button for it (Increase contrast, Reduce
 * motion): Studio's Navigation turns it on and off for the site and the apps together. Read from the app SQL, the
 * migration and NEO's footer.
 */
class FooterAccessibilityAppSqlTest extends \PHPUnit\Framework\TestCase
{
    private const ROOT = __DIR__ . '/../../../';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r", '', $s);
    }

    /** A new site sends the item to the apps from the app SQL, never from install.sql. */
    public function testANewSiteSendsTheItemToTheApps(): void
    {
        $this->assertStringContainsString("UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='accessibility';", self::read('modules/system/install/sql/enable-app-menus.sql'));

        $aLines = preg_grep("/'sys_footer', 'system', 'accessibility'/", explode("\n", self::read('install/sql/system.sql')));
        $this->assertNotEmpty($aLines);
        foreach ($aLines as $sLine)
            $this->assertStringNotContainsString('active_api', $sLine);
    }

    /** A site installed before gets it from an app migration, which changes only an item still off for the apps. */
    public function testAnInstalledSiteGetsItFromTheMigration(): void
    {
        $s = self::read('tests/fixtures/rc5/migrations/2026120370_app_footer_accessibility.sql');
        $this->assertStringContainsString('UNA-Migration-Scope: app', $s);
        $this->assertStringContainsString("UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'accessibility' AND `active_api` = 0;", $s);
    }

    /** NEO draws the item as its Accessibility button, not as a link, and only while UNA sends it. */
    public function testNeoDrawsItAsItsButton(): void
    {
        $s = self::read('neo/packages/app/components/nav/menu-footer.tsx');
        $this->assertStringContainsString("const FOOTER_A11Y_ITEM = 'accessibility';", $s);
        $this->assertStringContainsString("case FOOTER_A11Y_ITEM:", $s);
        $this->assertStringContainsString("image: footerImage(item) || item.icon || 'CirclePersonArmsSpread'", $s);
        $this->assertStringContainsString("'accessibility'", self::read('neo/packages/app/lib/footer-menu.ts'));
        $this->assertStringContainsString("mode=\"popup\"\n            items={[]}", $s, 'A native sheet would draw no switches.');
    }

    /** The item has no title on the site (icon only), so the API names it for the apps' button. */
    public function testTheApiNamesTheItem(): void
    {
        $s = self::read('template/scripts/BxBaseMenuFooter.php');
        $this->assertStringContainsString("if(\$a['name'] == 'accessibility')", $s);
        $this->assertStringContainsString("\$aResult['title_attr'] = _t('_sys_menu_item_title_system_accessibility');", $s);
        $this->assertMatchesRegularExpression("/case 'powered_by':\\s*case 'accessibility':\\s*\\\$bResult = !\\\$this->_bIsApi/", $s, 'Off on the site, off in the apps.');
    }
}
