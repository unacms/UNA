<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class StoriesExpirationTest extends BxDolIntegrationTestCase
{
    private array $aIds = [];
    private int $iFile = 0;
    private int $iAuthor;
    private $oModule;

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_stories')) {
            $this->markTestSkipped('Stories is not installed.');
        }

        $this->iAuthor = (int)BxDolProfileQuery::getInstance()->getCurrentProfileByAccount($this->bxAccount()->id());
        $this->assertGreaterThan(0, $this->iAuthor);
        $this->bxBecomeGuest();
        $this->oModule = BxDolModule::getInstance('bx_stories');
    }

    protected function tearDown(): void
    {
        if ($this->iFile) {
            BxDolStorage::getObjectInstance('bx_stories_files')->deleteFile($this->iFile, 0);
        }
        $oDb = BxDolDb::getInstance();
        foreach ($this->aIds as $iId) {
            $oDb->query("DELETE FROM `bx_stories_entries_media` WHERE `content_id`=:id", ['id' => $iId]);
            $oDb->query("DELETE FROM `bx_stories_entries` WHERE `id`=:id", ['id' => $iId]);
        }
        parent::tearDown();
    }

    private function insertStory(int $iExpires): array
    {
        $oDb = BxDolDb::getInstance();
        $this->assertSame(1, $oDb->query("INSERT INTO `bx_stories_entries`
            (`author`, `added`, `changed`, `expired`, `thumb`, `title`, `text`, `labels`, `location`, `allow_view_to`)
            VALUES (:author, :added, :changed, :expired, 0, :title, 'Story body', '', '', 3)", [
            'author' => $this->iAuthor, 'added' => time(), 'changed' => time(),
            'expired' => $iExpires, 'title' => uniqid('story-expiry-'),
        ]));
        $iId = $this->aIds[] = (int)$oDb->lastId();
        return $this->oModule->_oDb->getContentInfoById($iId);
    }

    public function testExpiryAppliesToDirectAccessAndAuthorAndMediaLists(): void
    {
        $aPast = $this->insertStory(time());
        $aCurrent = $this->insertStory(time() + 3600);
        $this->assertFalse($this->oModule->isEntryActive($aPast));
        $this->assertNotSame(CHECK_ACTION_RESULT_ALLOWED, $this->oModule->checkAllowedView($aPast));
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $this->oModule->checkAllowedView($aCurrent));
        $this->assertSame(CHECK_ACTION_RESULT_ALLOWED, $this->oModule->checkAllowedViewForProfile($aPast, $this->iAuthor));

        $oMedia = $this->oModule->getObjectBrowse('story', ['story_id' => $aPast['id']], 'SearchResultMedia');
        $this->assertTrue((bool)$oMedia->isError);
        $oList = $this->oModule->getObjectBrowse('author', ['author' => $this->iAuthor]);
        $aIds = array_column($oList->getSearchData(), 'id');
        $this->assertNotContains($aPast['id'], $aIds);
        $this->assertContains($aCurrent['id'], $aIds);
        $this->assertFalse($this->oModule->_oTemplate->entryPlay($aCurrent));
    }

    public function testApiServesStructuredTextAndTheFirstImageEvenAsThumbnail(): void
    {
        $aStory = $this->insertStory(time() + 3600);
        $sFile = BX_DIRECTORY_PATH_TMP . uniqid('story-') . '.png';
        $aGet = $_GET;
        try {
            $_GET['api'] = 1;
            file_put_contents($sFile, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
            $this->iFile = (int)BxDolStorage::getObjectInstance('bx_stories_files')->storeFileFromPath($sFile, false, $this->iAuthor, $aStory['id']);
            $this->assertGreaterThan(0, $this->iFile);
            $this->oModule->_oDb->associateFileWithContent($aStory['id'], $this->iFile, $this->iAuthor, 'Photo', '1x1');
            $aMedia = $this->oModule->_oDb->getMediaListByContentId($aStory['id'], 1);
            $this->assertCount(1, $aMedia);
            $this->assertEmpty($this->oModule->_oDb->getAdjacentMedia($aMedia[0], true));
            $this->assertEmpty($this->oModule->_oDb->getAdjacentMedia($aMedia[0], false));
            $aStory['title'] = '';
            $aStory['thumb'] = $this->iFile;
            $oBrowse = $this->oModule->getObjectBrowse('public');
            $aExpired = $this->insertStory(time() - 60);
            $aRows = $oBrowse->decodeDataAPI([$aStory, $aExpired]);
            $this->assertSame('Photo', $aRows[0]['title']);
            $this->assertNotEmpty($aRows[0]['image']['src']);
            $this->assertSame('sys_private', $aRows[1]['module']);
            $this->assertArrayNotHasKey('image', $aRows[1]);
            $oTemplate = $this->oModule->_oTemplate;
            $this->assertSame('Story body', $oTemplate->entryText($aStory)['entry_text']);
            $aBlock = $oTemplate->entryAttachments($aStory)[0];
            $this->assertSame('entity_attachments', $aBlock['type']);
            $this->assertSame('image', $aBlock['data'][0]['type']);
            $this->assertNotEmpty($aBlock['data'][0]['data']['src']);
        } finally {
            $_GET = $aGet;
            if (is_file($sFile)) {
                unlink($sFile);
            }
        }
    }
}
