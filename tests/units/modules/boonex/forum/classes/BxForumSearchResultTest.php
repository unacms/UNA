<?php

class BxForumSearchResultTest extends BxDolTestCase
{
    public function testGuestUpdatedPagerUsesAnInstalledPageAndKeepsThePageSize(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum'))
            $this->markTestSkipped('Discussions is not enabled.');

        $oModule = BxDolModule::getInstance('bx_forum');
        bx_import('SearchResult', $oModule->_aModule);
        $oSearch = new BxForumSearchResult('updated', ['per_page' => 6]);
        $sUrl = (new ReflectionMethod($oSearch, 'getCurrentUrl'))->invoke($oSearch);
        $aPage = BxDolPageQuery::getPageObject('bx_forum_overview');
        $this->assertNotEmpty($aPage['uri']);
        $sUri = BxDolPageQuery::getPageObjectNameByURI('discussions-updated') ? 'discussions-updated' : $aPage['uri'];
        $sBase = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $sUri));
        $this->assertStringStartsWith($sBase . (str_contains($sBase, '?') ? '&' : '?'), $sUrl);
        parse_str(parse_url($sUrl, PHP_URL_QUERY), $aQuery);
        $this->assertSame('6', $aQuery['per_page']);
        $this->assertArrayHasKey('start', $aQuery);
    }
}
