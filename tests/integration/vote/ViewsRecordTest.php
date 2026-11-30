<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Views are recorded after a page or a feed card showed (BxDolView::record, from BxDolViewRecorder.js and NEO),
 * in batches, one per person per object per period; the apps get a `views` element with the count, and who viewed
 * only from its own endpoint and only with the permission.
 */
#[Group('integration')]
class ViewsRecordTest extends BxDolIntegrationTestCase
{
    protected array $_aPostIds = [];
    protected $_oSocketsBackup;
    protected array $_aSent = [];
    protected array $_aGetBackup = [];

    protected function setUp(): void
    {
        parent::setUp();

        if(!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts are not installed.');

        $aSystems = BxDolView::getSystems();
        if(empty($aSystems['bx_posts']['is_on']))
            $this->markTestSkipped('Posts views are off.');

        $this->_aGetBackup = $_GET;
        $this->_aSent = [];

        $oSockets = $this->createStub(BxDolSockets::class);
        $oSockets->method('isEnabled')->willReturn(true);
        $oSockets->method('sendEvent')->willReturnCallback(function ($sSocket, $iContentId, $sEvent, $sMessage) {
            $this->_aSent[] = [$sSocket . '_' . $iContentId, $sEvent, json_decode($sMessage, true)];
        });
        $this->_oSocketsBackup = $GLOBALS['bxDolClasses']['BxDolSockets'] ?? null;
        $GLOBALS['bxDolClasses']['BxDolSockets'] = $oSockets;
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();
        foreach($this->_aPostIds as $iId) {
            $oDb->query("DELETE FROM `bx_posts_posts` WHERE `id` = :id", ['id' => $iId]);
            $oDb->query("DELETE FROM `bx_posts_views_track` WHERE `object_id` = :id", ['id' => $iId]);
        }
        $this->_aPostIds = [];
        $oDb->cleanMemoryAll();

        if($this->_oSocketsBackup)
            $GLOBALS['bxDolClasses']['BxDolSockets'] = $this->_oSocketsBackup;
        else
            unset($GLOBALS['bxDolClasses']['BxDolSockets']);

        $_GET = $this->_aGetBackup;
        unset($GLOBALS['bxDolClasses']['BxDolView!bx_posts0']);

        parent::tearDown();
    }

    protected function addPost(): int
    {
        $iAuthor = (int)BxDolProfile::getInstanceAccountProfile($this->bxAccount('admin')->id())->id();
        $iNow = time();

        $oDb = BxDolDb::getInstance();
        $oDb->query("INSERT INTO `bx_posts_posts` SET " . $oDb->arrayToSQL([
            'author' => $iAuthor,
            'added' => $iNow,
            'changed' => $iNow,
            'published' => $iNow,
            'thumb' => 0,
            'thumb_data' => '',
            'title' => 'ViewsRecordTest post',
            'cat' => 0,
            'multicat' => '',
            'abstract' => '',
            'text' => '<p>ViewsRecordTest</p>',
            'labels' => '',
            'location' => '',
            'allow_view_to' => BX_DOL_PG_ALL,
            'status' => 'active',
            'status_admin' => 'active',
            'views' => 0,
            'comments' => 0,
        ]));
        $iId = (int)$oDb->lastId();
        $this->_aPostIds[] = $iId;
        $oDb->cleanMemoryAll();

        return $iId;
    }

    protected function views(int $iId): int
    {
        return (int)BxDolDb::getInstance()->getOne("SELECT `views` FROM `bx_posts_posts` WHERE `id` = :id", ['id' => $iId]);
    }

    protected function item(int $iId, string $sKey = ''): array
    {
        return ['s' => 'bx_posts', 'o' => $iId, 'k' => $sKey !== '' ? $sKey : BxDolView::getRecordKey('bx_posts', $iId)];
    }

    public function testBatchCountsEachObjectOncePerPeriod(): void
    {
        $this->bxLoginAsAdmin();
        $iA = $this->addPost();
        $iB = $this->addPost();

        $aCounted = BxDolView::record([$this->item($iA), $this->item($iB), $this->item($iA)]);
        $this->assertEqualsCanonicalizing([$iA, $iB], array_column($aCounted, 'object_id'), 'Each object counts once in a batch.');
        $this->assertSame(1, $this->views($iA));
        $this->assertSame(1, $this->views($iB));
        foreach($aCounted as $aItem)
            $this->assertSame(1, $aItem['count'], 'The answer carries the new total.');

        $this->assertSame([], BxDolView::record([$this->item($iA), $this->item($iB)]), 'The same person counts again only after the period.');
        $this->assertSame(1, $this->views($iA));

        // A view older than the period counts again.
        BxDolDb::getInstance()->query("UPDATE `bx_posts_views_track` SET `date` = `date` - 2 * 86400 WHERE `object_id` = :id", ['id' => $iA]);
        $this->assertSame([$iA], array_column(BxDolView::record([$this->item($iA)]), 'object_id'));
        $this->assertSame(2, $this->views($iA));
    }

    public function testDoViewKeepsTheSameRule(): void
    {
        $this->bxLoginAsAdmin();
        $iId = $this->addPost();

        $oView = BxDolView::getObjectInstance('bx_posts', $iId);
        $this->assertTrue($oView->doView());
        $this->assertFalse($oView->doView(), 'A second view in the period does not count.');
        $this->assertSame([], BxDolView::record([$this->item($iId)]), 'A page view and a feed view are one rule.');
        $this->assertSame(1, $this->views($iId));
    }

    public function testOnlyKeysGivenToThisViewerCount(): void
    {
        $this->bxLoginAsAdmin();
        $iId = $this->addPost();
        $iViewer = (int)bx_get_logged_profile_id();

        $this->assertSame([], BxDolView::record([$this->item($iId, 'not-a-key')]), 'A made-up key counts nothing.');
        $this->assertSame([], BxDolView::record([$this->item($iId, BxDolView::getRecordKey('bx_posts', $iId, $iViewer + 1))]), 'Another viewer\'s key counts nothing.');
        $this->assertSame([], BxDolView::record([['s' => 'bx_no_such_system', 'o' => $iId, 'k' => BxDolView::getRecordKey('bx_no_such_system', $iId)]]));
        $this->assertSame([], BxDolView::record([['s' => ['bx_posts'], 'o' => $iId, 'k' => 'x'], 'junk', null]));
        $this->assertSame(0, $this->views($iId));

        $aItems = [];
        for($i = 0; $i < BX_DOL_VIEW_RECORD_MAX + 5; $i++)
            $aItems[] = $this->item($iId);
        $this->assertCount(1, BxDolView::record($aItems), 'A long batch is cut and still counts the object once.');
    }

    public function testGuestCountsByAddress(): void
    {
        $this->bxBecomeGuest();
        $iId = $this->addPost();

        $this->assertCount(1, BxDolView::record([$this->item($iId)]));
        $this->assertSame([], BxDolView::record([$this->item($iId)]), 'A guest counts once per period too.');
        $this->assertSame(1, $this->views($iId));
    }

    public function testRecordServiceIsSafeForApps(): void
    {
        $this->assertTrue(BxDolService::isSafeService('system', 'Record', 'TemplViewServices'));
        $this->assertTrue(BxDolService::isSafeService('system', 'GetPerformedBy', 'TemplViewServices'));

        $this->bxLoginAsAdmin();
        $iId = $this->addPost();
        $aResult = BxDolService::call('system', 'record', [json_encode(['items' => [$this->item($iId)]])], 'TemplViewServices', true);
        $this->assertSame($iId, $aResult['counted'][0]['object_id'] ?? null);
    }

    public function testSocketSendsTheTotalWithoutTheViewer(): void
    {
        $this->bxLoginAsAdmin();
        $iId = $this->addPost();

        BxDolView::record([$this->item($iId)]);

        $aViewed = array_values(array_filter($this->_aSent, fn($a) => $a[1] == 'viewed'));
        $this->assertCount(1, $aViewed);
        $this->assertSame('bx_posts_views_' . $iId, $aViewed[0][0]);
        $this->assertSame(1, $aViewed[0][2]['count']);
        $this->assertEqualsCanonicalizing(['count', 'countf', 'ts'], array_keys($aViewed[0][2]), 'The event names no viewer.');
    }

    public function testApiElementHasTypeCountAndPermission(): void
    {
        $this->bxLoginAsAdmin();
        $iId = $this->addPost();
        BxDolView::record([$this->item($iId)]);

        $_GET['api'] = 1;
        $oView = BxDolView::getObjectInstance('bx_posts', $iId);
        $aElement = $oView->getElementAPI();
        $this->assertSame('views', $aElement['type']);
        $this->assertSame('bx_posts', $aElement['system']);
        $this->assertSame($iId, $aElement['object_id']);
        $this->assertSame(['count' => 1], $aElement['counter']);
        $this->assertTrue($aElement['allowed_view_viewers'], 'An administrator may see who viewed.');
        $this->assertArrayNotHasKey('performed_by', $aElement, 'Who viewed never comes with the counter.');
    }

    public function testActionsMenuGivesTheAppsAViewsElement(): void
    {
        $this->bxLoginAsAdmin();
        $iId = $this->addPost();

        $_GET['api'] = 1;
        $oMenu = clone BxDolMenu::getObjectInstance('bx_posts_view_actions');
        $oMenu->setContentId($iId);
        $oMethod = new ReflectionMethod($oMenu, '_getMenuItemView');
        $oProp = new ReflectionProperty($oMenu, '_bIsApi');
        $oProp->setValue($oMenu, true);

        $aItem = $oMethod->invoke($oMenu, ['id' => 1, 'name' => 'view'], []);
        $this->assertSame('element', $aItem['display_type'] ?? null, 'The apps get a menu item, not the bare element.');
        $this->assertSame('view', $aItem['name']);
        $this->assertSame('views', $aItem['data']['type'] ?? null);
    }

    public function testWhoViewedNeedsThePermission(): void
    {
        $this->bxLoginAsAdmin();
        $iId = $this->addPost();
        BxDolView::record([$this->item($iId)]);

        $aList = BxDolService::call('system', 'get_performed_by', [json_encode(['s' => 'bx_posts', 'o' => $iId])], 'TemplViewServices', true);
        $this->assertCount(1, $aList['performed_by'] ?? []);

        $this->bxBecomeGuest();
        unset($GLOBALS['bxDolClasses']['BxDolView!bx_posts' . $iId]);
        $aDenied = BxDolService::call('system', 'get_performed_by', [json_encode(['s' => 'bx_posts', 'o' => $iId])], 'TemplViewServices', true);
        $this->assertSame(BX_DOL_OBJECT_ERR_ACCESS_DENIED, $aDenied['code'] ?? null);
        $this->assertArrayNotHasKey('performed_by', $aDenied);
    }

    public function testPageMarkerCarriesTheKeyAndRecordsNothing(): void
    {
        $this->bxLoginAsAdmin();
        $iId = $this->addPost();

        $sCode = BxTemplView::getRecordCode('bx_posts', $iId);
        $this->assertStringContainsString('data-bx-view-k="' . BxDolView::getRecordKey('bx_posts', $iId) . '"', $sCode);
        $this->assertStringContainsString('data-bx-view-page="1"', $sCode);
        $this->assertSame(0, $this->views($iId), 'Rendering the marker counts nothing.');
        $this->assertSame('', BxTemplView::getRecordCode('bx_no_such_system', $iId));
    }
}
