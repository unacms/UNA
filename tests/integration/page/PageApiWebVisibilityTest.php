<?php

/** A measured web tab should run only the services needed for its screen. */
class PageApiWebVisibilityTest extends BxDolIntegrationTestCase
{
    public function testTabServicesAndResizeHints(): void
    {
        $this->bxBecomeGuest();
        $aGet = $_GET;
        $sPlatform = $_SERVER['HTTP_X_NEO_PLATFORM'] ?? null;
        try {
            $_GET['api'] = 1;
            $_SERVER['HTTP_X_NEO_PLATFORM'] = 'web';
            $oPage = $this->page();
            foreach ([
                ['phone', [2, 3], ['tablet', 'desktop']],
                ['desktop', [1, 3], ['phone']],
                ['tablet', [1, 3], ['phone']],
                ['', [1, 2, 3], null],
                ['mobile-app', [1, 2, 3], null],
                [['phone'], [1, 2, 3], null],
            ] as [$sScreen, $aIds, $aReload]) {
                $oPage->processed = $oPage->services = [];
                $aPage = $oPage->getPageForScreenAPI([], $sScreen);
                $aBlocks = $aPage['elements']['cell_1'];
                $this->assertSame($aIds, $oPage->processed);
                $this->assertSame($aIds, $oPage->services);
                $this->assertSame($aIds, array_column($aBlocks, 'id'));
                $this->assertSame(['phone'], end($aBlocks)['title_hidden_on']);
                $this->assertSame($aReload, $aPage['reload_on'] ?? null);
            }

            $aPage = $oPage->getPageForScreenAPI(['system:phone'], 'phone');
            $this->assertSame([2], array_column($aPage['elements']['cell_1'], 'id'));
            $this->assertArrayNotHasKey('reload_on', $aPage);
            $aPage = $oPage->getPageForScreenAPI(['none'], 'phone');
            $this->assertArrayNotHasKey('reload_on', $aPage);
            $aPage = $oPage->getPageForScreenAPI(['system:wide'], 'phone');
            $this->assertSame([], $aPage['elements']['cell_1']);
            $this->assertSame(['tablet', 'desktop'], $aPage['reload_on']);
            $this->assertSame([1, 2, 3], array_column($oPage->getPageAPI()['elements']['cell_1'], 'id'));
            $_SERVER['HTTP_X_NEO_PLATFORM'] = 'ios';
            $this->assertSame($oPage->getPageAPI(), $oPage->getPageForScreenAPI([], 'phone'));
        } finally {
            $_GET = $aGet;
            if ($sPlatform === null)
                unset($_SERVER['HTTP_X_NEO_PLATFORM']);
            else
                $_SERVER['HTTP_X_NEO_PLATFORM'] = $sPlatform;
        }
    }

    public function testFirstDocumentAndMeasuredBlocks(): void
    {
        $this->bxBecomeGuest();
        $sPlatform = $_SERVER['HTTP_X_NEO_PLATFORM'] ?? null;
        try {
            $_SERVER['HTTP_X_NEO_PLATFORM'] = 'web';
            $oPage = $this->page();
            $aDocument = $oPage->getPageForScreenAPI([], 'defer');
            $this->assertSame([3], $oPage->processed);
            $this->assertSame([3], $oPage->services);
            $this->assertSame([3], array_column($aDocument['elements']['cell_1'], 'id'));
            $this->assertArrayNotHasKey('reload_on', $aDocument);
            $this->assertSame([2 => 0], $aDocument['deferred_blocks']['phone']['cell_1']);
            $this->assertSame([1 => 0], $aDocument['deferred_blocks']['tablet']['cell_1']);
            $this->assertSame([1 => 0], $aDocument['deferred_blocks']['desktop']['cell_1']);

            foreach (['phone' => 2, 'tablet' => 1, 'desktop' => 1] as $sScreen => $iId) {
                $oPage->processed = $oPage->services = [];
                $aPart = $oPage->getPageForScreenAPI([], $sScreen, true);
                $this->assertSame([$iId], $oPage->processed);
                $this->assertSame([$iId], $oPage->services);
                $this->assertSame([$iId], array_column($aPart['elements']['cell_1'], 'id'));
                $this->assertArrayNotHasKey('deferred_blocks', $aPart);
            }
            $this->assertArrayNotHasKey('deferred_blocks', $oPage->getPageForScreenAPI(['system:title'], 'defer'));
            $this->assertSame([1, 2, 3], array_column($oPage->getPageAPI()['elements']['cell_1'], 'id'));
            $_SERVER['HTTP_X_NEO_PLATFORM'] = 'android';
            $this->assertSame($oPage->getPageAPI(), $oPage->getPageForScreenAPI([], 'defer'));
        } finally {
            if ($sPlatform === null) {
                unset($_SERVER['HTTP_X_NEO_PLATFORM']);
            } else {
                $_SERVER['HTTP_X_NEO_PLATFORM'] = $sPlatform;
            }
        }
    }

