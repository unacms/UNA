<?php

/**
 * On desktop (>= 1024px) the header stays fixed by default while narrow viewports (< 1024px) keep Headroom's
 * shy header behavior. Sticky sidebars (TheiaStickySidebar in BxDolPage.js) measure the visible toolbar height
 * plus a 16px breathing gap (or 16px when the toolbar is hidden) and resync smoothly whenever the shy header
 * pins/unpins or the viewport crosses 1024px.
 */
class StickyHeaderAndSidebarTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public static function generalStylesheets(): array
    {
        return [
            'base' => ['template/css/general.css'],
            'Artificer' => ['modules/boonex/artificer/data/template/system/css/general.css'],
        ];
    }

    public static function toolbarScripts(): array
    {
        return [
            'base' => ['template/_header_js_toolbar.html'],
            'Decorous' => ['modules/boonex/decorous/data/template/system/_header_js_toolbar.html'],
            'Lucid' => ['modules/boonex/lucid/data/template/system/_header_js_toolbar.html'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('generalStylesheets')]
    public function testDesktopKeepsToolbarFixedOverToolbarUp(string $sPath): void
    {
        $s = self::read($sPath);

        $iUpPos = strpos($s, '.bx-toolbar-up {');
        $this->assertNotFalse($iUpPos, $sPath . ' keeps .bx-toolbar-up for narrow viewports.');

        $this->assertSame(
            1,
            preg_match('/@media \(min-width: 1024px\) \{\s*#bx-toolbar\.bx-toolbar-up \{([^}]*)\}\s*\}/s', $s, $aMatch, PREG_OFFSET_CAPTURE),
            $sPath . ' overrides .bx-toolbar-up at >= 1024px.'
        );
        $this->assertGreaterThan($iUpPos, $aMatch[0][1], $sPath . ' places the desktop fixed override after .bx-toolbar-up.');
        $this->assertStringContainsString('transform: translateY(0);', $aMatch[1][0], $sPath);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('generalStylesheets')]
    public function testStickySyncTransitionRespectsReducedMotion(string $sPath): void
    {
        $s = self::read($sPath);

        $this->assertSame(
            1,
            preg_match('/\.theiaStickySidebar\.bx-sticky-syncing \{([^}]*)\}/s', $s, $aTransition),
            $sPath . ' scopes the sticky sync transition to .bx-sticky-syncing.'
        );
        $this->assertStringContainsString('transition: transform .25s ease-in-out;', $aTransition[1], $sPath);

        $this->assertSame(
            1,
            preg_match('/@media \(prefers-reduced-motion: reduce\) \{\s*html:not\(\[data-motion="full"\]\) \.theiaStickySidebar\.bx-sticky-syncing \{\s*transition: none;\s*\}\s*\}/s', $s),
            $sPath . ' disables sticky sync transition for prefers-reduced-motion unless data-motion="full".'
        );
        $this->assertSame(
            1,
            preg_match('/html\[data-motion="reduce"\] \.theiaStickySidebar\.bx-sticky-syncing \{\s*transition: none;\s*\}/s', $s),
            $sPath . ' disables sticky sync transition when data-motion="reduce".'
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('toolbarScripts')]
    public function testToolbarHeadroomGuardsPopupsAndSyncsStickyOffset(string $sPath): void
    {
        $s = self::read($sPath);

        $this->assertStringContainsString("window.matchMedia('(max-width: 1023.98px)')", $s, $sPath);
        $this->assertStringContainsString('window.bx_sync_sticky_sidebar_offset', $s, $sPath);

        // onPin triggers an animated sticky sidebar sync
        $this->assertMatchesRegularExpression('/onPin:\s*function\(\)\s*\{\s*fnSyncSticky\(true\);\s*\}/s', $s, $sPath);

        // onUnpin only closes open slide menus on narrow viewports where the header actually hides
        $this->assertMatchesRegularExpression('/onUnpin:\s*function\(\)\s*\{.*?if\(oShyMq\.matches\).*?bx_menu_slide_close_all_opened\(\);.*?fnSyncSticky\(true\);/s', $s, $sPath);

        // crossing to desktop cleans up bx-toolbar-up and resyncs without animation
        $this->assertStringContainsString("oToolbar.removeClass('bx-toolbar-up').addClass('bx-toolbar-reset')", $s, $sPath);
        $this->assertStringContainsString('fnSyncSticky(false);', $s, $sPath);
        $this->assertStringContainsString("oShyMq.addEventListener('change', fnOnViewportChange)", $s, $sPath);
        $this->assertStringContainsString('oShyMq.addListener(fnOnViewportChange)', $s, $sPath);
    }

    public function testBxDolPageUsesDynamicStickyMarginAndSync(): void
    {
        $s = self::read('inc/js/classes/BxDolPage.js');

        // No hardcoded 70px margin
        $this->assertDoesNotMatchRegularExpression('/additionalMarginTop\s*:\s*70\b/', $s);

        // Dynamic helper measuring toolbar height + 16px (or 16px when absent, application layout, or hidden below 1024px)
        $this->assertStringContainsString('BxDolPage.STICKY_MARGIN_GAP = 16;', $s);
        $this->assertStringContainsString('BxDolPage.getStickyMarginTop = function()', $s);
        $this->assertStringContainsString('additionalMarginTop: BxDolPage.getStickyMarginTop()', $s);
        $this->assertStringContainsString("oToolbar.closest('.bx-pt-application').length", $s);
        $this->assertStringContainsString("window.matchMedia('(max-width: 1023.98px)').matches", $s);
        $this->assertStringContainsString("oToolbar.hasClass('bx-toolbar-up')", $s);
        $this->assertStringContainsString('return iToolbarHeight + iGap;', $s);

        // Sync helper updates options, handles both 80 -> 16 and 16 -> 80 via temporary stick-to-top, and respects reduced motion
        $this->assertStringContainsString('window.bx_sync_sticky_sidebar_offset = function(bAnimate)', $s);
        $this->assertStringContainsString("sidebarBehavior: 'stick-to-top'", $s);
        $this->assertStringContainsString("classList.add('bx-sticky-syncing')", $s);
        $this->assertStringContainsString("classList.remove('bx-sticky-syncing')", $s);
        $this->assertStringContainsString('bx_prefers_reduced_motion()', $s);
        $this->assertStringContainsString('oSidebar.onScroll()', $s);
        $this->assertStringContainsString("$(window).off('resize.bxStickyOffset').on('resize.bxStickyOffset'", $s);
    }
}
