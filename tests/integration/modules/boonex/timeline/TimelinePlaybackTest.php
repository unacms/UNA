<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class TimelinePlaybackTest extends BxDolIntegrationTestCase
{
    private function timeline()
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        return BxDolModule::getInstance('bx_timeline');
    }

    private function renderVideo($oTemplate): string
    {
        $aEvent = ['id' => 42];
        $aParams = ['view' => 'home', 'dynamic_mode' => false];
        $aVideos = [['id' => 7, 'src' => 'poster.jpg', 'src_orig' => 'movie.mp4']];
        $oTemplate = (new ReflectionProperty($oTemplate, '_oProxifiedObject'))->getValue($oTemplate);
        $oMethod = new ReflectionMethod($oTemplate, '_getTmplVarsVideos');
        $aResult = $oMethod->invokeArgs($oTemplate, [$aVideos, true, &$aEvent, &$aParams]);
        return $aResult['items'][0]['item'];
    }

    public function testPlaybackFollowsViewerAndResetFollowsSite(): void
    {
        $oModule = $this->timeline();
        $oDb = $oModule->_oDb;
        $oConfig = $oModule->_oConfig;
        $oSite = new ReflectionProperty($oConfig, '_sVideosAutoplay');
        $sSite = $oSite->getValue($oConfig);
        $this->bxLoginAsUser();
        $iUser = (int)getLoggedId();
        $sUser = $oDb->getAutoplayChoice($iUser);
        $this->bxLoginAsAdmin();
        $iAdmin = (int)getLoggedId();
        $sAdmin = $oDb->getAutoplayChoice($iAdmin);
        $this->assertNotSame($iAdmin, $iUser);
        try {
            $oSite->setValue($oConfig, 'on');
            $this->assertTrue($oDb->setAutoplayChoice($iAdmin, 'off'));
            $this->assertTrue($oDb->setAutoplayChoice($iUser, 'on_mute'));
            $this->assertFalse($oDb->setAutoplayChoice($iAdmin, 'invalid'));
            $this->assertSame('off', $oConfig->getVideosAutoplay());
            $this->assertStringNotContainsString('<iframe', $this->renderVideo($oModule->_oTemplate));

            $this->bxLoginAsUser();
            $this->assertSame('on_mute', $oConfig->getVideosAutoplay());
            $this->assertStringContainsString('video/42/7/', $this->renderVideo($oModule->_oTemplate));
            $this->assertTrue($oDb->setAutoplayChoice($iUser, ''));
            $this->assertSame('on', $oConfig->getVideosAutoplay());
            $oSite->setValue($oConfig, 'off');
            $this->assertSame('off', $oConfig->getVideosAutoplay());
            $this->assertTrue($oDb->setAutoplayChoice($iUser, 'on'));
            $this->assertSame('on', $oConfig->getVideosAutoplay());

            $this->bxBecomeGuest();
            $this->assertFalse($oDb->setAutoplayChoice(0, 'on'));
            $this->assertFalse($oModule->servicePlaybackSettings());
            $this->assertSame('off', $oConfig->getVideosAutoplay());
        } finally {
            $oSite->setValue($oConfig, $sSite);
            $oDb->setAutoplayChoice($iUser, $sUser);
            $oDb->setAutoplayChoice($iAdmin, $sAdmin);
        }
    }

    public function testTimelineClearsChoiceOnAccountDeletion(): void
    {
        $this->bxLoginAsUser();
        $oModule = $this->timeline();
        $iUser = (int)getLoggedId();
        $oDb = $oModule->_oDb;
        $sUser = $oDb->getAutoplayChoice($iUser);
        try {
            $this->assertTrue($oDb->setAutoplayChoice($iUser, 'on'));
            bx_import('Response', $oModule->_aModule);
            $oResponse = new BxTimelineResponse();
            $oResponse->response((object)['sUnit' => 'account', 'sAction' => 'delete', 'iObject' => $iUser, 'aExtras' => []]);
            $this->assertSame('', $oDb->getAutoplayChoice($iUser));
        } finally {
            $oDb->setAutoplayChoice($iUser, $sUser);
        }
    }
}
