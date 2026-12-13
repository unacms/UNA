<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class WikiCreateActionTest extends BxDolIntegrationTestCase
{
    public function testUnavailableAddActionShowsOnlyTheMissingPageMessage(): void
    {
        $oService = new BxTemplServiceWiki();
        $this->bxSetProtected($oService, '_bIsApi', true, BxBaseServiceWiki::class);
        $aBlocks = $oService->serviceWikiAddPage('system', 'example');
        $this->assertSame('msg', $aBlocks[0]['type']);
        $this->assertSame(_t('_sys_wiki_add_page_text'), $aBlocks[0]['data']);

        $this->bxSetProtected($oService, '_bIsApi', false, BxBaseServiceWiki::class);
        $sHtml = $oService->serviceWikiAddPage('system', 'example');
        $this->assertStringContainsString(_t('_sys_wiki_add_page_text'), $sHtml);
        $this->assertStringNotContainsString(_t('_sys_wiki_add_page'), $sHtml);
    }

    public function testOperatorCanOnlyStartARealWikiPage(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_wiki')) {
            $this->markTestSkipped('Wiki is not installed.');
        }

        $this->bxLoginAsAdmin();
        $oService = new BxTemplServiceWiki();
        $this->bxSetProtected($oService, '_bIsApi', true, BxBaseServiceWiki::class);
        $this->assertSame('msg', $oService->serviceWikiAddPage('bx_wiki', '{uri}')[0]['type']);
        $this->assertSame('wiki_add_page', $oService->serviceWikiAddPage('bx_wiki', 'example')[0]['type']);
    }
}
