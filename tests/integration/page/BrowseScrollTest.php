<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

#[Group('integration')]
class BrowseScrollTest extends BxDolIntegrationTestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testScrollEnhancesOnlyAnEnabledBrowsePager(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');

        $this->bxBecomeGuest();
        $oModule = BxDolModule::getInstance('bx_posts');
        BxDolPage::getObjectInstance('bx_posts_home', $oModule->_oTemplate);
        $_SERVER['REQUEST_URI'] = '/posts-home?category=3';
        $oBrowse = $oModule->getObjectBrowse('public');
        $oBrowse->aCurrent['paginate'] = ['start' => 0, 'perPage' => 4, 'num' => 5];
        $aBlock = ['object' => 'bx_posts_home', 'id' => 61];
        BxDolPage::setBlockProcessing($aBlock);

        // Only this process sees the setting changes.
        getParam('sys_browse_infinite_scroll');
        $oParams = new ReflectionProperty(BxDolDb::class, '_aParams');
        $aParams = $oParams->getValue();
        $oParams->setValue(null, array_replace($aParams, ['sys_browse_infinite_scroll' => '']));
        $this->assertStringNotContainsString('bx-browse-scroll', $oBrowse->showPagination());
        $oParams->setValue(null, array_replace($aParams, ['sys_browse_infinite_scroll' => 'on']));

        foreach ([false, true] as $bAjax) {
            $oBrowse->setAjaxPaginate($bAjax);
            $sPager = $oBrowse->showPagination();
            $this->assertStringContainsString('bx-browse-scroll', $sPager);
            $this->assertStringContainsString('data-block="61"', $sPager);
            $this->assertStringContainsString('start=4', $sPager);
            $this->assertSame($bAjax, str_contains($sPager, 'loadDynamicBlockAutoPaginate'));
        }

        $this->assertStringNotContainsString('bx-browse-scroll', $oBrowse->showPagination(true));
        $oBrowse->aCurrent['paginate']['on_top'] = true;
        $this->assertStringNotContainsString('bx-browse-scroll', $oBrowse->showPagination());
        unset($oBrowse->aCurrent['paginate']['on_top']);
        BxDolPage::setBlockProcessing(['object' => 'sys_home', 'id' => 62]);
        $this->assertStringNotContainsString('bx-browse-scroll', $oBrowse->showPagination());
        BxDolPage::unsetBlockProcessing();
        $this->assertStringNotContainsString('bx-browse-scroll', $oBrowse->showPagination());
        BxDolPage::setBlockProcessing($aBlock);
        $oBrowse->aCurrent['paginate']['num'] = 4;
        $this->assertSame('', $oBrowse->showPagination());
    }
}
