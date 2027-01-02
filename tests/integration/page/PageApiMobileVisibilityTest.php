<?php

/** A hidden service must not run just to produce a block the native app discards. */
class PageApiMobileVisibilityTest extends BxDolIntegrationTestCase
{
    public function testOnlyTheNativeAppFlagCanBeResolvedBeforeTheScreenWidthIsKnown(): void
    {
        $this->bxBecomeGuest();
        $sPrevious = $_SERVER['HTTP_X_NEO_PLATFORM'] ?? null;
        $aGet = $_GET;
        try {
            $_GET['api'] = 1;
            foreach (['web', 'ios', 'android', 'other', ' IOS ', 'web'] as $sPlatform) {
                $_SERVER['HTTP_X_NEO_PLATFORM'] = $sPlatform;
                $oPage = $this->page();
                $aCells = $oPage->getPageBlocksAPI();
                $aExpected = in_array($sPlatform, ['ios', 'android', ' IOS '], true) ? [2, 3] : [1, 2, 3];
                $this->assertSame($aExpected, $oPage->processed, $sPlatform);
                $this->assertSame($aExpected, $oPage->services, $sPlatform);
                $this->assertSame($aExpected, array_column($aCells['cell_1'], 'id'));
                $aById = array_column($aCells['cell_1'], null, 'id');
                $this->assertSame(['phone'], $aById[2]['hidden_on']);
                $this->assertSame(['mobile-app'], $aById[3]['title_hidden_on']);
                if (isset($aById[1]))
                    $this->assertSame(['mobile-app'], $aById[1]['hidden_on']);
            }

            $_SERVER['HTTP_X_NEO_PLATFORM'] = 'android';
            $oPage = $this->page();
            $this->assertSame(['cell_1' => []], $oPage->getPageBlocksAPI(['system:hidden']));
            $this->assertSame([], $oPage->services);
        } finally {
            $_GET = $aGet;
            if ($sPrevious === null)
                unset($_SERVER['HTTP_X_NEO_PLATFORM']);
            else
                $_SERVER['HTTP_X_NEO_PLATFORM'] = $sPrevious;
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
                        $iApp = 1 << (BX_DB_HIDDEN_MOBILE - 1);
                        $aCells = [];
                        foreach ([1 => 'hidden', 2 => 'phone', 3 => 'title', 4 => 'private'] as $iId => $sMethod) {
                            $aCells[] = [
                                'id' => $iId, 'type' => 'service', 'module' => 'system', 'title' => '', 'icon' => '',
                                'description' => '', 'header_icon' => '', 'active_api' => 1, 'visible_for_levels' => $iId === 4 ? 0 : 1,
                                'content' => serialize(['module' => 'system', 'method' => $sMethod]),
                                'hidden_on' => $iId === 1 ? $iApp : ($iId === 2 ? 1 << (BX_DB_HIDDEN_PHONE - 1) : 0),
                                'title_hidden_on' => $iId === 3 ? $iApp : 0
                            ];
                        }
                        return ['cell_1' => $aCells];
                    }
                };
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
