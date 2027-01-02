<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ChannelsHashtagImportTest extends BxDolIntegrationTestCase
{
    public function testHistoricalLinksStayPublicDatedAndIdempotent(): void
    {
        $oModules = BxDolModuleQuery::getInstance();
        if(!$oModules->isEnabledByName('bx_channels') || !$oModules->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts and Channels must be installed.');

        $this->bxLoginAsAdmin();
        $iAuthor = (int)bx_get_logged_profile_id();
        $this->assertGreaterThan(0, $iAuthor);
        $oChannels = BxDolModule::getInstance('bx_channels');
        bx_import('ImportQuery', $oChannels->_aModule);
        $oDb = BxDolDb::getInstance();
        $sTag = 'zqimport' . bin2hex(random_bytes(6));
        $iDate = time() - 86400;
        $aPostIds = [];
        $aKeys = [];
        try {
            // Seed the keyword table directly, as it was before Channels was enabled.
            $aPrivate = array_fill(0, 20, [$iAuthor, '2', $iDate, 'active']);
            foreach(array_merge($aPrivate, [
                [$iAuthor, '3', $iDate, 'active'],
                [$iAuthor, '3', $iDate - 60, 'active'],
                [$iAuthor, '2', $iDate, 'active'],
                [$iAuthor, '-7', $iDate, 'active'],
                [-$iAuthor, '3', $iDate, 'active'],
                [$iAuthor, '3', time() + 3600, 'active'],
                [$iAuthor, '3', $iDate, 'hidden'],
            ]) as [$iOwner, $sView, $iPublished, $sStatus]) {
                $oDb->query("INSERT INTO `bx_posts_posts` SET `author`=:author, `added`=:added, `published`=:published,
                    `title`=:title, `text`='', `allow_view_to`=:view, `status`=:status, `status_admin`='active'",
                    ['author' => $iOwner, 'added' => $iDate, 'published' => $iPublished, 'title' => $sTag, 'view' => $sView, 'status' => $sStatus]);
                $aPostIds[] = $iId = (int)$oDb->lastId();
                $oDb->query("INSERT INTO `bx_posts_meta_keywords` SET `object_id`=:id, `keyword`=:tag", ['id' => $iId, 'tag' => $sTag]);
                $aKeys[] = (int)$oDb->lastId();
            }
            $oDb->cleanMemoryAll();

            $aPrivateBatch = BxCnlImportQuery::runBatch($oChannels, 'bx_posts', $aKeys[0] - 1);
            $this->assertSame(0, $aPrivateBatch['added']);
            $this->assertSame($aKeys[19], $aPrivateBatch['after']);
            $this->assertEmpty($oChannels->_oDb->getChannelIdByName($sTag));
            $aBatch = BxCnlImportQuery::runBatch($oChannels, $aPrivateBatch['source'], $aPrivateBatch['after']);
            $this->assertSame(2, $aBatch['added']);
            $this->assertSame(end($aKeys), $aBatch['after']);
            $this->assertSame(0, BxCnlImportQuery::runBatch($oChannels, 'bx_posts', $aPrivateBatch['after'])['added']);

            $iChannel = (int)$oChannels->_oDb->getChannelIdByName($sTag);
            $this->assertGreaterThan(0, $iChannel);
            $aRows = $oDb->getAll("SELECT * FROM `bx_cnl_content` WHERE `cnl_id`=:id ORDER BY `id`", ['id' => $iChannel]);
            $this->assertSame(array_slice($aPostIds, 20, 2), array_map('intval', array_column($aRows, 'content_id')));
            $this->assertSame([$iDate, $iDate - 60], array_map('intval', array_column($aRows, 'date')));
            $aChannel = $oDb->getRow("SELECT * FROM `bx_cnl_data` WHERE `id`=:id", ['id' => $iChannel]);
            $this->assertSame(2, (int)$aChannel['contents']);
            $this->assertSame($iDate, (int)$aChannel['lc_date']);
            $this->assertSame((int)$aRows[0]['id'], (int)$aChannel['lc_id']);

            if($oModules->isEnabledByName('bx_timeline')) {
                foreach($aRows as $aRow) {
                    $aDates = $oDb->getColumn("SELECT `date` FROM `bx_timeline_events` WHERE `type`='bx_channels' AND `action`='hashtag_added' AND `object_id`=:id", ['id' => $aRow['id']]);
                    $this->assertSame([(int)$aRow['date']], array_map('intval', $aDates));
                }
            }
            if($oModules->isEnabledByName('bx_notifications'))
                $this->assertSame(0, (int)$oDb->getOne("SELECT COUNT(*) FROM `bx_notifications_events` WHERE `type`='bx_channels' AND `action`='hashtag_added_notif' AND `object_id`=:id", ['id' => $iChannel]));
        } finally {
            foreach($aPostIds as $iId) {
                $oChannels->removeContentFromChannel($iId, 'bx_posts');
                $oDb->query("DELETE FROM `bx_posts_meta_keywords` WHERE `object_id`=:id", ['id' => $iId]);
                $oDb->query("DELETE FROM `bx_posts_posts` WHERE `id`=:id", ['id' => $iId]);
            }
            $iChannel = (int)$oChannels->_oDb->getChannelIdByName($sTag);
            if($iChannel && ($oProfile = BxDolProfile::getInstanceByContentAndType($iChannel, 'bx_channels')))
                $oProfile->delete(false, true, true);
            $oDb->cleanMemoryAll();
        }
    }
}
