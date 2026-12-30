<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class WikiMacroPickerTest extends BxDolIntegrationTestCase
{
    private function wiki(): BxDolWiki
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_wiki'))
            $this->markTestSkipped('Wiki is not installed.');

        return BxDolWiki::getObjectInstance('bx_wiki');
    }

    public function testEditorOffersCompleteCallsForActiveLanguages(): void
    {
        $oWiki = $this->wiki();
        $this->bxLoginAsAdmin();
        $aExpected = ['{{~bx_wiki:contents~}}'];
        foreach (['missing_translations', 'outdated_translations'] as $sMethod) {
            $this->assertTrue(BxDolService::isMacroService('bx_wiki', $sMethod));
            foreach (BxDolLanguages::getInstance()->getLanguages(false, true) as $sCode => $sTitle)
                if (BxDolWiki::isReportLanguageCode($sCode))
                    $aExpected[] = '{{~bx_wiki:' . $sMethod . json_encode([$sCode]) . '~}}';
        }

        $aOptions = bx_srv('bx_wiki', 'get_wiki_macro_options');
        $this->assertSame($aExpected, array_keys($aOptions));
        $this->assertTrue(BxDolService::isMacroService('bx_wiki', 'contents'));
        $this->assertFalse(BxDolService::isMacroService('bx_wiki', 'get_wiki_macro_options'));

        $aBlocks = BxDolWikiQuery::getBlocks('bx_wiki');
        $this->assertNotEmpty($aBlocks);
        try {
            $sHtml = $oWiki->actionEdit((int)$aBlocks[0]);
            $this->assertStringContainsString('class="bx-wiki-macros ', $sHtml);
            $this->assertStringContainsString(_t('_sys_wiki_insert_macro'), $sHtml);
            foreach ($aExpected as $sCall)
                $this->assertStringContainsString('value="' . htmlspecialchars($sCall, ENT_QUOTES, 'UTF-8') . '"', $sHtml);
        } finally {
            BxDolForm::unSetObjectInstance('sys_wiki', 'sys_wiki_edit');
        }
    }

    public function testTranslationReportsOnlyAcceptSupportedLanguageCodes(): void
    {
        $this->assertTrue(BxDolWiki::isReportLanguageCode('en'));
        $this->assertFalse(BxDolWiki::isReportLanguageCode('en-US'));
        $this->assertFalse(BxDolWiki::isReportLanguageCode(''));
    }

    public function testMemberWithoutMacroPermissionGetsNoOptions(): void
    {
        $oWiki = $this->wiki();
        $this->bxLoginAsUser();
        $this->assertFalse(isAdmin());
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, checkActionModule(bx_get_logged_profile_id(), 'use macros', 'system')[CHECK_ACTION_RESULT]);
        $oMethod = new ReflectionMethod(BxDolWiki::class, 'getMacroPicker');
        $aPicker = $oMethod->invoke($oWiki);
        $this->assertFalse($aPicker['condition']);
        $this->assertSame([], $aPicker['content']['bx_repeat:options']);
    }

    public function testWikiWithoutAnOptionProviderHasNoPicker(): void
    {
        $this->bxLoginAsAdmin();
        $oMethod = new ReflectionMethod(BxDolWiki::class, 'getMacroPicker');
        $aPicker = $oMethod->invoke(BxDolWiki::getObjectInstance('system'));
        $this->assertFalse($aPicker['condition']);
    }
}
