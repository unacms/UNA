<?php

/**
 * Accessibility preferences of a browser (the Accessibility menu in the footer and in "Your account"): contrast,
 * motion, text size and density, each an on/off switch. A switch starts at what the browser asks for (prefers-contrast,
 * prefers-reduced-motion); turning it saves the choice (more/less, reduce/full) in localStorage like the theme and the
 * sounds level. The choice is set on <html> from <head> before the page is drawn, and the styles follow the
 * attributes as they follow the system's settings (InputRingParityTest, ReducedMotionTest).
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
        $this->assertStringContainsString("motion: {key: 'bx-motion', attr: 'data-motion', values: ['reduce', 'full']},", $s);
        $this->assertStringContainsString("text: {key: 'bx-text-size', attr: 'data-text-size', values: ['large', 'default']}", $s);
        $this->assertStringContainsString("density: {key: 'bx-density', attr: 'data-density', values: ['compact', 'default']}", $s);
        $this->assertMatchesRegularExpression('/\n\}\n\nbx_a11y_set_html\(\);\n/', $s, 'Applied as functions.js loads, in <head>, before the page is drawn.');
        $this->assertLessThan(strpos($s, "\nfunction bx_reduced_motion_sync()"), strpos($s, "\nbx_a11y_set_html();"), 'data-motion is on <html> before jQuery\'s animations read it.');

        // A choice applies at once: the attributes, jQuery's animations and the marks in the menus.
        $this->assertMatchesRegularExpression('/function bx_a11y_changed\(\)\n\{\n    bx_a11y_set_html\(\);\n    bx_reduced_motion_sync\(\);\n    bx_a11y_mark_switches\(\);\n\}/', $s);
    }

    public function testLargerTextScalesBothSiteStylesheetsAndKeepsStudioSeparate(): void
    {
        foreach (['template/css/common.css', 'modules/boonex/artificer/data/template/system/css/common.css'] as $sFile) {
            $sCss = self::read($sFile);
            $this->assertStringContainsString('html[data-text-size="large"]:has(> body:not(.bx-std))', $sCss);
            $this->assertStringContainsString('font-size: var(--bx-accessibility-text-size, 125%)', $sCss);
        }
        $sScript = self::read('inc/js/functions.js');
        $this->assertStringContainsString("bx_a11y_set(sName, bOn ? 'large' : 'default');", $sScript);
        $this->assertStringContainsString("triggerHandler('resize.popupPointer')", $sScript);
    }

    public function testTheMenuHasASwitchForEachSetting(): void
    {
        $sMenu = BxTemplFunctions::getInstance()->getAccessibilityMenu('bx-test-accessibility');

        $this->assertStringContainsString('id="bx-test-accessibility"', $sMenu);
        foreach (['contrast' => 'contrast', 'motion' => 'activity', 'density' => 'rows-3', 'text' => 'a-large-small'] as $sSetting => $sIcon) {
            $sTitle = _t('_sys_txt_accessibility_' . $sSetting);
            $this->assertNotSame('_sys_txt_accessibility_' . $sSetting, $sTitle, 'The title is installed.');
            $this->assertStringContainsString('data-bx-a11y-switch="' . $sSetting . '"', $sMenu, 'bx_a11y_mark_switches and bx_a11y_toggle find the row by this attribute.');
            $this->assertStringContainsString($sTitle, $sMenu);
            $this->assertStringContainsString($sIcon, $sMenu);
        }

        // The standard switch, named by its row's title; script sets it from the browser's setting or the saved choice.
        $this->assertSame(4, substr_count($sMenu, 'role="switch"'));
        $this->assertSame(4, substr_count($sMenu, 'bx-switcher-cont bx-a11y-switch off'));
        $this->assertSame(4, substr_count($sMenu, 'bx-switch-small bx-switch-auto'));
        $this->assertSame(4, substr_count($sMenu, 'class="bx-switch-track"'));
        $this->assertSame(4, substr_count($sMenu, '<button class="bx-switch-row group" type="button" role="switch"'));
        $this->assertStringNotContainsString('data-bx-a11y-option', $sMenu, 'No System/On/Off options any more.');

        $s = self::read('inc/js/functions.js');
        $this->assertStringContainsString("document.addEventListener('click', function(oEvent) {\n    var oSwitch = oEvent.target.closest?.('[data-bx-a11y-switch] [role=\"switch\"]');", $s, 'Turned in the capture phase, so the forms\' switcher handler can\'t swallow the click, wherever the menu came from.');
        $this->assertStringContainsString("bx_a11y_toggle(oSwitch.closest('[data-bx-a11y-switch]').dataset.bxA11ySwitch);", $s);
        $this->assertStringContainsString("bx_a11y_set(sName, bOn ? 'more' : 'less');", $s, 'Turning Increase contrast saves either way, so it no longer follows the browser.');
        $this->assertStringContainsString("bx_a11y_set(sName, bOn ? 'reduce' : 'full');", $s, 'Turning Reduce motion off saves full: the site moves although the system asks for less.');
    }

    public function testSwitchStyleUsesTheMenuButtonStyleAndOnlyKnownClasses(): void
    {
        $oFunctions = BxTemplFunctions::getInstance();
        foreach (['glass' => 'glass', 'regular' => 'plain', 'plain' => 'plain', '' => 'auto', 'unsupported' => 'auto'] as $sStyle => $sClass) {
            $sMenu = $oFunctions->getAccessibilityMenu('bx-test-switch-style', $sStyle);
            $this->assertSame(4, substr_count($sMenu, 'bx-switch-small bx-switch-' . $sClass));
        }
    }

    public function testFormSwitchesKeepTheirCheckboxAndState(): void
    {
        $aForm = ['form_attrs' => ['id' => 'bx-test-switch'], 'params' => [], 'inputs' => []];
        $oForm = new BxTemplFormView($aForm);
        $aInput = ['type' => 'switcher', 'name' => 'preference', 'value' => 1, 'checked' => true, 'attrs' => ['aria-label' => 'Preference']];
        $s = $oForm->genInputSwitcher($aInput);
        $this->assertStringContainsString('bx-switcher-cont on bx-switch-auto', $s);
        $this->assertStringContainsString('aria-checked="true"', $s);
        $this->assertStringContainsString('aria-label="Preference"', $s);
        $this->assertStringContainsString('type="checkbox"', $s);
        $this->assertStringNotContainsString('bx-switch-small', $s);
        $aInput['checked'] = false;
        $aInput['size'] = 'small';
        $aInput['attrs']['disabled'] = 'disabled';
        $aInput['button_style'] = 'glass';
        $s = $oForm->genInputSwitcher($aInput);
        $this->assertStringContainsString('bx-switcher-cont off bx-switch-small bx-switch-glass', $s);
        $this->assertStringContainsString('aria-checked="false"', $s);
        $this->assertMatchesRegularExpression('/<button [^>]* disabled/', $s);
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
