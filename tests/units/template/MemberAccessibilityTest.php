<?php

class MemberAccessibilityTest extends BxDolTestCase
{
    private const ROOT = __DIR__ . '/../../..';

    public function testMixChooserHasATranslatedName(): void
    {
        $sTemplate = file_get_contents(self::ROOT . '/studio/template/options.html');
        $this->assertMatchesRegularExpression('/<select[^>]*aria-label="<bx_text_attribute:_adm_stg_txt_mix_title \/>"[^>]*mixSelect/', $sTemplate);
    }

    public function testSmallReputationLabelsKeepTheThemeTextContrast(): void
    {
        $sCss = file_get_contents(self::ROOT . '/modules/boonex/reputation/template/css/home.css');
        $this->assertDoesNotMatchRegularExpression('/\.bx-rep-(home|counts|head) small\s*\{[^}]*opacity\s*:/', $sCss);
    }

    public function testTimelineDateHasAMinimumPointerTargetInBothStylesheets(): void
    {
        foreach (['timeline/template', 'artificer/data/template/bx_timeline'] as $sPath) {
            $sCss = file_get_contents(self::ROOT . '/modules/boonex/' . $sPath . '/css/view.css');
            $this->assertSame(1, preg_match('/\.bx-tl-item-meta a\.bx-tl-item-meta-date\s*\{([^}]+)\}/', $sCss, $aMatch));
            $this->assertStringContainsString('display: inline-flex', $aMatch[1]);
            foreach (['inline', 'block'] as $sAxis) {
                $this->assertStringContainsString('min-' . $sAxis . '-size: var(--bx-tl-date-target, 1.5rem)', $aMatch[1]);
            }
        }
    }
}
