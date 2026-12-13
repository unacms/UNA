<?php

/**
 * A visitor's header toolbar is Designer's choice per layout: the members' Toolbar (sys_toolbar_member) or Visitor toolbar
 * (sys_toolbar_visitor), a menu of its own with Search, Sign in and Sign up. Read from the install SQL, the templates, the
 * Studio code and the migrations themselves.
 */
class VisitorToolbarSqlTest extends \PHPUnit\Framework\TestCase
{
    private const ROOT = __DIR__ . '/../../../';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(self::ROOT . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r", '', $s);
    }

    /** A new site gives visitors Visitor toolbar on both layouts. */
    public function testANewSiteGivesVisitorsVisitorToolbar(): void
    {
        $sSystem = self::read('install/sql/system.sql');

        foreach (['standard', 'application'] as $sLayout)
            $this->assertStringContainsString("(@iCategoryId, 'sys_header_toolbar_" . $sLayout . "_visitor', '_adm_stg_cpt_option_sys_header_toolbar_" . $sLayout . "_visitor', 'visitor', 'select', 'member,visitor', '', '', 19),", $sSystem);
    }

    /** A site installed before keeps Toolbar for visitors: the migration adds the options with 'member'. */
    public function testAnInstalledSiteKeepsTheMembersToolbar(): void
    {
        $s = self::read('tests/fixtures/rc5/migrations/2026120350_install_visitor_toolbar.sql');

        foreach (['standard', 'application'] as $sLayout) {
            $this->assertStringContainsString("'sys_header_toolbar_" . $sLayout . "_visitor', '_adm_stg_cpt_option_sys_header_toolbar_" . $sLayout . "_visitor', 'member', 'select', 'member,visitor'", $s);
            $this->assertStringContainsString("NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_header_toolbar_" . $sLayout . "_visitor')", $s);
        }

        // safe to run again: every item only where the set has none of that name
        foreach (['search', 'login', 'create-account'] as $sName)
            $this->assertStringContainsString("WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_toolbar_visitor' AND `name` = '" . $sName . "');", $s);
        $this->assertStringNotContainsString('DELETE', $s);
    }

    /** Search with its icon; Sign in and Sign up without one are labelled buttons, Sign up the primary one; for guests only. */
    public function testVisitorToolbarIsInstalledWithItsItems(): void
    {
        $sSystem = self::read('install/sql/system.sql');

        $this->assertStringContainsString("('sys_toolbar_visitor', '_sys_menu_title_toolbar_visitor', '', 'sys_toolbar_visitor', 'system', 34, 0, 1, 'BxTemplMenuToolbar', '')", $sSystem);
        $this->assertStringContainsString("('sys_toolbar_visitor', 'system', '_sys_menu_set_title_toolbar_visitor', 0)", $sSystem);
        $this->assertStringContainsString("SET `cache` = 'per_acl', `info` = '_sys_menu_info_toolbar_visitor', `button_size` = 'small', `button_shape` = 'capsule' WHERE `object` = 'sys_toolbar_visitor';", $sSystem);

        $this->assertStringContainsString("('sys_toolbar_visitor', 'system', 'search', '_sys_menu_item_title_system_search', '', 'javascript:void(0);', 'bx_menu_slide_inline(''#bx-sliding-menu-search'', this, ''site'');', '', 'search', '', '', 0, 2147483647, 0, 1, 1, 0, 1),", $sSystem);
        $this->assertStringContainsString("('sys_toolbar_visitor', 'system', 'login', '_sys_menu_item_title_system_login', '_sys_menu_item_title_login', 'page.php?i=login', '', '', '', '', '', 0, 1, 0, 1, 0, 0, 2),", $sSystem);
        $this->assertStringContainsString("('sys_toolbar_visitor', 'system', 'create-account', '_sys_menu_item_title_system_join', '_sys_menu_item_title_join', 'page.php?i=create-account', '', '', '', '', '', 0, 1, 0, 1, 0, 1, 3);", $sSystem);
    }

    /** Small buttons (36px), as the visitors' Site menu; a site that has it gets the size unless an admin chose one. */
    public function testVisitorToolbarIsSmall(): void
    {
        $s = self::read('tests/fixtures/rc5/migrations/2026120360_install_visitor_toolbar_small.sql');
        $this->assertStringContainsString('UNA-Migration-Scope: install', $s);
        $this->assertStringContainsString("UPDATE `sys_objects_menu` SET `button_size` = 'small' WHERE `object` = 'sys_toolbar_visitor' AND `button_size` = '';", $s);

        // the icon of a small toolbar button is 20px, as NeoButton's small
        $this->assertStringContainsString(".bx-menu-toolbar-item.bx-menu-btn-size-small > a > span:not(.bx-menu-toolbar-item-title) > :is(i, svg) {\n        @apply lg:size-5;", self::read('template/css/tailwind.css'));
        $this->assertStringContainsString("small:   { height: 36, paddingX: 12, font: 'text-sm ', icon: 20,", self::read('neo/packages/app/settings/theme/buttons.js'));
    }

