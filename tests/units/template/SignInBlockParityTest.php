<?php

/**
 * The sign-in block reads the same on the site and in NEO: field labels are 14px medium in gray-700 (gray-300 in dark), text links
 * take the accent pair (blue-700, blue-300 in dark), "Forgot password?" comes after the Password field in the page on both, and the
 * splash illustration never outgrows its column. Read from the CSS, template and settings files, so a value changed on one side only
 * fails here.
 */
class SignInBlockParityTest extends BxDolTestCase
{
    private static function read(string $sPath): string
    {
        $s = file_get_contents(__DIR__ . '/../../../' . $sPath);
        if ($s === false)
            self::fail($sPath . ' is not readable.');

        return str_replace("\r\n", "\n", $s);
    }

    public function testCompactColumnsAndFixedTabBarReserveSpaceOnce(): void
    {
        $sCss = self::read('template/css/tailwind.css');
        $this->assertMatchesRegularExpression('/html\[data-density="compact"\] body:not\(\.bx-std\) \.bx-layout-cell \{\s*gap: var\(--bx-layout-gap[^;]*;\s*\}/', $sCss);
        $this->assertMatchesRegularExpression('/compact"\] body:not\(\.bx-std\) \.bx-layout-2-columns-centered > \.bx-layout-row \{\s*gap: var\(--bx-layout-gap/', $sCss);

        $sShell = self::read('neo/packages/app/components/layout.web.js');
        $this->assertStringContainsString('reserveBar ? footerHeight : 0', $sShell);
        $this->assertStringContainsString('paddingBottom: bottomInset', $sShell);
        foreach (['components/page-layout/home.js', 'ui/molecules/page/page.js', 'ui/molecules/sections/conductor/index.web.js'] as $sFile)
            $this->assertStringContainsString(' - var(--neo-page-bottom, 0px)', self::read('neo/packages/app/' . $sFile));
    }

    public function testCompactFormAndBlockSizes(): void
    {
        $sCss = self::read('template/css/tailwind.css');
        $sForms = self::read('neo/packages/app/settings/forms.js');
        $this->assertStringContainsString("--bx-header-height: theme('spacing.14');", $sCss);
        $this->assertStringContainsString('padding-top: var(--bx-header-height);', $sCss);
        $this->assertStringContainsString("--bx-form-row-gap: theme('spacing.3');", $sCss);
        $this->assertStringContainsString("--bx-form-label-gap: theme('spacing[1.5]');", $sCss);
        $this->assertStringContainsString('--bx-form-label-gap: 0;', self::read('modules/boonex/artificer/data/template/system/css/forms.css'));
        $this->assertStringContainsString("label_gap: 'gap-y-2'", $sForms);
        $this->assertStringContainsString("field_gap: 'gap-4'", $sForms);
        $this->assertStringContainsString("compact: { field_gap: 'gap-[12px]', label_gap: 'gap-y-[6px]' }", $sForms);
        // Studio sets tile sizes in page_layouts.css. The compact rule must win for every title tier.
        $this->assertStringContainsString('html[data-density="compact"] .bx-artificer .bx-db-header .bx-db-title > .bx-dbt-hic {', $sCss);
        $this->assertMatchesRegularExpression('/\.bx-dbt-row > \.bx-dbt-ic \{[^}]*font-size: var\(--bx-title-glyph\);/', $sCss);
        $this->assertStringContainsString("glyphSize: { compact: 16, regular: 20, large: 24 }", self::read('neo/packages/app/settings/theme/elements.js'));
    }

    public function testFieldLabelsMatch(): void
    {
        $this->assertMatchesRegularExpression('/\.bx-artificer \.bx-form-caption,\s*\.bx-artificer \.bx-form-row-view-caption \{\s*@apply text-gray-700 dark:text-gray-300 text-sm font-medium;/', self::read('template/css/tailwind.css'));

        $this->assertStringContainsString("'font-medium text-sm text-label-foreground'", self::read('neo/packages/app/settings/forms.js'), 'NEO\'s label above a field: the site\'s weight, size and colours (gray-700, gray-300 in dark; label-foreground).');
    }

