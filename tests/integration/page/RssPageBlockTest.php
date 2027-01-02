<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class RssPageBlockTest extends BxDolIntegrationTestCase
{
    private const URL = '{SiteUrl}feed/{id}?content={content_id}&profile={profile_id}&cat={category_id}&again={id}';
    private const IDS = ['id' => 17, 'content_id' => 31, 'profile_id' => 42, 'category_id' => 77];
    private int $iBlock = 0;
    private $oRss;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bxLoginAsAdmin();
        $this->oRss = BxDolRss::getObjectInstance('sys_page_block');
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `active`, `order`)
            VALUES ('sys_about', 1, 'system', '', '', 11, 2147483647, 'rss', :content, 1, 999)", ['content' => self::URL . '#5']);
        $this->iBlock = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $this->iBlock);
    }

    protected function tearDown(): void
    {
        if($this->iBlock)
            BxDolDb::getInstance()->query("DELETE FROM `sys_pages_blocks` WHERE `id`=:id", ['id' => $this->iBlock]);
        parent::tearDown();
    }

    public function testRenderedBlockCarriesOnlyThePageIdsAcrossTheFeedRequest(): void
    {
        $oPage = clone BxDolPage::getObjectInstance('sys_about');
        $oPage->addMarkers(self::IDS + ['email' => 'unused@example.test']);
        $aBlock = (new BxDolPageQuery([]))->getBlockById($this->iBlock);
        $sHtml = (new ReflectionMethod($oPage, '_getBlockRss'))->invoke($oPage, $aBlock);
        $this->assertStringContainsString('rssnum="5"', $sHtml);
        $this->assertStringNotContainsString('example.test', $sHtml);
        $this->assertStringNotContainsString('feed/', $sHtml);
        $this->assertSame(1, preg_match('/rssid="([^"]+)"/', $sHtml, $aMatches));
        $this->assertSame('{SiteUrl}feed/17?content=31&profile=42&cat=77&again=17', $this->oRss->getUrl($aMatches[1]));
    }

    public function testOnlyReferencedIdsAreRequired(): void
    {
        $sUrl = 'https://example.test/news?item={id}';
        $oPageQuery = new BxDolPageQuery([]);
        $oPageQuery->setPageBlockContent($this->iBlock, $sUrl . '#4');
        $sId = BxDolRssPageBlock::getHolderId($this->iBlock, $sUrl, ['id' => '21']);
        $this->assertSame($sId, BxDolRssPageBlock::getHolderId($this->iBlock, $sUrl, ['id' => 21, 'profile_id' => 88]));
        $this->assertSame('https://example.test/news?item=21', $this->oRss->getUrl($sId));
        $this->assertFalse($this->oRss->getUrl($this->iBlock));
        $this->assertFalse($this->oRss->getUrl(str_replace('.21.', '.22.', $sId)));
        $oPageQuery->setPageBlockContent($this->iBlock, '{SiteUrl}other/{id}#4');
        $this->assertFalse($this->oRss->getUrl($sId));
    }

    public function testMissingContextOrNonNumericFieldsDoNotProduceAHoldableFeed(): void
    {
        foreach([[], ['id' => 0], ['id' => 'text'], ['id' => [5]]] as $aMarkers)
            $this->assertFalse(BxDolRssPageBlock::getHolderId($this->iBlock, '{SiteUrl}feed/{id}', $aMarkers));

        foreach(['https://{id}.example.test/feed', 'https://example.test:{id}/feed', '{SiteUrl}feed/{id}/{email}'] as $sUrl)
            $this->assertFalse(BxDolRssPageBlock::getHolderId($this->iBlock, $sUrl, self::IDS));
    }

    public function testStaticFeedsKeepTheirNumericIdAndStopWhenDisabled(): void
    {
        $sUrl = '{SiteUrl}news.xml';
        (new BxDolPageQuery([]))->setPageBlockContent($this->iBlock, $sUrl . '#8');
        $this->assertSame((string)$this->iBlock, BxDolRssPageBlock::getHolderId($this->iBlock, $sUrl, self::IDS));
        $this->assertSame($sUrl, $this->oRss->getUrl($this->iBlock));
        BxDolDb::getInstance()->query("UPDATE `sys_pages_blocks` SET `active`=0 WHERE `id`=:id", ['id' => $this->iBlock]);
        $this->assertFalse($this->oRss->getFeed($this->iBlock));
    }
}
