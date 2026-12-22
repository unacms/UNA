<?php

/**
 * Artificer's account menu is a popup under the member's avatar (sys_account_popup, menu_account_popup.html), as the
 * apps have it, not a sidebar across the page: the footer prints the popup, the avatar's button opens it, and the
 * sidebar's template, styles and script branch are gone, with a way in for callers that still ask for the sidebar.
 */
class AccountMenuPopupTest extends BxDolTestCase
{
    const DIR = 'modules/boonex/artificer/data/template/system/';

    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testTheFooterPrintsThePopupForMembers(): void
    {
        $s = self::read(self::DIR . 'scripts/BxTemplFunctions.php');

        $this->assertMatchesRegularExpression('/if\(isLogged\(\)\) \{\s*\$sContent \.= \$this->_oTemplate->getMenu\(\'sys_add_content\'\);\s*\$sContent \.= \$this->_oTemplate->getMenu\(\'sys_account_popup\'\);/', $s);
        $this->assertStringNotContainsString('getInjFooterSidebarAccount', $s);
        $this->assertFileDoesNotExist(__DIR__ . '/../../../' . self::DIR . 'sidebar_account.html');
    }

    public function testTheAvatarsButtonOpensThePopup(): void
    {
        $s = self::read(self::DIR . 'scripts/BxTemplMenuToolbar.php');

        $this->assertStringContainsString("oBxArtificerUtils.getAccountMenu('#bx-sliding-menu-account', this);", $s);
        $this->assertStringContainsString('aria-haspopup="true" aria-expanded="false" aria-controls="bx-sliding-menu-account"', $s);
        $this->assertStringNotContainsString('bx-sidebar-account', $s);

        $this->assertStringContainsString('id="bx-sliding-menu-account" class="bx-popup-wrapper', self::read(self::DIR . 'menu_account_popup.html'));
    }

    public function testThePopupOpensAtTheHeadersEndAndClosesTheOthers(): void
    {
        $s = self::read('modules/boonex/artificer/js/utils.js');

        $this->assertMatchesRegularExpression('/getAccountMenu = function\(sMenu, e, oPointer\) \{\s*\$\(\'\.bx-popup-applied:visible\'\)\.not\(sMenu\)\.dolPopupHide\(\);\s*\/\/[^\n]*\n\s*bx_menu_popup_inline\(sMenu, e, \{pointer: \$\.extend\(\{align: \'right\'\}, oPointer \|\| \{\}\)\}\);/', $s);
        $this->assertStringNotContainsString("var sSidebar = 'account';", $s);
    }

    public function testTheSidebarCodeHasNoAccountBranchButAnswersOldCallers(): void
    {
        $s = self::read(self::DIR . '_header_js_custom.html');

        $this->assertStringContainsString("var aSidebars = ['site'];", $s);
        $this->assertMatchesRegularExpression('/function bx_sidebar_toggle\(sType\) \{\s*if\(sType == \'account\'\)\s*return bx_sidebar_account_menu\(\);/', $s);
        $this->assertMatchesRegularExpression('/function bx_sidebar_account_menu\(\) \{.*?oBxArtificerUtils\.getAccountMenu\(\'#bx-sliding-menu-account\', oAccount\);/s', $s);

        $this->assertStringContainsString("oBxArtificerUtils.getAccountMenu('#bx-sliding-menu-account'", self::read('modules/boonex/nexus/template/js.html'));
    }

    public function testTheSidebarsStylesAreGoneAndThePopupHasItsOwn(): void
    {
        $this->assertStringNotContainsString('bx-sidebar-account', self::read(self::DIR . 'css/menu-sidebar.css'));

        $s = self::read(self::DIR . 'css/menu.css');
        $this->assertMatchesRegularExpression('/#bx-sliding-menu-account \.bx-popup-content \{\s*width: 18rem;/', $s);
        $this->assertMatchesRegularExpression('/#bx-sliding-menu-account \.bx-menu-account-popup > \.bx-menu-account-popup-profile-notifications \{[^}]*overflow-y: auto;/', $s, 'A menu taller than the window scrolls its rows.');
    }

