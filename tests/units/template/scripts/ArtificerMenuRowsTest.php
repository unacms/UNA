<?php

/**
 * Menu rows in Artificer's popups, account panel and side menus share the header More list's look: 44px rows,
 * 8px corners, 16px labels, no gaps. Read from the template and CSS files, so a row style that drifts back fails here.
 */
class ArtificerMenuRowsTest extends \PHPUnit\Framework\TestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testAccountPanelRowsAre44pxWith14pxLabels(): void
    {
        $s = self::read('modules/boonex/artificer/data/template/system/menu_floating_blocks_wide.html');
        $sTop = self::read('modules/boonex/artificer/data/template/system/map_profile_active.html');
        $sCss = self::read('template/css/tailwind.css');

        $this->assertMatchesRegularExpression('/\.bx-artificer ul\.bx-menu-floating-blocks-wide \{\s*padding-left: 0\.5rem;/', $sCss, 'The list is inset 8px (a class would lose to Artificer\'s menu.css).');
        $this->assertStringContainsString('bx-stl-mii', $s, 'Account menu icons use the unified 32px icon circle.');
        $this->assertStringContainsString('bx-stl-mit', $s, 'Account menu labels use the unified 14px medium label.');
        $this->assertStringContainsString('rounded-xl', $s, 'Account menu rows use concentric 12px corners.');
        $this->assertStringNotContainsString('rounded-lg', $s, 'No legacy 8px row corners left.');
        $this->assertStringNotContainsString('text-base', $s, 'No 16px labels left.');
        $this->assertStringContainsString('w-8 h-8', $sTop, 'Top profile row uses a 32x32 avatar aligned with icon circles.');
        $this->assertStringNotContainsString('color_scheme_switcher', $sTop, 'Theme switcher lives in the footer, not the account popup header.');
    }

    public function testSideMenuRowsHaveNoGaps(): void
    {
        $s = self::read('modules/boonex/artificer/data/template/system/menu_vertical_more_less.html');

        $this->assertStringNotContainsString('space-y-2', $s, 'Rows use the canonical 4px gap, not 8px space-y-2.');
        $this->assertStringContainsString('gap-1', $s, 'Vertical block menus use 4px inter-row gap.');
        $this->assertStringContainsString('rounded-xl', $s, 'Vertical block menu rows use concentric 12px corners.');
        $this->assertStringContainsString('flex-1 min-w-0 truncate', $s, 'Labels truncate cleanly without colliding with trailing counts.');
        $this->assertStringContainsString('ms-auto', $s, 'Counter pills sit trailing with clearance from the label.');
    }

    public function testMainMenuSidebarAndStatsCardFollow(): void
    {
        $this->assertStringNotContainsString('space-y-1', self::read('modules/boonex/artificer/data/template/system/sidebar_site.html'), 'Main menu sidebar rows have no gaps.');
        $this->assertStringNotContainsString('space-y-1', self::read('modules/boonex/artificer/data/template/system/menu_sidebar_site.html'), 'Nor do its submenus.');
        $this->assertStringNotContainsString('rounded-md', self::read('modules/boonex/artificer/data/template/system/profile_stats.html'), 'The profile row has 8px corners like the menu rows.');

        $sCss = self::read('template/css/tailwind.css');
        $this->assertMatchesRegularExpression('/#bx-sidebar-site \.bx-sidebar-item > a,[^{]*\{\s*@apply flex items-center min-h-11 [^;]*rounded-xl/', $sCss, 'Main menu dropdown rows are 44px with 12px corners, as the More list.');
        $this->assertMatchesRegularExpression('/\.bx-profile-stats \.bx-profile-avatar-cnt,[^{]*\{\s*margin: -0\.5rem;/', self::read('modules/boonex/artificer/data/template/system/css/menu.css'), 'The stats card\'s rows, the profile one included, sit 8px from its edges (16px block padding less 8px).');
    }

    public function testBlockTabsUseInsetSegmentedSwitcher(): void
    {
        $sCommon = self::read('modules/boonex/artificer/data/template/system/css/common.css');
        $this->assertMatchesRegularExpression('/\.bx-db-menu ul\.bx-menu-custom\.bx-menu-custom-hor > li:not\(\.bx-stl-mil-sm\) \{[^}]*padding: 0;/', $sCommon, 'Tabs have no side padding, so the track lines up with the block content.');
        $this->assertMatchesRegularExpression('/\.bx-db-menu ul\.bx-menu-hor,[^{]*\{[^}]*gap: 0;/', $sCommon, 'Segmented tabs sit flush in one track with no gap.');
        $this->assertDoesNotMatchRegularExpression('/\.bx-db-menu ul\.bx-menu-hor > li > a\.bx-stl-mil-sm,[^{]*\{\s*border-radius: 9999px;/', $sCommon, 'Block tabs are no longer standalone capsules.');

        $sCss = self::read('template/css/tailwind.css');
        $this->assertStringContainsString('body:not(.bx-std) .bx-db-menu ul:is(.bx-menu-hor, .bx-menu-custom-hor):not(.bx-menu-submenu-more-auto):not(.bx-popup *):has(> li.bx-stl-mil-sm, > li > a.bx-stl-mil-sm, > li > div > a.bx-stl-mil-sm) {', $sCss);
        $this->assertStringContainsString('padding: var(--bx-segment-inset);', $sCss);
        $this->assertStringContainsString('gap: var(--bx-segment-gap);', $sCss);
        $this->assertStringContainsString('height: calc(var(--bx-control-small) - 2 * var(--bx-segment-inset));', $sCss);
        $this->assertStringContainsString('inset-block: var(--bx-segment-inset);', $sCss);
        $this->assertStringContainsString('border-radius: var(--bx-segment-inner);', $sCss);
        foreach (['timeline/template', 'artificer/data/template/bx_timeline'] as $sPath) {
            $sView = self::read('modules/boonex/' . $sPath . '/css/view.css');
            $this->assertStringContainsString('width: calc(var(--bx-control-small) - var(--bx-segment-gap));', $sView);
            $this->assertStringContainsString('width: var(--bx-segment-icon);', $sView);
        }
        $this->assertStringContainsString('body:not(.bx-std) .bx-db-menu ul:is(.bx-menu-hor, .bx-menu-custom-hor):not(.bx-menu-submenu-more-auto):not(.bx-popup *)[data-bx-seg="on"]::before {', $sCss, 'The active plate slides between tabs.');

        $sJs = self::read('inc/js/functions.js');
        $this->assertStringContainsString("var sTrackSel = '.bx-db-menu ul.bx-menu-hor:not(.bx-menu-submenu-more-auto), .bx-db-menu ul.bx-menu-custom-hor:not(.bx-menu-submenu-more-auto)';", $sJs);
        $this->assertStringContainsString("var oTab = oTrack.querySelector(':scope > li.bx-menu-tab-active, :scope > li.bx-mma-has-active');", $sJs);
    }

    public function testMenuIconsFollowDensityInPopupsAndAccessibility(): void
    {
        $sCss = self::read('template/css/tailwind.css');
        $sMenu = self::read('template/menu_accessibility.html');

        // Row, circle and glyph are 44/32/20 at regular density and 36/24/16 at compact density.
        $this->assertMatchesRegularExpression("/:root\s*\{[^}]*--bx-menu-row-height: theme\('spacing\.11'\);\s*--bx-menu-icon-circle: theme\('spacing\.8'\);\s*--bx-menu-glyph-size: theme\('spacing\.5'\);/", $sCss);
        $this->assertMatchesRegularExpression("/html\[data-density=\"compact\"\] body:not\(\.bx-std\)\s*\{[^}]*--bx-menu-row-height: theme\('spacing\.9'\);\s*--bx-menu-icon-circle: theme\('spacing\.6'\);\s*--bx-menu-glyph-size: theme\('spacing\.4'\);/", $sCss);
        $this->assertMatchesRegularExpression('/\.bx-menu-icon-circle \{\s*width: var\(--bx-menu-icon-circle\);\s*height: var\(--bx-menu-icon-circle\);/', $sCss);
        $this->assertMatchesRegularExpression('/\.bx-menu-icon-glyph \{\s*width: var\(--bx-menu-glyph-size\);\s*height: var\(--bx-menu-glyph-size\);/', $sCss);
        $this->assertMatchesRegularExpression('/\.bx-switch-menu \.bx-switch-row \{\s*min-height: var\(--bx-menu-row-height\);/', $sCss);
        $this->assertMatchesRegularExpression('/\.bx-switch-menu \.bx-menu-icon-circle > \* \{\s*@apply bx-menu-icon-glyph;/', $sCss);
        $this->assertStringContainsString('bx-menu-icon-circle rounded-full', $sMenu);
        $this->assertStringNotContainsString('[&>*]:', $sMenu);
    }

    public function testMenuTitlesShareTwoLineLimitAndDensityLeading(): void
    {
        $sCss = self::read('template/css/tailwind.css');
        $this->assertMatchesRegularExpression("/:root\s*\{[^}]*--bx-menu-label-leading: theme\('spacing\.5'\);/", $sCss);
        $this->assertMatchesRegularExpression("/html\[data-density=\"compact\"\] body:not\(\.bx-std\)\s*\{[^}]*--bx-menu-label-leading: theme\('spacing\.4'\);/", $sCss);
        $this->assertMatchesRegularExpression('/\.bx-menu-label \{[^}]*whitespace-normal line-clamp-2;[^}]*line-height: var\(--bx-menu-label-leading\);/', $sCss);
        $this->assertMatchesRegularExpression('/\.bx-switch-menu \.bx-switch-label \{\s*@apply bx-menu-label;/', $sCss);
        $this->assertMatchesRegularExpression('/\.bx-menu-custom-ver:not\(\.bx-menu-submenu-more-auto\) > li :is\([^)]+\) \{[^}]*min-height: var\(--bx-menu-row-height\);\s*\}/', $sCss);
        $this->assertDoesNotMatchRegularExpression('/\.bx-menu-custom-ver:not\(\.bx-menu-submenu-more-auto\) > li :is\([^)]+\) \{[^}]*\sheight:/', $sCss, 'Rows can grow around wrapped text and padding.');
        $this->assertStringContainsString('bx-switch-label', self::read('template/menu_accessibility.html'));
        $this->assertStringContainsString('numberOfLines={2}', self::read('neo/packages/app/ui/atoms/menu-label.tsx'));
        foreach (['components/nav/menu-footer.tsx', 'components/menu-items/dropdown-item.tsx', 'components/menu-items/sidebar.js'] as $sFile)
            $this->assertStringContainsString('<MenuLabel ', self::read('neo/packages/app/' . $sFile));
    }

    public function testPopupMenuRowsAreRoundedNotSquare(): void
    {
        $sCss = self::read('template/css/tailwind.css');

        // Only the popup section, so the side menus' rule (with the same height) can't satisfy these checks.
        $iStart = strpos($sCss, 'Menus in popups (More');
        $iEnd = strpos($sCss, '/* Side menus (profile stats');
        $this->assertNotFalse($iStart, 'tailwind.css has the popup menu rows section.');
        $this->assertNotFalse($iEnd, 'tailwind.css has the side menu rows section after it.');
        $sPopup = substr($sCss, $iStart, $iEnd - $iStart);

        $this->assertStringContainsString('.bx-artificer :is(.bx-popup, .bx-search-window-dropdown) ul:is(.bx-menu-ver, .bx-menu-custom-ver, .bx-menu-floating-blocks-wide, [class*="bx-menu-object-"])', $sPopup, 'One rule styles every vertical menu in a popup (including the account panel and the search window\'s dropdowns).');
        $this->assertStringNotContainsString(':not(.bx-menu-floating-blocks-wide)', $sPopup, 'The account panel shares the unified popup menu row styles.');
        $this->assertStringContainsString(':not(.bx-menu-floating-blocks):not(.bx-menu-list-desc-cards)', $sPopup, 'The apps grid keeps its tiles and the cards of "Create your profile" their cards in a popup.');
        $this->assertMatchesRegularExpression('/min-height: var\(--bx-menu-row-height\);/', $sPopup, 'Popup rows follow menu density.');
        $this->assertMatchesRegularExpression('/border-radius: var\(--bx-radius-xl\);/', $sPopup, 'Popup rows have 12px corners, as NEO\'s regular menu items.');
        $this->assertMatchesRegularExpression('/min-height: var\(--bx-menu-row-height\);[^}]*padding-inline-start: 1rem;\s*padding-inline-end: 1rem;/', $sPopup, 'A label is 16px from either side of its row.');
        $this->assertMatchesRegularExpression('/\.bx-artificer \.bx-popup-menu \.bx-popup-border \{\s*border-radius: calc\(1\.25rem \* var\(--bx-radius-scale\)\);/', $sCss, 'Menu popups have 20px corners, concentric with the rows\' 12px ones in the 8px inset.');
        $this->assertMatchesRegularExpression('/\.bx-popup \.bx-menu-highlight-list::before \{[^}]*\brounded-xl\b/', $sCss, 'The sliding highlight has the rows\' corners.');

        $sList = '\.bx-artificer :is\(\.bx-popup, \.bx-search-window-dropdown\) ul:is\(\.bx-menu-ver, \.bx-menu-custom-ver, \.bx-menu-floating-blocks-wide, \[class\*="bx-menu-object-"\]\):not\(\.bx-menu-hor\):not\(\.bx-menu-custom-hor\):not\(\.bx-menu-floating-blocks\):not\(\.bx-menu-list-desc-cards\)';
        $this->assertMatchesRegularExpression('/' . $sList . ' \{[^}]*display: flex;\s*flex-direction: column;\s*gap: 0\.25rem;/', $sPopup, 'Rows are 4px apart, as NEO\'s (gap-1).');
        $this->assertMatchesRegularExpression('/' . $sList . ' > li \{\s*position: relative;\s*margin-top: 0;/', $sPopup, 'Artificer\'s 1px row margins give way to the gap.');
        $this->assertMatchesRegularExpression('/' . $sList . '::after,\s*' . $sList . ':not\(\.bx-menu-highlight-list\)::before \{\s*display: none;/', $sPopup, 'The clearfix boxes take no gap, so the list is inset the same above and below; the highlight\'s ::before stays.');
        $this->assertMatchesRegularExpression('/' . $sList . ' > li:has\(:focus-visible\) \{\s*z-index: 1;/', $sPopup, 'A focused row is above its neighbours, so the current row next to it does not cover its ring.');
        $this->assertMatchesRegularExpression('/' . $sList . ' > li a:focus-visible \{[^}]*outline-offset: 0;/', $sPopup, 'The ring is on the row\'s edge, as in NEO.');

        $sMenuCss = self::read('modules/boonex/artificer/data/template/system/css/menu.css');
        $this->assertDoesNotMatchRegularExpression('/more-auto \.bx-popup \.bx-menu-custom \.bx-menu-item[^{]*\{\s*border-radius: 0;/', $sMenuCss, 'No legacy rule squares the More rows again.');
    }

    public function testScrollingMenuPopupsFadeAtTheirEdges(): void
    {
        $sCss = self::read('template/css/tailwind.css');

        $this->assertMatchesRegularExpression('/@property --bx-scroll-fade-top \{[^}]*initial-value: 0px;/', $sCss, 'At rest there is no fade.');
        $this->assertMatchesRegularExpression('/@keyframes bx-scroll-fade-bottom \{\s*from \{ --bx-scroll-fade-bottom: 1\.5rem; \}\s*to \{ --bx-scroll-fade-bottom: 0px; \}/', $sCss, 'The bottom fade goes away as the list reaches its end.');
        $this->assertMatchesRegularExpression('/@supports \(animation-timeline: scroll\(\)\) \{\s*\.bx-artificer \.bx-popup-menu \.bx-popup-content,\s*#bx-sidebar-site \.bx-sidebar-site-list \{\s*mask-image: linear-gradient\([^;]*var\(--bx-scroll-fade-top\)[^;]*var\(--bx-scroll-fade-bottom\)[^;]*;\s*animation: bx-scroll-fade-top linear both, bx-scroll-fade-bottom linear both;\s*animation-timeline: scroll\(self\), scroll\(self\);/', $sCss, 'Menu popups and the phone main menu fade rows into their edges while scrolling, the timeline after the animation shorthand that resets it.');
    }

    public function testPopupMenuItemsLookLikeNeos(): void
    {
        $sCss = self::read('template/css/tailwind.css');

        $iStart = strpos($sCss, 'Popup menu items look and behave like NEO');
        $iEnd = strpos($sCss, '/* Account panel: its list');
        $this->assertNotFalse($iStart, 'tailwind.css has the popup menu items section.');
        $this->assertNotFalse($iEnd, 'tailwind.css has the account panel rule after it.');
        $s = substr($sCss, $iStart, $iEnd - $iStart);

        $sItem = '/:is\(\.bx-popup, \.bx-search-window-dropdown\) ul:is\(\.bx-menu-ver, \.bx-menu-custom-ver, \.bx-menu-floating-blocks-wide, \[class\*="bx-menu-object-"\]\):not\(\.bx-menu-hor\):not\(\.bx-menu-custom-hor\):not\(\.bx-menu-floating-blocks\):not\(\.bx-menu-list-desc-cards\) > li';
        $sCurve = 'cubic-bezier\(0\.22, 1, 0\.36, 1\)';
        $this->assertMatchesRegularExpression($sItem . ' \.bx-stl-mii:has\(> \*\) \{\s*@apply shrink-0 bx-menu-icon-circle rounded-full bg-gray-950\/\[0\.06\] dark:bg-gray-50\/\[0\.08\] text-gray-600 dark:text-gray-400;\s*transition: color 150ms ' . $sCurve . ', background-color 150ms ' . $sCurve . ';/', $s, 'An icon sits in the shared circle, in the label\'s colour, and both ease with the highlight.');
        $this->assertMatchesRegularExpression($sItem . ' > a:has\(> \.bx-stl-mii > \*\) \{\s*column-gap: 0\.5rem;\s*padding-inline-start: 0\.5rem;/', $s, 'The gap and the circle inset are both 8px (6px above and below in the 44px row).');
        $this->assertMatchesRegularExpression($sItem . ' \.bx-stl-mii:not\(:has\(> \*\)\) \{\s*display: none;/', $s, 'A text-only row has no icon slot or leading gap.');
        $this->assertDoesNotMatchRegularExpression($sItem . ' \.bx-stl-mii:has\(> \*\) \{[^}]*\b(?:mr|ml|me|ms)-\d/', $s, 'Only the flex gap separates icon and label in either direction.');
        $this->assertMatchesRegularExpression($sItem . ' \.bx-stl-mii > img \{\s*@apply bx-menu-icon-circle rounded-full/', $s, 'A picture fills the whole circle.');
        $this->assertMatchesRegularExpression($sItem . ' \.bx-stl-mii > \* \{\s*@apply bx-menu-icon-glyph m-0;\s*color: inherit;/', $s, 'The glyph follows density and takes the circle\'s colour.');
        $this->assertMatchesRegularExpression($sItem . ' \.bx-stl-mit \{\s*@apply text-sm font-medium text-gray-600 dark:text-gray-400;[^\n]*\s*@apply bx-menu-label;\s*transition: color 150ms ' . $sCurve . ';/', $s, 'Labels are 14px medium, as every menu\'s in both apps, a step lighter at rest.');
        $this->assertMatchesRegularExpression($sItem . ':hover \.bx-stl-mii:has\(> \*\) \{\s*@apply bg-gray-950\/\[0\.12\] dark:bg-gray-50\/\[0\.15\] text-gray-950 dark:text-gray-50;/', $s, 'On hover the circle steps darker (light) / lighter (dark) so it stays distinct from the row fill.');
        $this->assertMatchesRegularExpression($sItem . ':active \.bx-stl-mii:has\(> \*\) \{\s*@apply bg-gray-950\/\[0\.18\] dark:bg-gray-50\/\[0\.22\] text-gray-950 dark:text-gray-50;/', $s, 'On press the circle steps up further so it never merges into the pressed row fill.');
        $this->assertMatchesRegularExpression($sItem . ':is\(\.bx-menu-tab-active, \.bx-menu-item-active\) \{\s*@apply bg-blue-200\/60 dark:bg-blue-900\/60;/', $s, 'The current item uses the canonical soft accent wash.');
        $this->assertMatchesRegularExpression($sItem . ':is\(\.bx-menu-tab-active, \.bx-menu-item-active\) \.bx-stl-mit,[^{]*\{\s*@apply text-blue-700 dark:text-blue-300 font-medium;/', $s, 'Its label is the accent text and stays font-medium (500) so text never shifts.');
        $this->assertMatchesRegularExpression($sItem . ':is\(\.bx-menu-tab-active, \.bx-menu-item-active\) \.bx-stl-mii:has\(> \*\),[^{]*\{\s*@apply bg-blue-600 dark:bg-blue-500 text-white;/', $s, 'Its circle is solid accent with a white glyph.');
        $this->assertDoesNotMatchRegularExpression('/\.bx-menu-(?:tab|item)-active[^{]*\{[^}]*ring-white\/50/', $sCss, 'No legacy white-ring active menu rule survives.');

        $this->assertMatchesRegularExpression('/\.bx-popup \.bx-menu-highlight-list::before \{[^}]*opacity 150ms ' . $sCurve . '/', $sCss, 'The sliding highlight fades on the same curve as the items\' colours.');
    }

    public function testHeaderTabsAndMoreListMatchNeo(): void
    {
        $sCss = self::read('template/css/tailwind.css');
        $sGeneral = self::read('modules/boonex/artificer/data/template/system/css/general.css');
        $sTab = self::read('neo/packages/app/components/menu-items/topmenu.tsx');
        $sTheme = self::read('neo/packages/app/settings/theme/elements.js');

        //--- Tabs: a regular button's 12px corners and the popup menus' 14px label, in both apps.
        $this->assertMatchesRegularExpression('/#bx-toolbar \.bx-menu-main > \.bx-menu-item \{\s*@apply rounded-xl;/', $sCss);
        $this->assertStringContainsString('@apply h-[var(--bx-control-regular)] py-0 ltr:pl-3 ltr:pr-4 rtl:pr-3 rtl:pl-4 border-0 rounded-xl', $sCss);
        $this->assertMatchesRegularExpression('/#bx-toolbar \.bx-menu-main > \.bx-menu-item > \.bx-stl-mil \.bx-stl-mit \{\s*@apply text-sm leading-5;/', $sCss);
        $this->assertStringNotContainsString("#bx-toolbar .bx-menu-main.bx-menu-highlight-list::before {\n    border-radius: 9999px;", $sGeneral, 'The sliding highlight keeps the 12px corners.');
        // NEO's tabs take their size from the menu (lib/navbar-size.ts): regular, the automatic one, is these.
        $sSize = self::read('neo/packages/app/lib/navbar-size.ts');
        $this->assertStringContainsString("const ROW_BASE = 'items-center justify-center gap-2'", $sTab);
        $this->assertMatchesRegularExpression("/regular: \\{\\s*row: 'h-11 min-w-11', height: 44, radius: 'rounded-xl'[^}]*label: 'text-sm leading-5'/", $sSize);
        $this->assertStringContainsString("padding: { iconLabel: 'ps-3 pe-4', label: 'px-4', icon: 'px-2.5' },", $sSize);

        //--- More: 24px icons without a circle, the current page's row in the current tab's colours, in both apps.
        $this->assertMatchesRegularExpression('/#bx-toolbar \.bx-menu-submenu-more-auto > li \.bx-stl-mii:has\(> \*\),[^{]*\{\s*@apply w-6 h-6 bg-transparent/', $sCss);
        $this->assertMatchesRegularExpression('/#bx-toolbar \.bx-menu-submenu-more-auto > li\.bx-menu-tab-active \{\s*@apply bg-blue-200\/60 dark:bg-blue-900\/60;/', $sCss);
        $this->assertStringContainsString('plainIcons', $sTab, 'NEO\'s More draws plain icons.');
        $this->assertStringContainsString("item_plain_current: 'neo-menu-current bg-accent-200/60 dark:bg-accent-900/60'", $sTheme);

        //--- The same states as the tabs: medium label, the full text colour on hover, the press on the highlight.
        // More's rows take the popup rows' medium label (asserted above): no weight of their own.
        $this->assertDoesNotMatchRegularExpression('/#bx-toolbar \.bx-menu-submenu-more-auto > li \.bx-stl-mit \{\s*@apply font-/', $sCss);
        $this->assertStringContainsString("const MENU_TEXT_BASE = 'block w-full font-medium text-secondary-foreground", $sTheme, 'NEO\'s dropdown rows are medium too.');
        $this->assertMatchesRegularExpression('/#bx-toolbar \.bx-menu-main > \.bx-menu-item:not\(\.bx-menu-tab-active\) > \.bx-stl-mil:hover \{\s*@apply text-gray-950 dark:text-gray-50;/', $sCss);
        $this->assertStringContainsString('#bx-toolbar .bx-menu-submenu-more-auto.bx-menu-highlight-list > li:has(> .bx-stl-mil:active) {', $sGeneral);
        $this->assertStringContainsString("item_plain_row: 'neo-menu-plain web:active:scale-95 web:duration-100'", $sTheme);
        $this->assertStringContainsString("off: 'text-secondary-foreground web:group-hover:text-foreground'", $sTab);
    }

    public function testPhoneMainMenuIsADropdownLikeNeos(): void
    {
        $sHtml = self::read('modules/boonex/artificer/data/template/system/sidebar_site.html');
        $sCss = self::read('template/css/tailwind.css');
        $sMotion = self::read('modules/boonex/artificer/data/template/system/css/menu-sidebar.css');

        //--- The same dialog and menu object, as a dropdown: no logo, no close button, no dimmed page.
        $this->assertStringContainsString('__menu__', $sHtml);
        $this->assertStringContainsString('role="dialog"', $sHtml);
        $this->assertStringContainsString('bx-focus-trap', $sHtml);
        $this->assertStringNotContainsString('__main_logo__', $sHtml);
        $this->assertStringNotContainsString('bx-sidebar-site-close', $sHtml);
        $this->assertStringNotContainsString('bg-gray-600', $sHtml);

        //--- NEO's header menu: 320px, 8px under the button, the menu popups' 20px corners; More's rows.
        $this->assertMatchesRegularExpression('/#bx-sidebar-site \.bx-sidebar-cnt \{\s*@apply absolute top-\[3\.875rem\] ltr:right-4 rtl:left-4 w-80 [^;]*rounded-\[calc\(1\.25rem_\*_var\(--bx-radius-scale\)\)\]/', $sCss);
        $this->assertMatchesRegularExpression('/#bx-sidebar-site \.bx-sidebar-item > a,\s*#bx-sidebar-site \.bx-sidebar-dropdown-content > li > a \{\s*@apply flex items-center min-h-11 py-0 ps-3 pe-3 rounded-xl border-0 text-sm leading-5 font-medium/', $sCss);
        $this->assertStringContainsString('@apply bg-blue-200/60 dark:bg-blue-900/60 text-blue-700 dark:text-blue-300 ring-0;', $sCss);
        $this->assertMatchesRegularExpression('/#bx-sidebar-site \.bx-si-icon \{\s*@apply flex items-center justify-center w-6 h-6/', $sCss, '24px icons without a circle.');

        //--- It grows from the button's corner. The account menu is a popup now (AccountMenuPopupTest), so no sidebar slides.
        $this->assertStringContainsString('.bx-sidebar.bx-sidebar-site.bx-sidebar-active .bx-sidebar-cnt {' . "\n" . '    transform: scale(1);', $sMotion);
        $this->assertStringNotContainsString('.bx-dir-ltr .bx-sidebar.bx-sidebar-site .bx-sidebar-cnt,', $sMotion);
        $this->assertStringNotContainsString('bx-sidebar-account', $sMotion);

        $this->assertStringContainsString('plainIcons', self::read('neo/packages/app/components/nav/menu-header-navigation.tsx'), 'NEO\'s phone menu has the same rows.');
    }
}
