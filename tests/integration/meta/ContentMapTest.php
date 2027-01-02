<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ContentMapTest extends BxDolIntegrationTestCase
{
    private array $aIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts are not installed.');

        $this->bxBecomeGuest();
    }

    protected function tearDown(): void
    {
        foreach ($this->aIds as $iId)
            ContentMapFixtureQuery::remove($iId);
        BxDolDb::getInstance()->cleanMemoryAll();
        parent::tearDown();
    }

    private function addPoint($sTitle, $sView = '3', $sStatus = 'active', $fLatitude = 48.8566, $fLongitude = 2.3522)
    {
        $this->aIds[] = ContentMapFixtureQuery::add($sTitle, $sView, $sStatus, $fLatitude, $fLongitude);
    }

    private function render($iLimit = 10)
    {
        return (new BxTemplServiceMetatags())->serviceContentMap(['bx_posts'], $iLimit);
    }

    public function testOnlyReadableEntriesReachTheGuestMap(): void
    {
        $this->addPoint('Map public');
        $this->addPoint('Map private', '1', 'active', 12.456789);
        $this->addPoint('Map hidden', '3', 'hidden');
        $this->addPoint('Map pending', '3', 'awaiting');
        $this->addPoint('Map unset', '3', 'active', 0, 0);
        $this->addPoint('Map invalid', '3', 'active', 91);
        $this->addPoint('Map equator', '3', 'active', 0);
        $sHtml = $this->render();

        $this->assertStringContainsString('Map public', $sHtml);
        $this->assertStringContainsString('Map equator', $sHtml);
        foreach (['Map private', '12.456789', 'Map hidden', 'Map pending', 'Map unset', 'Map invalid', 'Private street'] as $sExcluded)
            $this->assertStringNotContainsString($sExcluded, $sHtml);
    }

    public function testCoincidentPinsRemainSeparateAndTitlesAreData(): void
    {
        $this->addPoint('Map first');
        $this->addPoint('Map second <b>&quot;</b>');
        $sHtml = $this->render();
        $this->assertStringContainsString('Map first', $sHtml);
        $this->assertStringContainsString('Map second', $sHtml);
        $this->assertStringNotContainsString('<b>', $sHtml);
        $this->assertStringNotContainsString('Map first', $this->render(1));
    }

    public function testMissingAuthorDoesNotInheritAnotherEntriesPrivacy(): void
    {
        $oService = new BxTemplServiceMetatags();
        $oCheck = new ReflectionMethod($oService, '_canSeeMapLocation');
        $oContent = new class {
            public int $iReads = 0;
            public function getContentInfo($iId, $bSearchable)
            {
                ++$this->iReads;
                return ['title' => 'Missing author'];
            }
        };
        $oView = clone BxDolModule::getInstance('bx_posts')->getFormsHelper()->getObjectFormView();
        $oView->setAuthorId(42);
        $this->assertTrue($oCheck->invoke($oService, $oContent, 1, $oView, ['name' => 'location', 'privacy' => 0]));
        $this->assertSame(0, $oContent->iReads);
        $this->assertFalse($oCheck->invoke($oService, $oContent, 1, $oView, ['name' => 'location', 'privacy' => 1]));
        $this->assertSame(1, $oContent->iReads);
        $this->assertSame(42, $oView->getAuthorId());
    }

    public function testInvalidCandidateLimitsReturnNoRows(): void
    {
        $oTags = BxDolMetatags::getObjectInstance('bx_posts');
        $this->assertSame([], $oTags->locationsGetMapCandidates(0));
        $this->assertSame([], $oTags->locationsGetMapCandidates(-1));
    }

    public function testNoViewerDataInSharedBlockCache(): void
    {
        $this->addPoint('Map cache');
        $aBlock = BxDolPage::getBlockProcessing();
        try {
            BxDolPage::setBlockProcessing(['cache_lifetime' => 60]);
            $this->assertSame('', $this->render());
        } finally {
            BxDolPage::setBlockProcessing($aBlock);
        }
    }
}

class ContentMapFixtureQuery
{
    public static function add($sTitle, $sView, $sStatus, $fLatitude, $fLongitude)
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_posts_posts` SET `author` = 0, `added` = UNIX_TIMESTAMP(), `changed` = UNIX_TIMESTAMP(),
            `published` = UNIX_TIMESTAMP(), `title` = :title, `text` = '', `allow_view_to` = :view, `status` = :status", [
            'title' => $sTitle, 'view' => $sView, 'status' => $sStatus
        ]);
        $iId = (int)$oDb->lastId();
        $oDb->query("INSERT INTO `bx_posts_meta_locations` SET `object_id` = :id, `lat` = :lat, `lng` = :lng, `street` = 'Private street'",
            ['id' => $iId, 'lat' => $fLatitude, 'lng' => $fLongitude]);
        return $iId;
    }

    public static function remove($iId)
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM sys_seo_links WHERE module = 'bx_posts' AND page_uri = 'view-post' AND param_name = 'id' AND param_value = :id", ['id' => (string)$iId]);
        $oDb->query("DELETE FROM `bx_posts_meta_locations` WHERE `object_id` = :id", ['id' => $iId]);
        $oDb->query("DELETE FROM `bx_posts_posts` WHERE `id` = :id", ['id' => $iId]);
    }
}
