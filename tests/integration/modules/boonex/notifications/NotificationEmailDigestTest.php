<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Email digests: when a member's notification email is sent (Instantly and Hourly: the first one at once, the next
 * ones after the window; Daily: at the member's hour; Never: no email), the site's defaults for members who haven't
 * chosen, and the digest email, which groups the notifications by the content they are about.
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

    public function testHourlySendsAtMostOneEmailAnHour(): void
    {
        $oConfig = $this->oModule->_oConfig;
        $iNow = mktime(12, 0, 0, 6, 15, 2026);

        $this->assertSame($iNow, $oConfig->getDigestSendAt($this->settings(BX_NTFS_DIGEST_HOURLY, $iNow - 7200), $iNow));
        $this->assertSame($iNow + 3000, $oConfig->getDigestSendAt($this->settings(BX_NTFS_DIGEST_HOURLY, $iNow - 600), $iNow));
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
        $aSettings = $oConfig->getDigestSettings(['frequency' => '', 'daily_hour' => -1, 'skip_seen' => -1, 'last_sent' => 100]);
        $this->assertSame($aDefaults['frequency'], $aSettings['frequency']);
        $this->assertSame($aDefaults['daily_hour'], $aSettings['daily_hour']);
        $this->assertSame($aDefaults['skip_seen'], $aSettings['skip_seen']);
        $this->assertSame(100, $aSettings['last_sent']);

        $aSettings = $oConfig->getDigestSettings(['frequency' => BX_NTFS_DIGEST_DAILY, 'daily_hour' => 18, 'skip_seen' => 0, 'last_sent' => 0]);
        $this->assertSame(BX_NTFS_DIGEST_DAILY, $aSettings['frequency']);
        $this->assertSame(18, $aSettings['daily_hour']);
        $this->assertSame(0, $aSettings['skip_seen']);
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
}
