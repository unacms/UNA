<?php

/**
 * The '[Main Menu]' button (name 'main-menu') is the item of the site toolbar (sys_toolbar_site), the menu Studio has
 * always had for it. The header renders that menu in its own wrapper on the right, after the member toolbar, so a
 * site keeps whatever it set up in that menu. It is not an item of the member toolbar.
 */
class BxBaseMenuToolbarTest extends BxDolTestCase
{
    private static function readFile(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return $s;
    }

    private function callProtected($oObject, string $sMethod, array $aArgs = [])
    {
        $oMethod = new ReflectionMethod($oObject, $sMethod);
        return $oMethod->invokeArgs($oObject, $aArgs);
    }

    private function getToolbar(string $sObject): BxTemplMenuToolbar
    {
        $aObject = BxDolMenuQuery::getMenuObject($sObject);
        if (empty($aObject))
            $this->markTestSkipped("The '" . $sObject . "' menu is not installed.");

        return new BxTemplMenuToolbar($aObject, BxDolTemplate::getInstance());
    }

    private function getToolbarRows(BxTemplMenuToolbar $oMenu): array
    {
        $oQuery = new ReflectionProperty($oMenu, '_oQuery');
        $aRows = [];
        foreach ($oQuery->getValue($oMenu)->getMenuItems() as $aRow)
            $aRows[$aRow['name']] = $aRow;

        return $aRows;
    }

    private function getMainMenuRow(BxTemplMenuToolbar $oSiteToolbar): array
    {
        $aRows = $this->getToolbarRows($oSiteToolbar);
        if (!isset($aRows['main-menu']))
            $this->markTestSkipped("This site has no '[Main Menu]' item in the site toolbar (the migration is not applied).");

        return $aRows['main-menu'];
    }

    private static function isArtificer(BxTemplMenuToolbar $oMenu): bool
    {
        return strpos((new ReflectionClass($oMenu))->getFileName(), '/artificer/') !== false;
    }

    public function testFreshInstallPutsTheMainMenuInTheSiteToolbar(): void
    {
        $sSql = self::readFile('install/sql/system.sql');

        $this->assertStringNotContainsString("('sys_toolbar_member', 'system', 'main-menu',", $sSql, 'The member toolbar does not have it.');

        $bFound = preg_match("/\\('sys_toolbar_site', 'system', 'main-menu', '_sys_menu_item_title_system_main_menu', [^\\n]*?, (\\d+), (\\d+), (\\d+), (\\d+)\\)[,;]\\n/", $sSql, $aMatch);
        $this->assertSame(1, $bFound, 'system.sql adds it to the site toolbar.');
        [, $iVisibleFor, $iActive, , $iOrder] = array_map('intval', $aMatch);
        $this->assertSame(2147483647, $iVisibleFor, 'Guests see it too.');
        $this->assertSame(1, $iActive);
        $this->assertSame(1, $iOrder);

        $sAppSql = self::readFile('modules/system/install/sql/enable-app-menus.sql');
        $this->assertStringContainsString("SET `active_api`=1 WHERE `set_name`='sys_toolbar_site' AND `module`='system' AND `name`='main-menu';", $sAppSql);
        $this->assertStringNotContainsString("`set_name`='sys_toolbar_member' AND `module`='system' AND `name`='main-menu'", $sAppSql);
    }

    public function testHeaderRendersTheSiteToolbarAfterTheMemberToolbar(): void
    {
        foreach (['template/_page_toolbar.html', 'modules/boonex/artificer/template/header.html'] as $sPath) {
            $sHtml = self::readFile($sPath);

            $this->assertSame(1, substr_count($sHtml, '<bx_menu:sys_toolbar_site />'), $sPath . ' renders the site toolbar once.');
            $iSite = strpos($sHtml, '<bx_menu:sys_toolbar_site />');
            // the members' Toolbar, or a visitor's one Designer chose (BxDolTemplate::getHeaderToolbar)
            $iMember = strpos($sHtml, '__sys_header_toolbar__');
            $this->assertNotFalse($iMember, $sPath);
            $this->assertGreaterThan(strpos($sHtml, 'id="bx-logo-container"'), $iSite, $sPath . ' puts it on the right, not left of the logo.');
            $this->assertGreaterThan($iMember, $iSite, $sPath . ' puts it after the member toolbar, outside of it.');
        }
    }

