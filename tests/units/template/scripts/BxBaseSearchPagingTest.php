<?php

class BxBaseSearchPagingTest extends BxDolTestCase
{
    private array $aGet;

    protected function setUp(): void
    {
        $this->aGet = $_GET;
        $_GET = [];
    }

    protected function tearDown(): void
    {
        $_GET = $this->aGet;
    }

    private function results(): BxBaseSearchResult
    {
        return new class extends BxBaseSearchResult {
            public function __construct()
            {
                parent::__construct();
                $this->setId(42);
                $this->sBrowseUrl = BX_DOL_SEARCH_KEYWORD_PAGE;
                $this->aGetParams = ['unit_view'];
                $this->aCurrent = [
                    'name' => 'sample',
                    'title' => '_Search',
                    'paginate' => ['start' => 3, 'perPage' => 3, 'num' => 4]
                ];
            }
        };
    }

    public function testPagingKeepsOnlyTheCurrentSectionAndSearchFilters(): void
    {
        $_GET = [
            'keyword' => "a + b & 'c'",
            'section' => ['sample', 'other'],
            'state' => 'New South Wales',
            'city' => 'Sydney',
            'ownerName' => 'example',
            'unit_view' => 'gallery',
            'extra' => 'unrelated'
        ];
        $o = $this->results();
        $o->setMetaType('location_country_city');
        $sHtml = $o->showPagination();
        preg_match_all('/href="([^"]+)"/', $sHtml, $aLinks);
        $this->assertCount(2, $aLinks[1]);
        foreach ($aLinks[1] as $i => $sLink) {
            $sUrl = html_entity_decode($sLink);
            $this->assertStringStartsWith(BX_DOL_URL_ROOT, $sUrl);
            $this->assertStringContainsString('search-keyword', $sUrl);
            parse_str(parse_url($sUrl, PHP_URL_QUERY), $aQuery);
            $this->assertSame(['sample'], $aQuery['section']);
            foreach (['keyword', 'state', 'city', 'ownerName', 'unit_view'] as $sKey)
                $this->assertSame($_GET[$sKey], $aQuery[$sKey]);
            $this->assertSame('location_country_city', $aQuery['type']);
            $this->assertSame($i ? '6' : '0', $aQuery['start']);
            $this->assertSame('3', $aQuery['per_page']);
            $this->assertArrayNotHasKey('searchMode', $aQuery);
            $this->assertArrayNotHasKey('extra', $aQuery);
        }
        $this->assertSame(getParam('sys_search_ajax_paginate') === 'on', str_contains($sHtml, 'loadDynamicBlockAuto('));
        $this->assertStringNotContainsString($_GET['keyword'], $sHtml);
    }

    public function testCategoryAndZeroSurvivePaging(): void
    {
        $_GET = ['keyword' => '0', 'city' => ['invalid']];
        $o = $this->results();
        $o->setCategoryObject('multi');
        $sHtml = $o->showPagination();
        $this->assertStringContainsString('cat=multi', $sHtml);
        $this->assertStringContainsString('keyword=0', $sHtml);
        $this->assertStringNotContainsString('city=', $sHtml);
    }

    public function testOnlyTheUpdatedSectionOmitsItsContainer(): void
    {
        $o = $this->results();
        $sId = 'id="bx-page-block-42"';
        $this->assertStringContainsString($sId, $o->displaySearchBox('results'));
        $_GET = ['searchMode' => 'ajax', 'dynamic' => 'tab', 'pageBlock' => '41'];
        $this->assertStringContainsString($sId, $o->displaySearchBox('results'));
        $_GET['pageBlock'] = '42';
        $sHtml = $o->displaySearchBox('results');
        $this->assertStringNotContainsString($sId, $sHtml);
        $this->assertStringContainsString('results', $sHtml);
    }
}