    public function testOptionAProfileSwitcherManageButtonAndCompactFooter(): void
    {
        // Dedicated popup profile switch row template leaves standalone profile_switch_row.html intact.
        $sSwitchRow = self::read('template/map_profile_switch_row.html');
        $this->assertStringContainsString('bx-map-switch-row', $sSwitchRow);
        $this->assertStringContainsString('refresh-ccw-dot', $sSwitchRow);
        $this->assertStringContainsString('bx-map-switch-tip', $sSwitchRow);
        $this->assertStringContainsString('role="tooltip"', $sSwitchRow);
        $this->assertStringContainsString('aria-label="__tooltip_attr__"', $sSwitchRow);

        $sStandaloneRow = self::read('template/profile_switch_row.html');
        $this->assertStringContainsString('sys-profile-switch-row', $sStandaloneRow);
        $this->assertStringContainsString('__button_title__', $sStandaloneRow);

        // Switcher block includes inset separators and "Manage profiles" button excluded from the hover glider.
        $sSwitchCnt = self::read('template/menu_account_switch_profile.html');
        $this->assertStringContainsString('bx-map-sep bx-menu-no-highlight', $sSwitchCnt);
        $this->assertStringContainsString('bx-map-manage-wrap bx-menu-no-highlight', $sSwitchCnt);
        $this->assertStringContainsString('circle-user-round', $sSwitchCnt);
        $this->assertStringContainsString('_sys_txt_manage_profiles', $sSwitchCnt);

        // Compact switcher service lists every other profile (the list scrolls) and uses the new language key.
        $sService = self::read('template/scripts/BxBaseServiceProfiles.php');
        $this->assertStringContainsString('function serviceAccountProfileSwitcherCompact', $sService);
        $this->assertStringContainsString('_sys_txt_switch_to_profile', $sService);
        $this->assertStringContainsString("parseHtmlByName('map_profile_switch_row.html'", $sService);

        $sNotifMenu = self::read('template/scripts/BxBaseMenuAccountNotifications.php');
        $this->assertStringContainsString("'account_profile_switcher_compact', [false, \$iProfileId, 0]", $sNotifMenu);

        // Notifications template uses inset separator instead of edge-to-edge <hr class="bx-def-hr" />.
        $sNotifTmpl = self::read('template/map_profile_notifications.html');
        $this->assertStringNotContainsString('bx-def-hr', $sNotifTmpl);
        $this->assertStringContainsString('bx-map-sep', $sNotifTmpl);

        // Account popup footer uses BxBaseMenuFooter::getCodeCompact() so popup IDs are never duplicated.
        $sPopupPhp = self::read('template/scripts/BxBaseMenuAccountPopup.php');
        $this->assertStringContainsString("BxDolMenu::getObjectInstance('sys_footer')", $sPopupPhp);
        $this->assertStringContainsString('getCodeCompact()', $sPopupPhp);
        $this->assertStringContainsString("parseHtmlByName('map_profile_footer.html'", $sPopupPhp);

        $sFooterPhp = self::read('template/scripts/BxBaseMenuFooter.php');
        $this->assertMatchesRegularExpression('/public function getCodeCompact\s*\(\)/', $sFooterPhp);

        // Highlight glider skips .bx-menu-no-highlight and supports .bx-map-switch-row.
        $sJs = self::read('inc/js/functions.js');
        $this->assertStringContainsString('.bx-menu-no-highlight', $sJs);
        $this->assertStringContainsString(".closest('.bx-map-switch-row')", $sJs);

        // Compiled tailwind.max.css carries the Option A selectors.
        $sTailwind = self::read('template/css/tailwind.css');
        foreach (['.bx-map-sep', '.bx-map-switch-row', '.bx-map-switch-tip', '.bx-map-manage-btn', '.bx-map-footer-cnt'] as $sSel)
            $this->assertStringContainsString($sSel, $sTailwind);
    }

