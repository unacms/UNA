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

    public function testTimelineIncludesCompactFeedToggleAndStyles()
    {
        $sTpl = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/timeline/template/feed_density_toggle.html');
        $sBlockTpl = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/timeline/template/block_view.html');
        $sCss = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/timeline/template/css/view.css');
        $sJs = file_get_contents(BX_DIRECTORY_PATH_MODULES . 'boonex/timeline/js/view.js');

        $this->assertStringContainsString('bx-menu-hor', $sTpl);
        $this->assertStringContainsString('bx-stl-mil-sm', $sTpl);
        $this->assertStringContainsString('data-bx-tl-feed-density="compact"', $sTpl);
        $this->assertStringContainsString("bx_tl_set_feed_density('compact')", $sTpl);
        $this->assertStringContainsString('__density_toggle__', $sBlockTpl);
        $this->assertStringContainsString('.bx-tl-view-timeline.bx-tl-view-compact', $sCss);
        $this->assertStringContainsString('function bx_tl_set_feed_density', $sJs);
    }
}
