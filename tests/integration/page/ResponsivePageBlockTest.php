<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ResponsivePageBlockTest extends BxDolIntegrationTestCase
{
    public function testOnlyWidthRestrictedBlocksWaitForTheBrowser(): void
    {
        $this->bxBecomeGuest();
        $aGet = $_GET;
        $aServer = $_SERVER;
        try {
            $_GET = [];
            $_SERVER['REQUEST_METHOD'] = 'GET';
            $_SERVER['REQUEST_URI'] = '/about?category=2&name=%22test';
            $oPage = new class(BxDolPageQuery::getPageObject('sys_about'), false) extends BxTemplPage {
                public bool $app = false;
                public int $mask = 0;
                public int $async = 0;
                public bool $allowed = true;
                public int $calls = 0;

                protected function isNexusApp()
                {
                    return $this->app;
                }

                public function cacheKey($prefix = false)
                {
                    return $this->_getPageCacheKey($prefix);
                }

                public function processPageBlock(&$aBlock, $bApi = false)
                {
                    $aBlock['hidden_on'] = $this->mask;
                    $aBlock['async'] = $this->async;
                    $aBlock['title_hidden_on'] = 7;
                }

                protected function _isVisibleBlock($a)
                {
                    return $this->allowed;
                }

                protected function _getBlockCodeWithCache(&$aBlock, $iAsync = 0)
                {
                    $this->calls++;
                    return $iAsync ? 'configured-placeholder' : 'rendered-content';
                }

                public function draw(): string
                {
                    $this->calls = 0;
                    return implode('', array_filter($this->_getPageCodeVars(), 'is_string'));
                }
            };

            foreach ([0, 8] as $iMask) {
                $oPage->mask = $iMask;
                $this->assertStringContainsString('rendered-content', $oPage->draw());
            }
            $sKey = $oPage->cacheKey();
            $sPrefix = $oPage->cacheKey(true);
            $oPage->app = true;
            $this->assertNotSame($sKey, $oPage->cacheKey());
            $this->assertSame($sPrefix, $oPage->cacheKey(true));
            foreach ([8, 9] as $iMask) {
                $oPage->mask = $iMask;
                $this->assertStringNotContainsString('bx-page-block-', $oPage->draw());
                $this->assertSame(0, $oPage->calls);
            }
            $oPage->app = false;
            foreach ([1, 2, 4, 6, 9] as $iMask) {
                $oPage->mask = $iMask;
                $sHtml = $oPage->draw();
                $this->assertSame(0, $oPage->calls);
                $this->assertStringContainsString('data-bx-responsive', $sHtml);
                $this->assertStringContainsString('<noscript>', $sHtml);
                $this->assertStringContainsString('category=2&amp;name=%22test&amp;bx_render_blocks=', $sHtml);
                $this->assertStringNotContainsString('rendered-content', $sHtml);
            }

            $oPage->setSubPage();
            $sEmbedded = $oPage->draw();
            $this->assertStringContainsString('rendered-content', $sEmbedded);
            $this->assertStringNotContainsString('data-bx-responsive', $sEmbedded);
            $oPage->setSubPage(false);

            $oPage->allowed = false;
            $this->assertStringNotContainsString('data-bx-responsive', $oPage->draw());
            $this->assertSame(0, $oPage->calls);
            $oPage->allowed = true;
            $oPage->async = 1;
            $this->assertStringContainsString('configured-placeholder', $oPage->draw());
            $oPage->async = 0;
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $this->assertStringContainsString('rendered-content', $oPage->draw());
            $_SERVER['REQUEST_METHOD'] = 'GET';
            $_GET['bx_render_blocks'] = 'phone';
            $this->assertStringNotContainsString('rendered-content', $oPage->draw());
            $this->assertSame(0, $oPage->calls);
            $_GET['bx_render_blocks'] = 'tablet';
            $this->assertStringContainsString('rendered-content', $oPage->draw());

            foreach ([7, 15] as $iMask) {
                $oPage->mask = $iMask;
                $this->assertStringNotContainsString('bx-page-block-', $oPage->draw());
                $this->assertSame(0, $oPage->calls);
            }
        } finally {
            $_GET = $aGet;
            $_SERVER = $aServer;
        }
    }

    public function testResponsiveFetchChecksCurrentPageAndBlockBeforeCallingTheService(): void
    {
        $this->bxBecomeGuest();
        $aGet = $_GET;
        try {
            $_GET = ['dynamic' => 'visible'];
            $oPage = new class(BxDolPageQuery::getPageObject('sys_about'), false) extends BxTemplPage {
                public bool $available = true;
                public bool $visible = true;
                public bool $allowed = true;
                public int $calls = 0;

                public array $overrides = [];
                public bool $app = false;

                public function processPageBlock(&$aBlock, $bApi = false)
                {
                    $aBlock = array_replace($aBlock, $this->overrides);
                }

                protected function isNexusApp()
                {
                    return $this->app;
                }

                public function isVisiblePage()
                {
                    return $this->visible ? true : 'Access denied';
                }

                public function isAvailablePage()
                {
                    return $this->available;
                }

                protected function _isVisibleBlock($a)
                {
                    return $this->allowed && !empty($a['visible_for_levels']);
                }

                protected function _getBlockCodeWithCache(&$aBlock, $iAsync = 0)
                {
                    $this->calls++;
                    $aBlock['class'] = 'from-service';
                    return 'allowed';
                }

                public function draw($oQuery)
                {
                    $this->_oQuery = $oQuery;
                    return $this->_getBlockOnlyCode(11);
                }
            };

            $aBlock = ['id' => 11, 'active' => 1, 'cell_id' => 1, 'hidden_on' => 1, 'visible_for_levels' => 1];
            $oQuery = $this->createStub(BxDolPageQuery::class);
            $oQuery->method('getPageBlock')->willReturnCallback(static function () use (&$aBlock) {
                return $aBlock;
            });

            $oPage->available = false;
            $this->assertSame('', $oPage->draw($oQuery));
            $oPage->available = true;
            $oPage->visible = false;
            $this->assertSame('', $oPage->draw($oQuery));
            $oPage->visible = true;
            $oPage->allowed = false;
            $this->assertSame('', $oPage->draw($oQuery));
            $oPage->allowed = true;
            $aBlock['active'] = 0;
            $this->assertSame('', $oPage->draw($oQuery));
            $aBlock['active'] = 1;
            $aBlock['cell_id'] = 0;
            $this->assertSame('', $oPage->draw($oQuery));
            $aBlock['cell_id'] = 999;
            $this->assertSame('', $oPage->draw($oQuery));
            $this->assertSame(0, $oPage->calls);

            $aBlock['cell_id'] = 1;
            foreach ([7, 15] as $iMask) {
                $oPage->overrides = ['hidden_on' => $iMask];
                $this->assertSame('', $oPage->draw($oQuery));
            }
            $oPage->overrides = ['visible_for_levels' => 0];
            $this->assertSame('', $oPage->draw($oQuery));
            $oPage->app = true;
            $oPage->overrides = ['hidden_on' => 9];
            $this->assertSame('', $oPage->draw($oQuery));
            $this->assertSame(0, $oPage->calls);

            $oPage->overrides = [];
            $this->assertStringContainsString('data-bx-block-class="from-service"', $oPage->draw($oQuery));
            $this->assertSame(1, $oPage->calls);
            $_GET['dynamic'] = 'tab';
            $this->assertSame('allowed', $oPage->draw($oQuery));
        } finally {
            $_GET = $aGet;
        }
    }
}