    /** A label above its field is on its 20px line (no padding above or below), 8px above the field, and a description 8px under it, as UI SDK's Field. */
    public function testFieldLabelsAre8pxAboveTheField(): void
    {
        $this->assertMatchesRegularExpression('/\.bx-artificer \.bx-form-value \{\s*@apply mt-2 first:mt-0;/', self::read('template/css/tailwind.css'));
        $this->assertStringContainsString(".bx-artificer .bx-form-caption:not(.bx-form-caption-oneline) {\n    padding: 0 0.125rem;\n}", self::read('modules/boonex/artificer/data/template/system/css/forms.css'));

        $s = self::read('neo/packages/app/components/form-fields/_field.js');
        $this->assertStringContainsString("'text-secondary-foreground block px-0.5 text-sm'", $s, 'The label\'s line is text-sm\'s 20px.');
        $this->assertStringContainsString("@5xl/form-container:items-start z-10', labelGap,", $s, '8px between the label and the field.');
        $this->assertStringContainsString("'w-full gap-2 @5xl/form-container:w-3/4'", $s, '8px between the field and its description.');
        $this->assertStringNotContainsString('mt-1 px-1 text-xs', $s, 'The column\'s gap spaces the description, no margin of its own.');
        $this->assertStringContainsString("<View className={cn('gap-2', labelGap, form_layout !== 'hor' && 'w-full')}>", $s, 'A field without a label above has the same 8px column.');
        $this->assertStringContainsString('bx-def-font-small mt-2">', self::read('template/scripts/BxBaseFormView.php'), 'The site\'s description, 8px under its field.');
        $this->assertSame(2, substr_count($s, 'px-0.5 text-xs text-muted-foreground"'), 'The description\'s 2px inset, as the label\'s and the site\'s.');

        // A floating label is inside its field: no 8px above the field, on the site as in NEO.
        $this->assertStringContainsString(".bx-artificer .bx-form-element-adaptive .bx-form-caption:not(.bx-form-caption-oneline) + .bx-form-value {\n    margin-top: 0;\n}", self::read('modules/boonex/artificer/data/template/system/css/forms.css'));
    }

    public function testDarkTextLinksTakeTheAccentPair(): void
    {
        $sCss = self::read('template/css/tailwind.css');

        $this->assertStringContainsString("    .bx-artificer .bx-def-a-colored {\n        @apply text-blue-700 hover:text-blue-800 dark:text-blue-300 dark:hover:text-blue-200;", $sCss);
        $this->assertMatchesRegularExpression('/\.bx-artificer form a:not\(\.bx-btn\),[^{]*\{\s*@apply font-normal text-blue-700 hover:text-blue-800 dark:text-blue-300 dark:hover:text-blue-200;/', $sCss, 'Links in forms ("Forgot password?").');
        $this->assertStringContainsString('dark:prose-a:text-blue-300', $sCss, 'Links in rich text.');
        $this->assertDoesNotMatchRegularExpression('/(?<!--bx-)text-blue-400/', $sCss, 'No text keeps the old dark link colour (--bx-text-blue-400 is the variable the class reads).');

        foreach (['block_login.html', 'block_join.html'] as $sFile)
            $this->assertStringContainsString('text-blue-700 dark:text-blue-300 hover:underline', self::read('modules/boonex/artificer/data/template/system/' . $sFile), $sFile . ': the link to the other form.');

        // NEO's links are text-accent-foreground
        $sSchemes = self::read('neo/packages/app/design/styles/palette-schemes.css');
        $this->assertStringContainsString('--accent-foreground: var(--accent-700);', $sSchemes);
        $this->assertStringContainsString('--accent-foreground: var(--accent-300);', $sSchemes);
    }

    public function testForgotPasswordComesAfterThePasswordField(): void
    {
        // The site orders the link's row before the Password row; it stays after it in the page.
        $this->assertMatchesRegularExpression('/> #bx-form-element-submit_text \{[^}]*\border: 1;[^}]*height: 0;/', self::read('modules/boonex/artificer/data/template/system/css/general.css'));

        // NEO on web does the same: the link is drawn after the control and ordered before it, in a row that wraps.
        $sField = self::read('neo/packages/app/components/form-fields/_field.js');
        $this->assertStringContainsString('const captionAccessory = captionAccessoryProp ?? (isWeb ? null : linkOnLabelLine)', $sField, 'On web the link is not in the label\'s row, which is before the input.');
        $this->assertMatchesRegularExpression('/\{control\}\s*<\/View>\s*\{linkOrdered \? \([^<]*<View className="order-2 max-w-full /', $sField, 'After the control in the page, before it on screen.');
        $this->assertStringContainsString("linkOrdered && 'order-3'", $sField);
        $this->assertStringContainsString("linkOrdered && 'flex-row flex-wrap items-center justify-between gap-x-3 @5xl/form-container:gap-x-0'", $sField, 'The link wraps under the label when both don\'t fit, so they never overlap.');
        $this->assertStringNotContainsString('tabIndex', $sField, 'The order comes from the page, not from tabindex.');
    }

    public function testNeoSplashIllustrationStaysInItsColumn(): void
    {
        $this->assertStringContainsString('<View className="aspect-square w-landing-art max-w-full">', self::read('neo/packages/app/ui/molecules/sections/splash-parts.tsx'), '12rem grows with the text size: capped at the column, and square.');

        // The built-in splash and the join page draw theirs the same way.
        $sStatic = self::read('neo/packages/app/default/static.js');
        $this->assertSame(2, substr_count($sStatic, '<View className="aspect-square w-landing-art max-w-full">'));
        $this->assertStringNotContainsString('h-48 w-48', $sStatic);
    }
}
