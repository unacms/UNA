<?php

/**
 * Section actions retain their configured button treatments. The section links beside them
 * use the common selection control, with a touch cell independent of the visible pill.
 */
class SubmenuToolsParityTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testSiteManageMenuIsDrawnAsATab(): void
    {
        foreach (['template/_page_submenu.html', 'template/pt_application.html', 'modules/boonex/artificer/data/template/system/pt_application.html'] as $sFile)
            $this->assertMatchesRegularExpression('/<div class="bx-menu-main-bar-tools flex-none self-stretch flex items-stretch z-0">\s*<bx_menu:sys_site_manage \/>/', self::read($sFile), $sFile . ': the slot is as tall as the tab row.');

        $sCss = self::read('template/css/tailwind.css');
        $this->assertStringContainsString("@apply flex items-stretch h-full p-0 border-0 bg-transparent dark:bg-transparent ring-0;", $sCss, 'No pill of its own, also while its popup marks it active.');
        $this->assertStringContainsString("    .bx-menu-main-bar-tools .bx-menu-item > a {\n        @apply flex items-center justify-center h-full px-4 text-gray-600 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200;", $sCss, 'The tab\'s 16px sides and label colours (menu_main_submenu.html).');
        $this->assertMatchesRegularExpression('/\.bx-menu-main-bar \.bx-menu-main-bar-tools \.bx-menu-item > a\[aria-expanded="true"\],\s*\.bx-menu-main-bar \.bx-menu-main-bar-tools \.bx-menu-item\.bx-menu-tab-active > a \{\s*@apply text-blue-700 dark:text-blue-300;/', $sCss, 'Open: the current tab\'s colour.');

        $sTab = self::read('modules/boonex/artificer/data/template/system/menu_main_submenu.html');
        $this->assertStringContainsString('py-4 px-4 text-gray-600 dark:text-gray-400', $sTab, 'The tab the cog copies.');
    }

    public function testNeoTabRowButtonsAreGlassSmall(): void
    {
        $sUi = self::read('neo/packages/app/ui/molecules/sections/conductor/web-ui.js');
        $this->assertStringContainsString("const AddMenu = ({ menu, filter, only, style = 'glass', actionStyle = style, controlSize = 'small', labelled = false }) => {", $sUi);
        $this->assertStringContainsString('actionButtons={<AddMenu menu={menu} filter="hideInTopBar" actionStyle="glassProminent" labelled />}', $sUi, 'Search (glass) and Add (glass prominent) on the section\'s first line, small, as the site\'s (PageAddActionTemplateTest).');

        $sTab = self::read('neo/packages/app/components/menu-items/submenu.js');
        $this->assertStringContainsString('<SelectionItem section', $sTab);
        $sControl = self::read('neo/packages/app/design/controls/selection-control.tsx');
        $this->assertStringContainsString('minHeight: Math.max(MIN_TARGET, height)', $sControl);
        $this->assertStringContainsString('minWidth: section ? MIN_TARGET', $sControl);
        $this->assertStringContainsString('<SelectionFace selected={selected}', $sControl);
        $this->assertStringContainsString('highlighted ? variant.selected : variant.rest', $sControl);
        $this->assertStringContainsString('<SelectionGroup>{children}</SelectionGroup>', $sControl);
        $sSlide = self::read('neo/packages/app/design/controls/selection-slide.tsx');
        $this->assertStringContainsString('useReduceMotionSetting()', $sSlide);
        $this->assertStringContainsString('reduced === false ? transition : undefined', $sSlide);
        $this->assertStringContainsString('documentPrefersReducedMotion()', self::read('neo/packages/app/design/controls/selection-slide.web.tsx'));
        $this->assertStringContainsString('selected={isActive} open={isOpen}', self::read('neo/packages/app/ui/molecules/sections/conductor/shared-ui.js'));
        foreach (['web', 'native'] as $sPlatform) {
            $sConductor = self::read('neo/packages/app/ui/molecules/sections/conductor/' . $sPlatform . '-ui.js');
            $this->assertStringContainsString('<SelectionGroup>', $sConductor);
        }
        $this->assertStringContainsString('highlighted ? variant.selectedInk : variant.ink', $sControl);

        $sTheme = self::read('neo/packages/app/settings/theme/tabs.js');
        $this->assertStringContainsString("size: 'small'", $sTheme);
        $this->assertMatchesRegularExpression('/section: \{\s*selected: \'[^\']+\',\s*selectedInk: \'[^\']+\',\s*rest: [^\n]+group-hover\/choice:bg-/', $sTheme);
        $this->assertDoesNotMatchRegularExpression('/selected(Ink)?: [^\n]*hover/', $sTheme);
    }
}
