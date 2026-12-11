<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * The RSS feed of a podcast (BxPodcastsFeed): its channel and episode tags, its enclosure, and
 * that only a public podcast is a feed. The test makes its own podcast and episode and removes
 * them, so it runs on any site with Podcasts installed. Skips without bx_podcasts.
 */
#[Group('integration')]
class PodcastsFeedTest extends BxDolIntegrationTestCase
{
    protected $_iPodcastId = 0;
    protected $_iPrivateId = 0;
    protected $_iFileId = 0;
    protected $_iProfileId = 0;
    protected $_sTmp = '';

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_podcasts'))
            $this->markTestSkipped('Podcasts is not installed.');

        $this->bxLoginAsAdmin();
        $this->_iProfileId = (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($this->bxAccount('admin')->id());
        $this->assertGreaterThan(0, $this->_iProfileId, 'The test admin has no profile.');

        // a few frames of silence: MPEG-1 Layer III, 128 kbps, 44.1 kHz, no CRC
        $this->_sTmp = tempnam(sys_get_temp_dir(), 'podcast') . '.mp3';
        file_put_contents($this->_sTmp, str_repeat("\xFF\xFB\x90\x64" . str_repeat("\x00", 413), 4));

        $oStorage = BxDolStorage::getObjectInstance('bx_podcasts_files');
        $this->assertNotFalse($oStorage, 'The module storage is not there.');
        $this->_iFileId = (int)$oStorage->storeFileFromPath($this->_sTmp, false, $this->_iProfileId, 0);
        $this->assertGreaterThan(0, $this->_iFileId, 'The episode file was not stored.');

        $oDb = BxDolDb::getInstance();
        $iNow = time();
        foreach ([['public', BX_DOL_PG_ALL], ['private', BX_DOL_PG_MEONLY]] as $a) {
            $oDb->query("INSERT INTO `bx_podcasts_podcasts` SET `author` = :author, `added` = :now, `changed` = :now, `thumb` = 0, `title` = :title, `text` = 'A podcast about testing', `labels` = '', `location` = '', `category` = :category, `allow_view_to` = :privacy, `status` = 'active', `status_admin` = 'active'", [
                'author' => $this->_iProfileId,
                'now' => $iNow,
                'title' => 'Feed test ' . $a[0],
                'privacy' => $a[1],
                'category' => '8',
            ]);
            $iId = (int)$oDb->getOne("SELECT LAST_INSERT_ID()");
            if ($a[0] === 'public')
                $this->_iPodcastId = $iId;
            else
                $this->_iPrivateId = $iId;
        }
        $this->assertGreaterThan(0, $this->_iPodcastId);
        $this->assertGreaterThan(0, $this->_iPrivateId);

        $oModule = BxDolModule::getInstance('bx_podcasts');
        $oModule->_oDb->associateFileWithContent($this->_iPodcastId, $this->_iFileId, $this->_iProfileId, 'Episode one');
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();

        // A setUp that skipped (Podcasts is not installed) made nothing, and its tables are not there.
        if ($this->_iPodcastId || $this->_iPrivateId) {
            $oDb->query("DELETE FROM `bx_podcasts_files2podcasts` WHERE `content_id` IN (:a, :b)", ['a' => $this->_iPodcastId, 'b' => $this->_iPrivateId]);
            $oDb->query("DELETE FROM `bx_podcasts_podcasts` WHERE `id` IN (:a, :b)", ['a' => $this->_iPodcastId, 'b' => $this->_iPrivateId]);
        }

        $oStorage = BxDolStorage::getObjectInstance('bx_podcasts_files');
        if ($oStorage && $this->_iFileId && $oStorage->getFile($this->_iFileId))
            $oStorage->deleteFile($this->_iFileId, 0);

        if ($this->_sTmp && file_exists($this->_sTmp))
            unlink($this->_sTmp);

        $oDb->cleanMemoryAll();
        parent::tearDown();
    }

    public function testTheFeedOfAPublicPodcast(): void
    {
        $oModule = BxDolModule::getInstance('bx_podcasts');
        bx_import('Feed', $oModule->_aModule);
        $oFeed = new BxPodcastsFeed($oModule);

        $sFeed = $oFeed->getFeed($this->_iPodcastId);
        $this->assertIsString($sFeed, 'A public podcast has a feed');
        $this->assertStringContainsString('<rss version="2.0"', $sFeed);
        $this->assertStringContainsString('xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd"', $sFeed);
        $this->assertStringContainsString('<title><![CDATA[Feed test public]]></title>', $sFeed);
        $this->assertStringContainsString('<itunes:author>', $sFeed);
        $this->assertStringNotContainsString('<itunes:explicit>', $sFeed);
        $this->assertStringContainsString('<itunes:type>episodic</itunes:type>', $sFeed);

        // the form stores the value of a Data List item: the feed shows the item's title
        $aCategories = BxDolForm::getDataItems('bx_podcasts_cats');
        $this->assertArrayHasKey('8', $aCategories, 'The categories list comes with the module');
        $this->assertStringContainsString('<itunes:category text="' . htmlspecialchars($aCategories['8'], ENT_QUOTES | ENT_XML1, 'UTF-8') . '" />', $sFeed);

        // the type is a Data List too: the form stores the item's number, which the feed turns into what iTunes reads
        $aTypes = BxDolForm::getDataItems('bx_podcasts_types');
        $this->assertArrayHasKey('1', $aTypes, 'The types list comes with the module');
        $this->assertArrayHasKey('2', $aTypes);
        BxDolDb::getInstance()->query("UPDATE `bx_podcasts_podcasts` SET `type` = :type WHERE `id` = :id", ['type' => 2, 'id' => $this->_iPodcastId]);
        $this->assertStringContainsString('<itunes:type>serial</itunes:type>', $oFeed->getFeed($this->_iPodcastId));
        $aCategories = BxDolForm::getDataItems('bx_podcasts_cats');
        $this->assertArrayHasKey('8', $aCategories, 'The categories list comes with the module');
        $this->assertStringContainsString('<itunes:category text="' . htmlspecialchars($aCategories['8'], ENT_QUOTES | ENT_XML1, 'UTF-8') . '" />', $sFeed);

        // its episode, with what a client fetches it with
        $this->assertStringContainsString('<title><![CDATA[Episode one]]></title>', $sFeed);
        $this->assertStringContainsString('<enclosure url="', $sFeed);
        $this->assertStringContainsString('type="audio/', $sFeed);
        $this->assertStringContainsString('<itunes:duration>', $sFeed);
        $this->assertStringContainsString('<pubDate>', $sFeed);
        $this->assertNotFalse(simplexml_load_string($sFeed), 'The feed is well-formed XML');
    }

    public function testOnlyAPublicPodcastIsAFeed(): void
    {
        $oModule = BxDolModule::getInstance('bx_podcasts');
        bx_import('Feed', $oModule->_aModule);
        $oFeed = new BxPodcastsFeed($oModule);

        $this->assertFalse($oFeed->getFeed($this->_iPrivateId), 'A private podcast is not a feed');
        $this->assertFalse($oFeed->getFeed(0));
    }
}