    public function testMemberDocumentNeverSuggestsGuestBlocks(): void
    {
        $this->bxLoginAsAdmin();
        $sPlatform = $_SERVER['HTTP_X_NEO_PLATFORM'] ?? null;
        try {
            $_SERVER['HTTP_X_NEO_PLATFORM'] = 'web';
            $oPage = $this->page();
            $aDocument = $oPage->getPageForScreenAPI([], 'defer');
            $this->assertSame([3], $oPage->services);
            $this->assertSame(['phone' => ['cell_1' => [5 => 1]]], $aDocument['deferred_blocks']);
            $oPage->getPageForScreenAPI([], 'phone', true);
            $this->assertSame([3, 5], $oPage->services);
        } finally {
            if ($sPlatform === null) {
                unset($_SERVER['HTTP_X_NEO_PLATFORM']);
            } else {
                $_SERVER['HTTP_X_NEO_PLATFORM'] = $sPlatform;
            }
        }
    }

    public function testContentAndNestedWikiPageRespectTheMeasuredScreen(): void
    {
        $this->bxBecomeGuest();
        $sPlatform = $_SERVER['HTTP_X_NEO_PLATFORM'] ?? null;
        try {
            $_SERVER['HTTP_X_NEO_PLATFORM'] = 'web';
            $oChild = $this->page();
            $aContent = $oChild->getPageForScreenAPI([], 'phone', false, true);
            $this->assertSame([2, 3], $oChild->services);
            $this->assertSame(['tablet', 'desktop'], $aContent['reload_on']);
            $this->assertArrayHasKey('title', $aContent);
            $this->assertArrayNotHasKey('cover_block', $aContent);
            $oParent = new class(BxDolPageQuery::getPageObject('sys_about'), false) extends BxTemplPage {
                public $child;

                public function getPageAPI($aBlocks = [])
                {
                    return ['elements' => ['cell_left' => $this->getSubpageCellAPI($this->child, 'cell_1', 'cell_left')]];
                }
            };
            $oParent->child = $oChild;
            $oChild->services = [];
            $aDocument = $oParent->getPageForScreenAPI([], 'defer');
            $this->assertSame([3], $oChild->services);
            $this->assertSame([2 => 0], $aDocument['deferred_blocks']['phone']['cell_left']);
            $this->assertSame([1 => 0], $aDocument['deferred_blocks']['desktop']['cell_left']);
            $oChild->services = [];
            $oParent->getPageForScreenAPI([], 'phone', true);
            $this->assertSame([2], $oChild->services);
            $aTablet = $oParent->getPageForScreenAPI([], 'tablet');
            $this->assertSame(['phone'], $aTablet['reload_on']);
            $this->assertSame([1, 3], array_column($aTablet['elements']['cell_left'], 'id'));
            $oChild->services = [];
            $oChild->getPageContentAPI();
            $this->assertSame([1, 2, 3], $oChild->services);
        } finally {
            if ($sPlatform === null)
                unset($_SERVER['HTTP_X_NEO_PLATFORM']);
            else
                $_SERVER['HTTP_X_NEO_PLATFORM'] = $sPlatform;
        }
    }

    private function page()
    {
        return new class(BxDolPageQuery::getPageObject('sys_about'), false) extends BxTemplPage {
            public $services = [];
            public $processed = [];

            public function __construct($aObject, $oTemplate)
            {
                parent::__construct($aObject, $oTemplate);
                $this->_oQuery = new class {
                    public function getPageBlocks($bApi, $bWithServicesOff)
                    {
                        $iPhone = 1 << (BX_DB_HIDDEN_PHONE - 1);
                        $iWide = (1 << (BX_DB_HIDDEN_TABLET - 1)) | (1 << (BX_DB_HIDDEN_DESKTOP - 1));
                        $aCells = [];
                        $aVisibility = [1 => 1, 2 => 1, 3 => 2147483647, 4 => 0, 5 => 2147483646];
                        $aHidden = [1 => $iPhone, 2 => $iWide, 3 => 1 << (BX_DB_HIDDEN_MOBILE - 1), 4 => $iPhone, 5 => $iWide];
                        foreach ([1 => 'wide', 2 => 'phone', 3 => 'title', 4 => 'private', 5 => 'member'] as $iId => $sMethod) {
                            $aCells[] = [
                                'id' => $iId, 'type' => 'service', 'module' => 'system', 'title' => '', 'icon' => '',
                                'description' => '', 'header_icon' => '', 'active_api' => 1, 'visible_for_levels' => $aVisibility[$iId],
                                'content' => serialize(['module' => 'system', 'method' => $sMethod]),
                                'hidden_on' => $aHidden[$iId],
                                'title_hidden_on' => $iId === 3 ? $iPhone : 0
                            ];
                        }
                        return ['cell_1' => $aCells];
                    }
                };
            }

            public function getPageAPI($aBlocks = [])
            {
                return ['elements' => $this->getPageBlocksAPI($aBlocks)];
            }

            protected function processPageBlock(&$aBlock, $bApi = false)
            {
                $this->processed[] = $aBlock['id'];
            }

            protected function _getBlockService($aBlock)
            {
                $this->services[] = $aBlock['id'];
                return ['content' => ['id' => $aBlock['id']]];
            }
        };
    }
}
