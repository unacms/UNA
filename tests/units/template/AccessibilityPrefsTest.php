<?php

/**
 * Accessibility preferences of a browser (the Accessibility menu in the footer and in "Your account"): Increase
 * contrast (System, On, Off) and Reduce motion (System, On). They are kept in localStorage like the theme and the
 * sounds level, set on <html> from <head> before the page is drawn, and the styles follow the attributes as they
 * follow the system's settings (InputRingParityTest, ReducedMotionTest).
 */
class AccessibilityPrefsTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(BX_DIRECTORY_PATH_ROOT . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testPreferencesAreKeptAndAppliedFromTheHead(): void
    {
        $s = self::read('inc/js/functions.js');

        $this->assertStringContainsString("contrast: {key: 'bx-contrast', attr: 'data-contrast', values: ['more', 'less']},", $s);
        $this->assertStringContainsString("motion: {key: 'bx-motion', attr: 'data-motion', values: ['reduce']}", $s);
        $this->assertMatchesRegularExpression('/\n\}\n\nbx_a11y_set_html\(\);\n/', $s, 'Applied as functions.js loads, in <head>, before the page is drawn.');
        $this->assertLessThan(strpos($s, "\nfunction bx_reduced_motion_sync()"), strpos($s, "\nbx_a11y_set_html();"), 'data-motion is on <html> before jQuery\'s animations read it.');

        // A choice applies at once: the attributes, jQuery's animations and the marks in the menus.
        $this->assertMatchesRegularExpression('/function bx_a11y_changed\(\)\n\{\n    bx_a11y_set_html\(\);\n    bx_reduced_motion_sync\(\);\n    bx_a11y_mark_switches\(\);\n\}/', $s);
    }

    public function testTheMenuOffersEachChoice(): void
    {
        $sMenu = BxTemplFunctions::getInstance()->getAccessibilityMenu('bx-test-accessibility');

        $this->assertStringContainsString('id="bx-test-accessibility"', $sMenu);
        foreach (['contrast' => ['system', 'more', 'less'], 'motion' => ['system', 'reduce']] as $sSetting => $aValues) {
            $this->assertStringContainsString('role="group" aria-labelledby="bx-test-accessibility-' . $sSetting . '-title"', $sMenu, 'Each setting names its options: "On" alone says nothing.');
            $this->assertStringContainsString('id="bx-test-accessibility-' . $sSetting . '-title"', $sMenu);
            $this->assertStringContainsString(_t('_sys_txt_accessibility_' . $sSetting), $sMenu);

            foreach ($aValues as $sValue) {
                $this->assertStringContainsString('data-bx-a11y-option="' . $sSetting . ':' . $sValue . '"', $sMenu, 'bx_a11y_mark_switches marks the visitor\'s choice by this attribute.');
                $this->assertStringContainsString("bx_a11y_set('" . $sSetting . "', '" . $sValue . "');", $sMenu);
            }
        }

        $this->assertSame(0, substr_count($sMenu, 'data-bx-a11y-option="motion:less"'), 'Reduce motion has no Off: without it the system decides.');
        foreach (['_sys_txt_accessibility_system', '_sys_txt_accessibility_on', '_sys_txt_accessibility_off'] as $sKey)
            $this->assertNotSame($sKey, _t($sKey), $sKey . ' is installed.');
    }

    public function testFooterAndYourAccountOpenTheMenu(): void
    {
        $this->assertContains('accessibility', BxBaseMenuFooter::TOOLS, 'A tool, on the right, not one of the apps\' footer links.');

        $aItems = [];
        foreach (BxDolMenu::getObjectInstance('sys_footer')->getMenuItems() as $aItem)
            $aItems[$aItem['name']] = $aItem;
        if (!isset($aItems['accessibility']))
            $this->markTestSkipped('The site has not run the accessibility migration.');

        $this->assertStringContainsString('aria-haspopup="menu"', $aItems['accessibility']['attrs'], 'Styled and announced as the other switchers.');
        $this->assertStringContainsString('id="' . BxBaseMenuFooter::POPUP_ACCESSIBILITY . '"', BxDolMenu::getObjectInstance('sys_footer')->getSwitcherPopups());

        $sSql = self::read('install/sql/system.sql');
        $this->assertStringContainsString("('sys_account_preferences', 'system', 'accessibility', '_sys_menu_item_title_system_accessibility', '_sys_menu_item_title_accessibility', 'javascript:void(0);', 'bx_menu_popup_inline(''#" . BxBaseMenuAccountPreferences::POPUP_ACCESSIBILITY . "'', this, {pointer: {flip: true}});',", $sSql);
    }
}