    public function testArtificerWrapsTheSiteToolbarOnTheRight(): void
    {
        $sHtml = self::readFile('modules/boonex/artificer/data/template/system/menu_toolbar_left.html');

        $this->assertStringContainsString('<bx_include_auto:menu_toolbar.html />', $sHtml);
        $this->assertMatchesRegularExpression('/<div id="bx-menu-toolbar-1-container" class="([^"]*)">/', $sHtml, 'Its own wrapper, with the id older sites style.');
        preg_match('/<div id="bx-menu-toolbar-1-container" class="([^"]*)">/', $sHtml, $aMatch);
        $aClasses = explode(' ', $aMatch[1]);
        $this->assertContains('lg:hidden', $aClasses, 'Wide screens show the main menu inline.');
        // The header row's gap-2 puts it 8px from the toolbar, as the toolbar buttons are apart (_page_toolbar.html).
        $this->assertNotContains('ltr:ml-2', $aClasses, 'No margin of its own: the row\'s gap spaces it.');
        $this->assertStringContainsString('flex items-center gap-2 ', self::readFile('modules/boonex/artificer/data/template/system/menu_toolbar.html'), 'Toolbar buttons are 8px apart, as the main menu\'s items.');
        $this->assertNotContains('ltr:mr-4', $aClasses, 'No gap towards a logo on its right.');

        $this->assertStringContainsString('ltr:mr-4', self::readFile('template/menu_toolbar_left.html'), 'Lucid, Decorous and Ocean still show it left of their logo.');
    }

    public function testMainMenuOpensTheSiteSidebar(): void
    {
        $oMenu = $this->getToolbar('sys_toolbar_site');
        if (!self::isArtificer($oMenu))
            $this->markTestSkipped('The site sidebar belongs to the Artificer template.');

        $a = $this->callProtected($oMenu, '_getMenuItem', [$this->getMainMenuRow($oMenu)]);

        $this->assertIsArray($a);
        $this->assertStringContainsString('bx-sidebar-site-trigger', $a['class_add_a'], 'The sidebar script binds to this class.');
        $this->assertFalse($a['bx_if:onclick']['condition'], 'No sliding menu opens on top of the sidebar.');
        $this->assertContains('lg:hidden', explode(' ', $a['class_add']), 'Wide screens show the main menu inline and have no sidebar.');
        $this->assertStringContainsString('aria-haspopup="dialog"', $a['attrs']);
        $this->assertStringContainsString('aria-controls="bx-sidebar-site"', $a['attrs']);
        $this->assertStringContainsString('aria-expanded="false"', $a['attrs']);
    }

    public function testMainMenuLeftInTheMemberToolbarStillWorks(): void
    {
        $oMemberToolbar = $this->getToolbar('sys_toolbar_member');
        if (!self::isArtificer($oMemberToolbar))
            $this->markTestSkipped('The site sidebar belongs to the Artificer template.');

        //--- A site installed while the button was a member toolbar item keeps a working button until it is moved back:
        //--- its own row where the migration is not applied, otherwise the site toolbar's row moved over.
        $aMemberRows = $this->getToolbarRows($oMemberToolbar);
        $aRow = $aMemberRows['main-menu'] ?? array_merge($this->getMainMenuRow($this->getToolbar('sys_toolbar_site')), ['set_name' => 'sys_toolbar_member', 'order' => 9999]);
        $a = $this->callProtected($oMemberToolbar, '_getMenuItem', [$aRow]);

        $this->assertIsArray($a);
        $this->assertStringContainsString('bx-sidebar-site-trigger', $a['class_add_a']);
        $this->assertStringContainsString('aria-controls="bx-sidebar-site"', $a['attrs']);
    }

