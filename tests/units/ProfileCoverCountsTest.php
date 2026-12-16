<?php

class ProfileCoverCountsTest extends BxDolTestCase
{
    public function testProfileViewsArePublicAggregateTextOnly(): void
    {
        $oMenu = new class extends BxBaseModProfileMenuViewMeta {
            public function __construct()
            {
                $this->_bIsApi = true;
                $this->_oContentProfile = new stdClass();
                $this->_oModule = (object)['_oConfig' => (object)['CNF' => [
                    'OBJECT_VIEWS' => 'profile_cover_test', 'FIELD_ID' => 'id', 'FIELD_VIEWS' => 'views'
                ]]];
            }

            public function views($iViews)
            {
                $this->_aContentInfo = ['id' => 123, 'views' => $iViews];
                return $this->_getMenuItemViews(['id' => 17, 'name' => 'views', 'title' => '']);
            }
        };

        $sKey = 'BxDolView!profile_cover_test123';
        $oView = new class {
            public $enabled = true;
            public $allowed = true;
            public function isAllowedViewView() { return $this->allowed; }
            public function isEnabled() { return $this->enabled; }
        };
        $GLOBALS['bxDolClasses'][$sKey] = $oView;
        try {
            $this->assertFalse($oMenu->views(23));
            $oMenu->setContentPublic(true);
            $this->assertFalse($oMenu->views(0));
            foreach ([1, 23] as $iCount) {
                $aItem = $oMenu->views($iCount);
                $this->assertSame(_tn('_view_n_views', $iCount), $aItem['title']);
                $this->assertSame('views', $aItem['name']);
                $this->assertSame('text', $aItem['content_type']);
                $this->assertSame('', $aItem['link']);
                $this->assertArrayNotHasKey('list', $aItem);
            }
            $oView->allowed = false;
            $this->assertFalse($oMenu->views(23));
            $oView->allowed = true;
            $oView->enabled = false;
            $this->assertFalse($oMenu->views(23));
        } finally {
            unset($GLOBALS['bxDolClasses'][$sKey]);
        }
    }
}
