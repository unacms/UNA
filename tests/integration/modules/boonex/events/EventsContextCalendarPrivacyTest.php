<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

/**
 * The events of a context (a group or a space) are for the members of the context:
 * the calendar of a secret context must not be listed to the guests or to the non-members.
 */
#[Group('integration')]
class EventsContextCalendarPrivacyTest extends BxDolIntegrationTestCase
{
    protected $_oEvents;
    protected $_aCreatedContentIds = [];
    protected $_aCreatedProfileIds = [];
    protected $_aCreatedEventIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_events'))
            $this->markTestSkipped('bx_events module is not installed.');
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups'))
            $this->markTestSkipped('bx_groups module is not installed.');

        $this->_oEvents = BxDolModule::getInstance('bx_events');
        // Load BxBaseModGroupsPrivacy constants (BX_BASE_MOD_GROUPS_PG_CLOSED / _SECRET).
        BxDolPrivacy::getObjectInstance('bx_groups_allow_view_to');
        $this->bxClearCaches();
    }

    protected function tearDown(): void
    {
        $this->bxBecomeGuest();

        $oDb = BxDolDb::getInstance();

        foreach ($this->_aCreatedEventIds as $iId)
            $oDb->query("DELETE FROM `bx_events_data` WHERE `id` = :id", ['id' => $iId]);
        $this->_aCreatedEventIds = [];

        foreach ($this->_aCreatedProfileIds as $iProfileId) {
            $oDb->query("DELETE FROM `bx_events_fans` WHERE `content` = :pid", ['pid' => $iProfileId]);
            $oDb->query("DELETE FROM `bx_groups_fans` WHERE `content` = :pid OR `initiator` = :pid", ['pid' => $iProfileId]);
            $oDb->query("DELETE FROM `bx_groups_invites` WHERE `group_profile_id` = :pid OR `invited_profile_id` = :pid", ['pid' => $iProfileId]);
            $oDb->query("DELETE FROM `sys_profiles` WHERE `id` = :pid", ['pid' => $iProfileId]);
        }
        $this->_aCreatedProfileIds = [];

        foreach ($this->_aCreatedContentIds as $iContentId)
            $oDb->query("DELETE FROM `bx_groups_data` WHERE `id` = :id", ['id' => $iContentId]);
        $this->_aCreatedContentIds = [];

        $this->bxClearCaches();

        parent::tearDown();
    }

    protected function bxClearCaches(): void
    {
        $oProp = new ReflectionProperty(BxDolDb::class, '_aDbCacheData');
        $oProp->setAccessible(true);
        $oProp->setValue(null, []);

        $oCache = BxDolCacheUtilities::getInstance();
        if ($oCache)
            $oCache->clear('db');

        $GLOBALS['glMemCache'] = [];
    }

    /**
     * Create an active bx_groups row with an active sys_profiles row of it.
     */
    protected function createGroup(int $iAuthorProfileId, int $iAccountId, string $sName, string $sAllowViewTo): array
    {
        $oDb = BxDolDb::getInstance();
        $iNow = time();

        $oDb->query(
            "INSERT INTO `bx_groups_data` SET " . $oDb->arrayToSQL([
                'author' => $iAuthorProfileId,
                'added' => $iNow,
                'changed' => $iNow,
                'picture' => 0,
                'cover' => 0,
                'group_name' => $sName,
                'group_cat' => 0,
                'group_desc' => 'Description for ' . $sName,
                'allow_view_to' => $sAllowViewTo,
                'status' => 'active',
                'status_admin' => 'active',
            ])
        );
        $iContentId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iContentId);
        $this->_aCreatedContentIds[] = $iContentId;

        $oDb->query(
            "INSERT INTO `sys_profiles` SET " . $oDb->arrayToSQL([
                'account_id' => $iAccountId,
                'type' => 'bx_groups',
                'content_id' => $iContentId,
                'status' => 'active',
            ])
        );
        $iProfileId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iProfileId);
        $this->_aCreatedProfileIds[] = $iProfileId;

        return ['content_id' => $iContentId, 'profile_id' => $iProfileId, 'name' => $sName];
    }

    /**
     * Create an active event of a context: the context is stored as the negative id of its profile.
     */
    protected function createEvent(int $iAuthorProfileId, int $iAccountId, string $sName, int $iContextProfileId): int
    {
        $oDb = BxDolDb::getInstance();
        $iNow = time();

        $oDb->query(
            "INSERT INTO `bx_events_data` SET " . $oDb->arrayToSQL([
                'author' => $iAuthorProfileId,
                'added' => $iNow,
                'changed' => $iNow,
                'published' => $iNow,
                'picture' => 0,
                'cover' => 0,
                'event_name' => $sName,
                'event_cat' => 0,
                'event_desc' => 'Event of the context',
                'hashtag' => '',
                'labels' => '',
                'location' => '',
                'date_start' => $iNow + 3600,
                'date_end' => $iNow + 3600 + 86400,
                'timezone' => 'UTC',
                'allow_view_to' => (string)(-$iContextProfileId),
                'allow_post_to' => 'p',
                'status' => 'active',
                'status_admin' => 'active',
            ])
        );
        $iId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iId);
        $this->_aCreatedEventIds[] = $iId;

        $oDb->query(
            "INSERT INTO `sys_profiles` SET " . $oDb->arrayToSQL([
                'account_id' => $iAccountId,
                'type' => 'bx_events',
                'content_id' => $iId,
                'status' => 'active',
            ])
        );
        $this->_aCreatedProfileIds[] = (int)$oDb->lastId();

        return $iId;
    }

    protected function addFan(int $iMemberProfileId, int $iGroupProfileId): void
    {
        $oDb = BxDolDb::getInstance();
        $oDb->query(
            "INSERT IGNORE INTO `bx_groups_fans` (`initiator`, `content`, `mutual`, `added`) VALUES (:init, :cnt, :mut, :added)",
            ['init' => $iMemberProfileId, 'cnt' => $iGroupProfileId, 'mut' => 1, 'added' => time()]
        );
    }

    /**
     * The ids of the events the calendar of the context lists.
     */
    protected function calendarEventIds(int $iContextProfileId): array
    {
        $iNow = time();
        $aResult = $this->_oEvents->serviceCalendarData([
            'type' => 'context',
            'context_id' => $iContextProfileId,
            'start' => $iNow - 86400,
            'end' => $iNow + 7 * 86400,
        ]);

        return array_map('intval', array_column($aResult['data'] ?? [], 'id'));
    }

    public function testJoinedCalendarResolvesViewerInBothDataUrls(): void
    {
        $this->bxLoginAsUser();
        $iViewer = (int)bx_get_logged_profile_id();
        $aParams = ['profile_id' => '{profile_id}'];
        $aGet = $_GET;
        try {
            unset($_GET['api']);
            $sHtml = $this->_oEvents->serviceCalendar($aParams);
            $this->assertStringContainsString('profile_id=' . $iViewer, $sHtml);

            $_GET['api'] = 1;
            $aResult = $this->_oEvents->serviceCalendar($aParams);
            $sUrl = $aResult[0]['data']['request_url'];
            $aData = json_decode(explode('&params[]=', $sUrl, 2)[1], true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame($iViewer, $aData['params']['profile_id']);

            unset($_GET['api']);
            $this->bxBecomeGuest();
            $this->assertSame('', $this->_oEvents->serviceCalendar($aParams));
        } finally {
            $_GET = $aGet;
        }
    }

    public function testProfileCalendarSharingAndConfirmedMemberships(): void
    {
        $this->bxLoginAsAdmin();
        $iAdmin = (int)bx_get_logged_profile_id();
        $iAccount = (int)$this->bxAccount('admin')->id();
        $aPublic = $this->createGroup($iAdmin, $iAccount, 'Calendar Open', BX_DOL_PG_ALL);
        $aSecret = $this->createGroup($iAdmin, $iAccount, 'Calendar Secret', BX_BASE_MOD_GROUPS_PG_SECRET);
        $aPending = $this->createGroup($iAdmin, $iAccount, 'Calendar Pending', BX_DOL_PG_ALL);
        $iGroup = $this->createEvent($iAdmin, $iAccount, 'Open group event', $aPublic['profile_id']);
        $iSecret = $this->createEvent($iAdmin, $iAccount, 'Secret group event', $aSecret['profile_id']);
        $iPendingGroup = $this->createEvent($iAdmin, $iAccount, 'Pending group event', $aPending['profile_id']);
        $iJoined = $this->createEvent($iAdmin, $iAccount, 'Joined event', -(int)BX_DOL_PG_ALL);
        $iPending = $this->createEvent($iAdmin, $iAccount, 'Pending event', -(int)BX_DOL_PG_ALL);
        $iBoth = $this->createEvent($iAdmin, $iAccount, 'Joined and group event', $aPublic['profile_id']);

        $this->bxLoginAsUser();
        $iOwner = (int)bx_get_logged_profile_id();
        $oDb = $this->_oEvents->_oDb;
        $oProfile = BxDolProfile::getInstance($iOwner);
        $oPeople = BxDolModule::getInstance($oProfile->getModule());
        $aOriginal = $oDb->getRow("SELECT * FROM `bx_events_profile_calendars` WHERE `profile_id` = :id", ['id' => $iOwner]);
        $aGet = $_GET;
        try {
            $this->addFan($iOwner, $aPublic['profile_id']);
            $this->addFan($iOwner, $aSecret['profile_id']);
            $oDb->query("INSERT INTO `bx_groups_fans` SET `initiator` = :owner, `content` = :group, `mutual` = 0, `added` = UNIX_TIMESTAMP()",
                ['owner' => $iOwner, 'group' => $aPending['profile_id']]);
            foreach ([$iJoined, $iBoth, $iPending, $iSecret] as $iEvent) {
                $oDb->query("INSERT INTO `bx_events_fans` SET `initiator` = :owner, `content` = :event, `mutual` = :confirmed, `added` = UNIX_TIMESTAMP()",
                    ['owner' => $iOwner, 'event' => BxDolProfile::getInstanceByContentAndType($iEvent, 'bx_events')->id(), 'confirmed' => (int)($iEvent !== $iPending)]);
            }
            $this->bxClearCaches();
            $_GET = ['start' => date('Y-m-d'), 'end' => date('Y-m-d', time() + 7 * 86400), 'profile_id' => $iOwner];
            $aParams = ['type' => 'joined'] + $_GET;
            $oDb->query("DELETE FROM `bx_events_profile_calendars` WHERE `profile_id` = :id", ['id' => $iOwner]);
            $this->assertFalse($this->_oEvents->serviceCanShareProfileCalendar($iOwner));
            $this->assertTrue($oDb->saveProfileCalendarSettings($iOwner, false, 'rgb(17, 102, 68)', '#cc3322'));
            $this->assertFalse($oDb->saveProfileCalendarSettings($iOwner, true, 'rgb(256, 1, 1)', ''));
            $this->assertFalse($oDb->saveProfileCalendarSettings($iOwner, true, '#116644', 'invalid'));
            $this->assertFalse($oDb->saveProfileCalendarSettings($iOwner, true, [], ''));
            $aRows = $this->_oEvents->serviceGetCalendarEntries($iOwner);
            $aColors = array_column($aRows, 'color', 'id');
            $this->assertSame('#116644', $aColors[$iJoined] ?? null);
            $this->assertSame('white', array_column($aRows, 'contrastColor', 'id')[$iJoined]);
            $this->assertSame('#116644', $aColors[$iBoth] ?? null);
            $this->assertSame('#cc3322', $aColors[$iGroup] ?? null);
            $this->assertArrayHasKey($iSecret, $aColors);
            $this->assertArrayNotHasKey($iPending, $aColors);
            $this->assertArrayNotHasKey($iPendingGroup, $aColors);
            $this->assertSame(1, array_count_values(array_column($aRows, 'id'))[$iBoth]);
            $this->assertNotContains('joined', array_keys($aRows[0]));
            $this->assertStringContainsString('save_event_calendar_', $oPeople->serviceEntityCalendar($oProfile->getContentId()));

            $this->bxBecomeGuest();
            $this->bxClearCaches();
            $this->assertSame('', $oPeople->serviceEntityCalendar($oProfile->getContentId()));
            $this->assertSame('', $this->_oEvents->serviceProfileCalendarSettings($iOwner));
            $this->assertSame([], $this->_oEvents->serviceGetCalendarEntries($iOwner));
            $this->assertSame([], $this->_oEvents->serviceCalendarData($aParams));
            $this->assertSame('', $this->_oEvents->serviceCalendar(['profile_id' => $iOwner]));
            $this->assertTrue($oDb->saveProfileCalendarSettings($iOwner, true, '#116644', ''));
            $this->assertTrue($this->_oEvents->serviceCanShareProfileCalendar($iOwner));
            $this->assertStringContainsString('calendar_data', $this->_oEvents->serviceCalendar(['profile_id' => $iOwner]));
            $sCalendar = $oPeople->serviceEntityCalendar($oProfile->getContentId());
            $this->assertStringContainsString('profile_calendar_data', $sCalendar);
            $this->assertStringNotContainsString('save_event_calendar_', $sCalendar);
            $aShared = array_column($this->_oEvents->serviceGetCalendarEntries($iOwner), null, 'id');
            $this->assertArrayHasKey($iGroup, $aShared);
            $this->assertArrayNotHasKey('color', $aShared[$iGroup]);
            $this->assertArrayHasKey($iJoined, $aShared);
            $this->assertArrayNotHasKey($iSecret, $aShared);
            $aJoined = array_column($this->_oEvents->serviceCalendarData($aParams)['data'], 'id');
            $this->assertContains((string)$iJoined, array_map('strval', $aJoined));
            $this->assertNotContains($iGroup, array_map('intval', $aJoined));
            $this->assertNotContains($iSecret, array_map('intval', $aJoined));
            $this->assertTrue($oDb->saveProfileCalendarSettings($iOwner, false, '', ''));
            $this->assertSame('', $oPeople->serviceEntityCalendar($oProfile->getContentId()));
            $this->assertSame([], $this->_oEvents->serviceGetCalendarEntries($iOwner));
        } finally {
            $_GET = $aGet;
            $oDb->query("DELETE FROM `bx_events_profile_calendars` WHERE `profile_id` = :id", ['id' => $iOwner]);
            if ($aOriginal)
                $oDb->query("INSERT INTO `bx_events_profile_calendars` SET " . $oDb->arrayToSQL($aOriginal));
        }
    }

    public function testRemovingAProfileClearsOnlyItsCalendarSettings(): void
    {
        $this->bxLoginAsAdmin();
        $aGroup = $this->createGroup((int)bx_get_logged_profile_id(), (int)$this->bxAccount('admin')->id(), 'Calendar cleanup', BX_DOL_PG_ALL);
        $iGroup = $aGroup['profile_id'];
        $oDb = $this->_oEvents->_oDb;
        try {
            $this->assertTrue($oDb->saveProfileCalendarSettings($iGroup, true, '#110022', ''));
            $this->_oEvents->serviceDeleteProfileFromFansAndAdmins($iGroup);
            $this->assertSame(['shared' => 0, 'joined_color' => '', 'group_color' => ''], $oDb->getProfileCalendarSettings($iGroup));
        } finally {
            $oDb->deleteProfileCalendarSettings($iGroup);
        }
    }

    public function testGuestGetsNoEventsOfSecretContext(): void
    {
        $this->bxLoginAsAdmin();
        $iAdminProfileId = (int)bx_get_logged_profile_id();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();

        $aPublic = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Calendar Public Group', BX_DOL_PG_ALL);
        $aSecret = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Calendar Secret Group', BX_BASE_MOD_GROUPS_PG_SECRET);

        $iPublicEvent = $this->createEvent($iAdminProfileId, $iAdminAccountId, 'Public context event', $aPublic['profile_id']);
        $iSecretEvent = $this->createEvent($iAdminProfileId, $iAdminAccountId, 'Secret context event', $aSecret['profile_id']);

        $this->bxBecomeGuest();
        $this->bxClearCaches();

        // The events of the public context are listed.
        $this->assertSame([$iPublicEvent], $this->calendarEventIds($aPublic['profile_id']));

        // The events of the secret context are not.
        $this->assertNotContains($iSecretEvent, $this->calendarEventIds($aSecret['profile_id']));
        $this->assertSame([], $this->calendarEventIds($aSecret['profile_id']));

        // The calendar of the secret context is not shown either.
        $this->assertSame('', $this->_oEvents->serviceCalendar(['context_id' => $aSecret['profile_id']]));
    }

    public function testNonMemberGetsNoEventsOfSecretContext(): void
    {
        $this->bxLoginAsAdmin();
        $iAdminProfileId = (int)bx_get_logged_profile_id();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();

        $aSecret = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Calendar Secret Group For User', BX_BASE_MOD_GROUPS_PG_SECRET);
        $iSecretEvent = $this->createEvent($iAdminProfileId, $iAdminAccountId, 'Secret context event of user', $aSecret['profile_id']);

        $this->bxLoginAsUser();
        $this->bxClearCaches();

        $this->assertNotContains($iSecretEvent, $this->calendarEventIds($aSecret['profile_id']));
        $this->assertSame([], $this->calendarEventIds($aSecret['profile_id']));
    }

    public function testMemberGetsEventsOfSecretContext(): void
    {
        $this->bxLoginAsAdmin();
        $iAdminProfileId = (int)bx_get_logged_profile_id();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();

        $aSecret = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Calendar Secret Group For Member', BX_BASE_MOD_GROUPS_PG_SECRET);
        $iSecretEvent = $this->createEvent($iAdminProfileId, $iAdminAccountId, 'Secret context event of member', $aSecret['profile_id']);

        $this->bxLoginAsUser();
        $iUserProfileId = (int)bx_get_logged_profile_id();
        $this->addFan($iUserProfileId, $aSecret['profile_id']);
        $this->bxClearCaches();

        $this->assertContains($iSecretEvent, $this->calendarEventIds($aSecret['profile_id']));
        $this->assertSame([$iSecretEvent], $this->calendarEventIds($aSecret['profile_id']));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testApiCalendarOfSecretContextIsEmpty(): void
    {
        $this->bxLoginAsAdmin();
        $iAdminProfileId = (int)bx_get_logged_profile_id();
        $iAdminAccountId = (int)$this->bxAccount('admin')->id();

        $aPublic = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Calendar Api Public Group', BX_DOL_PG_ALL);
        $aSecret = $this->createGroup($iAdminProfileId, $iAdminAccountId, 'Calendar Api Secret Group', BX_BASE_MOD_GROUPS_PG_SECRET);

        $iPublicEvent = $this->createEvent($iAdminProfileId, $iAdminAccountId, 'Api public context event', $aPublic['profile_id']);
        $iSecretEvent = $this->createEvent($iAdminProfileId, $iAdminAccountId, 'Api secret context event', $aSecret['profile_id']);

        if (!defined('BX_API'))
            define('BX_API', true);
        unset($GLOBALS['bxDolClasses']['BxEventsModule']);
        $oModule = BxDolModule::getInstance('bx_events');

        $this->bxBecomeGuest();
        $this->bxClearCaches();

        $iNow = time();
        $aParams = [
            'type' => 'context',
            'context_id' => $aSecret['profile_id'],
            'start' => $iNow - 86400,
            'end' => $iNow + 7 * 86400,
        ];
        $aResult = $oModule->serviceCalendarData(json_encode(['params' => $aParams]));
        $this->assertSame([], $aResult['data'] ?? []);
        $this->assertNotContains($iSecretEvent, array_map('intval', array_column($aResult['data'] ?? [], 'id')));

        // The calendar block of the secret context is not sent to the apps.
        $this->assertSame([], $oModule->serviceCalendar(['context_id' => $aSecret['profile_id']]));

        // The calendar of the public context is.
        $aBlock = $oModule->serviceCalendar(['context_id' => $aPublic['profile_id']]);
        $this->assertIsArray($aBlock);
        $this->assertSame('calendar', $aBlock[0]['type']);

        $aParams['context_id'] = $aPublic['profile_id'];
        $aResult = $oModule->serviceCalendarData(json_encode(['params' => $aParams]));
        $this->assertContains($iPublicEvent, array_map('intval', array_column($aResult['data'] ?? [], 'id')));
    }
}