    public function testGuestToolbarHasLogInAndSignUpForTheSiteAndTheApps(): void
    {
        $sSql = self::readFile('install/sql/system.sql');
        $this->assertStringContainsString("('sys_toolbar_member', 'system', 'login', '_sys_menu_item_title_system_login', '_sys_menu_item_title_login', 'page.php?i=login'", $sSql, 'Log in has a label to show.');
        $this->assertStringContainsString("('sys_toolbar_member', 'system', 'create-account', '_sys_menu_item_title_system_join', '_sys_menu_item_title_join', 'page.php?i=create-account', '', '', 'user-round-plus',  '', '', 0, 1, 0, 1, 0, 3)", $sSql, 'Sign up is a guests-only item of the member toolbar.');
        $this->assertStringContainsString("SET `active_api`=1 WHERE `set_name`='sys_toolbar_member' AND `module`='system' AND `name`='create-account';", self::readFile('modules/system/install/sql/enable-app-menus.sql'));

        $sMigration = self::readFile('tests/fixtures/rc5/migrations/2026111640_guest_toolbar_sign_up.sql');
        $this->assertStringContainsString("WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name`='sys_toolbar_member' AND `module`='system' AND `name`='create-account')", $sMigration);
        $this->assertStringContainsString("`name`='login' AND `title`=''", $sMigration, 'A label a site set itself stays.');

        //--- Artificer draws them as labelled buttons; NEO shows its two while the menu lists them for the apps.
        $this->assertStringContainsString("case 'create-account':", self::readFile('modules/boonex/artificer/data/template/system/scripts/BxTemplMenuToolbar.php'));
        $sNeo = self::readFile('neo/packages/app/settings/header-toolbar.js');
        $this->assertStringContainsString("una: 'login'", $sNeo);
        $this->assertStringContainsString("una: 'create-account'", $sNeo);
        // A guest's Log In and Sign Up take their slot from the guest toolbar (guestSlot: a placeholder while it loads on the web).
        $sHeader = self::readFile('neo/packages/app/ui/molecules/header/header-element.js');
        $this->assertStringContainsString("if (item.una && !currentUser) return guestSlot(item.una)", $sHeader);
        $this->assertStringContainsString("const guestSlot = (name) => resolveGuestToolbarSlot(", $sHeader);
        $sHeaderToolbar = self::readFile('neo/packages/app/lib/header-toolbar.ts');
        $this->assertStringContainsString("export function resolveGuestToolbarSlot(", $sHeaderToolbar);
        $this->assertStringContainsString(".some((item) => item?.name === input.name) ? 'shown' : 'hidden'", $sHeaderToolbar);

        $oMenu = $this->getToolbar('sys_toolbar_member');
        $aRows = $this->getToolbarRows($oMenu);
        if (!isset($aRows['create-account']))
            $this->markTestSkipped('The migration is not applied on this site.');

        $a = $this->callProtected($oMenu, '_getMenuItem', [$aRows['create-account']]);
        if ($a === false)
            $this->markTestSkipped('Sign up is for guests and this run is not one.');
        if (self::isArtificer($oMenu))
            $this->assertStringContainsString('bx-menu-toolbar-item-button bx-menu-toolbar-item-primary', $a['class_add']);
    }

