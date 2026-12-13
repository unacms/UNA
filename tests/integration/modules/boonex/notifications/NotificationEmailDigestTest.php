<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Email and push digests: when a member's notification email is sent (As it happens: the first one at once, the next
 * ones after the window; Hourly: an hour later; Daily: at the member's hour; Never: no email), the site's defaults for
 * members who haven't chosen, the digest email, which groups the notifications by the content they are about, and the
 * push digest, which has its own frequency and links to the member's notifications.
 */
#[Group('integration')]
class NotificationEmailDigestTest extends BxDolIntegrationTestCase
{
    protected const RECIPIENT = 5;

    protected $oModule;

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_notifications'))
            $this->markTestSkipped('Notifications is not installed.');

        $this->oModule = BxDolModule::getInstance('bx_notifications');
    }

    protected function settings(string $sFrequency, int $iLastSent = 0, int $iHour = 9): array
    {
        return ['frequency' => $sFrequency, 'daily_hour' => $iHour, 'skip_seen' => 1, 'last_sent' => $iLastSent];
    }

    public function testInstantlySendsTheFirstAtOnceAndTheNextAfterTheWindow(): void
    {
        $oConfig = $this->oModule->_oConfig;
        $iNow = mktime(12, 0, 0, 6, 15, 2026);
        $iWindow = 60 * $oConfig->getDigestWindow();

        $this->assertSame($iNow, $oConfig->getDigestSendAt($this->settings(BX_NTFS_DIGEST_INSTANT), $iNow));
        $this->assertSame($iNow, $oConfig->getDigestSendAt($this->settings(BX_NTFS_DIGEST_INSTANT, $iNow - $iWindow - 1), $iNow));
        $this->assertSame($iNow - 60 + $iWindow, $oConfig->getDigestSendAt($this->settings(BX_NTFS_DIGEST_INSTANT, $iNow - 60), $iNow));
    }

    public function testHourlySendsWhatCameInTheHourNothingAtOnce(): void
    {
        $oConfig = $this->oModule->_oConfig;
        $iNow = mktime(12, 0, 0, 6, 15, 2026);

        // even after a long quiet time the first notification waits for the hour
        $this->assertSame($iNow + 3600, $oConfig->getDigestSendAt($this->settings(BX_NTFS_DIGEST_HOURLY, 0), $iNow));
        $this->assertSame($iNow + 3600, $oConfig->getDigestSendAt($this->settings(BX_NTFS_DIGEST_HOURLY, $iNow - 600), $iNow));
    }

    public function testDailySendsAtTheMembersHourTheNextTimeItComes(): void
    {
        $oConfig = $this->oModule->_oConfig;

        $iMorning = mktime(8, 30, 0, 6, 15, 2026);
        $this->assertSame(mktime(9, 0, 0, 6, 15, 2026), $oConfig->getDigestSendAt($this->settings(BX_NTFS_DIGEST_DAILY, 0, 9), $iMorning));

        $iEvening = mktime(21, 0, 0, 6, 15, 2026);
        $this->assertSame(mktime(9, 0, 0, 6, 16, 2026), $oConfig->getDigestSendAt($this->settings(BX_NTFS_DIGEST_DAILY, 0, 9), $iEvening));

        $iAtTheHour = mktime(9, 0, 0, 6, 15, 2026);
        $this->assertSame(mktime(9, 0, 0, 6, 16, 2026), $oConfig->getDigestSendAt($this->settings(BX_NTFS_DIGEST_DAILY, 0, 9), $iAtTheHour));
    }

    public function testNeverSendsNoEmail(): void
    {
        $this->assertFalse($this->oModule->_oConfig->getDigestSendAt($this->settings(BX_NTFS_DIGEST_NEVER), time()));
    }

    public function testMembersWhoHaventChosenFollowTheSiteDefaults(): void
    {
        $oConfig = $this->oModule->_oConfig;
        $aDefaults = $oConfig->getDigestDefaults();

        $aSettings = $oConfig->getDigestSettings([]);
        $this->assertSame($aDefaults['frequency'], $aSettings['frequency']);
        $this->assertSame($aDefaults['daily_hour'], $aSettings['daily_hour']);
        $this->assertSame($aDefaults['skip_seen'], $aSettings['skip_seen']);
        $this->assertSame(0, $aSettings['last_sent']);

        // a row made by the cron for the time of the last email keeps the site's defaults
        $aSettings = $oConfig->getDigestSettings(['frequency' => '', 'daily_hour' => -1, 'last_sent' => 100]);
        $this->assertSame($aDefaults['frequency'], $aSettings['frequency']);
        $this->assertSame($aDefaults['daily_hour'], $aSettings['daily_hour']);
        $this->assertSame($aDefaults['skip_seen'], $aSettings['skip_seen']);
        $this->assertSame(100, $aSettings['last_sent']);

        // the member chooses frequency and hour; leaving out what was seen is the site's setting
        $aSettings = $oConfig->getDigestSettings(['frequency' => BX_NTFS_DIGEST_DAILY, 'daily_hour' => 18, 'last_sent' => 0]);
        $this->assertSame(BX_NTFS_DIGEST_DAILY, $aSettings['frequency']);
        $this->assertSame(18, $aSettings['daily_hour']);
        $this->assertSame($aDefaults['skip_seen'], $aSettings['skip_seen']);
    }

    public function testImportantIsSetPerSettingType(): void
    {
        // a notification which is important as 'personal' (a join request to my space) and not for a follower
        $aRow = BxDolDb::getInstance()->getRow("SELECT `a`.`handler_id`, `a`.`type` AS `important`, `b`.`type` AS `regular`
            FROM `bx_notifications_settings` AS `a`
            INNER JOIN `bx_notifications_settings` AS `b` ON `b`.`handler_id`=`a`.`handler_id` AND `b`.`delivery`=`a`.`delivery` AND `b`.`important`=0
            WHERE `a`.`delivery`='email' AND `a`.`important`=1 LIMIT 1");
        if (empty($aRow))
            $this->markTestSkipped('No notification that is important for one setting type only.');

        require_once(BX_DIRECTORY_PATH_MODULES . 'boonex/notifications/classes/BxNtfsCronNotify.php');
        $oCron = new BxNtfsCronNotify();
        $fnImportant = function (array $aTypes) use ($oCron, $aRow) {
            return (function ($iHandlerId, $aTypes) { return $this->_isSettingImportant($iHandlerId, $aTypes); })->call($oCron, (int)$aRow['handler_id'], $aTypes);
        };

        $this->assertTrue($fnImportant([$aRow['important']]));
        $this->assertFalse($fnImportant([$aRow['regular']]));
        // sent at once when the member gets it by an important setting too
        $this->assertTrue($fnImportant([$aRow['regular'], $aRow['important']]));
    }

    /**
     * An event as the cron has it when it builds the email: getPost has translated its words.
     */
    protected function event(int $iId, int $iPost, string $sAction, string $sCaption, string $sSentence): array
    {
        return [
            'id' => $iId,
            'type' => 'bx_posts',
            'action' => $sAction,
            'object_id' => $iPost,
            'subobject_id' => 0,
            'author_id' => 0,
            'owner_id' => 0,
            'object_owner_id' => self::RECIPIENT,
            'date' => time(),
            'content' => [
                'entry_url' => 'page.php?i=view-post&id=' . $iPost,
                'entry_caption' => $sCaption,
                'lang_key' => '',
            ],
            'content_parsed' => $sSentence,
        ];
    }

    public function testDigestGroupsNotificationsByTheirContentNewestFirst(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');

        $aEvents = [
            $this->event(101, 1, 'commentPost', 'Game jam kickoff', '<b>Maya</b> commented on Game jam kickoff'),
            $this->event(102, 2, 'doVote', 'Release notes', '<b>Ken</b> liked Release notes'),
            $this->event(103, 1, 'commentPost', 'Game jam kickoff', '<b>Sofia</b> commented on Game jam kickoff'),
        ];

        $aEmail = $this->oModule->_oTemplate->getNotificationEmailDigest(self::RECIPIENT, $aEvents);
        $sBody = $aEmail['content'];

        $this->assertStringContainsString(_t('_bx_ntfs_digest_title', 3), $sBody);
        $this->assertSame(html_entity_decode(_t('_bx_ntfs_digest_subject', 3, getParam('site_title')), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $aEmail['subject']);

        // the post with the newest notification comes first, with its newest notification and its counts
        $iKickoff = strpos($sBody, 'Game jam kickoff</a>');
        $iRelease = strpos($sBody, 'Release notes</a>');
        $this->assertNotFalse($iKickoff);
        $this->assertNotFalse($iRelease);
        $this->assertLessThan($iRelease, $iKickoff);

        $this->assertStringContainsString(_t('_bx_ntfs_digest_cnt_comments', 2), $sBody);
        $this->assertStringContainsString(_t('_bx_ntfs_digest_cnt_reactions', 1), $sBody);
        $this->assertStringContainsString('<b>Sofia</b> commented on Game jam kickoff', $sBody);
        $this->assertStringNotContainsString('<b>Maya</b> commented', $sBody);

        $this->assertStringContainsString('href="' . $this->oModule->_oConfig->getViewUrl() . '"', $sBody);
    }

    public function testDigestSaysWhatTheContentIs(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');

        $aEvents = [
            $this->event(601, 1, 'commentPost', 'Game jam kickoff', 'One'),
            $this->event(602, 1, 'commentPost', 'Game jam kickoff', 'Two'),
        ];
        $aEvents[0]['content']['entry_sample'] = $aEvents[1]['content']['entry_sample'] = '_bx_posts_txt_sample_single';

        $sBody = $this->oModule->_oTemplate->getNotificationEmailDigest(self::RECIPIENT, $aEvents)['content'];

        $sWord = _t('_bx_posts_txt_sample_single');
        $this->assertStringContainsString('>' . mb_strtoupper(mb_substr($sWord, 0, 1)) . mb_substr($sWord, 1) . ' · ' . _t('_bx_ntfs_digest_cnt_comments', 2) . '</div>', $sBody);
    }

    public function testDigestListsWhatWasSaidUpToTenPerContent(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');

        $iMax = $this->oModule->_oConfig->getDigestMaxItems();

        $aEvents = [];
        for ($i = 1; $i <= $iMax + 3; $i++) {
            $aEvent = $this->event(400 + $i, 7, 'commentPost', 'Game jam kickoff', 'A comment');
            $aEvent['content']['author_name'] = 'Author ' . $i;
            $aEvent['content']['subentry_summary'] = 'Comment number ' . $i . ' &amp; more';
            $aEvents[] = $aEvent;
        }
        $aEvents[] = $this->event(500, 7, 'doVote', 'Game jam kickoff', '<b>Ken</b> liked Game jam kickoff');

        $sBody = $this->oModule->_oTemplate->getNotificationEmailDigest(self::RECIPIENT, $aEvents)['content'];

        // the newest ones, oldest first, with their authors; the reaction is only counted
        $this->assertStringContainsString('Author ' . ($iMax + 3) . '</b>: Comment number ' . ($iMax + 3) . ' &amp; more', $sBody);
        $this->assertStringContainsString('Author 4</b>: Comment number 4', $sBody);
        $this->assertStringNotContainsString('Author 3</b>', $sBody);
        $this->assertLessThan(strpos($sBody, 'Comment number ' . ($iMax + 3) . ' '), strpos($sBody, 'Comment number 4 '));
        $this->assertStringContainsString(_t('_bx_ntfs_digest_more', 3), $sBody);
        $this->assertStringNotContainsString('<b>Ken</b> liked', $sBody);
        $this->assertStringContainsString(_t('_bx_ntfs_digest_cnt_reactions', 1), $sBody);
    }

    public function testNewFollowersAreNamedNotTheMembersOwnProfile(): void
    {
        $aEvents = [];
        foreach (['Maya', 'Ken'] as $i => $sName) {
            $aEvent = $this->event(700 + $i, self::RECIPIENT, 'connection_added', 'The recipient', $sName . ' followed you');
            $aEvent['type'] = 'sys_profiles_subscriptions';
            $aEvent['content']['author_name'] = $sName;
            $aEvent['content']['entry_sample'] = '_sys_profile_sample_single';
            $aEvents[] = $aEvent;
        }

        $sBody = $this->oModule->_oTemplate->getNotificationEmailDigest(self::RECIPIENT, $aEvents)['content'];

        $this->assertStringContainsString('>Ken, Maya</a>', $sBody);
        $this->assertStringContainsString('>' . _t('_bx_ntfs_digest_cnt_followers', 2) . '</div>', $sBody);
        $this->assertStringNotContainsString('The recipient', $sBody);
        $this->assertStringNotContainsString('followed you', $sBody);
    }

    public function testDigestCountsWhatItCannotShow(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');

        $iMax = $this->oModule->_oConfig->getDigestMaxObjects();

        $aEvents = [];
        for ($i = 1; $i <= $iMax + 2; $i++)
            $aEvents[] = $this->event(200 + $i, 1000 + $i, 'commentPost', 'Post ' . $i, 'A comment on Post ' . $i);

        $sBody = $this->oModule->_oTemplate->getNotificationEmailDigest(self::RECIPIENT, $aEvents)['content'];

        $this->assertStringContainsString(_t('_bx_ntfs_digest_more', 2), $sBody);
        $this->assertStringContainsString('Post ' . ($iMax + 2) . '</a>', $sBody);
        $this->assertStringNotContainsString('>Post 1</a>', $sBody);
    }

    public function testDigestTitleIsEscaped(): void
    {
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_posts'))
            $this->markTestSkipped('Posts is not installed.');

        $aEvents = [
            $this->event(301, 1, 'commentPost', 'Tom &amp; Jerry <script>x</script>', 'One'),
            $this->event(302, 1, 'commentPost', 'Tom &amp; Jerry <script>x</script>', 'Two'),
        ];

        $sBody = $this->oModule->_oTemplate->getNotificationEmailDigest(self::RECIPIENT, $aEvents)['content'];

        $this->assertStringContainsString('Tom &amp; Jerry x</a>', $sBody);
        $this->assertStringNotContainsString('<script>', $sBody);
    }

    public function testPushHasItsOwnFrequency(): void
    {
        $oConfig = $this->oModule->_oConfig;
        $oDb = $this->oModule->_oDb;
        $iProfile = 2000000001;

        $sPushDefault = $oConfig->getDigestDefaults(BX_BASE_MOD_NTFS_DTYPE_PUSH)['frequency'];
        $this->assertContains($sPushDefault, $oConfig->getDigestFrequencies());

        try {
            $this->assertTrue($oDb->digestSetSettings($iProfile, ['frequency' => BX_NTFS_DIGEST_DAILY, 'daily_hour' => 7], BX_BASE_MOD_NTFS_DTYPE_PUSH));

            $aPush = $oConfig->getDigestSettings($oDb->digestGetSettings($iProfile, BX_BASE_MOD_NTFS_DTYPE_PUSH), BX_BASE_MOD_NTFS_DTYPE_PUSH);
            $this->assertSame(BX_NTFS_DIGEST_DAILY, $aPush['frequency']);
            $this->assertSame(7, $aPush['daily_hour']);

            // the member's emails keep the site's default
            $this->assertSame([], $oDb->digestGetSettings($iProfile, BX_BASE_MOD_NTFS_DTYPE_EMAIL));
            $aEmail = $oConfig->getDigestSettings($oDb->digestGetSettings($iProfile), BX_BASE_MOD_NTFS_DTYPE_EMAIL);
            $this->assertSame($oConfig->getDigestDefaults()['frequency'], $aEmail['frequency']);
        }
        finally {
            BxDolDb::getInstance()->query("DELETE FROM `bx_notifications_digest` WHERE `profile_id`=:profile_id", ['profile_id' => $iProfile]);
        }
    }

    public function testPushDigestCountsInTheTitleAndLinksToNotifications(): void
    {
        $aEvents = [
            $this->event(401, 1, 'commentPost', 'First', 'Ann commented on First'),
            $this->event(402, 2, 'commentPost', 'Second', 'Bob commented on Second'),
            $this->event(403, 3, 'commentPost', 'Third', 'Cid commented on Third'),
        ];

        $aPush = $this->oModule->_oTemplate->getNotificationPushDigest(self::RECIPIENT, $aEvents);

        $this->assertIsArray($aPush);
        $this->assertSame(_t('_bx_ntfs_push_digest_subject', 3), $aPush['settings']['subject']);
        $this->assertSame($this->oModule->_oConfig->getViewUrl(), $aPush['content']['url']);
        // the newest one's words
        $this->assertStringContainsString('Cid commented on Third', $aPush['content']['message']);
    }

    public function testChangingTheFrequencyMovesWhatWaits(): void
    {
        $oDb = $this->oModule->_oDb;
        $iProfile = 2000000002;
        $fnSet = function ($aSet) use ($iProfile) {
            return $this->_setDigest($iProfile, $aSet, BX_BASE_MOD_NTFS_DTYPE_EMAIL);
        };
        $fnSendAt = function () use ($iProfile) {
            return array_map('intval', BxDolDb::getInstance()->getColumn("SELECT `send_at` FROM `bx_notifications_aggregator` WHERE `profile_id`=:profile_id", ['profile_id' => $iProfile]));
        };

        try {
            // waiting for an hourly email
            $oDb->digestAdd($iProfile, 1, time() + 3600);
            $oDb->digestAdd($iProfile, 2, time() + 3600);

            $this->assertTrue($fnSet->call($this->oModule, ['frequency' => BX_NTFS_DIGEST_DAILY, 'daily_hour' => 3]));
            $iDaily = $this->oModule->_oConfig->getDigestSendAt(['frequency' => BX_NTFS_DIGEST_DAILY, 'daily_hour' => 3, 'last_sent' => 0], time());
            $this->assertSame([$iDaily, $iDaily], $fnSendAt());

            // saved again as it is: what waits keeps its time
            BxDolDb::getInstance()->query("UPDATE `bx_notifications_aggregator` SET `send_at`=12345 WHERE `profile_id`=:profile_id", ['profile_id' => $iProfile]);
            $this->assertTrue($fnSet->call($this->oModule, ['frequency' => BX_NTFS_DIGEST_DAILY, 'daily_hour' => 3]));
            $this->assertSame([12345, 12345], $fnSendAt());

            $this->assertTrue($fnSet->call($this->oModule, ['frequency' => BX_NTFS_DIGEST_NEVER]));
            $this->assertSame([], $fnSendAt());
        }
        finally {
            BxDolDb::getInstance()->query("DELETE FROM `bx_notifications_aggregator` WHERE `profile_id`=:profile_id", ['profile_id' => $iProfile]);
            BxDolDb::getInstance()->query("DELETE FROM `bx_notifications_digest` WHERE `profile_id`=:profile_id", ['profile_id' => $iProfile]);
        }
    }

    /**
     * The template itself, not the proxy the module keeps: its protected methods are called on it.
     */
    protected function template(): object
    {
        $oTemplate = $this->oModule->_oTemplate;
        if ($oTemplate instanceof BxDolModuleProxy)
            $oTemplate = (new ReflectionProperty(BxDolModuleProxy::class, '_oProxifiedObject'))->getValue($oTemplate);

        return $oTemplate;
    }

    public function testMentionGoesWithItsContent(): void
    {
        $aComment = $this->event(501, 7, 'commentPost', 'Seven', 'Ann commented on Seven');
        $aMention = $this->event(502, 0, 'added', '', 'Bob mentioned you');
        $aMention['type'] = 'meta_mention';
        $aMention['content'] = ['module' => 'bx_posts', 'content_id' => 7, 'entry_caption' => 'Member', 'subentry_caption' => 'Seven', 'lang_key' => ''];

        $oTemplate = $this->template();
        $fnKey = function ($aEvent) { return $this->_getDigestKey($aEvent); };
        $fnLead = function ($aEvents) { return $this->_getDigestLead($aEvents); };
        $fnTitle = function ($aEvent) { return $this->_getDigestTitle($aEvent); };

        $this->assertSame($fnKey->call($oTemplate, $aComment), $fnKey->call($oTemplate, $aMention));
        // the card is the post's, not the mentioned member's
        $this->assertSame(501, $fnLead->call($oTemplate, [$aComment, $aMention])['id']);
        $this->assertSame('Seven', $fnTitle->call($oTemplate, $aMention));
    }

    public function testDigestTitleIsWhole(): void
    {
        $sTitle = str_repeat('Long title ', 20);
        $aEvent = $this->event(601, 8, 'commentPost', $sTitle, 'A comment');

        $fnTitle = function ($aEvent) { return $this->_getDigestTitle($aEvent); };
        $this->assertSame(trim($sTitle), $fnTitle->call($this->template(), $aEvent));
    }

    public function testFailedDeliveryKeepsTheSnapshotAndLaterEnqueuesSurviveSuccess(): void
    {
        bx_import('CronNotify', BxDolModuleQuery::getInstance()->getModuleByName('bx_notifications'));
        $oCron = new class extends BxNtfsCronNotify {
            public $bSuccess = false;
            public $iAdded;
            public $aBatches = [];
            protected function _getDigestEvents($iProfile, $aEventIds, $sDelivery)
            {
                $this->aBatches[] = $aEventIds;
                return $aEventIds;
            }
            protected function _deliverDigest($iProfile, $sDelivery, $aEvents, $iItemsOlder)
            {
                if ($this->bSuccess === null)
                    return parent::_deliverDigest($iProfile, $sDelivery, $aEvents, $iItemsOlder);
                if ($this->bSuccess)
                    $this->_oModule->_oDb->digestAdd($iProfile, $this->iAdded, time(), $sDelivery);
                return $this->bSuccess;
            }
        };
        $oDb = $this->oModule->_oDb;
        $iProfile = 2000000004;
        $sChannel = BX_BASE_MOD_NTFS_DTYPE_EMAIL;
        $iNow = time();
        $aIds = [];
        try {
            foreach ([1, 2, 3] as $i) {
                $oDb->query("INSERT INTO bx_notifications_events (type, action, object_id, content, processed, date) VALUES ('test', 'digest', ?, '', 1, ?)", [$i, $iNow]);
                $aIds[] = (int)$oDb->lastId();
            }
            $oCron->iAdded = $aIds[0];
            $oDb->digestSetSettings($iProfile, $this->settings(BX_NTFS_DIGEST_HOURLY), $sChannel);
            $oDb->digestAdd($iProfile, $aIds[1], $iNow);
            $oDb->digestAdd($iProfile, $aIds[2], $iNow);
            $iMax = $oDb->digestSnapshot($iProfile, $sChannel, $iNow);
            $this->assertSame([$aIds[2]], $oDb->digestReadBatch($iProfile, $sChannel, $iMax, 0, PHP_INT_MAX, 1));
            $this->assertSame(1, $oDb->digestReadBatch($iProfile, $sChannel, $iMax, 0, $aIds[2], 0));
            $this->assertFalse($oCron->sendDigest($iProfile, $iNow));
            $this->assertSame(2, $oDb->digestCountItems($iProfile));
            $this->assertSame(0, (int)$oDb->digestGetSettings($iProfile)['last_sent']);
            $oCron->bSuccess = true;
            $this->assertFalse($oCron->sendDigest($iProfile, $iNow + 1));
            $this->assertTrue($oCron->sendDigest($iProfile, $iNow + 900));
            $this->assertSame($iNow + 900, (int)$oDb->digestGetSettings($iProfile)['last_sent']);
            $this->assertSame(1, $oDb->digestCountItems($iProfile));
            $this->assertSame($aIds[0], (int)$oDb->digestGetItems($iProfile, 1)[0]['digest_event_id']);
            $this->assertCount(2, $oCron->aBatches);

            $oCron->bSuccess = false;
            // A new instant event makes the whole batch due during the older item's retry delay.
            $iExpiry = $iNow + 2 * 86400;
            $this->assertFalse($oCron->sendDigest($iProfile, $iExpiry - 1));
            $this->assertSame(1, $oDb->digestCountItems($iProfile));
            $oDb->query("UPDATE bx_notifications_events SET date = ? WHERE id = ?", [$iExpiry, $aIds[1]]);
            $oDb->digestAdd($iProfile, $aIds[1], $iExpiry);
            $this->assertFalse($oCron->sendDigest($iProfile, $iExpiry));
            $this->assertSame(1, $oDb->digestCountItems($iProfile));
            $this->assertSame($aIds[1], (int)$oDb->digestGetItems($iProfile, 1)[0]['digest_event_id']);

            // A missing account is terminal and must not advance last_sent.
            $oCron->bSuccess = null;
            $this->assertFalse($oCron->sendDigest($iProfile, $iExpiry + 900));
            $this->assertSame(0, $oDb->digestCountItems($iProfile));
            $this->assertSame($iNow + 900, (int)$oDb->digestGetSettings($iProfile)['last_sent']);
        }
        finally {
            $oDb->digestReschedule($iProfile, false);
            $oDb->query("DELETE FROM bx_notifications_digest WHERE profile_id = ?", [$iProfile]);
            foreach ($aIds as $iId)
                $oDb->query("DELETE FROM bx_notifications_events WHERE id = ?", [$iId]);
        }
    }

    public function testOneDigestTakesEverythingTheNewestShown(): void
    {
        $oDb = $this->oModule->_oDb;
        $iProfile = 2000000003;

        try {
            foreach ([11, 12, 13, 14] as $iEventId)
                $oDb->digestAdd($iProfile, $iEventId, time());

            $this->assertSame(4, $oDb->digestCountItems($iProfile));

            // the newest ones make the digest
            $aItems = $oDb->digestGetItems($iProfile, 2);
            $this->assertSame([14, 13], array_map('intval', array_column($aItems, 'digest_event_id')));

            // and the older ones go with them, so no second email follows
            $oDb->digestAdd($iProfile, 15, time() + 3600);
            $oDb->digestDeleteItems($iProfile, (int)$aItems[0]['digest_event_id']);
            $this->assertSame([15], array_map('intval', array_column($oDb->digestGetItems($iProfile, 10), 'digest_event_id')));
        }
        finally {
            BxDolDb::getInstance()->query("DELETE FROM `bx_notifications_aggregator` WHERE `profile_id`=:profile_id", ['profile_id' => $iProfile]);
        }
    }

    public function testDigestCountsTheNotificationsItDoesNotShow(): void
    {
        $aEvents = [
            $this->event(701, 9, 'commentPost', 'Nine', 'Ann commented on Nine'),
            $this->event(702, 9, 'commentPost', 'Nine', 'Bob commented on Nine'),
        ];

        $aEmail = $this->oModule->_oTemplate->getNotificationEmailDigest(self::RECIPIENT, $aEvents, 1500);
        $this->assertStringContainsString('1500', $aEmail['subject']);

        $aPush = $this->oModule->_oTemplate->getNotificationPushDigest(self::RECIPIENT, $aEvents, 1500);
        $this->assertSame(_t('_bx_ntfs_push_digest_subject', 1500), $aPush['settings']['subject']);
    }
}
