<?php

class BxForumSearchResultTest extends BxDolTestCase
{
    public function testUpdatedPagerUsesAnInstalledPageAndKeepsThePageSize(): void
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

    public function testCategoryTableUsesAnAvailableUnitTemplate(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum')) {
            $this->markTestSkipped('Discussions is not enabled.');
        }

        $oModule = BxDolModule::getInstance('bx_forum');
        bx_import('SearchResult', $oModule->_aModule);
        $aGet = $_GET;
        try {
            $_GET = ['api' => 1];
            $aParams = ['category' => 1, 'unit_view' => 'table'];
            $oProperty = new ReflectionProperty(BxForumSearchResult::class, 'sUnitTemplate');
            $oDefault = new BxForumSearchResult('category', ['category' => 1]);
            $oTable = new BxForumSearchResult('category', $aParams);
            $this->assertNotEmpty($oProperty->getValue($oDefault));
            $this->assertSame($oProperty->getValue($oDefault), $oProperty->getValue($oTable));
            $this->assertSame(1, $oTable->aCurrent['restriction']['category']['value']);

            // An extension may supply its own table view or replace the whole set.
            $aParams['unit_views'] = ['row' => 'row.html', 'table' => 'table.html'];
            $this->assertSame('table.html', $oProperty->getValue(new BxForumSearchResult('category', $aParams)));
            $_GET['unit_view'] = 'row';
            $this->assertSame('row.html', $oProperty->getValue(new BxForumSearchResult('category', $aParams)));
            $_GET['unit_view'] = ['row'];
            $this->assertSame('table.html', $oProperty->getValue(new BxForumSearchResult('category', $aParams)));
            unset($aParams['unit_views']['table']);
            $this->assertSame('row.html', $oProperty->getValue(new BxForumSearchResult('category', $aParams)));
        } finally {
            $_GET = $aGet;
        }
    }

    public function testPagerOnlyEncodesScalarViews(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum')) {
            $this->markTestSkipped('Discussions is not enabled.');
        }

        $oModule = BxDolModule::getInstance('bx_forum');
        bx_import('SearchResult', $oModule->_aModule);
        $aGet = $_GET;
        try {
            foreach (['gallery', ['gallery']] as $mixedView) {
                $_GET = ['unit_view' => $mixedView];
                $oSearch = new BxForumSearchResult('updated', ['per_page' => 6]);
                $sUrl = (new ReflectionMethod($oSearch, 'getCurrentUrl'))->invoke($oSearch);
                (new ReflectionProperty($oSearch, 'bForceAjaxPaginate'))->setValue($oSearch, true);
                $sClick = (new ReflectionMethod($oSearch, 'getCurrentOnclick'))->invoke($oSearch);
                $this->assertStringContainsString('per_page=6', $sUrl);
                foreach ([$sUrl, $sClick] as $sPager) {
                    if (is_array($mixedView)) {
                        $this->assertStringNotContainsString('unit_view', $sPager);
                    } else {
                        $this->assertStringContainsString('unit_view=gallery', $sPager);
                    }
                }
            }
        } finally {
            $_GET = $aGet;
        }
    }
}
