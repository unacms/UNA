<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class TimelineVideoCacheTest extends BxDolIntegrationTestCase
{
    public function testAnEarlyVisitCannotFreezeAnEmptyPlayerInTheItemCache(): void
    {
        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');

        $oModule = BxDolModule::getInstance('bx_timeline');
        bx_import('Template', $oModule->_aModule);
        $sKey = 'test_timeline_video_' . bin2hex(random_bytes(8));
        $oCache = $oModule->getCacheItemObject();

        // Use the installed cache with an isolated key and simulate the transcoder becoming ready.
        $oTemplate = new class($oModule, $sKey) extends BxTimelineTemplate {
            private $oTimeline;
            public array $aNext = [];
            public int $iReads = 0;

            public function __construct($oModule, $sKey)
            {
                $this->oTimeline = $oModule;
                $this->_bIsApi = false;
                $this->_oConfig = new class($sKey) {
                    public function __construct(private string $sKey) {}
                    public function isCacheItem() { return true; }
                    public function getCacheItemKey($iId) { return $this->sKey; }
                    public function getCacheItemLifetime() { return 600; }
                };
            }

            public function getModule()
            {
                return $this->oTimeline;
            }

            public function getData(&$aEvent, $aBrowseParams = [])
            {
                ++$this->iReads;
                return $this->aNext;
            }
        };

        $aEvent = ['id' => 1, 'type' => 'bx_channels', 'action' => 'hashtag_added'];
        try {
            foreach(['videos', 'videos_attach'] as $sField) {
                $oCache->delData($sKey);
                $aPending = ['content' => [$sField => [7 => ['src_mp4' => false, 'src_mp4_hd' => '']]]];
                $oTemplate->aNext = $aPending;
                $this->assertSame($aPending, $oTemplate->getDataCached($aEvent));
                $this->assertEmpty($oCache->getData($sKey, 600));

                // Entries left over from an earlier version must recover without a manual cache clear.
                $oCache->setData($sKey, serialize($aPending), 600);
                $aReady = $aPending;
                $aReady['content'][$sField][7]['src_mp4'] = '/ready.mp4';
                $oTemplate->aNext = $aReady;
                $this->assertSame($aReady, $oTemplate->getDataCached($aEvent));
                $iReads = $oTemplate->iReads;
                $this->assertSame($aReady, $oTemplate->getDataCached($aEvent));
                $this->assertSame($iReads, $oTemplate->iReads);
            }

            foreach([
                ['videos' => [['src_mp4' => '', 'src_mp4_hd' => '/hd.mp4']]],
                ['videos_attach' => [['src' => '/cover.jpg', 'src_orig' => '/original']]],
                ['images' => [['src' => '/photo.jpg']]],
                'Rendered text',
            ] as $mixedContent) {
                $oCache->delData($sKey);
                $oTemplate->aNext = ['content' => $mixedContent];
                $this->assertSame($oTemplate->aNext, $oTemplate->getDataCached($aEvent));
                $this->assertNotEmpty($oCache->getData($sKey, 600));
            }
        } finally {
            $oCache->delData($sKey);
        }
    }
}
