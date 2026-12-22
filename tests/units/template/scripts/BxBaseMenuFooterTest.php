<?php

/**
 * The footer menu (sys_footer, BxBaseMenuFooter): the Theme and Sounds switchers with their menus, the tools on the
 * right, and text items such as the copyright notice.
 */
class BxBaseMenuFooterTest extends BxDolTestCase
{
    private function footer(): BxBaseMenuFooter
    {
        $oMenu = BxDolMenu::getObjectInstance('sys_footer');
        $this->assertInstanceOf(BxBaseMenuFooter::class, $oMenu);

        return $oMenu;
    }

    private function callProtected($oObject, string $sMethod, array $aArgs = [])
    {
        $oMethod = new ReflectionMethod($oObject, $sMethod);
        return $oMethod->invokeArgs($oObject, $aArgs);
    }

    private function withOption(string $sName, string $sValue, callable $fTest)
    {
        $sPrior = getParam($sName);
        setParam($sName, $sValue);
        try {
            return $fTest();
        }
        finally {
            setParam($sName, $sPrior);
        }
    }

    private function item(string $sName): array
    {
        return ['name' => $sName, 'title' => '', 'visible_for_levels' => 2147483647];
    }

    private function footerItems(): array
    {
        $aItems = [];
        foreach ($this->footer()->getMenuItems() as $aItem)
            $aItems[$aItem['name']] = $aItem;

        return $aItems;
    }

    public function testCopyrightNamesTheSiteOwner(): void
    {
        $sYear = date('Y');

        $this->withOption('site_title', 'Acme Inc.', function () use ($sYear) {
            $oFooter = $this->footer();
            $this->assertSame(_t('_sys_txt_copyright_full', $sYear, 'Acme Inc'), $oFooter->getCopyright(), 'The full form ends the name with its own full stop, not a second one.');
            $this->assertSame(_t('_sys_txt_copyright_short', $sYear, 'Acme Inc.'), $oFooter->getCopyright(true));
        });

        $this->withOption('site_title', 'Acme', function () use ($sYear) {
            $sFull = $this->footer()->getCopyright();
            $this->assertStringContainsString($sYear, $sFull);
            $this->assertStringContainsString('Acme', $sFull);
            $this->assertStringNotContainsString('Acme..', $sFull);
        });
    }

    public function testCopyrightIsTextNotALink(): void
    {
        $aItems = $this->footerItems();
        $this->assertArrayHasKey('copyright', $aItems, 'The footer shows the copyright notice.');

        $aCopyright = $aItems['copyright'];
        $this->assertTrue($aCopyright['bx_if:text']['condition']);
        $this->assertFalse($aCopyright['bx_if:link']['condition'], 'Nothing to click: menu_footer.html draws no link for it.');
        $this->assertSame(bx_process_output($this->footer()->getCopyright()), $aCopyright['bx_if:text']['content']['text']);
        $this->assertSame(bx_process_output($this->footer()->getCopyright(true)), $aCopyright['bx_if:text']['content']['text_short'], 'Phones get the short form.');

        $this->assertFalse($aItems['about']['bx_if:text']['condition']);
        $this->assertTrue($aItems['about']['bx_if:link']['condition']);
        $this->assertSame($aItems['about']['link'], $aItems['about']['bx_if:link']['content']['link'], 'A link keeps its own markers inside bx_if:link.');
    }

    public function testAnyItemWithoutALinkIsText(): void
    {
        $oFooter = $this->footer();
        $aLine = ['name' => 'custom_line', 'title' => '_sys_menu_item_title_copyright', 'link' => '', 'onclick' => ''];

        $this->assertTrue($this->callProtected($oFooter, '_isTextItem', [$aLine]));
        $this->assertSame(['text' => _t('_sys_menu_item_title_copyright'), 'text_short' => _t('_sys_menu_item_title_copyright')], $this->callProtected($oFooter, '_getItemText', [$aLine]), 'An admin\'s own line shows its title.');
        $this->assertFalse($this->callProtected($oFooter, '_isTextItem', [['link' => 'page.php?i=about', 'onclick' => '']]));
        $this->assertFalse($this->callProtected($oFooter, '_isTextItem', [['link' => '', 'onclick' => 'bx_menu_popup(1);']]));
    }

