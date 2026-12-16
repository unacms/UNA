<?php

class BxTimelineGuestCountTest extends BxDolTestCase
{
    public function testGuestActionIncludesTheVisibleCount(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $oMenu = BxDolMenu::getObjectInstance('bx_timeline_menu_item_actions');
        $aItem = ['title' => 'Reply "now"', 'link' => 'javascript:void(0)', 'guest_comment_count' => 12];
        $sAttrs = $this->bxCallProtected($oMenu, '_getMenuAttrs', $aItem);
        $this->assertStringContainsString('aria-label="Reply &quot;now&quot; 12"', $sAttrs);
        $this->assertSame(1, preg_match_all('/aria-label=/', $sAttrs));
        $aItem['guest_comment_count'] = 0;
        $this->assertSame('Reply &quot;now&quot;', $this->bxCallProtected($oMenu, '_getMenuAreaLabel', $aItem));
        unset($aItem['guest_comment_count']);
        $this->assertSame('', $this->bxCallProtected($oMenu, '_getMenuAreaLabel', $aItem));
    }
}
