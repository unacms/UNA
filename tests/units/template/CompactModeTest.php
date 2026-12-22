<?php

/**
 * Compact UI density toggle (Accessibility menu + data-density="compact")
 * and Timeline Full/Compact feed toggle exist and wire up cleanly.
 */
class CompactModeTest extends BxDolTestCase
{
    public function testAccessibilityMenuIncludesCompactModeSwitch()
    {
        $sHtml = BxTemplFunctions::getInstance()->getAccessibilityMenu('bx-test-a11y-density');
        $this->assertStringContainsString('data-bx-a11y-switch="density"', $sHtml);
        $this->assertStringContainsString(_t('_sys_txt_accessibility_density'), $sHtml);
    }

    public function testFunctionsJsAndTailwindWireDensityPreference()
    {
        $sJs = file_get_contents(BX_DIRECTORY_PATH_INC . 'js/functions.js');
        $sCss = file_get_contents(BX_DIRECTORY_PATH_BASE . 'css/tailwind.css');

        $this->assertStringContainsString("attr: 'data-density'", $sJs);
        $this->assertStringContainsString("key: 'bx-density'", $sJs);
        $this->assertStringContainsString('html[data-density="compact"]', $sCss);
    }

    public function testTimelineUsesFullCardsWhileCompactIsWorkInProgress()
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('bx_timeline module is not installed.');

        $this->assertSame('', BxDolModule::getInstance('bx_timeline')->_oTemplate->getDensityToggle());
        $sPlaceholder = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/timeline/template/block_async_timeline.html');
        $this->assertStringNotContainsString('bx-tl-feed-unit', $sPlaceholder);
    }

    public function testTimelineRetainsCompactFeedToggleAndStyles()
    {
        $sTpl = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/timeline/template/feed_density_toggle.html');
        $sBlockTpl = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/timeline/template/block_view.html');
        $sCss = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/timeline/template/css/view.css');
        $sJs = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/timeline/js/view.js');

        $this->assertStringContainsString('bx-menu-hor', $sTpl);
        $this->assertMatchesRegularExpression('/<ul [^>]*aria-label="__label_group__"[^>]*>/', $sTpl);
        $this->assertStringNotContainsString('role="group"', $sTpl);
        $this->assertSame(2, preg_match_all('/<li\s/', $sTpl));
        $this->assertStringContainsString('bx-stl-mil-sm', $sTpl);
        $this->assertStringContainsString('data-bx-tl-feed-density="compact"', $sTpl);
        $this->assertStringContainsString("bx_tl_set_feed_density('compact')", $sTpl);
        $this->assertStringContainsString('__density_toggle__', $sBlockTpl);
        $this->assertStringContainsString('.bx-tl-view-timeline.bx-tl-view-compact', $sCss);
        $this->assertStringContainsString('function bx_tl_set_feed_density', $sJs);
    }

    /** Compact hides media, attachments and link previews and clamps the text, in the module's and Artificer's styles. */
    public function testCompactFeedHidesMediaAndClampsText()
    {
        foreach (['boonex/timeline/template/css/view.css', 'boonex/artificer/data/template/bx_timeline/css/view.css'] as $sPath) {
            $sCss = str_replace("\r", '', file_get_contents(BX_DIRECTORY_PATH_MODULES . $sPath));
            $sContext = str_contains($sPath, 'artificer/') ? '\.bx-tl-item:not\(\.bx-tl-context-card\) ' : '';
            $this->assertMatchesRegularExpression('/\.bx-tl-view-compact ' . $sContext . '\.bx-tl-item-images,\n[^{]*\.bx-tl-view-compact \.bx-tl-item-attachments,\n[^{]*\.bx-tl-view-compact \.bx-tl-item-links,[^{]*\{\s*display: none !important;/', $sCss, $sPath);
            $this->assertMatchesRegularExpression('/\.bx-tl-view-compact \.bx-tl-item-text \.bx-tl-content > div:first-child \{[^}]*-webkit-line-clamp: 2;/', $sCss, $sPath);
        }
    }
}