    public function testNotificationsTriggerKeepsItsOpenState(): void
    {
        $oMenu = $this->getToolbar('sys_toolbar_member');
        if (!self::isArtificer($oMenu))
            $this->markTestSkipped('The notifications popup trigger is rewritten by the Artificer template.');

        $aRows = $this->getToolbarRows($oMenu);
        if (!isset($aRows['notifications-preview']))
            $this->markTestSkipped('The Notifications module is not installed.');

        //--- Members only: open it to the test's guest, the rendering is the same.
        $a = $this->callProtected($oMenu, '_getMenuItem', [array_merge($aRows['notifications-preview'], ['visible_for_levels' => 2147483647])]);
        if ($a === false)
            $this->markTestSkipped('The notifications item is not shown here.');

        //--- The link is the popup's trigger (bx_menu_popup keeps its aria-expanded, which the open look keys on);
        //--- the popup itself stays anchored on the toolbar's <ul>.
        $sOnclick = $a['bx_if:onclick']['content']['onclick'];
        $this->assertStringContainsString("bx_menu_popup('bx_notifications_preview', this,", $sOnclick);
        $this->assertStringContainsString("pointer:{el:$(this).parents('ul:first'), ", $sOnclick);
        $this->assertStringNotContainsString('bx_menu_slide', $sOnclick);
        $this->assertStringContainsString('aria-haspopup="dialog"', $a['attrs']);
        $this->assertStringContainsString('aria-expanded="false"', $a['attrs']);
        $this->assertStringNotContainsString('aria-controls=', $a['attrs'], 'The popup is created lazily, so there is no id to point at.');
    }

    public function testToolbarItemIsCurrentOnItsModulesHomePage(): void
    {
        $oMenu = $this->getToolbar('sys_toolbar_member');
        $aRows = $this->getToolbarRows($oMenu);
        if (!isset($aRows['notifications-preview']) || !BxDolModuleQuery::getInstance()->isEnabledByName($aRows['notifications-preview']['module']))
            $this->markTestSkipped('The Notifications module is not installed.');

        $aRow = $aRows['notifications-preview'];
        try {
            //--- The notifications page (BxBasePage selects its own module and URI).
            BxDolMenu::setSelectedGlobal($aRow['module'], 'notifications-view');
            $this->assertTrue($this->callProtected($oMenu, '_isSelected', [$aRow]), 'The bell is current on the notifications page, as in the apps.');

            BxDolMenu::setSelectedGlobal($aRow['module'], 'notifications-settings');
            $this->assertFalse($this->callProtected($oMenu, '_isSelected', [$aRow]), 'Not on the module\'s other pages.');

            BxDolMenu::setSelectedGlobal('system', 'home');
            $this->assertFalse($this->callProtected($oMenu, '_isSelected', [$aRow]));
            $this->assertFalse($this->callProtected($oMenu, '_isSelected', [$aRows['account'] ?? ['module' => 'system', 'name' => 'account']]), 'System items stay as they were.');
        } finally {
            BxDolMenu::setSelectedGlobal('', '');
        }

        $sCss = str_replace("\r\n", "\n", self::readFile('template/css/tailwind.css'));
        $this->assertStringContainsString(".bx-artificer .bx-menu-toolbar .bx-menu-toolbar-item.bx-menu-tab-active {", $sCss, 'The current item takes the accent colours.');
        $this->assertMatchesRegularExpression('/#bx-toolbar \.bx-menu-main > \.bx-menu-item\.bx-menu-tab-active > \.bx-stl-mil \{\s*@apply bg-blue-200\/60 dark:bg-blue-900\/60 text-blue-700/', $sCss, 'So does the current page\'s tab.');
    }

