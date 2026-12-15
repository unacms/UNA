<?php

/**
 * The guest home page reads the same on the site and in NEO: the main menu marks Home on the splash, the main menu's row
 * is 48rem at most on both, the sign-in block's footer rule runs from edge to edge 16px under the content at any block
 * padding, and NEO's page footer is as tall as the site's with its icon switchers 16px apart. Read from the files, so a
 * value changed on one side only fails here.
 */
class GuestHomeParityTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testCompactSpacingAndNoticeTypography(): void
    {
        $sCss = self::read('template/css/tailwind.css');
        $sWeb = self::read('neo/packages/app/design/styles/global.web.css');
        foreach ([$sCss, $sWeb] as $sSheet)
            $this->assertStringContainsString('--bx-density-unit: 0.21875rem;', $sSheet);
        $this->assertStringContainsString('--spacing: var(--bx-density-unit);', $sWeb);
        $this->assertStringContainsString('--leading-notice: 1.125rem;', self::read('neo/packages/app/design/styles/theme.css'));
        $this->assertStringContainsString('width: var(--bx-landing-art-size);', self::read('modules/boonex/artificer/data/template/system/css/general.css'));
        $this->assertStringContainsString('margin-top: calc(var(--bx-profile-avatar) / -2);', self::read('modules/boonex/artificer/data/template/mod_profile/css/main.css'));
    }

    public function testSplashMarksHomeInTheMainMenu(): void
    {
        $s = self::read('splash.php');
        $this->assertStringContainsString("BxDolMenu::setSelectedGlobal('system', 'home');", $s);
        $this->assertLessThan(strpos($s, '$oTemplate->getPageCode();'), strpos($s, "setSelectedGlobal('system', 'home')"), 'Selected before the header is drawn.');
    }

    public function testMainMenuMaxWidthMatches(): void
    {
        foreach (['template/css/menu.css', 'modules/boonex/artificer/data/template/system/css/menu.css'] as $sFile) {
            $sCss = self::read($sFile);
            $this->assertStringContainsString("#bx-toolbar .bx-ti-menu ul.bx-menu-main {\n    width: fit-content;\n    max-width: 48rem;\n}", $sCss, $sFile);
            $this->assertStringContainsString("#bx-toolbar .bx-ti-menu ul.bx-menu-main.bx-mma-more {\n    width: 100%;\n}", $sCss, $sFile);
            $this->assertStringContainsString("#bx-toolbar .bx-header-menu-center .bx-ti-menu ul.bx-menu-main {\n    margin-inline: auto;\n}", $sCss, $sFile);
            $this->assertStringContainsString("#bx-toolbar .bx-header-menu-end .bx-ti-menu ul.bx-menu-main {\n    margin-inline-start: auto;\n}", $sCss, $sFile);
        }

        $sJs = self::read('inc/js/classes/BxDolMenuMoreAuto.js');
        $this->assertStringContainsString('var fMax = Number.parseFloat(oStyleMenu.maxWidth);', $sJs, 'The fit counts with the row\'s max-width.');
        $this->assertStringContainsString("this._oMenu.toggleClass('bx-mma-more', sLayout.includes('0'));", $sJs);

        // The header's sections 8px apart, the logo's side 16px more: 24px from the logo, 8px from the toolbar, as NEO's header (lg:gap-2, lg:pe-4).
        $sHeader = self::read('template/_page_toolbar.html');
        $this->assertStringContainsString('bx-ti-menu flex-2 hidden lg:block w-64 min-w-0">', $sHeader);
        $this->assertStringContainsString('class="bx-toolbar-content relative flex items-center justify-start gap-2 h-16"', $sHeader);
        $this->assertStringContainsString('class="bx-toolbar-items-group relative flex flex-1 items-center justify-start gap-2 h-16"', $sHeader);
        $this->assertStringContainsString('bx-ti-logo flex-none items-center me-4 ', $sHeader);
        $this->assertStringNotContainsString('ltr:ml-2', self::read('template/menu_toolbar_right.html'), 'The row\'s gap spaces the toolbar.');
        // Artificer's own header (the splash) spaces its sections the same way: its menu button has no margin of its own either.
        $sSplash = self::read('modules/boonex/artificer/template/header.html');
        $this->assertStringContainsString('class="bx-toolbar-content relative flex items-center justify-start gap-2 h-16"', $sSplash);
        $this->assertStringContainsString('bx-ti-logo flex-none items-center me-4"', $sSplash);
        $this->assertStringContainsString('class="relative flex-1 lg:flex-none lg:-ms-2 h-16"', $sSplash);
        $sLayout = self::read('neo/packages/app/settings/layout.js');
        $this->assertStringContainsString("content: ' items-center justify-between gap-4 lg:gap-2 h-16", $sLayout);
        $this->assertStringContainsString('self-stretch items-center justify-between gap-4 lg:gap-2 mx-auto w-full', self::read('neo/packages/app/ui/molecules/header/page-header-parts.js'), 'The web row that holds the sections.');
        $this->assertStringContainsString("content_left: 'min-w-0 shrink ps-4 lg:pe-4 gap-3',", $sLayout);

        $this->assertMatchesRegularExpression('/\bmenu_max_width: 768,/', self::read('neo/packages/app/settings/layout.js'), 'NEO: 48rem.');
    }

    public function testSiteControlsFollowTheSameDensityScale(): void
    {
        $sCss = self::read('template/css/tailwind.css');
        $sButtons = self::read('neo/packages/app/settings/theme/buttons.js');
        $sInputs = self::read('neo/packages/app/settings/theme/inputs.js');

        $this->assertMatchesRegularExpression('/html\[data-density="compact"\] body:not\(\.bx-std\) \{[^}]*--bx-control-mini: theme\(\'spacing\.6\'\);/', $sCss);
        foreach (['mini' => 6, 'small' => 8, 'regular' => 9, 'large' => 11] as $sSize => $iStep)
            $this->assertStringContainsString("--bx-control-$sSize: theme('spacing.$iStep');", $sCss);
        $this->assertStringContainsString("--bx-control-xlarge: calc(theme('spacing.12') + theme('spacing.1'));", $sCss);
        $sTokens = self::read('neo/packages/app/design/styles/theme.css');
        foreach (['mini', 'small', 'regular', 'large'] as $sSize)
            $this->assertMatchesRegularExpression("/--neo-control-$sSize:\s*[0-9.]+rem;/", $sTokens, 'Control heights are available before hydration.');
        $this->assertStringContainsString("compactHeights: { mini: 24, small: 32, regular: 36, large: 44, xlarge: 52 }", $sButtons);
        foreach (['small', 'regular', 'large'] as $sSize)
            $this->assertGreaterThanOrEqual(2, substr_count($sInputs, "min-h-control-$sSize"), 'Inputs and surfaces share their tier.');
        $this->assertStringContainsString('min-h-[var(--bx-control-large)] py-2 leading-6;', $sCss);
        $this->assertStringContainsString('min-h-[calc(var(--bx-control-large)_-_2px)]', $sCss, 'The wrapper supplies the two border pixels.');
        $this->assertStringContainsString('w-[var(--bx-control-small)] h-[var(--bx-control-small)] rounded-full', $sCss);
    }

    public function testBlockFooterRuleRunsEdgeToEdge(): void
    {
        $this->assertStringContainsString("    margin: 1rem calc(-1 * var(--bx-db-padding, 1rem)) 0;\n    padding: var(--bx-db-padding, 1rem) var(--bx-db-padding, 1rem) 0;", self::read('modules/boonex/artificer/data/template/system/css/general.css'));

        $sCss = self::read('template/css/page_layouts.css');
        $this->assertStringContainsString('--bx-db-padding-compact: 0.5rem;', $sCss);
        $this->assertStringContainsString('--bx-db-padding-large: 1.5rem;', $sCss);
        $this->assertMatchesRegularExpression('/html\[data-density="compact"\] body:not\(\.bx-std\) \{\s*--bx-db-padding-large: 1\.25rem;/', $sCss);
        foreach (['compact', 'large'] as $sSize) {
            $this->assertStringContainsString(".bx-db-padding-$sSize > .bx-db-container > :is(.bx-db-header, .bx-content-padding-block) {\n    --bx-db-padding: var(--bx-db-padding-$sSize);", $sCss);
        }
        $this->assertStringContainsString(".bx-db-container > .bx-content-padding-block {\n    padding: var(--bx-db-padding);", $sCss);
        $this->assertStringContainsString(".bx-db-container > .bx-db-header {\n    padding: var(--bx-db-padding) var(--bx-db-padding) 0;", $sCss);
        $sTailwind = self::read('template/css/tailwind.css');
        $this->assertMatchesRegularExpression('/\.bx-content-padding-block \{\s*@apply p-4;/', $sTailwind);
        $this->assertDoesNotMatchRegularExpression('/html\[data-density="compact"\][^{]*\.(bx-content-padding-block|bx-db-header)\s*\{/', $sTailwind);
        $this->assertMatchesRegularExpression('/\.bx-media-desktop \.bx-db-hide-padding-desktop \.bx-db-content \{\s*--bx-db-padding: 0px;\s*padding: 0 !important;/', $sCss);
    }

    public function testNeoBlockFooterSitsAsTheSites(): void
    {
        // The inset below the rule follows the same Studio size and visibility as the sides.
        $sPageBlock = self::read('neo/packages/app/ui/molecules/page/page-block.js');
        $this->assertStringContainsString("padClasses('pad-t', pad, size)", $sPageBlock);
        $sPresets = self::read('neo/packages/app/lib/responsive-classes.ts');
        $sTheme = self::read('neo/packages/app/settings/theme/elements.js');
        foreach (['-compact' => 'block-sm', '' => 'block', '-large' => 'block-lg'] as $sSuffix => $sToken) {
            foreach (['x', 'y', 't'] as $sSide) {
                $this->assertMatchesRegularExpression("/'u-block-pad-{$sSide}{$sSuffix}':\\s*' p{$sSide}-{$sToken} '/", $sTheme);
                $this->assertStringContainsString("'block-pad-{$sSide}{$sSuffix}':", $sPresets);
            }
        }
        $sTokens = self::read('neo/packages/app/design/styles/theme.css');
        $this->assertStringContainsString('--neo-block-padding: 1rem;', $sTokens);
        $this->assertStringContainsString('--neo-block-padding-small: 0.5rem;', $sTokens);
        $this->assertStringContainsString('--neo-block-padding-large: 1.5rem;', $sTokens);
        $this->assertStringContainsString('--neo-block-padding-large-compact: 1.25rem;', $sTokens);
        $this->assertStringContainsString('--neo-block-padding-large: var(--neo-block-padding-large-compact);', self::read('neo/packages/app/design/styles/global.web.css'));
        // Keep the separator one regular inset from the content, whatever the title gap.
        $this->assertStringContainsString("'u-block-footer-offset': 'mt-0',", $sTheme);
        $this->assertStringContainsString("'u-block-footer-offset-compact': 'mt-block-sm-offset',", $sTheme);
        $this->assertStringContainsString("'u-block-footer-offset-large': 'mt-block-lg-offset',", $sTheme);
        $this->assertStringContainsString('--spacing-block-sm-offset: calc(var(--neo-block-padding) - var(--neo-block-padding-small));', $sTokens);
        $this->assertStringContainsString('--spacing-block-lg-offset: calc(var(--neo-block-padding) - var(--neo-block-padding-large));', $sTokens);
        $this->assertStringContainsString("'u-block-notice': 'w-full text-center web:text-balance text-xs leading-notice text-muted-foreground',", $sTheme, 'The site\'s 12px on an 18px line.');
        $this->assertStringContainsString('<BlockFooter isPad={bIsShowPadding} padSize={block.padding_size} className="border-t border-button items-center justify-center">', self::read('neo/packages/app/components/block-wrapper.js'));
    }

    public function testNeoPageFooterIsAsTallAsTheSites(): void
    {
        $s = self::read('neo/packages/app/components/nav/menu-footer.tsx');
        $this->assertStringContainsString("export const MENU_FOOTER_CLASSES = 'flex w-full items-center border-t border-border/60 justify-center lg:justify-between flex-row flex-wrap gap-x-6 gap-y-4 p-4';", $s, 'No minimum height: 1px + 16px + 28px + 16px, as #bx-footer.');
        $this->assertStringContainsString("iconClassName: cn(legacy.containerClassName ?? '', isText ? '-mx-1' : ''),", $s, 'Icon triggers overlap the gaps by their 4px sides.');
        $this->assertSame(5, substr_count($s, 'visualProps.iconClassName'), 'Language, theme, sounds, accessibility and edit mode.');
        $this->assertStringContainsString("iconHitSlop: isText ? { top: 8, right: 4, bottom: 8, left: 4 } : undefined,", $s, 'Squares 8px apart: 36px hit areas that meet, not overlap.');
        $this->assertSame(5, substr_count($s, 'hitSlop: visualProps.iconHitSlop,'));
    }

    public function testCentredMenuHasEqualSidesFrom2xl(): void
    {
        // The site: 20rem sides inside the header's px-4, only with the menu in the middle (Designer).
        $sToolbar = self::read('template/_page_toolbar.html');
        $this->assertStringContainsString('mx-auto px-4 box-border @container/header">', $sToolbar, 'The header\'s content is the container: a narrow page-width header keeps flexible sides.');
        $this->assertStringContainsString('bx-ti-logo flex-none items-center me-4 2xl:@5xl/header:[.bx-header-menu-center_&]:min-w-80 2xl:@5xl/header:[.bx-header-menu-center_&]:me-0', $sToolbar, 'No extra space after the logo while the sides are equal.');
        $this->assertStringContainsString('2xl:@5xl/header:[.bx-header-menu-center_&]:flex 2xl:@5xl/header:[.bx-header-menu-center_&]:justify-end 2xl:@5xl/header:[.bx-header-menu-center_&]:min-w-80', self::read('template/menu_toolbar_right.html'));

        // NEO: its sides carry their own 16px padding, so 21rem.
        $sLayout = self::read('neo/packages/app/settings/layout.js');
        $this->assertStringContainsString("content_left_align: { start: '', center: 'web:lg:flex-1 web:lg:min-w-max web:2xl:@min-[66rem]/header:flex-none web:2xl:@min-[66rem]/header:min-w-84',", $sLayout);
        $this->assertStringContainsString("center: 'web:lg:flex-1 web:lg:min-w-max web:2xl:@min-[66rem]/header:flex-none web:2xl:@min-[66rem]/header:min-w-84', end: '' },", $sLayout);
    }

    public function testLogoAtTheHeadersInset(): void
    {
        // The logo link has 4px padding, the logo's own room, on the site as in NEO; the left side of the header has none.
        $sParts = self::read('neo/packages/app/ui/molecules/header/page-header-parts.js');
        $this->assertStringContainsString('className="flex min-h-[44px] min-w-[44px] items-center justify-center p-1"', $sParts);

        // Both modes share a height. The link keeps its target while the artwork shrinks.
        $this->assertStringContainsString('sources: siteLogo, height: logo.height', $sParts);
        $this->assertStringContainsString("mode: 'full' })", $sParts);
        $sLayout = self::read('neo/packages/app/settings/layout.js');
        $this->assertStringContainsString('regular: { height: 36, inset: 4 }', $sLayout);
        $this->assertStringContainsString('compact: { height: 32, inset: 2 }', $sLayout);
        foreach (['template/', 'modules/boonex/artificer/data/template/system/'] as $sTemplate)
            $this->assertStringContainsString('--bx-header-logo-scale: calc(8 / 9);', self::read($sTemplate . 'css/general.css'));

        // Below lg only the mark, as on the site (Artificer's lg:hidden mark), with no full logo on tablets.
        $this->assertStringContainsString('<View className="lg:hidden">', $sParts);
        $this->assertStringContainsString("{appStatic('logo', { ...logoProps, mode: 'mark' })}", $sParts);
        $this->assertStringNotContainsString('hidden sm:flex lg:hidden', $sParts);
        $sConfig = self::read('modules/boonex/artificer/classes/BxArtificerConfig.php');
        $this->assertStringContainsString('$this->_iLogoHeight = 36;', $sConfig);
        $this->assertStringContainsString('$this->_iMarkHeight = 36;', $sConfig);
        $this->assertStringContainsString('$iLogoHeight = 36;', self::read('template/scripts/BxBaseFunctions.php'));
        $this->assertStringContainsString('inline-flex items-center justify-center align-middle min-h-11 min-w-11 p-1 rounded', self::read('template/css/tailwind.css'));
    }

    public function testFormAndFooterLinksAreMediumAsNeos(): void
    {
        // NEO's inline links (theme links: font-medium); content text links stay regular on both.
        $this->assertStringContainsString(".bx-artificer .bx-db-footer a {\n    font-weight: 500;\n    text-decoration: underline;", self::read('modules/boonex/artificer/data/template/system/css/general.css'));
        $this->assertStringContainsString(".bx-artificer .bx-form-info a,\n.bx-artificer #bx-form-element-submit_text .bx-form-value a {\n    font-weight: 500;\n}", self::read('modules/boonex/artificer/data/template/system/css/forms.css'));

        // NEO: "Forgot password?" is an accent Link, the footer's links default Links (u-block-notice-link adds no weight).
        $sLinks = self::read('neo/packages/app/settings/theme/links.js');
        $this->assertMatchesRegularExpression("/\\bdefault: ' font-medium /", $sLinks);
        $this->assertMatchesRegularExpression("/\\baccent: ' font-medium /", $sLinks);
        $this->assertMatchesRegularExpression('/<Link key=\\{i\\} href=\\{href\\} mode="text" hitarea=\\{false\\} className=/', self::read('neo/packages/app/ui/molecules/page/block-notice.tsx'), 'A default Link.');
        $this->assertStringContainsString("'u-block-notice-link': 'text-xs leading-notice text-muted-foreground underline web:underline-offset-2',", self::read('neo/packages/app/settings/theme/elements.js'), 'No weight of its own.');
    }

    public function testPageScrollbarTrackAsNeos(): void
    {
        $sCss = self::read('modules/boonex/artificer/data/template/system/css/general.css');
        $this->assertStringContainsString("html {\n    overflow-y: scroll;\n    scrollbar-gutter: stable;\n    scrollbar-width: thin;\n    scrollbar-color: #d4d4d8 rgba(228, 228, 231, 0.5);\n}", $sCss);
        $this->assertStringContainsString("html.dark {\n    scrollbar-color: #3f3f46 rgba(63, 63, 70, 0.5);\n}", $sCss);
        $this->assertStringContainsString('scrollbar-color: rgb(var(--border)) rgb(var(--muted) / 0.5);', self::read('neo/packages/app/design/styles/global.web.css'));
    }
}
