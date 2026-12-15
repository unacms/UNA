<?php

/**
 * Wave 4.5 Live Verification Fixes regression tests:
 * - Unlayered dynamic menu/popup/category/horizontal-chip selectors survive Tailwind CSS 3 purging
 *   and are present in compiled scripts/tailwind.max.css.
 * - Single-layer hover, active, and counter pill rendering (no stacked fills, no square
 *   .bx-def-color-bg-active boxes behind rounded rows, no doubled counter pills).
 * - Account popup profile switcher avatar sizing and 8px text-column alignment.
 * - NEO Create popup trigger hygiene, active category/menu matching, single-layer sliding highlight,
 *   and scrollable Messenger filter pills.
 */
class Wave45LiveVerificationTest extends \PHPUnit\Framework\TestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testAlbumSlideLinksHaveNamesAndFollowTheVisibleSlide(): void
    {
        $sTemplate = self::read('modules/boonex/albums/classes/BxAlbumsTemplate.php');
        $this->assertStringContainsString("if (\$sMediaLabel === '')", $sTemplate);
        $this->assertStringContainsString("bx_html_attribute(\$sMediaLabel)", $sTemplate);
        $this->assertStringContainsString('alt="__title_attr__"', self::read('modules/boonex/albums/template/unit.html'));

        $sScript = self::read('modules/boonex/albums/js/main.js');
        $this->assertStringContainsString("oLink.getAttribute('aria-hidden') === 'true'", $sScript);
        $this->assertStringContainsString("oLink.setAttribute('tabindex', '-1')", $sScript);
        $this->assertStringContainsString("oLink.removeAttribute('tabindex')", $sScript);
        $this->assertStringContainsString("deactivate: function()", $sScript);
    }

    public function testPublicPopupAndForumControls(): void
    {
        $sPopup = self::read('modules/boonex/artificer/data/template/system/popup_box.html');
        $this->assertStringContainsString('<button type="button" class="bx-popup-element-close ', $sPopup);
        $this->assertStringContainsString('aria-label="<bx_text_attribute:_sys_close />"', $sPopup);
        $this->assertStringNotContainsString('javascript:void', $sPopup);

        $sCss = self::read('template/css/tailwind.css');
        $this->assertMatchesRegularExpression(
            '/bx-menu-object-bx_forum_categories_hor > li\.bx-menu-item \.bx-menu-addon-cnt\s*\{[^}]*text-gray-800 dark:text-gray-100;/',
            $sCss
        );
    }

    public function testDynamicMenuAndCategorySelectorsLiveOutsideLayerComponents(): void
    {
        $sCss = self::read('template/css/tailwind.css');

        $iLayerStart = strpos($sCss, '@layer components {');
        $iSelect2 = strpos($sCss, '/* Select2 dark/light styles */');
        $this->assertNotFalse($iLayerStart);
        $this->assertNotFalse($iSelect2);

        // Find the closing brace of `@layer components` immediately before the unlayered section.
        $iUnlayeredMarker = strpos($sCss, 'Dynamic menu, popup, category, horizontal chip, and trigger open-state rules live outside @layer components');
        $this->assertNotFalse($iUnlayeredMarker, 'tailwind.css documents the unlayered dynamic menu section.');
        $this->assertGreaterThan($iLayerStart, $iUnlayeredMarker);
        $this->assertLessThan($iSelect2, $iUnlayeredMarker);

        $sUnlayered = substr($sCss, $iUnlayeredMarker, $iSelect2 - $iUnlayeredMarker);

        foreach ([
            'bx-menu-floating-blocks-wide',
            'bx-menu-item-logout',
            'bx-menu-vertical-more-less',
            'bx-menu-profile-followings',
            'bx-menu-pf-subitems',
            'bx-category-list',
            'bx-ads-categories',
            'bx-menu-object-bx_forum_categories_hor',
            'bx-menu-highlight-list',
            '#bx-sliding-menu-account',
            'sys-profile-switch-row',
            'bx-def-color-bg-active',
            'bx-menu-addon:has(> .bx-menu-addon-cnt)',
        ] as $sSelector) {
            $this->assertStringContainsString($sSelector, $sUnlayered, $sSelector . ' must live outside @layer components so Tailwind 3 never purges it.');
        }
    }

    public function testCompiledTailwindMaxCssContainsAllDynamicMenuAndCategorySelectors(): void
    {
        $sPath = __DIR__ . '/../../../../scripts/tailwind.max.css';
        $rFile = fopen($sPath, 'rb');
        if ($rFile === false)
            self::fail('scripts/tailwind.max.css is not readable.');

        $aPending = array_fill_keys([
            'bx-menu-floating-blocks-wide',
            'bx-menu-item-logout',
            'bx-menu-item-switch-profile',
            'bx-menu-vertical-more-less',
            'bx-menu-profile-followings',
            'bx-menu-pf-subitems',
            'bx-category-list',
            'bx-ads-categories',
            'bx-menu-object-bx_forum_categories_hor',
            'bx-menu-highlight-list',
            'sys-profile-switch-row',
            'bx-def-color-bg-active',
            '.bx-menu-addon:not([class~=hidden])',
            '.bx-menu-addon[class~=hidden]{display:none}',
        ], true);

        $sTail = '';
        try {
            while (!feof($rFile) && !empty($aPending)) {
                $sChunk = fread($rFile, 65536);
                if ($sChunk === false || $sChunk === '')
                    break;

                $sWindow = $sTail . $sChunk;
                foreach (array_keys($aPending) as $sSelector) {
                    if (strpos($sWindow, $sSelector) !== false)
                        unset($aPending[$sSelector]);
                }

                $sTail = strlen($sWindow) > 256 ? substr($sWindow, -256) : $sWindow;
            }
        } finally {
            fclose($rFile);
        }

        $this->assertSame([], array_keys($aPending), 'scripts/tailwind.max.css is missing compiled rules for: ' . implode(', ', array_keys($aPending)));

        // Regression guard: Tailwind v3 must not expand `.hidden` inside `:not(...)` into unrelated `@apply hidden` selectors.
        $sCompiled = self::read('scripts/tailwind.max.css');
        $this->assertStringNotContainsString('.bx-menu-addon:not(.bx-std', $sCompiled);
        $this->assertStringNotContainsString('.bx-menu-addon:not(body:not', $sCompiled);
    }

    public function testUnaSingleLayerActiveHoverCounterPillsAndAccountSwitcherAlignment(): void
    {
        $sCss = self::read('template/css/tailwind.css');
        $sMenuCss = self::read('modules/boonex/artificer/data/template/system/css/menu.css');
        $sJs = self::read('inc/js/functions.js');

        // 1. No stacked 2-layer hover fill when .bx-menu-highlight-list is active on popups or block menus.
        $this->assertStringContainsString(':not(.bx-menu-list-desc-cards):not(.bx-menu-highlight-list) > li:not(.bx-menu-tab-active)', $sCss);
        $this->assertStringContainsString('ul.bx-menu-highlight-list > li.bx-stl-mil-hover:not(.bx-menu-tab-active):not(.bx-menu-item-active):not(.bx-menu-item-logout):is(:hover, :active)', $sCss);
        $this->assertStringContainsString('ul.bx-menu-vertical-more-less:not(.bx-menu-highlight-list)', $sCss);

        // 2. No double active fill or square .bx-def-color-bg-active box behind rounded inner rows.
        $this->assertStringContainsString('.bx-db-content > ul.bx-menu-ver:not(.bx-menu-vertical-more-less):not(.bx-menu-profile-followings):not(.bx-menu-pf-subitems) > li:is(.bx-menu-tab-active, .bx-menu-item-active)', $sCss);
        $this->assertStringContainsString('ul.bx-menu-vertical-more-less > li:is(.bx-menu-tab-active, .bx-menu-item-active, .bx-def-color-bg-active)', $sCss);
        $this->assertStringContainsString('ul.bx-menu-vertical-more-less > li.bx-def-color-bg-active', $sMenuCss);

        // 3. No doubled counter pill wrappers when .bx-menu-addon contains .bx-menu-addon-cnt.
        $this->assertStringContainsString('.bx-artificer .bx-menu-addon:has(> .bx-menu-addon-cnt)', $sCss);

        // 4. Every profile switcher avatar in #bx-sliding-menu-account is 32x32 with 8px gap.
        $this->assertStringContainsString('#bx-sliding-menu-account .sys-profile-switch-row .bx-def-thumb-size', $sCss);
        $this->assertStringContainsString('#bx-sliding-menu-account .sys-profile-switch-row .bx-def-unit-info', $sCss);
        $this->assertStringContainsString('ltr:ml-2 rtl:mr-2', $sCss);
        $this->assertStringContainsString('#bx-sliding-menu-account .bx-menu-account-popup-profile-switcher .sys-profile-switch-row', $sMenuCss);

        // 5. bx_menu_popup_inline guards non-object options and bx_menu_highlight_blocks re-attaches on HTMX swaps.
        $this->assertStringContainsString("var options = (options && typeof options === 'object') ? options : {};", $sJs);
        $this->assertStringContainsString("$(document).on('htmx:afterSwap htmx:afterSettle'", $sJs);
        $this->assertStringContainsString('ul.bx-menu-object-bx_forum_categories', $sJs);
    }

    public function testNeoFixesForCreateTriggerCategoriesHighlightAndMessengerPills(): void
    {
        $sTooltip = self::read('neo/packages/app/ui/atoms/tooltip.web.tsx');
        $sPopup = self::read('neo/packages/app/ui/atoms/dropdown-popup.tsx');
        $sMenuAdd = self::read('neo/packages/app/components/nav/menu-add.js');
        $sCatList = self::read('neo/packages/app/components/elements/categories-list.js');
        $sMenu = self::read('neo/packages/app/components/elements/menu.js');
        $sMenuHor = self::read('neo/packages/app/components/elements/menu-horizontal.tsx');
        $sHighlight = self::read('neo/packages/app/ui/atoms/menu-highlight.web.ts');
        $sWebCss = self::read('neo/packages/app/design/styles/global.web.css');
        $sChatHeaders = self::read('neo/packages/app/components/elements/chat/parts/headers.tsx');
        $sElementsTheme = self::read('neo/packages/app/settings/theme/elements.js');

        $this->assertStringContainsString('onPointerDown: hideTooltip', $sTooltip);
        $this->assertStringContainsString('onClick: hideTooltip', $sTooltip);
        $this->assertStringContainsString("const toggleTrigger = () => handleToggle(!isRealOpen);", $sPopup);
        $this->assertStringContainsString("accessibilityLabel: createLabel", $sMenuAdd);

        $this->assertStringContainsString('buildMenuCurrentUrl', $sCatList);
        $this->assertStringContainsString('buildMenuCurrentUrl', $sMenu);
        $this->assertStringContainsString('isMenuItemActive', $sMenu);
        $this->assertStringContainsString('buildMenuCurrentUrl', $sMenuHor);
        $this->assertStringContainsString('isMenuItemActive', $sMenuHor);

        $this->assertStringContainsString("start.closest<HTMLElement>('.group')", $sHighlight);
        $this->assertStringContainsString('[aria-current="page"], [aria-checked="true"]', $sHighlight);
        $this->assertStringContainsString('.neo-menu-highlight .neo-btn.group:not(.bg-accent):not(.neo-menu-current):not(.neo-menu-destructive):is(:hover, :active)', $sWebCss);
        $this->assertStringContainsString(':is(.dark, [data-theme="dark"]) .neo-menu-current:not(.bg-accent):is(:hover, :active)', $sWebCss);
        $this->assertStringContainsString('.neo-menu-current.bg-accent:is(:hover, :active)', $sWebCss);
        $this->assertStringContainsString('neo-menu-current bg-accent-200/60 dark:bg-accent-900/60 web:hover:bg-accent-200/60', $sElementsTheme);

        $this->assertStringContainsString('<ScrollView', $sChatHeaders);
        $this->assertStringContainsString('p-1 -m-1 shrink-0', $sChatHeaders);
        $this->assertStringContainsString('flex-nowrap shrink-0', $sChatHeaders);
        $this->assertStringContainsString("classNames={{ root: 'shrink-0' }}", $sChatHeaders);

        // Wave 4.6: Messenger active highlight reset, NEO soft dark-mode active accents, explicit item.selected/active, and container-adaptive dashboard grid.
        $sMessengerJs = self::read('modules/boonex/messenger/js/messenger.js');
        $sSettingsMenu = self::read('neo/packages/app/components/elements/settings-menu.tsx');
        $sConvoItem = self::read('neo/packages/app/components/elements/chat/parts/convos-list-item.tsx');
        $sMenuAccount = self::read('neo/packages/app/components/nav/menu-account.js');
        $sSidebarRows = self::read('neo/packages/app/ui/molecules/sidebar/app-sidebar-rows.tsx');
        $sDashboard = self::read('neo/packages/app/components/elements/dashboard-stat.js');

        $this->assertStringContainsString("$('#bx-messenger-menu-block .bx-menu-highlight-list').removeClass('bx-menu-highlight-on');", $sMessengerJs);
        $this->assertStringContainsString("bg-accent-200/60 dark:bg-accent-900/60", $sSettingsMenu);
        $this->assertStringContainsString("bg-accent-200/60 dark:bg-accent-900/60 neo-menu-current", $sConvoItem);
        $this->assertStringContainsString("neo-menu-current bg-accent-200/60 dark:bg-accent-900/60 text-accent-foreground border-primary/35", $sMenuHor);
        $this->assertStringContainsString("bg-accent-200/60 dark:bg-accent-900/60", $sMenuAccount);
        $this->assertStringContainsString("bg-accent-200/60 dark:bg-accent-900/60 neo-menu-current", $sSidebarRows);
        $this->assertStringContainsString('Boolean(item?.selected || item?.active)', $sMenu);
        $this->assertStringContainsString('Boolean(item?.selected || item?.active)', $sMenuHor);
        $this->assertStringContainsString('web:grid-cols-[repeat(auto-fit,minmax(160px,1fr))]', $sDashboard);
    }
}
