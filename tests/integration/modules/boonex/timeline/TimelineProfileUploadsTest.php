<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class TimelineProfileUploadsTest extends BxDolIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_timeline'))
            $this->markTestSkipped('Timeline is not installed.');
    }

    public function testBothBlocksAreAvailableInStudioWithoutReplacingFeedBlocks(): void
    {
        foreach (['photos' => 'images', 'videos' => 'videos'] as $sField => $sFeed) {
            $aRows = BxDolDb::getInstance()->getAll(
                "SELECT `content`, `active_api` FROM `sys_pages_blocks` WHERE `object`='' AND `module`='bx_timeline'
                 AND `title_system` IN (:gallery, :feed) ORDER BY `title_system`",
                ['gallery' => '_bx_timeline_page_block_title_system_profile_' . $sField, 'feed' => '_bx_timeline_page_block_title_system_view_media_' . $sFeed]
            );
            $this->assertCount(2, $aRows);
            $aGallery = unserialize($aRows[0]['content'], ['allowed_classes' => false]);
            $this->assertSame(['module' => 'bx_timeline', 'method' => 'get_block_profile_' . $sField, 'params' => ['{type}']], $aGallery);
            $this->assertSame(0, (int)$aRows[0]['active_api']);
            $this->assertSame('get_block_view_media_' . $sFeed, unserialize($aRows[1]['content'], ['allowed_classes' => false])['method']);
        }
    }

    public function testUploadsArePagedByFileAndRestrictedToVisibleDirectPosts(): void
    {
        $this->bxBecomeGuest();
        $oProfile = BxDolProfile::getInstanceByAccount($this->bxAccount()->id());
        $this->assertNotEmpty($oProfile);
        $iProfile = (int)$oProfile->id();
        $oTimeline = BxDolModule::getInstance('bx_timeline');
        $oDb = $oTimeline->_oDb;
        $oStorage = BxDolStorage::getObjectInstance($oTimeline->_oConfig->getObject('storage_photos'));
        $sPath = BX_DIRECTORY_PATH_TMP . 'timeline_profile_' . getmypid() . '.png';
        $aFiles = $aEvents = [];
        $aGet = $_GET;
        try {
            imagepng(imagecreatetruecolor(180, 120), $sPath);
            for ($i = 0; $i < 3; ++$i) {
                $aFiles[$i] = (int)$oStorage->storeFileFromPath($sPath, false, $i == 2 ? 0 : $iProfile);
                $this->assertGreaterThan(0, $aFiles[$i]);
            }

            $aPost = [
                'owner_id' => $iProfile, 'object_id' => $iProfile, 'object_owner_id' => $iProfile,
                'type' => 'timeline_common_post', 'action' => '', 'system' => 0,
                'title' => 'Timeline gallery fixture', 'object_privacy_view' => BX_DOL_PG_ALL, 'date' => time()
            ];
            $aVariants = [
                [], ['owner_id' => 0], ['object_privacy_view' => BX_DOL_PG_MEONLY],
                ['owner_id' => -$iProfile], ['object_id' => -$iProfile], ['object_owner_id' => -$iProfile],
                ['system' => 1], ['type' => 'timeline_common_repost'], ['active' => 0],
                ['status' => 'deleted'], ['status_admin' => 'hidden'], ['date' => time() + 3600]
            ];
            foreach ($aVariants as $i => $aChanges) {
                $aEvents[$i] = (int)$oDb->insertEvent($aChanges + $aPost);
                $this->assertGreaterThan(0, $aEvents[$i]);
                $this->assertTrue($oDb->saveMedia('photo', $aEvents[$i], $aFiles[0]));
            }
            $this->assertTrue($oDb->saveMedia('photo', $aEvents[0], $aFiles[1]));
            $this->assertTrue($oDb->saveMedia('photo', $aEvents[1], $aFiles[2]));

            $aPage = $oDb->getProfileUploads($iProfile, 'photo', 0, 2);
            $this->assertSame([$aEvents[1], $aEvents[0]], array_map('intval', array_column($aPage, 'id')));
            $aNext = $oDb->getProfileUploads($iProfile, 'photo', 2, 1);
            $this->assertSame($aFiles[1], (int)$aNext[0]['media_id']);
            $this->assertSame([], $oDb->getProfileUploads($iProfile, 'file', 0, 1));
            $this->assertSame([], $oTimeline->serviceGetBlockProfileVideos($oProfile->getModule(), -1));
            $this->assertSame([], $oTimeline->serviceGetBlockProfilePhotos('', $oProfile->getContentId()));

            $_GET['tl_photos_start'] = 1;
            $aBlock = $oTimeline->serviceGetBlockProfilePhotos($oProfile->getModule(), $oProfile->getContentId());
            $this->assertStringContainsString('bx-tl-profile-uploads', $aBlock['content']);
            $this->assertStringContainsString($oTimeline->_oConfig->getItemViewUrl(['id' => $aEvents[0]]), $aBlock['content']);
            $this->assertStringNotContainsString('tl_videos_start', $aBlock['content']);

            $this->bxLoginAsAdmin();
            $aOwner = $oDb->getProfileUploads($iProfile, 'photo', 0, 1);
            $this->assertSame($aEvents[2], (int)$aOwner[0]['id']);
        } finally {
            $_GET = $aGet;
            foreach ($aEvents as $iEvent) {
                if (!$iEvent)
                    continue;
                $oDb->deleteMedia('photo', $iEvent);
                $oDb->deleteEvent(['id' => $iEvent]);
                BxDolPageQuery::deleteSeoLink('bx_timeline', 'bx_timeline', $iEvent);
            }
            foreach (array_filter($aFiles) as $iFile)
                $oStorage->deleteFile($iFile);
            if (is_file($sPath))
                unlink($sPath);
        }
    }
}
