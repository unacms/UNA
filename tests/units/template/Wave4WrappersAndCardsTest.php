<?php

/**
 * Wave 4 UI consolidation parity checks across UNA PHP/Artificer and NEO:
 * - Shadow-only crisp 1px inset + tight diffused drop wrappers (blocks, cards, popups, modals)
 * - Windows High Contrast forced-colors outline and Increase Contrast surface edges
 * - Scaled card radii & subtle inset media outlines
 * - Design box 1 / 3 header padding preservation
 * - Canonical forum gallery card, showcase cards, and NEO contrast/concentricity fixes
 */
class Wave4WrappersAndCardsTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testShadowOnlyWrappersAndModalDarkHairlineParity(): void
    {
        $sSmooth = self::read('tailwind.smooth-shadow.js');
        $sUnaCss = self::read('template/css/tailwind.css');
        $sNeoTheme = self::read('neo/packages/app/design/styles/theme.css');
        $sNeoWeb = self::read('neo/packages/app/design/styles/global.web.css');
        $sNeoElements = self::read('neo/packages/app/settings/theme/elements.js');

        $sCardLight = 'inset 0 0 0 1px rgb(255 255 255 / 0.85), 0 0 0 1px var(--tw-shadow-color, rgb(0 0 0 / 0.06)), 0 1px 2px -1px rgb(0 0 0 / 0.06), 0 2px 4px 0 rgb(0 0 0 / 0.04)';
        $sCardDark = 'inset 0 0 0 1px rgb(255 255 255 / 0.085), 0 1px 3px -1px rgb(0 0 0 / 0.50), 0 3px 8px -1px rgb(0 0 0 / 0.38)';
        $sPopoverLight = '0 0 0 1px rgb(0 0 0 / 0.06), 0 4px 6px -2px rgb(0 0 0 / 0.05), 0 12px 24px -4px rgb(0 0 0 / 0.10)';
        $sPopoverDark = 'inset 0 0 0 1px rgb(255 255 255 / 0.10), 0 4px 8px -2px rgb(0 0 0 / 0.45), 0 12px 24px -4px rgb(0 0 0 / 0.55)';
        $sModalLight = '0 0 0 1px rgb(0 0 0 / 0.06), 0 8px 16px -4px rgb(0 0 0 / 0.08), 0 24px 48px -12px rgb(0 0 0 / 0.22)';
        $sModalDark = 'inset 0 0 0 1px rgb(255 255 255 / 0.10), 0 12px 24px -6px rgb(0 0 0 / 0.55), 0 24px 48px -12px rgb(0 0 0 / 0.65)';

        // UNA shadows
        $this->assertStringContainsString($sCardLight, $sUnaCss);
        $this->assertStringContainsString($sCardDark, $sUnaCss);
        $this->assertStringContainsString("const POPOVER_LIGHT = '{$sPopoverLight}';", $sSmooth);
        $this->assertStringContainsString("const POPOVER_DARK = '{$sPopoverDark}';", $sSmooth);
        $this->assertStringContainsString("const MODAL_LIGHT = '{$sModalLight}';", $sSmooth);
        $this->assertStringContainsString("const MODAL_DARK = '{$sModalDark}';", $sSmooth);

        // NEO shadows
        $this->assertStringContainsString("--neo-shadow-card-outline:        {$sCardLight};", $sNeoTheme);
        $this->assertStringContainsString("--neo-shadow-card-outline-deep:  {$sCardDark};", $sNeoTheme);
        $this->assertStringContainsString("--neo-shadow-popover:        {$sPopoverLight};", $sNeoTheme);
        $this->assertStringContainsString("--neo-shadow-popover-deep:   {$sPopoverDark};", $sNeoTheme);
        $this->assertStringContainsString("--neo-shadow-modal:          {$sModalLight};", $sNeoTheme);
        $this->assertStringContainsString("--neo-shadow-modal-deep:     {$sModalDark};", $sNeoTheme);
        $this->assertStringContainsString('--shadow-modal: var(--neo-shadow-modal);', $sNeoTheme);
        $this->assertStringContainsString('--shadow-modal-deep: var(--neo-shadow-modal-deep);', $sNeoTheme);

        // Modal scrim and 24px corners on both stacks
        $this->assertStringContainsString("fog: ' bg-black/45 dark:bg-black/72 web:backdrop-blur-[2px] '", $sNeoElements);
        $this->assertStringContainsString("dialog: ' shadow-modal dark:shadow-modal-deep rounded-3xl '", $sNeoElements);
        $this->assertStringContainsString("dialog_native: ' shadow-modal dark:shadow-modal-deep rounded-3xl '", $sNeoElements);

        // Popup 20px scaled corners (including search dropdown) and modal 24px scaled corners in UNA
        $this->assertStringContainsString('.bx-artificer .bx-popup-box-wrapper:not(.bx-popup-with-pointer):not(.bx-popup-full-screen):not(.bx-popup-menu):not(.bx-popup-image-wrapper) .bx-popup {', $sUnaCss);
        $this->assertMatchesRegularExpression('/\.bx-artificer \.bx-popup-border\s*\{\s*@apply border-0 ring-0 smooth-shadow-popover;\s*border-radius: calc\(1\.25rem \* var\(--bx-radius-scale\)\);/s', $sUnaCss);
        $this->assertMatchesRegularExpression('/\.bx-search-window-dropdown\s*\{[^}]*border-radius: calc\(1\.25rem \* var\(--bx-radius-scale\)\);/s', $sUnaCss);

        // Forced-colors outlines strictly inside @media (forced-colors: active)
        $this->assertMatchesRegularExpression('/@media \(forced-colors: active\)\s*\{[^}]*outline: 1px solid CanvasText;/s', $sUnaCss);
        $this->assertMatchesRegularExpression('/@media \(forced-colors: active\)\s*\{[^}]*outline: 1px solid CanvasText;/s', $sNeoWeb);

        // Increase contrast keeps modal/popover surface edges
        $this->assertStringContainsString('--neo-shadow-modal: 0 0 0 1px rgb(var(--surface-edge-more))', $sNeoWeb);
        $this->assertStringContainsString('--neo-shadow-modal-deep: inset 0 0 0 1px rgb(var(--surface-edge-more))', $sNeoWeb);
        $this->assertStringContainsString('--smooth-shadow-modal: 0 0 0 1px rgb(212 212 216)', $sUnaCss);
        $this->assertStringContainsString('--smooth-shadow-modal: inset 0 0 0 1px rgb(63 63 70)', $sUnaCss);
    }

    public function testUnitCardsScaleRadiiAndOutlineMedia(): void
    {
        $sContentCard = self::read('modules/base/general/template/css/unit_content_card.css');
        $this->assertStringContainsString('border-radius: calc(1.25rem * var(--bx-radius-scale, 1));', $sContentCard);
        $this->assertStringContainsString('border-radius: calc(0.75rem * var(--bx-radius-scale, 1));', $sContentCard);
        $this->assertStringContainsString('outline: 1px solid rgb(0 0 0 / 0.10);', $sContentCard);
        $this->assertStringContainsString('outline-offset: -1px;', $sContentCard);
        $this->assertStringContainsString('outline-color: rgb(255 255 255 / 0.10);', $sContentCard);
        $this->assertDoesNotMatchRegularExpression('/border-radius:\s*(?:1\.25|0\.75)rem;/', $sContentCard);

        $sProfileCard = self::read('modules/base/profile/template/css/unit_card.css');
        $this->assertStringContainsString('border-radius: calc(1.25rem * var(--bx-radius-scale, 1));', $sProfileCard);
        $this->assertStringContainsString('border-radius: calc(0.75rem * var(--bx-radius-scale, 1));', $sProfileCard);
        $this->assertStringContainsString('outline: 1px solid rgb(0 0 0 / 0.10);', $sProfileCard);
        $this->assertStringContainsString('outline-offset: -1px;', $sProfileCard);
        $this->assertStringContainsString('outline-color: rgb(255 255 255 / 0.10);', $sProfileCard);
        $this->assertDoesNotMatchRegularExpression('/border-radius:\s*(?:1\.25|0\.75)rem;/', $sProfileCard);
    }

    public function testGuestGalleryDefersOnlyTheSizedMediaWithAnImage(): void
    {
        $sCss = self::read('modules/base/general/template/css/unit_content_card.css');
        $sSelector = '.bx-user-unauthorized .bx-base-content-card .bx-base-content-card-media:has(> .bx-base-content-card-img)';
        $this->assertMatchesRegularExpression(
            '~@media screen\s*\{\s*' . preg_quote($sSelector, '~') . '\s*\{\s*content-visibility:\s*auto;~',
            $sCss
        );

        // The media link reserves space even when its children are skipped.
        $this->assertMatchesRegularExpression('~\.bx-base-content-card-media\s*\{[^}]*width:\s*[0-9.]+rem;[^}]*height:\s*[0-9.]+rem;~', $sCss);
        $this->assertMatchesRegularExpression('~\.bx-base-content-card-media\s*\{[^}]*height:\s*auto;[^}]*aspect-ratio:~', $sCss);
    }

    public function testDesignboxOneAndThreePreserveHeaderPadding(): void
    {
        $sCommon = self::read('modules/boonex/artificer/data/template/system/css/common.css');

        $this->assertStringContainsString('.bx-db-container.bx-dbc-nopadding.bx-dbc-nobg > .bx-db-header {', $sCommon);
        $this->assertStringNotContainsString('.bx-db-container.bx-dbc-nopadding > .bx-db-header {', $sCommon);
        $this->assertStringContainsString('border-radius: calc(1.5rem * var(--bx-radius-scale));', $sCommon);
    }

    public function testForumGalleryAndShowcaseCardsUseCanonicalSurfaces(): void
    {
        $sForumGallery = self::read('modules/boonex/forum/template/unit_gallery.html');
        $this->assertStringContainsString('bx-base-content-card', $sForumGallery);
        $this->assertStringContainsString('bx-base-content-card-cnt bx-def-box bx-def-color-bg-box', $sForumGallery);
        $this->assertStringNotContainsString('bg-white dark:bg-gray-800', $sForumGallery);
        $this->assertStringNotContainsString('rounded-md', $sForumGallery);

        $sGroupsUnit = self::read('modules/base/groups/template/unit.html');
        $this->assertStringNotContainsString('from-green-400', $sGroupsUnit);
        $this->assertStringNotContainsString('rounded-md', $sGroupsUnit);
        $this->assertStringContainsString('rounded-full', $sGroupsUnit);
        $this->assertStringContainsString('object-cover', $sGroupsUnit);

        $sProfileCover = self::read('modules/base/profile/template/unit_with_cover.html');
        $this->assertStringNotContainsString('from-blue-400', $sProfileCover);
        $this->assertStringContainsString('rounded-full', $sProfileCover);
        $this->assertStringContainsString('object-cover', $sProfileCover);
    }

    public function testNeoContrastConcentricityAndUnitFixes(): void
    {
        $sUnsaved = self::read('neo/packages/app/ui/molecules/dialogs/unsaved-form-confirm-host.js');
        $this->assertStringContainsString("const SURFACE = 'bg-popover shadow-popover dark:shadow-popover-deep';", $sUnsaved);
        $this->assertStringNotContainsString('bg-popover/90', $sUnsaved);
        $this->assertStringNotContainsString('rounded-2xl', $sUnsaved);

        $sConductor = self::read('neo/packages/app/ui/molecules/sections/conductor/shared-ui.js');
        $this->assertStringContainsString("'bg-secondary text-secondary-foreground'", $sConductor);

        $sFeedViews = self::read('neo/packages/app/components/units/feed-views.js');
        $this->assertStringContainsString('bg-accent text-accent-foreground', $sFeedViews);
        $this->assertStringNotContainsString('bg-primary/20 rounded-lg font-semibold px-2 py-1 flex-none flex-auto text-white', $sFeedViews);

        $sForum = self::read('neo/packages/app/components/units/content-list/bx-forum.js');
        $this->assertStringContainsString('align="end"', $sForum);
        $this->assertStringNotContainsString('align="right"', $sForum);

        $sListLayout = self::read('neo/packages/app/lib/list-layout.ts');
        $this->assertStringContainsString('rounded-card bg-card/60 shadow-card-outline dark:shadow-card-outline-deep', $sListLayout);

        $sBrowseSimple = self::read('neo/packages/app/components/elements/browse-simple.tsx');
        $this->assertStringContainsString('UNIFIED_CARD_LIST_SURFACE_CLASS', $sBrowseSimple);

        $sFlush = self::read('neo/packages/app/components/units/flush-list.js');
        foreach (['bx_persons', 'bx_organizations', 'bx_groups', 'bx_events', 'bx_spaces'] as $sMod)
            $this->assertStringContainsString("'{$sMod}'", $sFlush);

        $sDashboard = self::read('neo/packages/app/components/elements/dashboard-stat.js');
        $this->assertStringContainsString("const DASHBOARD_CARD = cn(appSetting('theme', 'cards')['u-card-base'], 'p-2 relative z-0 w-full min-w-0')", $sDashboard);

        $sPosts = self::read('neo/packages/app/components/units/content-list/bx-posts.js');
        $this->assertStringContainsString('Units.Small = Units.Base;', $sPosts);

        $sHelpers = self::read('neo/packages/app/components/units/helpers.js');
        $this->assertMatchesRegularExpression('/export function UnitProfileRow\(\{\s*data,\s*displaySize = \'md\',/s', $sHelpers);
    }
}
