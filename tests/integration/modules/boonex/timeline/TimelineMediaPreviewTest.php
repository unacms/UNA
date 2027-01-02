<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;

#[Group('integration')]
class TimelineMediaPreviewTest extends BxDolIntegrationTestCase
{
    #[TestWith(['bx_photos'])]
    #[TestWith(['bx_videos'])]
    public function testGuestBrowseStillDoesNotGrantItemAccess(string $sModule): void
    {
        $oModules = BxDolModuleQuery::getInstance();
        if (!$oModules->isEnabledByName('bx_timeline') || !$oModules->isEnabledByName($sModule))
            $this->markTestSkipped('Timeline or the media module is not installed.');

        $this->bxLoginAsAdmin();
        $iAuthor = (int)bx_get_logged_profile_id();
        $oDb = BxDolDb::getInstance();
        $oMedia = BxDolModule::getInstance($sModule);
        $oTimeline = BxDolModule::getInstance('bx_timeline');
        $oTemplate = (new ReflectionProperty(BxDolModuleProxy::class, '_oProxifiedObject'))->getValue($oTimeline->_oTemplate);
        $aParams = $oTimeline->getParams(BX_TIMELINE_VIEW_TIMELINE, BX_BASE_MOD_NTFS_TYPE_OWNER, $iAuthor, 0, 20);
        $aParams['return_data_type'] = 'array';
        $aConfig = $oMedia->_oConfig->CNF;
        $sTable = $aConfig['TABLE_ENTRIES'];
        $oStorage = BxDolStorage::getObjectInstance($aConfig['OBJECT_STORAGE']);
        $sFile = BX_DIRECTORY_PATH_TMP . 'timeline_media_' . getmypid() . '.png';
        $iFile = 0;
        $aEntries = $aEvents = [];
        $aGrant = $oDb->getRow("SELECT m.* FROM sys_acl_matrix m INNER JOIN sys_acl_actions a ON a.ID=m.IDAction WHERE m.IDLevel=:level AND a.Module=:module AND a.Name='view entry'", ['level' => MEMBERSHIP_ID_NON_MEMBER, 'module' => $sModule]);
        $bChanged = false;
        try {
            imagepng(imagecreatetruecolor(1200, 800), $sFile);
            $iFile = (int)$oStorage->storeFileFromPath($sFile, false, $iAuthor);
            $this->assertGreaterThan(0, $iFile);
            foreach ([BX_DOL_PG_ALL, BX_DOL_PG_MEONLY] as $sPrivacy) {
                $aBind = ['author' => $iAuthor, 'image' => $iFile, 'privacy' => $sPrivacy];
                $sVideo = '';
                if ($sModule === 'bx_videos') {
                    $sVideo = ", video_source='embed', video_embed_data=:data";
                    $aBind['data'] = serialize(['embed' => 'full-player', 'thumb' => 'https://example.org/still.png']);
                }
                $oDb->query("INSERT INTO `{$sTable}` SET author=:author, added=UNIX_TIMESTAMP(), changed=UNIX_TIMESTAMP(), title='Gallery preview', text='Full body', thumb=:image, allow_view_to=:privacy" . $sVideo, $aBind);
                $iEntry = $aEntries[] = (int)$oDb->lastId();
                // The Timeline copy looks public even for the private entry. Source privacy must win.
                $oDb->query("INSERT INTO bx_timeline_events SET owner_id=:author, object_owner_id=:author, object_id=:entry, type=:module, action='added', date=UNIX_TIMESTAMP(), published=UNIX_TIMESTAMP(), object_privacy_view=:privacy, title='Gallery preview', description='Full body'", [
                    'author' => $iAuthor, 'entry' => $iEntry, 'module' => $sModule, 'privacy' => BX_DOL_PG_ALL,
                ]);
                $aEvents[] = (int)$oDb->lastId();
            }

            $aPublic = $oDb->getRow('SELECT * FROM bx_timeline_events WHERE id=:id', ['id' => $aEvents[0]]);
            // Prime the shared cache as the author, then read the same event as a guest.
            $aFull = $oTemplate->getDataCached($aPublic, $aParams);
            $this->assertNotEmpty($aFull['content'][$sModule === 'bx_videos' ? 'top_raw' : 'images']);
            $this->bxBecomeGuest();
            $aParams['viewer_id'] = 0;
            if ($aGrant) {
                $oDb->query('DELETE FROM sys_acl_matrix WHERE IDLevel=:level AND IDAction=:action', ['level' => $aGrant['IDLevel'], 'action' => $aGrant['IDAction']]);
                $bChanged = true;
                $oDb->cleanMemoryAll();
            }
            $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $oMedia->serviceGetTimelinePostAllowedView($aPublic));
            $aList = array_column($oTemplate->getPosts($aParams), null, 'id');
            $this->assertArrayNotHasKey($aEvents[1], $aList);
            $this->assertArrayHasKey($aEvents[0], $aList);
            $aPreview = $aList[$aEvents[0]];
            $this->assertTrue($aPreview['browse_preview']);
            $this->assertSame(['title', 'images'], array_keys($aPreview['content']));
            $aImage = $aPreview['content']['images'][0];
            $this->assertNotSame($oStorage->getFileUrlById($iFile), $aImage['src']);
            $this->assertArrayNotHasKey('src_orig', $aImage);
            $aApi = $oTemplate->getPostApi($aPreview);
            $this->assertSame($aPreview['content'], $aApi['content']);
            $this->assertArrayNotHasKey('cmts', $aApi);
            $this->assertArrayNotHasKey('menu_actions', $aApi);
            $this->assertSame('', $oTemplate->getPost($aPublic, $aParams));
            $this->assertFalse($oTimeline->getApiV2Event($aEvents[0]));

            $aParams['return_data_type'] = 'html';
            [$sHtml] = $oTemplate->getPosts($aParams);
            $this->assertStringContainsString(htmlspecialchars($aImage['src'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), $sHtml);
            $this->assertStringContainsString('Gallery preview', $sHtml);
            $this->assertStringNotContainsString('full-player', $sHtml);
            $this->assertStringNotContainsString('Full body', $sHtml);

            // Check an untitled preview separately from the file storage URL.
            $aUntitled = $aPreview;
            $aUntitled['content']['title'] = '  ';
            $aUntitled['content']['images'][0]['src'] = 'https://example.org/still.png?w=300&h=200';
            $aOutline = $aParams;
            $aOutline['view'] = BX_TIMELINE_VIEW_OUTLINE;
            $sOutline = (new ReflectionMethod($oTemplate, '_renderBrowsePreview'))->invoke($oTemplate, $aUntitled, $aOutline);
            $this->assertStringContainsString('still.png?w=300&amp;h=200', $sOutline);
            $this->assertStringNotContainsString('<h2', $sOutline);
            $this->assertStringContainsString('-item-ind bx-def-padding-sec', $sOutline);
            $this->assertStringNotContainsString('bx-def-padding-bottom', $sOutline);

            // Start cold with the restricted viewer. An author must still get the full version.
            $oTimeline->deleteCacheItem($aEvents[0]);
            $oTemplate->forgetMemoryCacheItem($aEvents[0]);
            $aParams['return_data_type'] = 'array';
            $aCold = array_column($oTemplate->getPosts($aParams), null, 'id');
            $this->assertTrue($aCold[$aEvents[0]]['browse_preview']);
            $this->bxLoginAsAdmin();
            $aParams['viewer_id'] = $iAuthor;
            $aOwner = array_column($oTemplate->getPosts($aParams), null, 'id');
            $aOwnerContent = $aOwner[$aEvents[0]]['content'];
            $this->assertNotEmpty($sModule === 'bx_videos' ? $aOwnerContent['top_raw'] : $aOwnerContent['images'][0]['src_orig']);

            // A preview remains read-only even when mapped for a signed-in viewer.
            bx_import('ApiV2', $oTimeline->_aModule);
            $bPrevious = (new ReflectionProperty($oTemplate, '_bNoItemCache'))->getValue($oTemplate);
            try {
                $oApi = new BxTimelineApiV2();
                $aActivity = (new ReflectionMethod($oApi, '_activity'))->invoke($oApi, $aPreview);
                $this->assertSame(['reposted' => false, 'can_repost' => false], $aActivity['viewer']);
                $this->assertSame([
                    'reaction' => null, 'favorited' => false, 'can_react' => false,
                    'can_comment' => false, 'can_edit' => false, 'can_delete' => false,
                ], $aActivity['object']['viewer']);
            } finally {
                $oTemplate->setNoItemCache($bPrevious);
            }
        } finally {
            if ($bChanged) {
                $sSet = implode(', ', array_map(static fn($s) => "`$s`=:$s", array_keys($aGrant)));
                $oDb->query('INSERT INTO sys_acl_matrix SET ' . $sSet, $aGrant);
            }
            foreach ($aEvents as $iId) {
                $oTemplate->forgetMemoryCacheItem($iId);
                $oTimeline->deleteCacheItem($iId);
                $oDb->query('DELETE FROM bx_timeline_events WHERE id=:id', ['id' => $iId]);
                foreach (['photos', 'videos', 'files', 'links'] as $sType)
                    $oDb->query("DELETE FROM bx_timeline_ef_{$sType} WHERE event_id=:id", ['id' => $iId]);
            }
            foreach ($aEntries as $iId) {
                $oDb->query("DELETE FROM `{$sTable}` WHERE id=:id", ['id' => $iId]);
                $oDb->query('DELETE FROM sys_seo_links WHERE module=:module AND param_value=:id', ['module' => $sModule, 'id' => $iId]);
            }
            if ($iFile) {
                BxDolTranscoderImage::getObjectInstance($aConfig['OBJECT_IMAGES_TRANSCODER_GALLERY'])->onDeleteFileOrig($iFile);
                $oStorage->deleteFile($iFile, $iAuthor);
            }
            @unlink($sFile);
            $oDb->cleanMemoryAll();
        }
    }
}
