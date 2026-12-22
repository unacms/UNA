<?php

class BxPostsGuestLayoutTest extends BxPostsTestCase
{
    protected function page()
    {
        bx_import('PageEntry', $this->_oModule->_aModule);
        return new class extends BxPostsPageEntry {
            public function __construct()
            {
                $this->MODULE = 'bx_posts';
            }

            public function role($aBlock)
            {
                return $this->_getGuestPostRole($aBlock);
            }

            public function prepares($aCells)
            {
                return $this->_canPrepareGuestPost($aCells);
            }

            public function supportsLayout($aObject, $aSection = [])
            {
                $this->_aObjectOwn = array_intersect_key($aObject, self::SECTION_DEFAULTS);
                $this->_aObject = self::resolveSectionSettings($aObject, $aSection);
                return $this->_isDefaultPostLayout();
            }
        };
    }

    public function testRecognizesOnlyTheOriginalPostSlots(): void
    {
        $oPage = $this->page();
        foreach ([
            ['entity_breadcrumb', 1, 1, 13, 'trail'],
            ['entity_author', 2, 1, 13, 'byline'],
            ['entity_text_block', 2, 2, 13, 'article'],
            ['entity_context', 3, 1, 13, 'context'],
            ['entity_info', 3, 2, 11, 'details']
        ] as [$sMethod, $iCell, $iOrder, $iBox, $sRole]) {
            $aBlock = [
                'type' => 'service', 'module' => 'bx_posts', 'cell_id' => $iCell,
                'order' => $iOrder, 'designbox_id' => $iBox,
                'content' => serialize(['module' => 'bx_posts', 'method' => $sMethod])
            ];
            $this->assertSame($sRole, $oPage->role($aBlock));
            $aBlock['content'] = BxDolService::getSerializedService('bx_posts', $sMethod);
            $this->assertSame($sRole, $oPage->role($aBlock));
            foreach (['hidden_on' => 1, 'async' => 1, 'class' => 'custom', 'padding_size' => 'large',
                      'title_hidden_on' => 1, 'bg_hidden_on' => 1, 'order' => 9, 'cell_id' => 4,
                      'designbox_id' => 3, 'type' => 'html', 'content' => 'invalid',
                      'module' => 'other'] as $sKey => $mixedValue) {
                $this->assertSame('', $oPage->role([$sKey => $mixedValue] + $aBlock), $sKey);
            }
        }
    }

    public function testOnlyPrepareRenderedDefaultBlocks(): void
    {
        $oPage = $this->page();
        $aCells = [1 => ['trail'], 2 => ['byline', 'article', ''], 3 => ['details', '']];
        $this->assertTrue($oPage->prepares($aCells));
        $this->assertTrue($oPage->prepares([3 => ['context', 'details', '']] + $aCells));
        foreach ([[1 => []], [1 => ['trail', '']], [2 => ['article']], [2 => ['', 'byline', 'article']],
                  [2 => ['byline', '']], [3 => []], [3 => ['', 'details']], [3 => ['context']]] as $aCustom)
            $this->assertFalse($oPage->prepares($aCustom + $aCells));
    }

    public function testCustomLayoutAndPageCoverArePreserved(): void
    {
        $oPage = $this->page();
        $aPage = ['template' => 'layout_topbottom_area_bar_right.html', 'cover' => null];
        $this->assertTrue($oPage->supportsLayout($aPage));
        $aExplicit = [
            'cover' => '1', 'cover_image' => '0', 'cover_hidden_on' => '0',
            'title_show' => BxDolCover::getInstance()->isEnabled() ? '1' : '0', 'title_hidden_on' => 0
        ];
        $this->assertTrue($oPage->supportsLayout($aExplicit + $aPage));
        $this->assertTrue($oPage->supportsLayout($aPage, $aExplicit));
        $this->assertTrue($oPage->supportsLayout(['cover' => 1] + $aPage, ['cover' => 2]));
        $this->assertFalse($oPage->supportsLayout($aPage, ['cover' => 2]));
        $this->assertFalse($oPage->supportsLayout($aPage, ['cover_image' => 4]));
        foreach (['template' => 'custom.html', 'cover' => 0, 'cover_image' => 5,
                  'title_show' => 2, 'title_hidden_on' => 1,
                  'cover_title' => 'Custom title', 'cover_hidden_on' => 2] as $sKey => $mixedValue)
            $this->assertFalse($oPage->supportsLayout([$sKey => $mixedValue] + $aPage));
    }
}