    public function testToolbarButtonsLookLikeNeosHeaderButtons(): void
    {
        $sCss = str_replace("\r\n", "\n", self::readFile('template/css/tailwind.css'));
        $sNeo = self::readFile('neo/packages/app/design/styles/palette-schemes.css');

        //--- One fill in both apps and both schemes: the ink at 8%, 12% hovered and pressed.
        $this->assertSame(2, substr_count($sNeo, '--button-fill: color-mix(in oklab, rgb(var(--ink)) 8%, transparent);'), 'NEO: 8% in light and dark.');
        $this->assertSame(2, substr_count($sNeo, '--button-fill-hover: color-mix(in oklab, rgb(var(--ink)) 12%, transparent);'), 'NEO: 12% in light and dark.');
        $this->assertStringContainsString('@apply bg-gray-950/[0.08] dark:bg-gray-50/[0.08];', $sCss, 'UNA buttons rest at 8%.');
        $this->assertStringContainsString('@apply hover:bg-gray-950/[0.12] dark:hover:bg-gray-50/[0.12];', $sCss);
        $this->assertStringContainsString('@apply active:bg-gray-950/[0.12] dark:active:bg-gray-50/[0.12];', $sCss);

        //--- The glyph goes from 700 to 900 (300 to 100 in dark) on hover, in both apps.
        $this->assertStringContainsString('--button-foreground: var(--neutral-700);', $sNeo);
        $this->assertStringContainsString('--button-foreground-hover: var(--neutral-900);', $sNeo);
        $this->assertStringContainsString('--button-foreground: var(--neutral-300);', $sNeo);
        $this->assertStringContainsString('--button-foreground-hover: var(--neutral-100);', $sNeo);

        //--- The header toolbar takes its look from one rule, with the press and the open (accent) look.
        $this->assertMatchesRegularExpression('/\.bx-artificer \.bx-menu-toolbar \.bx-menu-toolbar-item \{\s*@apply bg-gray-950\/\[0\.08\] hover:bg-gray-950\/\[0\.12\] active:bg-gray-950\/\[0\.12\] dark:bg-gray-50\/\[0\.08\]/', $sCss);
        $this->assertStringContainsString('@apply text-gray-700 hover:text-gray-900 dark:text-gray-300 dark:hover:text-gray-100;', $sCss);
        $this->assertStringContainsString('.bx-menu-toolbar-item:has(> a[aria-expanded="true"])', $sCss);
        $this->assertStringContainsString('body:not(.bx-std) .bx-btn[aria-expanded="true"]:not(.bx-btn-primary)', $sCss);
        $this->assertMatchesRegularExpression('/body:not\(\.bx-std\) \.bx-btn:not\(\.bx-btn-disabled\):active \{\s*@apply opacity-50 shadow-none;\s*\}/', $sCss, 'A press dims the button and drops its shadow: no scale.');

        $sTemplate = self::readFile('modules/boonex/artificer/data/template/system/menu_toolbar.html');
        $this->assertStringNotContainsString('bg-gray-100', $sTemplate, 'No colours of its own on the item: the rule above paints it.');
    }

    public function testApiReadsTheToolbarsWithoutWarnings(): void
    {
        $mixedApiBackup = $_GET['api'] ?? null;
        $_GET['api'] = 1;

        $aWarnings = [];
        set_error_handler(function ($iErrno, $sError, $sFile, $iLine) use (&$aWarnings) {
            $aWarnings[] = $sError . ' in ' . $sFile . ':' . $iLine;
            return true;
        }, E_WARNING | E_NOTICE);

        try {
            $aItems = [];
            foreach (['sys_toolbar_site', 'sys_toolbar_member'] as $sObject) {
                //--- Show every item, as a signed-in member sees 'add-content', 'account' and the rest.
                $aObject = BxDolMenuQuery::getMenuObject($sObject);
                if (empty($aObject))
                    $this->markTestSkipped("The '" . $sObject . "' menu is not installed.");

                $oMenu = new class($aObject, BxDolTemplate::getInstance()) extends BxTemplMenuToolbar {
                    protected function _isVisible($a)
                    {
                        return true;
                    }
                };

                foreach ($this->getToolbarRows($oMenu) as $sName => $aRow)
                    if (($a = $this->callProtected($oMenu, '_getMenuItem', [$aRow])) !== false)
                        $aItems[$sObject][$sName] = $a;
            }
        }
        finally {
            restore_error_handler();
            if ($mixedApiBackup === null)
                unset($_GET['api']);
            else
                $_GET['api'] = $mixedApiBackup;
        }

        $this->assertSame([], $aWarnings, 'A PHP warning printed into api.php output breaks the JSON NEO reads.');
        if (!isset($aItems['sys_toolbar_site']['main-menu']))
            $this->markTestSkipped("This site has no '[Main Menu]' item in the site toolbar (the migration is not applied).");

        $this->assertArrayHasKey('add-content', $aItems['sys_toolbar_member'], 'Members-only items are rendered too.');
        $this->assertArrayNotHasKey('class_add', $aItems['sys_toolbar_site']['main-menu'], 'HTML-only classes stay out of the API item.');
    }
}
