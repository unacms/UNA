<?php

bx_import('Search', ['class_prefix' => 'BxEls', 'path' => 'boonex/elasticsearch/']);

class ElasticsearchCommentsTest extends BxDolTestCase
{
    private function search($mixedHits)
    {
        $oProvider = new class($mixedHits) {
            public $aQueries = [];
            private $mixedHits;

            public function __construct($mixedHits)
            {
                $this->mixedHits = $mixedHits;
            }

            public function serviceSearchSimple($sTerm, $sType)
            {
                $this->aQueries[] = [$sTerm, $sType];
                return $this->mixedHits;
            }
        };

        $oSearch = new class($oProvider) extends BxElsSearch {
            public function __construct($oProvider)
            {
                $this->_oModule = $oProvider;
                $this->aChoice = ['test_cmts' => ['id' => 1, 'title' => '_Comments', 'GlobalSearch' => 1]];
            }
        };

        return [$oSearch, $oProvider];
    }

    public function testServiceKeywordTakesPrecedenceAndThePageCanStillUseItsQuery(): void
    {
        $aGet = $_GET;
        $aRequest = $_REQUEST;
        try {
            $_GET['keyword'] = $_REQUEST['keyword'] = 'pageword';
            [$oSearch, $oProvider] = $this->search(['total' => 0, 'hits' => []]);
            $oSearch->setCustomSearchCondition(['keyword' => 'serviceword']);
            $oSearch->response();
            $oSearch->setCustomSearchCondition([]);
            $oSearch->response();
            $this->assertSame([['serviceword', 'test_cmts'], ['pageword', 'test_cmts']], $oProvider->aQueries);
        } finally {
            $_GET = $aGet;
            $_REQUEST = $aRequest;
        }
    }

    public function testUnavailableSectionDoesNotStopSearchOrEmitWarnings(): void
    {
        [$oSearch] = $this->search(false);
        $oSearch->setCustomSearchCondition(['keyword' => 'sample']);
        $this->assertSame('', $oSearch->response());
    }

    public function testPrivateOrMalformedHitsLeaveNoResultsHeading(): void
    {
        $sKey = 'BxDolContentInfo!test_cmts';
        $oPrevious = $GLOBALS['bxDolClasses'][$sKey] ?? null;
        $oInfo = $this->createMock(BxDolContentInfoCmts::class);
        $oInfo->expects($this->once())->method('getContentSearchResultUnit')->with('7', '')->willReturn('');
        $GLOBALS['bxDolClasses'][$sKey] = $oInfo;
        try {
            [$oSearch] = $this->search([
                'total' => ['value' => 4, 'relation' => 'eq'],
                'hits' => [
                    ['_index' => 'site@test_cmts', '_id' => '7'],
                    ['_index' => 'site@test_cmts'],
                    ['_index' => 'site@other', '_id' => '8'],
                    ['_index' => 'site@test_cmts', '_id' => []]
                ]
            ]);
            $oSearch->setCustomSearchCondition(['keyword' => 'privateword']);
            $this->assertSame('', $oSearch->response());
        } finally {
            unset($GLOBALS['bxDolClasses'][$sKey]);
            if($oPrevious)
                $GLOBALS['bxDolClasses'][$sKey] = $oPrevious;
        }
    }
}