    public function testASwitcherInThePopupOpensItsMenuAtItself(): void
    {
        // The footer's language and Design items in the account menu open their menus at themselves: the account
        // menu stays open under them, or the item would be gone and the menu placed at the window's corner.
        $sJs = self::read('inc/js/functions.js');
        $this->assertMatchesRegularExpression("/\\\$\\(this\\)\\.off\\('click\\.bx-popup-menu'\\);\\s*(\\/\\/[^\\n]*\\n\\s*)*if\\(\\\$\\(this\\)\\.is\\('\\[aria-haspopup\\]'\\)\\)\\s*return;/", $sJs);
        // Focus moving into another popup keeps the menu open only while one of its own items has its menu open.
        $this->assertStringContainsString("if(\$(oTarget).closest('.bx-popup-applied').length && oPopup.find('[aria-haspopup][aria-expanded=\"true\"]').length)", $sJs);
        // ...so a switcher marks its item expanded before dolPopup focuses the switcher's first item (before onShow)
        $this->assertMatchesRegularExpression("/aExpanded\\.onBeforeShow = function\\(oPopup\\) \\{\\s*if\\(bExpanded\\)\\s*\\\$\\(e\\)\\.attr\\('aria-expanded', 'true'\\);/", $sJs);
        // as do the inline switchers (Theme, Sounds, Edit mode, Accessibility)
        $this->assertMatchesRegularExpression("/aBeforeShow\\.onBeforeShow = function\\(oPopup\\) \\{\\s*if\\(bExpanded\\)\\s*\\\$\\(e\\)\\.attr\\('aria-expanded', 'true'\\);/", $sJs);
        $sPopup = self::read('inc/js/jquery.dolPopup.js');
        $this->assertLessThan(strpos($sPopup, '$(aFocusable[0]).focus();'), strpos($sPopup, 'o.onBeforeShow($el);'));

        $sFooter = self::read('template/scripts/BxBaseMenuFooter.php');
        $this->assertMatchesRegularExpression("/case 'switch_template':.*?\\\$aItems\\[\\\$iKey\\]\\['attrs'\\] \\.= ' aria-haspopup=\"menu\" aria-expanded=\"false\"';\\s*break;/s", $sFooter);
    }

    public function testNeoAccountDropdownOptionAParity(): void
    {
        $sMenuAccount = self::read('neo/packages/app/components/nav/menu-account.js');
        $this->assertStringContainsString('popupWidth={288}', $sMenuAccount);
        $this->assertStringContainsString('RefreshCcwDot', $sMenuAccount);
        $this->assertStringContainsString("t('Manage profiles')", $sMenuAccount);
        $this->assertStringContainsString("t('Switch to {{name}}'", $sMenuAccount);
        $this->assertStringContainsString('neo-menu-no-highlight', $sMenuAccount);
        $this->assertStringContainsString('<Tooltip content={switchLabel} side="top" className="w-full">', $sMenuAccount);
        $this->assertStringNotContainsString('RadioButton', $sMenuAccount);
        $this->assertStringNotContainsString('max-w-64', $sMenuAccount);

        $sHighlight = self::read('neo/packages/app/ui/atoms/menu-highlight.web.ts');
        $this->assertStringContainsString('.neo-menu-no-highlight', $sHighlight);
        $this->assertStringContainsString("start.closest('.neo-menu-no-highlight')", $sHighlight);

        $sWebCss = self::read('neo/packages/app/design/styles/global.web.css');
        $this->assertStringContainsString('.neo-map-switch-icon', $sWebCss);
        $this->assertStringContainsString(':not(.neo-menu-no-highlight)', $sWebCss);

        foreach (['de', 'es', 'fr', 'ru'] as $sLang) {
            $sJson = self::read('neo/packages/app/default/translations/' . $sLang . '.json');
            $this->assertStringContainsString('"Manage profiles":', $sJson, $sLang);
            $this->assertStringContainsString('"Switch to {{name}}":', $sJson, $sLang);
            $this->assertStringContainsString('"See all profiles":', $sJson, $sLang);
        }
    }
}
