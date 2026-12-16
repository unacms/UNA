<?php

/**
 * Wave 2 UI Consolidation tests: in-block vertical menus, unified module categories,
 * module-local category filtering, and horizontal category chips across UNA & NEO.
 */
class Wave2BlockMenusAndCategoriesTest extends \PHPUnit\Framework\TestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testCategoryListTemplateUsesSpacedCountPillsAndActiveAllRow(): void
    {
        $s = self::read('template/category_list.html');

        $this->assertStringNotContainsString('(__num__)', $s, 'Category counts never use inline brackets.');
        $this->assertStringContainsString('flex flex-col gap-1', $s, 'Category rows use 4px gap.');
        $this->assertStringContainsString('rounded-xl', $s, 'Category rows use 12px concentric corners.');
        $this->assertStringContainsString('flex-1 min-w-0 truncate', $s, 'Category labels truncate cleanly.');
        $this->assertStringContainsString('ms-auto', $s, 'Count pills align to the trailing edge.');
        $this->assertStringContainsString('<bx_if:show_num>', $s, 'Zero counts are hidden via bx_if:show_num.');
        $this->assertGreaterThanOrEqual(2, substr_count($s, '__selected_class__'), 'Both All and category rows receive __selected_class__.');
    }

    public function testAdsCategoriesTemplateMatchesCanonicalRowsAndPills(): void
    {
        $s = self::read('modules/boonex/ads/template/categories.html');

        $this->assertStringNotContainsString('(__items__)', $s, 'Ads category counts never use inline brackets.');
        $this->assertStringContainsString('bx-stl-mil-wo-gaps', $s);
        $this->assertStringContainsString('rounded-xl', $s);
        $this->assertStringContainsString('__selected_class__', $s);
        $this->assertStringContainsString('<bx_if:show_all>', $s);
        $this->assertStringContainsString('bx-menu-addon-cnt', $s);
    }

    public function testBxBaseCategoryUsesModuleHomeUrlAndActiveAllState(): void
    {
        $s = self::read('template/scripts/BxBaseCategory.php');

        $this->assertStringContainsString("elseif(!empty(\$this->_sBrowseAllUrl))", $s, 'Modules without URL_CATEGORY fall back to URL_HOME?category={keyword} instead of searchKeyword.php.');
        $this->assertStringContainsString("\$this->_isAllCategoriesActive()", $s, 'The All row computes active state.');
        $this->assertStringContainsString("'condition' => \$iNum > 0", $s, 'Zero category counts are omitted.');
        $this->assertStringContainsString("if(!\$bAsArray && \$this->_sBrowseAllUrl != '')", $s, 'API categories_list prepends the All row without duplicating it for BxBaseModTextMenuCategories.');
    }

    public function testSearchResultFiltersBrowseModesByModuleLocalCategory(): void
    {
        $s = self::read('modules/base/general/classes/BxBaseModGeneralSearchResult.php');

        $this->assertStringContainsString('$this->addConditionsForCategory($CNF, $sMode, $aParams);', $s);
        $this->assertStringContainsString('$oCategory->setSearchCondition($this, $sCategory);', $s);
        $this->assertStringContainsString("\$this->_aParams['category'] = \$sCategory;", $s, 'Category param persists for API pagination.');
        $this->assertStringContainsString("\$this->aGetParams[] = 'category';", $s, 'Category param persists for web pagination.');
        $this->assertStringContainsString('protected function _isCategoryRequestForModule($CNF)', $s, 'Query param ?category= is scoped to the module owning the current page.');
    }

    public function testBlockMenusCssHasUniformInsetContrastLadderAndSoftAccentActive(): void
    {
        $sMenuCss = self::read('modules/boonex/artificer/data/template/system/css/menu.css');
        $sTailwind = self::read('template/css/tailwind.css');

        $this->assertStringContainsString('.bx-db-container:not(.bx-dbc-nopadding) .bx-category-list', $sMenuCss);
        $this->assertStringContainsString('.bx-db-container:not(.bx-dbc-nopadding) .bx-ads-categories', $sMenuCss);
        $this->assertStringContainsString('.bx-db-container:not(.bx-dbc-notitle) .bx-category-list', $sMenuCss);

        $this->assertStringContainsString('padding-inline-start: 0.75rem; /* symmetric 12px when iconless */', $sTailwind);
        $this->assertStringContainsString('padding-inline-start: 0.5rem; /* 8px start for 32px icon circle */', $sTailwind);
        $sForum = self::read('modules/boonex/forum/template/css/main.css');
        foreach (['100', '900'] as $sShade) {
            $this->assertMatchesRegularExpression('/bx_forum_categories_hor [^{}]+bx-menu-item-active[^{}]+[.]bx-menu-addon-cnt [{]\s*background-color: rgb\(var\(--bx-accent-' . $sShade . '\)\);/', $sForum);
        }
        // Selected counts sit on tinted rows in popups, vertical menus and horizontal categories.
        foreach (['bx-popup', 'bx-menu-vertical-more-less', 'bx_forum_categories_hor'] as $sMenu) {
            $this->assertMatchesRegularExpression('/' . $sMenu . '[^{}]+bx-menu-item-active[^{}]+[.]bx-menu-addon-cnt [{]\s*@apply bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300;/', $sTailwind);
        }
        $this->assertStringContainsString('@apply bg-gray-950/[0.12] dark:bg-gray-50/[0.15] text-gray-950 dark:text-gray-50;', $sTailwind);
        $this->assertStringContainsString('@apply bg-gray-950/[0.18] dark:bg-gray-50/[0.22] text-gray-950 dark:text-gray-50;', $sTailwind);
    }

    public function testUnaHorizontalCategoryChipsUseSoftAccentAndUnclippedFocusRoom(): void
    {
        $sForumCss = self::read('modules/boonex/forum/template/css/main.css');
        $sTailwind = self::read('template/css/tailwind.css');

        $this->assertStringNotContainsString('background-color: #18181b;', $sForumCss, 'No inverted black active chip in light mode.');
        $this->assertStringNotContainsString('background-color: #f4f4f5;', $sForumCss, 'No inverted white active chip in dark mode.');
        $this->assertStringContainsString('margin: -0.25rem;' . "\n" . '    padding: 0.25rem;', $sForumCss, 'Horizontal scroll container reserves 4px room so focus-visible outline never clips.');
        $this->assertStringContainsString('rgb(var(--bx-accent-200, 191 219 254) / 0.6)', $sForumCss);
        $this->assertStringContainsString('rgb(var(--bx-accent-900, 30 58 138) / 0.6)', $sForumCss);

        $this->assertStringContainsString('@apply flex flex-nowrap items-center gap-2 overflow-x-auto p-1 -m-1;', $sTailwind);
        $this->assertStringContainsString('@apply bg-blue-200/60 dark:bg-blue-900/60 border-blue-500/35 text-blue-700 dark:text-blue-300;', $sTailwind);
    }

    public function testNeoCategoriesBlockMenusAndHorizontalChipsMatchCanonicalSpec(): void
    {
        $sCatList = self::read('neo/packages/app/components/elements/categories-list.js');
        $sMenu = self::read('neo/packages/app/components/elements/menu.js');
        $sSidebar = self::read('neo/packages/app/components/menu-items/sidebar.js');
        $sSidebarWrap = self::read('neo/packages/app/components/menu-items/sidebar-with-wrapper.js');
        $sHor = self::read('neo/packages/app/components/elements/menu-horizontal.tsx');
        $sCounter = self::read('neo/packages/app/ui/molecules/misc/counter-indicator.js');

        $this->assertStringNotContainsString('<NeoButton', $sCatList, 'CategoriesList no longer nests a NeoButton inside a Link.');
        $this->assertStringContainsString('ElementMenu', $sCatList, 'CategoriesList delegates to canonical ElementMenu.');
        $this->assertStringContainsString('export function blockMenuPullClass', $sMenu);
        $this->assertStringContainsString("'-mx-2 -mb-2 mt-0' : '-m-2'", $sMenu);
        $this->assertStringNotContainsString("|| 'Circle'", $sMenu, 'Iconless categories no longer get a placeholder Circle icon.');

        $this->assertStringNotContainsString('font-semibold', $sSidebar, 'Sidebar menu labels stay constant font-medium (500).');
        $this->assertStringContainsString('font-medium', $sSidebar);
        $this->assertStringContainsString('text-accent-foreground', $sSidebar);
        $this->assertStringContainsString("selectedState: 'pressedToggle'", $sSidebarWrap);
        $this->assertStringContainsString('bg-accent-foreground/15', $sCounter);

        $this->assertStringNotContainsString('bg-primary border-primary', $sHor, 'Horizontal active chip uses soft accent tint, not solid primary.');
        $this->assertStringContainsString('neo-menu-current bg-accent-200/60 dark:bg-accent-900/60 text-accent-foreground border-primary/35', $sHor);
        $this->assertStringContainsString('p-1 -m-1', $sHor, 'Horizontal scroll container reserves 4px room so focus-visible ring never clips.');
        $this->assertStringContainsString('h-9', $sHor);
    }

    public function testSlidingHighlightAndSynchronizedMotionCurveAcrossUnaAndNeo(): void
    {
        $sJs = self::read('inc/js/functions.js');
        $sTailwind = self::read('template/css/tailwind.css');
        $sNeoHighlight = self::read('neo/packages/app/ui/atoms/menu-highlight.web.ts');
        $sNeoWebCss = self::read('neo/packages/app/design/styles/global.web.css');
        $sNeoMenu = self::read('neo/packages/app/components/elements/menu.js');
        $sNeoProfile = self::read('neo/packages/app/components/elements/profile-menu.tsx');
        $sNeoSettings = self::read('neo/packages/app/components/elements/settings-menu.tsx');
        $sNeoSidebar = self::read('neo/packages/app/components/menu-items/sidebar.js');
        $sNeoCounter = self::read('neo/packages/app/ui/molecules/misc/counter-indicator.js');

        // UNA JS attaches sliding highlight to all vertical block menus & category lists and re-attaches on HTMX swaps.
        $this->assertStringContainsString('function bx_menu_highlight_blocks(oContext)', $sJs);
        $this->assertStringContainsString('.bx-category-list', $sJs);
        $this->assertStringContainsString('ul.bx-menu-vertical-more-less', $sJs);
        $this->assertStringContainsString('htmx:afterSettle', $sJs);
        $this->assertStringContainsString('.bx-menu-tab-active, .bx-menu-item-active', $sJs, 'Sliding highlight hides cleanly over active rows.');

        // UNA CSS covers block menus & uses synchronized 150ms cubic-bezier(0.22, 1, 0.36, 1) + reduced-motion fallback.
        $this->assertStringContainsString('.bx-category-list, .bx-ads-categories-cnt).bx-menu-highlight-list::before', $sTailwind);
        $this->assertStringContainsString('html[data-motion="reduce"] .bx-artificer :is(ul.bx-menu-vertical-more-less', $sTailwind);
        $this->assertStringContainsString('transition: color 150ms cubic-bezier(0.22, 1, 0.36, 1), background-color 150ms cubic-bezier(0.22, 1, 0.36, 1);', $sTailwind);

        // NEO attaches useMenuHighlight + MENU_HIGHLIGHT_CLASS across ElementMenu (and CategoriesList), ProfileMenu, and SettingsMenu.
        $this->assertStringContainsString('useMenuHighlight', $sNeoMenu);
        $this->assertStringContainsString('MENU_HIGHLIGHT_CLASS', $sNeoMenu);
        $this->assertStringContainsString('useMenuHighlight', $sNeoProfile);
        $this->assertStringContainsString('MENU_HIGHLIGHT_CLASS', $sNeoProfile);
        $this->assertStringContainsString('useMenuHighlight', $sNeoSettings);
        $this->assertStringContainsString('MENU_HIGHLIGHT_CLASS', $sNeoSettings);
        $this->assertStringContainsString('.neo-menu-destructive, .neo-menu-current, .bg-accent', $sNeoHighlight);

        // NEO CSS & components synchronize on 150ms cubic-bezier(0.22, 1, 0.36, 1) with reduced-motion fallback.
        $this->assertStringContainsString('background-color 150ms cubic-bezier(0.22, 1, 0.36, 1),', $sNeoWebCss);
        $this->assertStringContainsString('opacity 150ms cubic-bezier(0.22, 1, 0.36, 1);', $sNeoWebCss);
        $this->assertStringContainsString('web:ease-[cubic-bezier(0.22,1,0.36,1)]', $sNeoSidebar);
        $this->assertStringContainsString('web:ease-[cubic-bezier(0.22,1,0.36,1)]', $sNeoCounter);
        $this->assertStringContainsString('web:ease-[cubic-bezier(0.22,1,0.36,1)]', $sNeoSettings);
    }
}
