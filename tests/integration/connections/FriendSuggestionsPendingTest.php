<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Friend suggestions (`sys_friends`) and other mutual-connection recommendations must exclude
 * profiles that already have a pending request in either direction (outgoing sent requests and
 * incoming received requests), both when querying cached rows (list and count) and when
 * regenerating recommendation data from criteria.
 */
#[Group('integration')]
class FriendSuggestionsPendingTest extends BxDolIntegrationTestCase
{
    /** @var list<int> */
    private array $_aAccounts = [];

    /** @var list<int> */
    private array $_aProfiles = [];

    /** @var list<int> */
    private array $_aGroups = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_persons'))
            $this->markTestSkipped('bx_persons is not enabled.');

        unset($GLOBALS['bxDolClasses']['BxDolMenu!bx_persons_snippet_meta']);
        unset($GLOBALS['bxDolClasses']['BxDolRecommendation!sys_friends']);
        unset($GLOBALS['bxDolClasses']['BxDolRecommendation!sys_subscriptions']);
        unset($GLOBALS['bxDolClasses']['BxDolRecommendation!bx_groups_fans']);
    }

    protected function tearDown(): void
    {
        $oDb = BxDolDb::getInstance();

        foreach ($this->_aGroups as $iGroupContentId) {
            if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups')) {
                $oGroups = BxDolModule::getInstance('bx_groups');
                if ($oGroups)
                    $oGroups->serviceDeleteEntity($iGroupContentId);
            }
        }

        foreach ($this->_aProfiles as $iProfileId) {
            $oDb->query("DELETE FROM `sys_recommendation_data` WHERE `profile_id` = :id OR `item_id` = :id2", ['id' => $iProfileId, 'id2' => $iProfileId]);
            $oDb->query("DELETE FROM `sys_profiles_conn_friends` WHERE `initiator` = :id OR `content` = :id2", ['id' => $iProfileId, 'id2' => $iProfileId]);
            $oDb->query("DELETE FROM `sys_profiles_conn_subscriptions` WHERE `initiator` = :id OR `content` = :id2", ['id' => $iProfileId, 'id2' => $iProfileId]);
            $oDb->query("DELETE FROM `sys_cron_jobs` WHERE `time` = 'transient' AND `name` = :name", ['name' => 'recommendations_for_' . $iProfileId]);
        }

        foreach ($this->_aAccounts as $iAccountId) {
            if (($oAccount = BxDolAccount::getInstance($iAccountId, true)))
                $oAccount->delete(true);
        }

        unset($GLOBALS['bxDolClasses']['BxDolMenu!bx_persons_snippet_meta']);
        unset($GLOBALS['bxDolClasses']['BxDolRecommendation!sys_friends']);
        unset($GLOBALS['bxDolClasses']['BxDolRecommendation!sys_subscriptions']);
        unset($GLOBALS['bxDolClasses']['BxDolRecommendation!bx_groups_fans']);
        BxDolService::cleanMemoryCache();
        $oDb->cleanMemoryAll();

        parent::tearDown();
    }

    /** Create an active person profile on a fresh account and track both for cleanup. */
    private function createMember(string $sLabel): int
    {
        $sEmail = 'fsp-' . bin2hex(random_bytes(5)) . '@example.test';
        $a = (new BxTemplAccountForms())->createAccount([
            'name' => $sLabel,
            'email' => $sEmail,
            'password' => 'UnaTest1a',
        ], BX_PROFILE_ACTION_EXTERNAL, false);
        $this->assertArrayHasKey('account_id', $a, $a['error'] ?? '');

        $iAccountId = (int)$a['account_id'];
        $this->_aAccounts[] = $iAccountId;

        $iProfileId = 0;
        foreach (BxDolAccount::getInstance($iAccountId, true)->getProfiles(false) as $iId => $aProfile)
            if ($aProfile['type'] === 'bx_persons')
                $iProfileId = (int)$iId;

        if (!$iProfileId) {
            $r = bx_srv('bx_persons', 'entity_add_forcedly', [(int)$a['profile_id'], ['fullname' => $sLabel, 'allow_view_to' => BX_DOL_PG_ALL]]);
            $iProfileId = (int)($r['content']['profile_id'] ?? 0);
        }

        $this->assertGreaterThan(0, $iProfileId, 'Created person profile for ' . $sLabel);

        // Confirm account and activate both its system profile (used as author) and person profile
        // so isActive() and profile search queries treat the fixture as active.
        $oAccount = BxDolAccount::getInstance($iAccountId, true);
        if ($oAccount && !$oAccount->isConfirmed())
            $oAccount->updateEmailConfirmed(true);

        foreach (array_unique([(int)$a['profile_id'], $iProfileId]) as $iId) {
            $oProf = BxDolProfile::getInstance($iId);
            if ($oProf && $oProf->getStatus() !== BX_PROFILE_STATUS_ACTIVE)
                $oProf->activate(BX_PROFILE_ACTION_AUTO, $iId, false);
        }

        $this->_aProfiles[] = $iProfileId;
        BxDolDb::getInstance()->cleanMemoryAll();

        return $iProfileId;
    }

    private function seedRecommendation(string $sObject, int $iProfileId, int $iItemId, int $iValue = 2, string $sItemType = 'bx_persons', int $iReducer = 0): void
    {
        $oDb = BxDolDb::getInstance();
        $iObjectId = (int)$oDb->getOne("SELECT `id` FROM `sys_objects_recommendation` WHERE `name` = :name", ['name' => $sObject]);
        $this->assertGreaterThan(0, $iObjectId, 'Recommendation object exists: ' . $sObject);

        $oDb->query(
            "INSERT INTO `sys_recommendation_data` (`profile_id`, `object_id`, `item_id`, `item_type`, `item_value`, `item_reducer`)
             VALUES (:profile_id, :object_id, :item_id, :item_type, :item_value, :item_reducer)
             ON DUPLICATE KEY UPDATE `item_value` = :item_value2, `item_reducer` = :item_reducer2",
            [
                'profile_id' => $iProfileId,
                'object_id' => $iObjectId,
                'item_id' => $iItemId,
                'item_type' => $sItemType,
                'item_value' => $iValue,
                'item_reducer' => $iReducer,
                'item_value2' => $iValue,
                'item_reducer2' => $iReducer,
            ]
        );
    }

    public function testRecommendedPeoplePreferSharedFollowsAndFallBackToFeatured(): void
    {
        $this->bxLoginAsAdmin();
        $iViewer = (int)bx_get_logged_profile_id();
        $iFeatured = $this->createMember('Featured person');
        $iMatch = $this->createMember('Other follower');
        $iFirst = $this->createMember('First target');
        $iSecond = $this->secondFollowTarget($iFirst);
        $oDb = BxDolDb::getInstance();
        $iMatchContent = BxDolProfile::getInstance($iMatch)->getContentId();
        $iFeaturedContent = BxDolProfile::getInstance($iFeatured)->getContentId();
        $oDb->query("UPDATE `bx_persons_data` SET `featured` = 1 WHERE `id` = ?", [$iFeaturedContent]);
        $oModule = BxDolModule::getInstance('bx_persons');
        $aRead = function () use ($oModule, $iFeatured, $iMatch) {
            $oSearch = $oModule->getObjectBrowse('recommended');
            $oSearch->aCurrent['restriction']['fixtures'] = ['field' => 'id', 'operator' => 'in', 'value' => [$iFeatured, $iMatch]];
            $aRows = $oSearch->getSearchData();
            return array_map('intval', array_column($aRows ?: [], 'id'));
        };
        $aIds = $aRead();
        $this->assertContains($iFeaturedContent, $aIds);
        $this->assertNotContains($iMatchContent, $aIds);

        foreach ([$iFirst, $iSecond] as $iTarget) {
            foreach ([$iViewer, $iMatch] as $iFollower) {
                $oDb->query("INSERT INTO `sys_profiles_conn_subscriptions` (`initiator`, `content`, `added`) VALUES (?, ?, ?)", [$iFollower, $iTarget, time()]);
            }
        }
        $aIds = $aRead();
        $this->assertSame(1, array_count_values($aIds)[$iMatchContent] ?? 0);
        $this->assertContains($iFeaturedContent, $aIds);
        $this->assertLessThan(array_search($iFeaturedContent, $aIds, true), array_search($iMatchContent, $aIds, true));

        if (BxDolModuleQuery::getInstance()->getModuleByName('bx_anon_follow')) {
            $this->assertAnonymousFollowsIgnored($aRead, $iViewer, $iMatch, $iFirst, $iSecond, $iMatchContent);
        }

        $oDb->query("DELETE FROM `sys_profiles_conn_subscriptions` WHERE `initiator` = ? AND `content` = ?", [$iMatch, $iFirst]);
        $this->assertContains($iMatchContent, $aRead(), 'Sharing the second target alone is enough.');
        $oDb->query("UPDATE `bx_persons_data` SET `allow_view_to` = ? WHERE `id` = ?", [BX_DOL_PG_HIDDEN, $iMatchContent]);
        $this->assertNotContains($iMatchContent, $aRead());
        $oDb->query("UPDATE `bx_persons_data` SET `allow_view_to` = ? WHERE `id` = ?", [BX_DOL_PG_ALL, $iMatchContent]);
        foreach ([[$iMatch, $iViewer], [$iViewer, $iMatch]] as [$iFrom, $iTo]) {
            $oDb->query("INSERT INTO `sys_profiles_conn_bans` (`initiator`, `content`, `added`) VALUES (?, ?, ?)", [$iFrom, $iTo, time()]);
            try {
                $this->assertNotContains($iMatchContent, $aRead());
            } finally {
                $oDb->query("DELETE FROM `sys_profiles_conn_bans` WHERE `initiator` = ? AND `content` = ?", [$iFrom, $iTo]);
            }
        }
        $oDb->query("INSERT INTO `sys_profiles_conn_subscriptions` (`initiator`, `content`, `added`) VALUES (?, ?, ?)", [$iViewer, $iMatch, time()]);
        $this->assertNotContains($iMatchContent, $aRead());
        $this->assertContains($iFeaturedContent, $aRead());
    }

    private function secondFollowTarget(int $iOwner): int
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups')) {
            return $this->createMember('Second target');
        }
        $aGroup = bx_srv('bx_groups', 'entity_add_forcedly', [$iOwner, [
            'group_name' => 'Shared target ' . bin2hex(random_bytes(3)),
            'allow_view_to' => BX_DOL_PG_ALL,
        ]]);
        $this->assertNotEmpty($aGroup['content']['id']);
        $this->_aGroups[] = (int)$aGroup['content']['id'];
        return (int)$aGroup['content']['profile_id'];
    }

    private function assertAnonymousFollowsIgnored(callable $aRead, int $iViewer, int $iMatch, int $iFirst, int $iSecond, int $iContent): void
    {
        $oDb = BxDolDb::getInstance();
        try {
            foreach ([[$iViewer, $iFirst], [$iMatch, $iSecond]] as [$iFrom, $iTo]) {
                $oDb->query("INSERT INTO `bx_anon_follow_subscriptions` (`initiator`, `content`, `added`) VALUES (?, ?, ?)", [$iFrom, $iTo, time()]);
            }
            $this->assertNotContains($iContent, $aRead());
        } finally {
            $oDb->query("DELETE FROM `bx_anon_follow_subscriptions` WHERE (`initiator` = ? AND `content` = ?) OR (`initiator` = ? AND `content` = ?)", [$iViewer, $iFirst, $iMatch, $iSecond]);
        }
    }

    public function testCounterSkipsAProfileWithMissingContent(): void
    {
        $iViewer = $this->createMember('Viewer');
        $iIncoming = $this->createMember('Incoming');
        $oDb = BxDolDb::getInstance();
        $oFriends = BxDolConnection::getObjectInstance('sys_profiles_friends');
        $this->assertTrue($oFriends->addConnection($iIncoming, $iViewer));
        $oService = new BxTemplServiceConnections();
        $this->assertSame(1, $oService->serviceGetUnconfirmedConnectionsNum('sys_profiles_friends', $iViewer));
        $iContent = BxDolProfile::getInstance($iIncoming)->getContentId();
        try {
            $oDb->query("UPDATE sys_profiles SET content_id = 2147483647 WHERE id = ?", [$iIncoming]);
            $oDb->cleanMemoryAll();
            $this->assertSame(0, $oService->serviceGetUnconfirmedConnectionsNum('sys_profiles_friends', $iViewer));
        }
        finally {
            $oDb->query("UPDATE sys_profiles SET content_id = ? WHERE id = ?", [$iContent, $iIncoming]);
            $oDb->cleanMemoryAll();
        }
    }

    public function testUnreadCounterSkipsRemovedChats(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_messenger'))
            $this->markTestSkipped('Messenger is not installed.');

        $iViewer = $this->createMember('Reader');
        $oDb = BxDolModule::getInstance('bx_messenger')->_oDb;
        $iChat = (int)$oDb->createNewLot($iViewer, ['title' => 'Counter', 'type' => BX_IM_TYPE_PRIVATE], [$iViewer]);
        $this->assertGreaterThan(0, $iChat);
        try {
            $oDb->markAsNewJot($iViewer, $iChat, 42, false);
            $oDb->markAsNewJot($iViewer, 2147483647, 43, false);
            $this->assertSame([$iChat], array_keys($oDb->getLotsWithUnreadMessages($iViewer)));
            $oDb->deleteNewJot($iViewer, $iChat);
            $this->assertEmpty($oDb->getLotsWithUnreadMessages($iViewer));
        }
        finally {
            $oDb->deleteNewJot($iViewer);
            $oDb->deleteLot($iChat);
        }
    }

    public function testOwnProfilesAreExcludedBeforePagingAndDoNotNotify(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_notifications'))
            $this->markTestSkipped('bx_notifications is not enabled.');

        $iViewer = $this->createMember('Viewer');
        $iOther = $this->createMember('Other');
        $aResult = bx_srv('bx_persons', 'entity_add_forcedly', [$iViewer, ['fullname' => 'Second', 'allow_view_to' => BX_DOL_PG_ALL]]);
        $iSecond = (int)($aResult['content']['profile_id'] ?? 0);
        $this->assertGreaterThan(0, $iSecond);
        $this->_aProfiles[] = $iSecond;
        $this->assertSame(BxDolProfile::getInstance($iViewer)->getAccountId(), BxDolProfile::getInstance($iSecond)->getAccountId());

        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM `sys_recommendation_data` WHERE `profile_id` = :id", ['id' => $iViewer]);
        $this->seedRecommendation('sys_friends', $iViewer, $iSecond, 10);
        $this->seedRecommendation('sys_friends', $iViewer, $iOther);
        $oRec = BxDolRecommendation::getObjectInstance('sys_friends');
        $this->assertSame([$iOther], array_keys($oRec->getList($iViewer, ['start' => 0, 'per_page' => 1])));
        $this->assertSame(1, (int)$oRec->getCount($iViewer));

        $oRec->processCriteria($iViewer);
        $this->assertSame(0, (int)$oDb->getOne(
            "SELECT COUNT(*) FROM `sys_recommendation_data` WHERE `profile_id` = :viewer AND `item_id` = :second",
            ['viewer' => $iViewer, 'second' => $iSecond]
        ));

        foreach (['sys_profiles_subscriptions', 'sys_profiles_friends'] as $sType) {
            $oConnection = BxDolConnection::getObjectInstance($sType);
            foreach ([$iSecond => 0, $iOther => 1] as $iSender => $iExpected) {
                $this->assertTrue($oConnection->addConnection($iSender, $iViewer));
                $this->assertSame($iExpected, (int)$oDb->getOne(
                    "SELECT COUNT(*) FROM `bx_notifications_events` WHERE `type` = :type AND `action` = 'connection_added' AND `owner_id` = :sender AND `object_owner_id` = :viewer",
                    ['type' => $sType, 'sender' => $iSender, 'viewer' => $iViewer]
                ), $sType);
            }
        }
    }

    public function testCachedSuggestionsAndCountExcludeOutgoingAndIncomingPendingRequests(): void
    {
        $iViewer = $this->createMember('Viewer');
        $iMutual = $this->createMember('Mutual Friend');
        $iOutgoing = $this->createMember('Outgoing Pending');
        $iIncoming = $this->createMember('Incoming Pending');
        $iEligible = $this->createMember('Eligible Candidate');

        $oFriends = BxDolConnection::getObjectInstance('sys_profiles_friends');
        $this->assertNotFalse($oFriends);

        // Mutual friendship
        $this->assertTrue($oFriends->addConnection($iViewer, $iMutual));
        $this->assertTrue($oFriends->addConnection($iMutual, $iViewer));
        // Outgoing pending request (viewer -> outgoing, mutual = 0)
        $this->assertTrue($oFriends->addConnection($iViewer, $iOutgoing));
        // Incoming pending request (incoming -> viewer, mutual = 0)
        $this->assertTrue($oFriends->addConnection($iIncoming, $iViewer));

        // Seed stale cached rows (like an existing site before cron refresh)
        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM `sys_recommendation_data` WHERE `profile_id` = :id", ['id' => $iViewer]);
        $this->seedRecommendation('sys_friends', $iViewer, $iMutual, 10);
        $this->seedRecommendation('sys_friends', $iViewer, $iOutgoing, 8);
        $this->seedRecommendation('sys_friends', $iViewer, $iIncoming, 6);
        $this->seedRecommendation('sys_friends', $iViewer, $iEligible, 2);

        $oRec = BxDolRecommendation::getObjectInstance('sys_friends');
        $this->assertNotFalse($oRec);

        $aList = $oRec->getList($iViewer);
        $this->assertArrayNotHasKey($iMutual, $aList, 'Mutual friend must be excluded from Friend suggestions.');
        $this->assertArrayNotHasKey($iOutgoing, $aList, 'Outgoing pending request must be excluded from Friend suggestions.');
        $this->assertArrayNotHasKey($iIncoming, $aList, 'Incoming pending request must be excluded from Friend suggestions.');
        $this->assertArrayHasKey($iEligible, $aList, 'Eligible non-requested profile must remain in Friend suggestions.');
        $this->assertCount(1, $aList);

        $this->assertSame(1, (int)$oRec->getCount($iViewer), 'Recommendation count must match filtered list.');
        $this->assertSame(1, (int)bx_srv('system', 'profile_recommendation_friends_count', [$iViewer], 'TemplServiceProfiles'));

        // Paging with per_page = 1 must still return the eligible suggestion rather than an empty slice.
        $aPaged = $oRec->getList($iViewer, ['start' => 0, 'per_page' => 1]);
        $this->assertSame([$iEligible], array_keys($aPaged));
    }

    public function testSendingFriendRequestImmediatelyHidesTargetFromBothSidesAndSchedulesRefresh(): void
    {
        $iSender = $this->createMember('Sender');
        $iRecipient = $this->createMember('Recipient');
        $iOther = $this->createMember('Other Candidate');

        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM `sys_recommendation_data` WHERE `profile_id` IN (:a, :b)", ['a' => $iSender, 'b' => $iRecipient]);
        $oDb->query("DELETE FROM `sys_cron_jobs` WHERE `time` = 'transient' AND `name` IN (:na, :nb)", [
            'na' => 'recommendations_for_' . $iSender,
            'nb' => 'recommendations_for_' . $iRecipient,
        ]);

        $this->seedRecommendation('sys_friends', $iSender, $iRecipient, 4);
        $this->seedRecommendation('sys_friends', $iSender, $iOther, 2);
        $this->seedRecommendation('sys_friends', $iRecipient, $iSender, 4);

        $oRec = BxDolRecommendation::getObjectInstance('sys_friends');
        $this->assertArrayHasKey($iRecipient, $oRec->getList($iSender));
        $this->assertSame(2, (int)$oRec->getCount($iSender));
        $this->assertArrayHasKey($iSender, $oRec->getList($iRecipient));
        $this->assertSame(1, (int)$oRec->getCount($iRecipient));

        // Send friend request (pending, mutual = 0)
        $oFriends = BxDolConnection::getObjectInstance('sys_profiles_friends');
        $this->assertTrue($oFriends->addConnection($iSender, $iRecipient));

        // Immediately excluded on BOTH sender and recipient before cron runs
        $aSenderList = $oRec->getList($iSender);
        $this->assertArrayNotHasKey($iRecipient, $aSenderList, 'Target must immediately vanish from sender suggestions.');
        $this->assertArrayHasKey($iOther, $aSenderList);
        $this->assertSame(1, (int)$oRec->getCount($iSender));

        $aRecipientList = $oRec->getList($iRecipient);
        $this->assertArrayNotHasKey($iSender, $aRecipientList, 'Sender must immediately vanish from recipient suggestions.');
        $this->assertSame(0, (int)$oRec->getCount($iRecipient));

        // Async recommendation refresh was scheduled for both sides
        $oCronQuery = BxDolCronQuery::getInstance();
        $this->assertTrue($oCronQuery->isTransientJobService('recommendations_for_' . $iSender), 'Pending request must schedule recommendation refresh for initiator.');
        $this->assertTrue($oCronQuery->isTransientJobService('recommendations_for_' . $iRecipient), 'Pending request must schedule recommendation refresh for recipient.');
    }

    public function testProcessCriteriaExcludesPendingRequestsFromSqlAndServiceCriteria(): void
    {
        $iViewer = $this->createMember('Criteria Viewer');
        $iBridge = $this->createMember('Bridge Friend');
        $iMutual = $this->createMember('Already Mutual');
        $iOutgoing = $this->createMember('Pending Outgoing');
        $iIncoming = $this->createMember('Pending Incoming');
        $iEligible = $this->createMember('Eligible FoF');

        $oFriends = BxDolConnection::getObjectInstance('sys_profiles_friends');

        // Viewer is mutual friends with Bridge and Already Mutual
        $oFriends->addConnection($iViewer, $iBridge);
        $oFriends->addConnection($iBridge, $iViewer);
        $oFriends->addConnection($iViewer, $iMutual);
        $oFriends->addConnection($iMutual, $iViewer);

        // Bridge is mutual friends with Mutual, Outgoing, Incoming, and Eligible (so all are friends-of-friends)
        foreach ([$iMutual, $iOutgoing, $iIncoming, $iEligible] as $iCandidate) {
            $oFriends->addConnection($iBridge, $iCandidate);
            $oFriends->addConnection($iCandidate, $iBridge);
        }

        // Viewer sends pending request to Outgoing; Incoming sends pending request to Viewer
        $this->assertTrue($oFriends->addConnection($iViewer, $iOutgoing));
        $this->assertTrue($oFriends->addConnection($iIncoming, $iViewer));

        // Regenerate recommendations from criteria
        $oRec = BxDolRecommendation::getObjectInstance('sys_friends');
        $oRec->processCriteria($iViewer);

        $aList = $oRec->getList($iViewer);
        $this->assertArrayNotHasKey($iViewer, $aList, 'Self must never be suggested.');
        $this->assertArrayNotHasKey($iBridge, $aList);
        $this->assertArrayNotHasKey($iMutual, $aList);
        $this->assertArrayNotHasKey($iOutgoing, $aList, 'Outgoing pending request must be excluded by processCriteria.');
        $this->assertArrayNotHasKey($iIncoming, $aList, 'Incoming pending request must be excluded by processCriteria.');
        $this->assertArrayHasKey($iEligible, $aList, 'Eligible friend-of-friend must be included.');

        // Also check raw sys_recommendation_data rows have no pending entries inserted
        $oDb = BxDolDb::getInstance();
        $iObjectId = (int)$oDb->getOne("SELECT `id` FROM `sys_objects_recommendation` WHERE `name` = 'sys_friends'");
        $aStoredIds = array_map('intval', $oDb->getColumn(
            "SELECT `item_id` FROM `sys_recommendation_data` WHERE `profile_id` = :p AND `object_id` = :o",
            ['p' => $iViewer, 'o' => $iObjectId]
        ));
        $this->assertNotContains($iOutgoing, $aStoredIds, 'Outgoing pending request must not be stored in sys_recommendation_data.');
        $this->assertNotContains($iIncoming, $aStoredIds, 'Incoming pending request must not be stored in sys_recommendation_data.');
        $this->assertNotContains($iMutual, $aStoredIds);
        $this->assertContains($iEligible, $aStoredIds);

        // Verify shared_context service criterion directly if bx_groups is enabled
        if (BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups')) {
            $r = bx_srv('bx_groups', 'entity_add_forcedly', [$iViewer, [
                'group_name' => 'Rec Test Group ' . bin2hex(random_bytes(3)),
                'allow_view_to' => BX_DOL_PG_ALL,
            ]]);
            $iGroupContentId = (int)($r['content']['id'] ?? 0);
            $iGroupProfileId = (int)($r['content']['profile_id'] ?? 0);
            if ($iGroupContentId && $iGroupProfileId) {
                $this->_aGroups[] = $iGroupContentId;
                $oFans = BxDolConnection::getObjectInstance('bx_groups_fans');
                foreach ([$iViewer, $iMutual, $iOutgoing, $iIncoming, $iEligible] as $iMember) {
                    $oFans->addConnection($iMember, $iGroupProfileId);
                    $oFans->addConnection($iGroupProfileId, $iMember);
                }

                $aShared = BxDolService::call('system', 'get_friend_recommendations_by_shared_context', [$iViewer, 'bx_groups_fans', 1], 'TemplServiceRecommendations', true);
                $this->assertArrayNotHasKey($iMutual, $aShared);
                $this->assertArrayNotHasKey($iOutgoing, $aShared, 'shared_context must exclude outgoing pending friend requests.');
                $this->assertArrayNotHasKey($iIncoming, $aShared, 'shared_context must exclude incoming pending friend requests.');
                $this->assertArrayHasKey($iEligible, $aShared, 'shared_context must include eligible group member.');
            }
        }
    }

    public function testSuggestionRowsKeepTheActionOutsideBothLinksAndHideEmptyCounts(): void
    {
        $iPerson = $this->createMember('Preview Profile');
        $iMutual = $this->createMember('Preview Mutual');
        $iEmpty = $this->createMember('Preview Empty');
        $this->bxLoginAsAdmin();
        $iViewer = (int)bx_get_logged_profile_id();
        $oFriends = BxDolConnection::getObjectInstance('sys_profiles_friends');
        foreach ([$iViewer, $iPerson] as $iId) {
            $oFriends->addConnection($iId, $iMutual);
            $oFriends->addConnection($iMutual, $iId);
        }
        BxDolConnection::getObjectInstance('sys_profiles_subscriptions')->addConnection($iMutual, $iPerson);

        foreach (['sys_friends' => '_sys_menu_item_title_sm_friends_mutual', 'sys_subscriptions' => '_sys_menu_item_title_sm_subscribers'] as $sObject => $sCaption) {
            $oSuggestions = BxDolRecommendation::getObjectInstance($sObject);
            $sRow = $oSuggestions->getPreviewItem($iPerson, 1);
            $this->assertStringContainsString(_tn($sCaption, 1), $sRow);
            $this->assertStringNotContainsString('bx-suggestion-row', $oSuggestions->getCodeItem($iPerson, 1));
            $this->assertStringNotContainsString(_tn($sCaption, 0), $oSuggestions->getPreviewItem($iEmpty, 1));

            $oDom = new DOMDocument();
            $oDom->loadHTML($sRow, LIBXML_NOERROR | LIBXML_NOWARNING);
            $oXpath = new DOMXPath($oDom);
            $aLinks = $oXpath->query('//a[@href]');
            $this->assertSame(2, $aLinks->length);
            $this->assertSame($aLinks->item(0)->getAttribute('href'), $aLinks->item(1)->getAttribute('href'));
            $this->assertSame(0, $oXpath->query('//a//button')->length);
            $this->assertSame(1, $oXpath->query('//button[@type="button" and @aria-label and contains(@onclick, "bx_recommendation_action")]')->length);
        }
    }

    public function testSuggestionMutualAvatarsRequireStudioPermissionAndStopAtTwo(): void
    {
        $iPerson = $this->createMember('Suggested Person');
        $aMutuals = [$this->createMember('First Mutual'), $this->createMember('Second Mutual'), $this->createMember('Third Mutual')];
        $this->bxLoginAsAdmin();
        $oFriends = BxDolConnection::getObjectInstance('sys_profiles_friends');
        foreach ($aMutuals as $iMutual) {
            foreach ([bx_get_logged_profile_id(), $iPerson] as $iId) {
                $oFriends->addConnection($iId, $iMutual);
                $oFriends->addConnection($iMutual, $iId);
            }
        }

        $sOriginal = getParam('sys_api_conn_in_prof_units');
        $aGet = $_GET;
        try {
            $oSite = BxDolRecommendation::getObjectInstance('sys_friends');
            $_GET['api'] = 1;
            unset($GLOBALS['bxDolClasses']['BxDolRecommendation!sys_friends']);
            $oApi = BxDolRecommendation::getObjectInstance('sys_friends');
            foreach (['' => 0, 'on' => 2] as $sSetting => $iExpected) {
                setParam('sys_api_conn_in_prof_units', $sSetting);
                BxDolService::cleanMemoryCache();
                unset($_GET['api']);
                unset($GLOBALS['bxDolClasses']['BxDolMenu!bx_persons_snippet_meta']);
                $sRow = $oSite->getPreviewItem($iPerson, 1);
                $this->assertSame($iExpected, substr_count($sRow, 'sys-action-counter-profile '));
                $_GET['api'] = 1;
                unset($GLOBALS['bxDolClasses']['BxDolMenu!bx_persons_snippet_meta']);
                $aRow = $oApi->getPreviewItem($iPerson, 1);
                $this->assertSame(3, (int)$aRow['mutual_friends_count']);
                $this->assertCount($iExpected, $aRow['mutual_friends_list'] ?? []);
                $this->assertSame([], array_diff(array_column($aRow['mutual_friends_list'] ?? [], 'id'), $aMutuals));
            }
        } finally {
            $_GET = $aGet;
            setParam('sys_api_conn_in_prof_units', $sOriginal);
            unset($GLOBALS['bxDolClasses']['BxDolRecommendation!sys_friends']);
        }
    }

    public function testRecommendationBlocksUseStudioLimitsInTheApps(): void
    {
        $aPeople = [$this->createMember('Preview One'), $this->createMember('Preview Two')];
        $this->bxLoginAsAdmin();
        $iViewer = (int)bx_get_logged_profile_id();
        $this->assertGreaterThan(0, $iViewer);
        foreach ($aPeople as $iPerson) {
            foreach (['sys_friends', 'sys_subscriptions'] as $sObject) {
                $this->seedRecommendation($sObject, $iViewer, $iPerson, 50);
            }
        }

        $aGet = $_GET;
        $aBlock = BxDolPage::getBlockProcessing();
        try {
            $_GET['api'] = 1;
            unset($_GET['per_page'], $_GET['start']);
            // The profile creation request used HTML renderers. Start a fresh API request.
            unset($GLOBALS['bxDolClasses']['BxDolRecommendation!sys_friends'], $GLOBALS['bxDolClasses']['BxDolRecommendation!sys_subscriptions']);
            $oService = new BxTemplServiceProfiles();
            foreach (['serviceBrowseRecommendationsFriends', 'serviceBrowseRecommendationsSubscriptions'] as $sMethod) {
                $aConfig = ['content_type' => 'browse_simple'];
                BxDolPage::setBlockProcessing(['config_api' => $aConfig]);
                $aData = $oService->$sMethod(0, ['per_page' => 1])[0]['data'];
                $this->assertSame(1, $aData['params']['per_page'], $sMethod);
                $this->assertCount(1, $aData['data']);
                $this->assertSame($sMethod === 'serviceBrowseRecommendationsFriends' ? 'mutual_friends' : 'followers', $aData['data'][0]['suggestion_count']);
                $this->assertSame(5, $oService->$sMethod(0, ['per_page' => 5])[0]['data']['params']['per_page']);
                $this->assertSame((int)getParam('sys_per_page_recommendations'), $oService->$sMethod()[0]['data']['params']['per_page']);

                BxDolPage::setBlockProcessing(['config_api' => $aConfig + ['per_page' => 2]]);
                $aData = $oService->$sMethod(0, ['per_page' => 1])[0]['data'];
                $this->assertSame(2, $aData['params']['per_page']);
                $this->assertCount(2, $aData['data']);
            }
        } finally {
            $_GET = $aGet;
            BxDolPage::setBlockProcessing($aBlock);
            unset($GLOBALS['bxDolClasses']['BxDolRecommendation!sys_friends'], $GLOBALS['bxDolClasses']['BxDolRecommendation!sys_subscriptions']);
        }
    }

    public function testPreviewRotatesWithoutMovingItemsAcrossThePager(): void
    {
        $iViewer = $this->createMember('Rotation Viewer');
        $oSuggestions = BxDolRecommendation::getObjectInstance('sys_friends');
        $aIds = [];
        foreach (['One', 'Two', 'Three', 'Four', 'Five'] as $i => $sName) {
            $aIds[] = $iId = $this->createMember('Rotation ' . $sName);
            $this->seedRecommendation('sys_friends', $iViewer, $iId, 50 - $i);
        }
        $oRead = new ReflectionMethod($oSuggestions, 'getDisplayItems');
        $fPage = function ($iStart, $bPreview = true) use ($oSuggestions, $iViewer, $oRead) {
            return array_keys($oRead->invoke($oSuggestions, $iViewer, [
                'start' => $iStart, 'per_page' => 2
            ], $bPreview, true));
        };
        $aFirst = $fPage(0);
        $aNext = $fPage(2);
        $this->assertCount(3, $aFirst);
        $this->assertSame($aFirst[2], $aNext[0]);
        $this->assertSame($aIds[4], $aNext[2]);
        $this->assertEqualsCanonicalizing($aIds, array_merge(array_slice($aFirst, 0, 2), $aNext));
        $this->assertNotSame($aFirst[0], $fPage(0)[0]);
        $this->assertSame(array_slice($aIds, 0, 3), $fPage(0, false));
        $this->assertSame($fPage(4, false), $fPage(4));
        $this->assertSame($aIds[4], $fPage(4)[0]);
    }

    public function testFollowRecommendationsExcludeOutgoingButAllowIncomingFollowers(): void
    {
        $iViewer = $this->createMember('Sub Viewer');
        $iFollowed = $this->createMember('Already Followed');
        $iFollowerOnly = $this->createMember('Follower Only');

        $oSub = BxDolConnection::getObjectInstance('sys_profiles_subscriptions');
        $this->assertTrue($oSub->addConnection($iViewer, $iFollowed));
        $this->assertTrue($oSub->addConnection($iFollowerOnly, $iViewer));

        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM `sys_recommendation_data` WHERE `profile_id` = :id", ['id' => $iViewer]);
        $this->seedRecommendation('sys_subscriptions', $iViewer, $iFollowed, 5);
        $this->seedRecommendation('sys_subscriptions', $iViewer, $iFollowerOnly, 3);

        $oRec = BxDolRecommendation::getObjectInstance('sys_subscriptions');
        $aList = $oRec->getList($iViewer);

        $this->assertArrayNotHasKey($iFollowed, $aList, 'Already-followed profile must be excluded.');
        $this->assertArrayHasKey($iFollowerOnly, $aList, 'One-way follower who viewer does not follow back must stay eligible.');
        $this->assertSame(1, (int)$oRec->getCount($iViewer));
    }

    public function testActionAddHidesHighScoreTargetWhilePendingAndPreservesReducerIfDeclined(): void
    {
        $iViewer = $this->createMember('ActionAdd Viewer');
        $iTarget = $this->createMember('ActionAdd Target');

        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM `sys_recommendation_data` WHERE `profile_id` = :id", ['id' => $iViewer]);
        // Score 6 > reducer 5: previously 6 - 5 = 1 >= 0 caused target to stay visible after actionAdd!
        $this->seedRecommendation('sys_friends', $iViewer, $iTarget, 6);

        $oFriends = BxDolConnection::getObjectInstance('sys_profiles_friends');
        $oRec = BxDolRecommendation::getObjectInstance('sys_friends');

        // Send request + apply recommendation add reducer (same sequence as BxDolRecommendationProfile::actionAdd)
        $this->assertTrue($oFriends->addConnection($iViewer, $iTarget));
        $this->assertTrue($oRec->add($iViewer, $iTarget));

        // Must be hidden while pending even though item_value (6) - item_reducer (5) = 1 >= 0
        $this->assertArrayNotHasKey($iTarget, $oRec->getList($iViewer));
        $this->assertSame(0, (int)$oRec->getCount($iViewer));

        // processCriteria while pending must keep it hidden while preserving the reducer
        $oRec->processCriteria($iViewer);
        $this->assertArrayNotHasKey($iTarget, $oRec->getList($iViewer));

        // If target declines, connection is removed and reduced score (6 - 5 = 1) applies
        $this->assertTrue($oFriends->removeConnection($iViewer, $iTarget));
        $aAfterDecline = $oRec->getList($iViewer);
        $this->assertArrayHasKey($iTarget, $aAfterDecline);
        $this->assertSame(1, (int)$aAfterDecline[$iTarget]);
    }

    public function testGroupFansRecommendationsExcludePendingJoinAndIncomingInvite(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups'))
            $this->markTestSkipped('bx_groups is not enabled.');

        $iViewer = $this->createMember('Group Rec Viewer');
        $iOwner = $this->createMember('Group Rec Owner');

        $aGroupProfiles = [];
        foreach (['Requested Group', 'Invited Group', 'Eligible Group'] as $sName) {
            $r = bx_srv('bx_groups', 'entity_add_forcedly', [$iOwner, [
                'group_name' => $sName . ' ' . bin2hex(random_bytes(3)),
                'allow_view_to' => BX_DOL_PG_ALL,
            ]]);
            $iContentId = (int)($r['content']['id'] ?? 0);
            $iProfileId = (int)($r['content']['profile_id'] ?? 0);
            $this->assertGreaterThan(0, $iContentId);
            $this->assertGreaterThan(0, $iProfileId);
            $this->_aGroups[] = $iContentId;
            $aGroupProfiles[$sName] = $iProfileId;
        }

        $oFans = BxDolConnection::getObjectInstance('bx_groups_fans');
        // Viewer requested to join Requested Group (outgoing pending)
        $this->assertTrue($oFans->addConnection($iViewer, $aGroupProfiles['Requested Group']));
        // Invited Group invited Viewer (incoming pending)
        $this->assertTrue($oFans->addConnection($aGroupProfiles['Invited Group'], $iViewer));

        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM `sys_recommendation_data` WHERE `profile_id` = :id", ['id' => $iViewer]);
        foreach ($aGroupProfiles as $iGroupProfileId)
            $this->seedRecommendation('bx_groups_fans', $iViewer, $iGroupProfileId, 4, 'bx_groups');

        $oRec = BxDolRecommendation::getObjectInstance('bx_groups_fans');
        $this->assertNotFalse($oRec);

        $aList = $oRec->getList($iViewer);
        $this->assertArrayNotHasKey($aGroupProfiles['Requested Group'], $aList, 'Pending outgoing group join request must be excluded.');
        $this->assertArrayNotHasKey($aGroupProfiles['Invited Group'], $aList, 'Pending incoming group invitation must be excluded.');
        $this->assertArrayHasKey($aGroupProfiles['Eligible Group'], $aList, 'Eligible group must remain.');
        $this->assertSame(1, (int)$oRec->getCount($iViewer));
    }

    public function testSharedLocationExcludesOutgoingAndIncomingPendingRequests(): void
    {
        $oMeta = BxDolMetatags::getObjectInstance('bx_persons');
        if (!$oMeta || !$oMeta->locationsIsEnabled())
            $this->markTestSkipped('bx_persons locations are not enabled.');

        $iViewer = $this->createMember('Loc Viewer');
        $iMutual = $this->createMember('Loc Mutual');
        $iOutgoing = $this->createMember('Loc Outgoing');
        $iIncoming = $this->createMember('Loc Incoming');
        $iEligible = $this->createMember('Loc Eligible');

        // Put all five at an isolated ocean coordinate so the search returns only these fixtures.
        $oDb = BxDolDb::getInstance();
        foreach ([$iViewer, $iMutual, $iOutgoing, $iIncoming, $iEligible] as $iPid) {
            $iContentId = (int)BxDolProfile::getInstance($iPid)->getContentId();
            $oDb->query("UPDATE `bx_persons_data` SET `location` = 'Test' WHERE `id` = :id", ['id' => $iContentId]);
            $oMeta->locationsAdd($iContentId, 0.001, 0.001, 'AQ', '', '', '', '', '');
        }
        $oDb->cleanMemoryAll();
        BxDolService::cleanMemoryCache();

        $oFriends = BxDolConnection::getObjectInstance('sys_profiles_friends');
        $oFriends->addConnection($iViewer, $iMutual);
        $oFriends->addConnection($iMutual, $iViewer);
        $oFriends->addConnection($iViewer, $iOutgoing);
        $oFriends->addConnection($iIncoming, $iViewer);

        $aNearby = BxDolService::call('system', 'get_friend_recommendations_by_shared_location', [$iViewer, 10, 1], 'TemplServiceRecommendations', true);

        $this->assertArrayNotHasKey($iViewer, $aNearby, 'Self must be excluded from shared_location.');
        $this->assertArrayNotHasKey($iMutual, $aNearby, 'Mutual friend must be excluded from shared_location.');
        $this->assertArrayNotHasKey($iOutgoing, $aNearby, 'Outgoing pending request must be excluded from shared_location.');
        $this->assertArrayNotHasKey($iIncoming, $aNearby, 'Incoming pending request must be excluded from shared_location.');
        $this->assertArrayHasKey($iEligible, $aNearby, 'Eligible nearby profile must be included in shared_location.');
    }
}
