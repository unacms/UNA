<?php

class BxTimelineGuestCountTest extends BxDolTestCase
{
    public function testGuestActionIncludesTheVisibleCount(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $oMenu = BxDolMenu::getObjectInstance('bx_timeline_menu_item_actions');
        $aItem = ['title' => 'Reply "now"', 'link' => 'javascript:void(0)', 'area_label_count' => 12];
        $sAttrs = $this->bxCallProtected($oMenu, '_getMenuAttrs', $aItem);
        $this->assertStringContainsString('aria-label="Reply &quot;now&quot; 12"', $sAttrs);
        $this->assertSame(1, preg_match_all('/aria-label=/', $sAttrs));
        $aItem['area_label_count'] = 0;
        $this->assertSame('Reply &quot;now&quot;', $this->bxCallProtected($oMenu, '_getMenuAreaLabel', $aItem));
        $aItem['area_label'] = 'Open replies';
        $aItem['area_label_count'] = 2;
        $this->assertSame('Open replies 2', $this->bxCallProtected($oMenu, '_getMenuAreaLabel', $aItem));
        unset($aItem['area_label_count'], $aItem['area_label']);
        $this->assertSame('', $this->bxCallProtected($oMenu, '_getMenuAreaLabel', $aItem));
    }
}
