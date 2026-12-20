<?php

/** Section links stay left aligned, with the active pill inside the clickable cell. */
class SubmenuAlignmentTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testGuestSectionKeepsOneStudioTitleAndSearchInThePageFragment(): void
    {
        $sCover = self::read('modules/boonex/artificer/data/template/system/cover.html');
        $this->assertMatchesRegularExpression('~<bx_if:title_section>.*?__title_class__.*?bx-section-heading.*?bx-section-name.*?__icon__.*?<h1[^>]*>__title__</h1>.*?<bx_if:search>__search__</bx_if:search>~s', $sCover);
        $this->assertStringNotContainsString('bx-def-z-index-nav', $sCover);
        $this->assertSame(1, substr_count($sCover, '__search__'));

        $sCss = self::read('template/css/tailwind.css');
        $this->assertStringContainsString('@supports (inset-inline-start: anchor(--bx-mark end))', $sCss);
        $this->assertStringContainsString('.bx-cover-title:not(.bx-def-media-phone-hide, .bx-def-media-tablet-hide)', $sCss);
        $this->assertStringContainsString('height: anchor-size(--bx-title-slot height)', $sCss);
        foreach (['.bx-section-heading', '.bx-section-name'] as $sSelector)
            $this->assertMatchesRegularExpression('~' . preg_quote($sSelector, '~') . '\s*\{\s*position: fixed;\s*z-index: var\(--bx-z-index-nav\);~', $sCss);
        $this->assertStringContainsString('.bx-page-block-container:first-child:not(:has(.bx-db-header))', $sCss);
        $this->assertStringContainsString('.bx-section-heading > .bx-cover-search', $sCss);
        $this->assertStringContainsString('.bx-dbc-nopadding.bx-dbc-nobg', $sCss);
        $this->assertStringContainsString('.bx-base-puw-gallery:not(.bx-base-unit-showcase-wrapper):has(> .bx-base-pofile-card)', $sCss);
    }

    public function testBarStartsAtTheLeft(): void
    {
        foreach (['template/_page_submenu.html', 'modules/boonex/artificer/data/template/system/pt_application.html'] as $sFile) {
            $s = self::read($sFile);
            $this->assertMatchesRegularExpression('/<div id="bx-menu-main-bar" class="bx-menu-main-bar __site_submenu_class__ [^"]*\bmx-auto px-3 box-border">/', $s, $sFile . ': Keep the outer gutter around the section links.');
            $this->assertStringNotContainsString('lg:px-8', $s, $sFile);
            $this->assertStringContainsString('<div class="flex items-center h-full text-left">', $s, $sFile . ': the page wrapper centres text, the tab row does not.');
        }

        $this->assertStringContainsString('<div class="flex items-center h-full text-left">', self::read('template/pt_application.html'));
    }

    public function testNothingCentresTheTabs(): void
    {
        foreach (['template/css/menu.css', 'modules/boonex/artificer/data/template/system/css/menu.css'] as $sFile)
            $this->assertDoesNotMatchRegularExpression('/(^|\n)\.bx-menu-main-submenu(\.bx-menu-more-auto)?\s*\{[^}]*justify-content:\s*center/', self::read($sFile), $sFile);

        $this->assertStringNotContainsString('justify-center', self::read('modules/boonex/artificer/data/template/system/menu_main_submenu_more_auto.html'));
    }

    public function testComposerKeepsLabelsAndSharesTheActiveIconBetweenTabs(): void
    {
        $s = self::read('template/css/create_post.css');
        // The More menu's measuring copy has the object class but no id.
        $this->assertStringNotContainsString('#sys-create-post', $s);
        $this->assertMatchesRegularExpression('/\.bx-menu-object-sys_create_post > li:not\(\.bx-menu-tab-active, \.bx-menu-item-more-auto\) > div > a:has\(> \.bx-mi-title\) > \.bx-mi-icon \{\s*display: none;/', $s);
        $this->assertDoesNotMatchRegularExpression('/> \.bx-mi-title \{[^}]*display: none/', $s);
        $this->assertMatchesRegularExpression('/> \.bx-mi-icon > \* \{[^}]*color: inherit;/', $s);
        $this->assertStringNotContainsString('group-hover:text-', self::read('modules/boonex/artificer/data/template/system/menu_custom_item_sys_create_post.html'));
    }

    public function testPillsKeepTheirTargetAndOnlyInactiveTabsChangeOnHover(): void
    {
        $s = self::read('template/css/tailwind.css');
        $this->assertStringContainsString("--bx-tab-target: theme('spacing.11');", $s);
        $this->assertMatchesRegularExpression('/a:has\(> \.bx-mi-pill\) \{[^}]*min-width: var\(--bx-tab-target\);\s*min-height: var\(--bx-tab-target\);/', $s);
        $this->assertMatchesRegularExpression('/@media \(hover: hover\) and \(pointer: fine\) \{\s*[^{}]*> a:hover > \.bx-mi-pill/', $s);
        $this->assertStringContainsString('.bx-menu-submenu-more-auto > li.bx-menu-tab-active > a', $s);
        $this->assertStringContainsString('.bx-menu-submenu-more-auto > li:not(.bx-menu-tab-active) > a', $s);
        $this->assertStringContainsString('li:not(.bx-menu-tab-active, .bx-mma-has-active) > div > a.bx-stl-mil-sm', $s);
        $this->assertStringContainsString(':not(.bx-menu-tab-active, .bx-mma-has-active) > a:hover > .bx-mi-pill', $s);
        $this->assertStringContainsString(':is(.bx-menu-tab-active, .bx-mma-has-active) > a > .bx-mi-pill', $s);
    }

    public function testTabStatesAreOnAPillAroundTheLabel(): void
    {
        $sPill = '<span class="bx-mi-pill absolute inset-x-1 inset-y-2 rounded-full transition-colors duration-150 ease-out group-focus-visible:outline group-focus-visible:outline-2 group-focus-visible:outline-offset-2 group-focus-visible:outline-blue-600 dark:group-focus-visible:outline-blue-400" aria-hidden="true"></span>';
        foreach (['menu_main_submenu.html', 'menu_main_submenu_more_auto.html'] as $sName) {
            $s = self::read('modules/boonex/artificer/data/template/system/' . $sName);
            $this->assertStringContainsString($sPill, $s, $sName);
            $this->assertStringContainsString('<bx_if:current_page> aria-current="page"</bx_if:current_page>', $s, $sName);
            $this->assertStringContainsString('group block relative py-4 px-4 text-gray-600 dark:text-gray-400 transition-colors duration-150 ease-out ', $s, $sName . ': the cell is the hit area, with no fill of its own.');
            $this->assertDoesNotMatchRegularExpression('/<a [^>]*hover:bg-/', $s, $sName);
            $this->assertStringContainsString('<span class="bx-mi-underline absolute inset-x-1 bottom-0 h-0.5 rounded-md"></span>', $s, $sName . ': the current tab\'s underline is as wide as the pill.');
        }

        $this->assertMatchesRegularExpression('/body:not\(\.bx-std\) \.bx-menu-main-submenu > \.bx-menu-item > a:has\(> \.bx-mi-pill\):focus-visible \{\s*@apply outline-none;/', self::read('template/css/tailwind.css'), 'The site\'s focus outline is on the pill, not the cell; tabs of other templates without a pill keep it.');
        $this->assertMatchesRegularExpression('/\.bx-menu-item \.bx-mi-pill \{\s*display: none;/', self::read('modules/boonex/artificer/data/template/system/css/menu.css'), 'No pill on the tabs in the More popup.');
    }
}