    /**
     * A toolbar's button size applies from lg; below it the header's buttons keep the touch size (44px, regular), on the
     * site and in NEO, so a small Visitor toolbar stands beside the 44px Menu button on phones and tablets.
     */
    public function testToolbarSizeIsTheDesktopsOnly(): void
    {
        $sCss = self::read('template/css/tailwind.css');
        $iStart = strpos($sCss, '/* A toolbar\'s button size and shape');
        $iEnd = strpos($sCss, '/* Header: the main menu\'s tabs');
        $this->assertNotFalse($iStart);
        $this->assertNotFalse($iEnd);
        $sRules = substr($sCss, $iStart, $iEnd - $iStart);
        foreach (['h-7', 'h-9', 'w-9', 'size-4', 'size-5', 'px-3', 'text-sm', 'h-[3.25rem]', 'rounded-md'] as $sClass)
            $this->assertDoesNotMatchRegularExpression('/@apply[^;]*(?<![:\w-])' . preg_quote($sClass, '/') . '[ ;]/', $sRules, $sClass . ' applies on every screen');

        $sNeo = self::read('neo/packages/app/lib/header-toolbar.ts');
        $this->assertStringContainsString('const size = desktop && item.desktopSize ? item.desktopSize : own;', $sNeo);
        // NEO picks the desktop size with classes too, so the server's HTML is right on every screen before hydration
        $sElement = self::read('neo/packages/app/ui/molecules/header/header-element.js');
        $this->assertStringContainsString('<View className="hidden lg:flex">{render(true)}</View>', $sElement);
        $this->assertStringContainsString("small: 'lg:h-9 lg:w-9',", $sElement);
    }

    /** The apps get its items from the app SQL and its migration, never from install.sql. */
    public function testTheAppsGetItsItemsFromTheAppSql(): void
    {
        $this->assertStringContainsString("SET `active_api`=1 WHERE `set_name`='sys_toolbar_visitor' AND `module`='system' AND `name` IN ('search', 'login', 'create-account');", self::read('modules/system/install/sql/enable-app-menus.sql'));
        $this->assertStringNotContainsString('active_api', implode("\n", preg_grep('/sys_toolbar_visitor/', explode("\n", self::read('install/sql/system.sql')))));

        $s = self::read('tests/fixtures/rc5/migrations/2026120351_app_visitor_toolbar.sql');
        $this->assertStringContainsString('UNA-Migration-Scope: app', $s);
        $this->assertStringContainsString("`set_name` = 'sys_toolbar_visitor'", $s);
    }

    /** Both headers draw the resolved toolbar; the page API sends it to the apps. */
    public function testTheHeadersDrawTheChosenToolbar(): void
    {
        foreach (['template/_page_toolbar.html', 'modules/boonex/artificer/template/header.html'] as $sPath) {
            $s = self::read($sPath);
            $this->assertSame(1, substr_count($s, '__sys_header_toolbar__'), $sPath);
            $this->assertStringNotContainsString('<bx_menu:sys_toolbar_member />', $s, $sPath);
        }

        $sPage = self::read('template/scripts/BxBasePage.php');
        $this->assertStringContainsString("\$sToolbar = BxDolTemplate::getHeaderToolbar(\$iType);", $sPage);
        $this->assertStringContainsString("'toolbar' => \$sToolbar,", $sPage);
    }

    /** Designer saves only the known choices, for visitors, per layout. */
    public function testDesignerSavesOnlyKnownChoices(): void
    {
        $sTemplate = self::read('inc/classes/BxDolTemplate.php');
        $this->assertStringContainsString("const HEADER_TOOLBARS = ['member' => 'sys_toolbar_member', 'visitor' => 'sys_toolbar_visitor'];", $sTemplate);

        $sStudio = self::read('studio/classes/BxDolStudioDesigner.php');
        $this->assertStringContainsString("'sys_header_toolbar_'", $sStudio);
        $this->assertStringContainsString('BxDolTemplate::HEADER_TOOLBARS', $sStudio);
    }

    /** Every new string has its English and Russian migration. */
    public function testTheStringsHaveMigrations(): void
    {
        $sEn = self::read('tests/fixtures/rc5/migrations/2026120352_install_visitor_toolbar_en.xml');
        $sRu = self::read('tests/fixtures/rc5/modules/boonex/russian/migrations/2026120352_install_visitor_toolbar_ru.xml');

        foreach (['_sys_menu_title_toolbar_visitor', '_sys_menu_set_title_toolbar_visitor', '_sys_menu_info_toolbar_visitor', '_adm_dsg_txt_settings_header_toolbar', '_adm_dsg_txt_settings_header_toolbar_member', '_adm_dsg_txt_settings_header_toolbar_visitor', '_adm_stg_cpt_option_sys_header_toolbar_standard_visitor', '_adm_stg_cpt_option_sys_header_toolbar_application_visitor'] as $sKey) {
            $this->assertStringContainsString('"' . $sKey . '"', $sEn, $sKey);
            $this->assertStringContainsString('"' . $sKey . '"', $sRu, $sKey);
            $this->assertStringContainsString('"' . $sKey . '"', self::read('modules/boonex/english/data/langs/system/en.xml'), $sKey);
        }
    }
}