    public function testTextItemsReachTheAppsAsPlainText(): void
    {
        $oFooter = $this->footer();
        $aItem = $this->callProtected($oFooter, '_getMenuItemAPI', [['id' => 1, 'name' => 'copyright', 'title' => '_sys_menu_item_title_copyright', 'link' => '', 'onclick' => '']]);

        $this->assertSame('text', $aItem['display_type']);
        $this->assertSame('', $aItem['link']);
        $this->assertSame(html_entity_decode(strip_tags($oFooter->getCopyright()), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $aItem['text']);
        $this->assertSame(html_entity_decode(strip_tags($oFooter->getCopyright(true)), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $aItem['text_short']);
        $this->assertStringNotContainsString('&', $aItem['text'], 'The apps get plain text, not HTML.');
    }

    public function testOldCopyrightRowIsTextToo(): void
    {
        // A site that hasn't run the migration still has the link to the popup; the apps get the notice as text.
        $oFooter = $this->footer();
        $aOld = ['id' => 1, 'name' => 'copyright', 'title' => '_sys_menu_item_title_copyright', 'link' => 'javascript:void(0)', 'onclick' => 'on_copyright_click()'];

        $this->assertTrue($this->callProtected($oFooter, '_isTextItem', [$aOld]));

        $aItem = $this->callProtected($oFooter, '_getMenuItemAPI', [$aOld]);
        $this->assertSame('text', $aItem['display_type']);
        $this->assertSame('', $aItem['link']);
        $this->assertSame(html_entity_decode(strip_tags($oFooter->getCopyright()), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $aItem['text']);

        $this->assertFalse($this->callProtected($oFooter, '_isTextItem', [['name' => 'about', 'link' => 'javascript:void(0)', 'onclick' => 'on_copyright_click()']]), 'Only the Copyright item.');
    }

    public function testToolsStartOnTheRight(): void
    {
        $aStarts = [];
        foreach ($this->footerItems() as $sName => $aItem)
            if (strpos($aItem['class_add'] ?? '', 'bx-menu-footer-tools-start') !== false)
                $aStarts[] = $sName;

        $this->assertCount(1, $aStarts, 'One item pushes the tools to the right.');
        $this->assertContains($aStarts[0], BxBaseMenuFooter::TOOLS, 'It is the first tool, not a link or the copyright.');
    }

    public function testLinksAndToolsAreTwoGroups(): void
    {
        $aVars = $this->callProtected($this->footer(), '_getTemplateVars');
        $aLinks = $aVars['bx_if:links']['content']['bx_repeat:menu_links'];
        $aTools = $aVars['bx_if:tools']['content']['bx_repeat:menu_tools'];

        $this->assertSame($aVars['bx_repeat:menu_items'], array_merge($aLinks, $aTools), 'Every item is in one group, in its order; the apps still get one list.');
        $this->assertSame(!empty($aLinks), $aVars['bx_if:links']['condition']);
        $this->assertSame(!empty($aTools), $aVars['bx_if:tools']['condition']);
        $this->assertNotEmpty($aTools, 'The default footer has tools (the Powered by badge).');
        $this->assertStringContainsString('bx-menu-footer-tools-start', $aTools[0]['class_add'], 'The tools group starts at the marked item.');
        foreach ($aLinks as $aItem)
            $this->assertNotContains($aItem['name'], BxBaseMenuFooter::TOOLS, 'No tool among the links.');

        // The same layout as NEO's footer (MENU_FOOTER_CLASSES, FOOTER_SECTION_CLASSES): 24px between the groups,
        // 16px within a group and between rows, the groups at the two ends from lg and centred below.
        $sNeo = (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . 'neo/packages/app/components/nav/menu-footer.tsx');
        $this->assertStringContainsString('justify-center lg:justify-between flex-row flex-wrap gap-x-6 gap-y-4', $sNeo);
        $this->assertStringContainsString("'max-w-full flex-row flex-wrap items-center justify-center gap-4'", $sNeo);
        foreach (['template/menu_footer.html', 'modules/boonex/artificer/data/template/system/menu_footer.html'] as $sFile) {
            $s = (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . $sFile);
            $this->assertStringContainsString('<div id="bx-menu-footer" class="bx-menu-object-__object__ flex flex-wrap items-center justify-center lg:justify-between gap-x-6 gap-y-4">', $s, $sFile);
            $this->assertMatchesRegularExpression('/<bx_if:links>\s*<ul class="bx-menu-hor bx-menu-footer-links max-w-full flex flex-wrap items-center justify-center gap-4">\s*<bx_repeat:menu_links>/', $s, $sFile);
            $this->assertMatchesRegularExpression('/<bx_if:tools>\s*<ul class="bx-menu-hor bx-menu-footer-tools max-w-full flex flex-wrap items-center justify-center gap-4">\s*<bx_repeat:menu_tools>/', $s, $sFile);
        }
    }

    public function testFooterTriggersRespectNavigationIconOnly(): void
    {
        $aMenu = BxDolMenuQuery::getMenuObject('sys_footer');
        $aRaw = array_column((new BxDolMenuQuery($aMenu))->getMenuItemsFromSet('sys_footer'), null, 'name');
        foreach (['switch_template', 'switch_language'] as $sName) {
            foreach ([['palette', 1, false], ['palette', 0, true], ['', 0, true], ['', 1, true]] as [$sIcon, $iIconOnly, $bShowTitle]) {
                $aMenu['menu_items'] = [array_merge($aRaw[$sName], ['icon' => $sIcon, 'icon_only' => $iIconOnly])];
                // Exercise both switchers even on a test site with a single language or design.
                $oMenu = new class($aMenu, BxDolTemplate::getInstance()) extends BxBaseMenuFooter {
                    protected function _isVisible($a)
                    {
                        return true;
                    }
                };
                $aItem = $oMenu->getMenuItems()[0]['bx_if:link']['content'];
                $this->assertSame($bShowTitle, $aItem['bx_if:title']['condition'], $sName);
                $this->assertStringContainsString('aria-haspopup="menu"', $aItem['attrs']);
                $this->assertMatchesRegularExpression('/aria-label="[^"]+"/', $aItem['attrs']);
                if ($sName == 'switch_language') {
                    $sLanguage = BxDolLanguages::getInstance()->getCurrentLangName();
                    $aLanguages = BxDolLanguagesQuery::getInstance()->getLanguages(false, true);
                    $sLabel = _t('_sys_menu_item_title_switch_language_current', $aLanguages[$sLanguage] ?? $sLanguage);
                    $sExpected = ($bShowTitle ? mb_strtoupper($sLanguage) . ', ' : '') . $sLabel;
                    $this->assertStringContainsString('aria-label="' . bx_html_attribute($sExpected) . '"', $aItem['attrs']);
                }
                if ($bShowTitle)
                    $this->assertNotEmpty($aItem['bx_if:title']['content']['title']);
            }
        }
    }

    public function testSwitchersGrowWithTextAndKeepTheMiniIconTarget(): void
    {
        // Both footer locations use the density-aware mini minimum. The page footer retains its expanded hit area.
        $sCss = (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . 'template/css/tailwind.css');
        $this->assertMatchesRegularExpression('/#bx-menu-footer > ul > li > a\[aria-haspopup\] \{\s*@apply justify-center min-h-\[var\(--bx-control-mini\)\] min-w-\[var\(--bx-control-mini\)\] gap-1 px-1 -mx-1 rounded-md duration-150 ease-out;\s*@apply text-gray-800 dark:text-gray-200 hover:text-gray-950 dark:hover:text-gray-50 focus-visible:text-gray-950 dark:focus-visible:text-gray-50;\s*@apply hover:bg-gray-950\/\[0\.08\] dark:hover:bg-gray-50\/\[0\.08\] focus-visible:bg-gray-950\/\[0\.08\] dark:focus-visible:bg-gray-50\/\[0\.08\];\s*@apply active:bg-gray-950\/\[0\.12\] dark:active:bg-gray-50\/\[0\.12\];\s*@apply before:-inset-x-1 before:-inset-y-2;/', $sCss);
        $this->assertMatchesRegularExpression('/#bx-sliding-menu-account \.bx-map-footer-cnt ul > li > a\[aria-haspopup\] \{\s*@apply min-h-\[var\(--bx-control-mini\)\] min-w-\[var\(--bx-control-mini\)\] gap-1 px-1 py-0 rounded-lg/', $sCss);

        $sNeo = (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . 'neo/packages/app/components/nav/menu-footer.tsx');
        $this->assertStringContainsString("iconStyle: isText ? 'borderless' : style,", $sNeo);
        $this->assertStringContainsString("iconClassName: cn(legacy.containerClassName ?? '', isText ? '-mx-1' : ''),", $sNeo);
        $this->assertStringContainsString('iconHitSlop: isText ? { top: 8, right: 4, bottom: 8, left: 4 } : undefined,', $sNeo);
        $this->assertSame(5, substr_count($sNeo, 'style: visualProps.iconStyle,'), 'Language, theme, sounds, accessibility and edit mode.');

        foreach (['color_scheme', 'sounds'] as $sName) {
            $aItems = $this->footerItems();
            if (isset($aItems[$sName]))
                $this->assertStringContainsString('aria-haspopup="menu"', $aItems[$sName]['attrs'], $sName . ' is styled by its aria-haspopup.');
        }
    }

    public function testPoweredByBadgeIsNotClipped(): void
    {
        // The logo's glyphs reach the edges of its viewBox, so a clipping box cuts the last letter's antialiased edge.
        foreach (['template/css/menu.css', 'modules/boonex/artificer/data/template/system/css/menu.css'] as $sFile)
            $this->assertMatchesRegularExpression('/#bx-menu-footer \.bx-menu-hor > li\.bx-menu-item-powered_by \.sys-icon-svg \{\s*width: auto;\s*overflow: visible;\s*\}/', (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . $sFile), $sFile);
    }

    public function testThePageYoureOnIsMarkedCurrent(): void
    {
        $oSelModule = new ReflectionProperty(BxDolMenu::class, 'SEL_MODULE');
        $oSelName = new ReflectionProperty(BxDolMenu::class, 'SEL_NAME');
        $aPrior = [$oSelModule->getValue(), $oSelName->getValue()];

        BxDolMenu::setSelectedGlobal('system', 'terms');
        try {
            $aItems = $this->footerItems();
        }
        finally {
            BxDolMenu::setSelectedGlobal($aPrior[0], $aPrior[1]);
        }

        $this->assertArrayHasKey('terms', $aItems, 'The footer has the Terms item.');
        $this->assertStringContainsString('aria-current="page"', $aItems['terms']['attrs']);
        $this->assertStringNotContainsString('aria-current', $aItems['about']['attrs'] ?? '');
    }

    public function testEachLinkHasOneTitle(): void
    {
        // Labeled menu links omit the redundant native `title` attribute (BxBaseMenu::_getMenuAttrs); templates must not add one either.
        foreach (['template/menu_footer.html', 'modules/boonex/artificer/data/template/system/menu_footer.html'] as $sFile)
            $this->assertStringNotContainsString('title="__title_attr__"', (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . $sFile), $sFile);

        $aItems = $this->footerItems();
        $this->assertStringNotContainsString('title=', $aItems['about']['attrs'], 'Labeled links omit redundant browser tooltips.');

        $sPoweredBy = bx_html_attribute(_t('_sys_txt_powered_by_una'));
        $this->assertStringNotContainsString('title=', $aItems['powered_by']['attrs'], 'The badge shows its name itself, not as the browser\'s tooltip.');
        $this->assertStringContainsString('aria-label="' . $sPoweredBy . '"', $aItems['powered_by']['attrs'], 'The logo is named "Powered by UNA".');
    }

    public function testPoweredByBadgeShowsItsNameOnHover(): void
    {
        foreach (['template/menu_footer.html', 'modules/boonex/artificer/data/template/system/menu_footer.html'] as $sFile)
            $this->assertMatchesRegularExpression('/<bx_if:link>.*<bx_if:tooltip>.*__tooltip__.*<\/bx_if:tooltip>.*<\/bx_if:link>/s', (string)file_get_contents(BX_DIRECTORY_PATH_ROOT . $sFile), $sFile . ' shows the name inside the link.');

        $aItems = $this->footerItems();
        $aTooltip = $aItems['powered_by']['bx_if:link']['content']['bx_if:tooltip'];
        $this->assertTrue($aTooltip['condition']);
        $this->assertSame(bx_process_output(_t('_sys_txt_powered_by_una')), $aTooltip['content']['tooltip'], 'Its name comes from a language string, so it is translated.');
        $this->assertNotSame('_sys_txt_powered_by_una', $aTooltip['content']['tooltip'], 'The language string is installed.');

        $this->assertFalse($aItems['about']['bx_if:link']['content']['bx_if:tooltip']['condition'], 'Other links have no tooltip.');
    }

    public function testPoweredByBadgeReachesTheAppsWhileOnInUna(): void
    {
        $oFooter = $this->footer();
        $aRaw = null;
        foreach ($this->callProtected($oFooter, 'getMenuItemsRaw') as $aItem)
            if ($aItem['name'] == 'powered_by')
                $aRaw = $aItem;
        $this->assertNotNull($aRaw, 'The footer has the Powered by badge.');

        $aItem = $this->callProtected($oFooter, '_getMenuItemAPI', [$aRaw]);
        $this->assertStringStartsWith('<svg', $aItem['icon'], 'The apps draw the item\'s own badge.');
        $this->assertSame(_t('_sys_txt_powered_by_una'), $aItem['title_attr'], 'And name it, as the site does.');

        $oApi = new ReflectionProperty(BxDolMenu::class, '_bIsApi');
        $bPrior = $oApi->getValue($oFooter);
        $oApi->setValue($oFooter, true);
        try {
            $this->assertTrue($this->callProtected($oFooter, '_isVisible', [array_merge($aRaw, ['active' => 1])]));
            $this->assertFalse($this->callProtected($oFooter, '_isVisible', [array_merge($aRaw, ['active' => 0])]), 'Switched off in Navigation, it is gone from the apps too.');

            // API items have no `attrs`: a warning here would print before the JSON and break the apps' footer.
            set_error_handler(function ($iErrno, $sError) {
                throw new ErrorException($sError, 0, $iErrno);
            }, E_WARNING | E_NOTICE | E_DEPRECATED);
            try {
                $aApiItems = $oFooter->getMenuItems();
            }
            finally {
                restore_error_handler();
            }
            foreach ($aApiItems as $aApiItem)
                $this->assertArrayNotHasKey('bx_if:tooltip', $aApiItem, 'The tooltip is the site\'s; the apps show their own.');
        }
        finally {
            $oApi->setValue($oFooter, $bPrior);
        }
    }

    public function testFooterPreferencesAreAppMenuItems(): void
    {
        $sSql = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/system/install/sql/enable-app-menus.sql');
        $oFooter = $this->footer();
        $oApi = new ReflectionProperty(BxDolMenu::class, '_bIsApi');
        $bPrior = $oApi->getValue($oFooter);
        $oApi->setValue($oFooter, true);
        try {
            foreach (['color_scheme', 'sounds'] as $sName)
                $this->assertStringContainsString("`active_api`=1 WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='$sName'", $sSql);

            $this->assertTrue($this->callProtected($oFooter, '_isVisible', [$this->item('color_scheme')]));
            $oSounds = BxDolSounds::getInstance();
            $this->assertSame($oSounds->isOn('neo_web') || $oSounds->isOn('ios') || $oSounds->isOn('android'),
                $this->callProtected($oFooter, '_isVisible', [$this->item('sounds')]));
        }
        finally {
            $oApi->setValue($oFooter, $bPrior);
        }
    }

    public function testLanguageItemShowsTheCodeAndOpensAMenuAbove(): void
    {
        $aItems = $this->footerItems();
        if (!isset($aItems['switch_language']))
            $this->markTestSkipped('The language switcher shows only with two or more languages installed.');

        $sLanguage = BxDolLanguages::getInstance()->getCurrentLangName();
        $aLanguages = BxDolLanguagesQuery::getInstance()->getLanguages(false, true);
        $aItem = $aItems['switch_language'];

        $this->assertStringContainsString('>' . $sLanguage . '</span>', $aItem['bx_if:title']['content']['title'], 'The code, as in the apps ("EN" by CSS).');
        $sLabel = _t('_sys_menu_item_title_switch_language_current', $aLanguages[$sLanguage]);
        $this->assertStringContainsString('aria-label="' . bx_html_attribute(mb_strtoupper($sLanguage) . ', ' . $sLabel) . '"', $aItem['attrs'], 'The name starts with the code it shows (Label in Name).');
        $this->assertStringNotContainsString('title=', $aItem['attrs']);
        $this->assertSame(bx_html_attribute($sLabel), $aItem['bx_if:link']['content']['bx_if:tooltip']['content']['tooltip']);
        $this->assertSame(1, substr_count($aItem['attrs'], 'aria-label='), 'One name.');
        $this->assertStringContainsString('aria-haspopup="menu"', $aItem['attrs']);
    }

    public function testLanguageItemSendsTheSiteLanguagesToTheApps(): void
    {
        $sSql = file_get_contents(BX_DIRECTORY_PATH_ROOT . 'modules/system/install/sql/enable-app-menus.sql');
        $this->assertStringContainsString("`active_api`=1 WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='switch_language'", $sSql, 'The apps get the item.');

        $oFooter = $this->footer();
        $aItem = $this->callProtected($oFooter, '_getMenuItemAPI', [['id' => 1, 'name' => 'switch_language', 'title' => '_sys_menu_item_title_switch_language', 'link' => 'javascript:void(0);', 'onclick' => '']]);
        $this->assertSame(array_keys(BxDolLanguagesQuery::getInstance()->getLanguages(false, true)), $aItem['languages'], 'The codes of the enabled languages, for the apps\' switcher.');

        $aLanguages = BxDolLanguagesQuery::getInstance()->getLanguages(false, true);
        $this->assertSame(count($aLanguages) > 1, $this->callProtected($oFooter, '_isVisible', [$this->item('switch_language')]), 'Sent only while the site has two or more.');
    }

    public function testLanguageItemReachesTheAppsWithoutTheSiteMarkup(): void
    {
        if (count(BxDolLanguagesQuery::getInstance()->getLanguages(false, true)) < 2)
            $this->markTestSkipped('The language item is sent only with two or more languages installed.');

        $oFooter = $this->footer();
        $oApi = new ReflectionProperty(BxDolMenu::class, '_bIsApi');
        $bPrior = $oApi->getValue($oFooter);
        $oApi->setValue($oFooter, true);
        // API items have no `attrs`: the site's language markup warned here, before the JSON.
        set_error_handler(function ($iErrno, $sError) {
            throw new ErrorException($sError, 0, $iErrno);
        }, E_WARNING | E_NOTICE | E_DEPRECATED);
        try {
            $aItems = [];
            foreach ($oFooter->getMenuItems() as $aItem)
                $aItems[$aItem['name']] = $aItem;
        }
        finally {
            restore_error_handler();
            $oApi->setValue($oFooter, $bPrior);
        }

        $this->assertArrayHasKey('switch_language', $aItems);
        $aLanguages = BxDolLanguagesQuery::getInstance()->getLanguages(false, true);
        $this->assertSame(array_keys($aLanguages), $aItems['switch_language']['languages']);
        foreach($aLanguages as $sCode => $sTitle)
            $this->assertSame(_t('_sys_menu_item_title_switch_language_current', $sTitle), $aItems['switch_language']['language_labels'][$sCode]);
        $this->assertStringNotContainsString('<', $aItems['switch_language']['title'], 'A plain title, not the site\'s code-and-label HTML.');
    }

    public function testLanguageMenuMarksTheLanguageInUse(): void
    {
        $oMenu = BxDolMenu::getObjectInstance('sys_switch_language_inline');
        $aItems = $oMenu->getMenuItems();
        if (count($aItems) < 2)
            $this->markTestSkipped('Needs two or more languages installed.');

        $sCurrent = 'lang-' . BxDolLanguages::getInstance()->getCurrentLangName();
        foreach ($aItems as $aItem) {
            $bCurrent = $aItem['name'] == $sCurrent;
            $this->assertSame($bCurrent, strpos($aItem['class_add'] ?? '', 'bx-menu-tab-active') !== false, $aItem['name']);
            $this->assertSame($bCurrent, strpos($aItem['attrs'] ?? '', 'aria-current="true"') !== false, $aItem['name']);
        }
    }

    public function testSoundsItemShowsWhereSoundsPlayOnTheSite(): void
    {
        $oFooter = $this->footer();

        // the suite runs as a guest, who hears sounds only with "Play for guests too"
        $this->withOption('sys_sounds_guests', 'on', function () use ($oFooter) {
            $this->assertTrue($this->withOption('sys_sounds_platforms', 'site,ios', fn() => $this->callProtected($oFooter, '_isVisible', [$this->item('sounds')])));
            $this->assertFalse($this->withOption('sys_sounds_platforms', 'studio,ios,android', fn() => $this->callProtected($oFooter, '_isVisible', [$this->item('sounds')])));
        });

        $this->assertFalse($this->withOption('sys_sounds_guests', '', fn() => $this->callProtected($oFooter, '_isVisible', [$this->item('sounds')])), 'Guests get no Sounds item while guests hear nothing.');
    }

    public function testSoundsMenuOffersEachLevel(): void
    {
        $sMenu = $this->footer()->getSoundsMenu();

        $this->assertStringContainsString('id="' . BxBaseMenuFooter::POPUP_SOUNDS . '"', $sMenu);
        foreach (BxDolSounds::LEVELS as $sLevel) {
            $this->assertStringContainsString('data-bx-sounds-option="' . $sLevel . '"', $sMenu, 'bx_sound_mark_switches marks the visitor\'s level by this attribute.');
            $this->assertStringContainsString("bx_sound_set_level('" . $sLevel . "')", $sMenu);
            $this->assertStringContainsString(_t('_sys_txt_sounds_level_' . $sLevel), $sMenu);
        }
    }

    public function testThemeItemShowsOnlyWithATemplateColorScheme(): void
    {
        $oFunctions = BxTemplFunctions::getInstance();
        $bSwitchable = $oFunctions->isColorSchemeSwitchable();

        $this->assertSame($bSwitchable, $this->callProtected($this->footer(), '_isVisible', [$this->item('color_scheme')]));

        $sMenu = $oFunctions->getColorSchemeMenu('bx-test-color-scheme');
        if (!$bSwitchable) {
            $this->assertSame('', $sMenu);
            return;
        }

        $this->assertStringContainsString('id="bx-test-color-scheme"', $sMenu);
        foreach ([0, 1, 2] as $iCode)
            $this->assertStringContainsString('data-bx-color-scheme="' . $iCode . '"', $sMenu, 'Each option carries the code oBxArtificerUtils.setColorScheme takes.');
    }

    public function testGuestApiSharesThemeChoicesWithoutWebActions(): void
    {
        $aItem = $this->item('color_scheme') + ['id' => 1, 'title_system' => '_sys_menu_item_title_system_color_scheme'];
        $aApi = $this->callProtected($this->footer(), '_getMenuItemAPI', [$aItem]);
        $this->assertSame(_t($aItem['title_system']), $aApi['title_attr']);
        $aOptions = BxTemplFunctions::getInstance()->getColorSchemeOptions();
        $aApiOptions = $aApi['color_schemes'] ?? [];
        $this->assertSame(array_column($aOptions, 'name'), array_column($aApiOptions, 'name'));
        $this->assertSame(array_column($aOptions, 'title'), array_column($aApiOptions, 'title'));
        foreach($aApiOptions as $i => $aOption) {
            $this->assertSame(['name', 'icon', 'title'], array_keys($aOption));
            $this->assertSame(BxDolIconset::getObjectInstance()->getIcon(array_values($aOptions)[$i]['icon']), $aOption['icon']);
        }
        $aItem['title'] = '_sys_menu_item_title_system_accessibility';
        $aCustom = $this->callProtected($this->footer(), '_getMenuItemAPI', [$aItem]);
        $this->assertSame(_t($aItem['title']), $aCustom['title_attr']);
    }

    public function testCoreTemplateHasNoColorScheme(): void
    {
        $oCore = (new ReflectionClass(BxBaseFunctions::class))->newInstanceWithoutConstructor();

        $this->assertFalse($oCore->isColorSchemeSwitchable());
        $this->assertSame([], $oCore->getColorSchemeOptions());
        $this->assertSame('', $oCore->getColorSchemeMenu('bx-test-color-scheme'));
    }

    public function testGetCodeCompactOmitsSwitcherPopupsAndFooterId(): void
    {
        $sCompact = $this->footer()->getCodeCompact();

        $this->assertNotSame('', $sCompact);
        $this->assertStringContainsString('bx-menu-object-sys_footer', $sCompact);
        $this->assertStringNotContainsString('id="bx-menu-footer"', $sCompact);
        $this->assertStringNotContainsString('id="' . BxBaseMenuFooter::POPUP_COLOR_SCHEME . '"', $sCompact);
        $this->assertStringNotContainsString('id="' . BxBaseMenuFooter::POPUP_SOUNDS . '"', $sCompact);
        $this->assertStringNotContainsString('id="' . BxBaseMenuFooter::POPUP_ACCESSIBILITY . '"', $sCompact);
    }
}
