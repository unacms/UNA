<?php

/**
 * Mass Mailer: the report charts (the JSON from GetReportsData is a Chart.js 4 config,
 * plugins_public/chart.umd.min.js, not the Chart.js 2 one the module used to send) and Send All,
 * which queues the letters of a campaign in a background job and never queues a letter twice.
 */
class BxMassMailerModuleTest extends BxDolTestCase
{
    protected $_oModule;
    protected $_aSegmentIds = [];
    protected $_aCampaignIds = [];
    protected $_aQueuedIds = [];
    protected $_aKeyEmails = [];
    protected $_aExistingKeys = [];

    protected function setUp(): void
    {
        bx_import('BxDolModule');
        $this->_oModule = BxDolModule::getInstance('bx_massmailer');
        if (!$this->_oModule)
            $this->markTestSkipped('bx_massmailer module is not installed.');
    }

    protected function tearDown(): void
    {
        $oDb = $this->_oModule->_oDb;
        $CNF = &$this->_oModule->_oConfig->CNF;

        foreach ($this->_aCampaignIds as $iId) {
            BxDolBackgroundJobs::getInstance()->delete($this->bxCallProtected($this->_oModule, 'getQueueJobName', $iId));

            $oDb->query("DELETE `q` FROM `sys_queue_email` AS `q` INNER JOIN `" . $CNF['TABLE_LETTERS'] . "` AS `l` ON `q`.`params` LIKE CONCAT('%', `l`.`hash`, '%') WHERE `l`.`campaign_id` = :id", ['id' => $iId]);
            $oDb->query("DELETE FROM `" . $CNF['TABLE_LETTERS'] . "` WHERE `campaign_id` = :id", ['id' => $iId]);
            $oDb->query("DELETE FROM `" . $CNF['TABLE_LINKS'] . "` WHERE `campaign_id` = :id", ['id' => $iId]);
            $oDb->query("DELETE FROM `" . $CNF['TABLE_UNSUBSCRIBE'] . "` WHERE `campaign_id` = :id", ['id' => $iId]);
            $oDb->query("DELETE FROM `" . $CNF['TABLE_CAMPAIGNS'] . "` WHERE `id` = :id", ['id' => $iId]);
        }
        $this->_aCampaignIds = [];

        foreach ($this->_aQueuedIds as $iId)
            $oDb->query("DELETE FROM `sys_queue_email` WHERE `id` = :id", ['id' => $iId]);
        $this->_aQueuedIds = [];

        //--- The keys a letter's markers asked for, and only those.
        foreach ($this->_aKeyEmails as $sEmail)
            foreach (array_diff($this->keysOf($sEmail), $this->_aExistingKeys[$sEmail] ?? []) as $sKey)
                $oDb->query("DELETE FROM `sys_keys` WHERE `key` = :key", ['key' => $sKey]);
        $this->_aKeyEmails = [];
        $this->_aExistingKeys = [];

        foreach ($this->_aSegmentIds as $iId)
            $oDb->query("DELETE FROM `" . $CNF['TABLE_SEGMENTS'] . "` WHERE `id` = :id", ['id' => $iId]);
        $this->_aSegmentIds = [];
    }

    public function testCustomSegmentEmailsAreSplitOnCommasSemicolonsAndSpaces()
    {
        $iId = $this->addSegment(" a@example.com,b@example.com;\n c@example.com\ta@example.com  not-an-email 123 ");

        $this->assertSame(['a@example.com', 'b@example.com', 'c@example.com'], $this->_oModule->_oDb->getSegmentEmails($iId));
        $this->assertSame([], $this->_oModule->_oDb->getSegmentEmails($this->addSegment('')));
    }

    public function testCustomSegmentKeepsOnlyListedAccounts()
    {
        //--- The accounts "All" reaches through a profile, cut down to the listed emails.
        $aAll = array_values(array_filter($this->accounts('lvl:0'), fn($a) => !empty($a['profile_id'])));
        $aListed = array_slice(array_values(array_unique(array_column($aAll, 'email'))), 0, 2);
        $iId = $this->addSegment(implode(', ', array_merge($aListed, ['nobody@example.invalid'])));

        $aExpected = array_values(array_filter($aAll, fn($a) => in_array($a['email'], $aListed)));
        $this->assertEqualsCanonicalizing($aExpected, $this->accounts('cst:' . $iId));
    }

    public function testMissingCustomSegmentReachesNobody()
    {
        $sSegment = 'cst:2147483000';
        $this->assertSame([], $this->accounts($sSegment));

        //--- The report used to count every account with a profile for a custom segment.
        $a = $this->_oModule->getReportsData('SUBSCRIBERS_INFO', 'content_total', '2026-01-01', '2026-01-31', $sSegment);
        foreach ($a['data']['datasets'] as $aDataset)
            $this->assertSame([0], array_values(array_unique(array_column($aDataset['data'], 'y'))));
    }

    public function testCampaignReportHasOneCategoryForItsBars()
    {
        $a = $this->_oModule->getReportsData('CAMPAIGN_REPORT', 0, '-', '-', '-');

        $this->assertSame('bar', $a['type']);
        // Chart.js 3+ places category bars by label, so without one no bar is drawn.
        $this->assertCount(1, $a['data']['labels']);
        $this->assertCount(5, $a['data']['datasets']);
        foreach ($a['data']['datasets'] as $aDataset)
            $this->assertCount(1, $aDataset['data']);

        $this->assertChartJs4Options($a['options']);
    }

    public function testSubscribersReportIsTimeSeries()
    {
        $a = $this->_oModule->getReportsData('SUBSCRIBERS_INFO', 'content_total', '2026-01-01', '2026-01-31', 'lvl:0');

        $this->assertSame('line', $a['type']);
        $this->assertCount(2, $a['data']['datasets']);
        $this->assertCount(30, $a['data']['datasets'][0]['data']);
        $this->assertSame(['x' => '2026-01-01', 'y' => $a['data']['datasets'][0]['data'][0]['y']], $a['data']['datasets'][0]['data'][0]);

        $aX = $a['options']['scales']['x'];
        $this->assertSame('time', $aX['type']);
        $this->assertSame('day', $aX['time']['unit']);
        $this->assertArrayNotHasKey('distribution', $aX);

        $this->assertChartJs4Options($a['options']);
    }

    /**
     * Send All answers at once: it leaves a background job and queues no letter in the request.
     */
    public function testSendAllQueuesAJobAndQueuesNoLetterItself()
    {
        $iSegmentId = $this->addSegment(implode(', ', $this->recipientEmails()));
        $iCampaignId = $this->addCampaign('cst:' . $iSegmentId);

        $this->assertTrue($this->_oModule->sendAll($iCampaignId));

        $oJobs = BxDolBackgroundJobs::getInstance();
        $sJobName = $this->bxCallProtected($this->_oModule, 'getQueueJobName', $iCampaignId);
        $this->assertTrue($oJobs->exists($sJobName));

        //--- The job is the cron's to run, not the test's: take it away before it can.
        $oJobs->delete($sJobName);

        $this->assertSame([], $this->letterEmails($iCampaignId));
        $this->assertSame(0, (int)$this->_oModule->_oDb->getCampaignInfoById($iCampaignId)['date_sent']);
    }

    public function testSendAllRejectsACampaignThatDoesNotExist()
    {
        $this->assertFalse($this->_oModule->sendAll(2147483000));
        $this->assertFalse($this->_oModule->serviceQueueCampaign(2147483000));
        $this->assertSame(0, $this->_oModule->getEmailCountInSegment(2147483000));
    }

    /**
     * The job queues a letter for every recipient of the segment, once: a second run, be it a second
     * Send All or a job which ran again, queues nothing more.
     */
    public function testQueueCampaignQueuesEveryRecipientOnce()
    {
        $aEmails = $this->recipientEmails();
        if (!$aEmails)
            $this->markTestSkipped('No account with a confirmed email, a newsletter subscription and a profile is installed.');

        $iSegmentId = $this->addSegment(implode(', ', $aEmails));
        $iCampaignId = $this->addCampaign('cst:' . $iSegmentId);
        $aExpected = array_column($this->accounts('cst:' . $iSegmentId), 'email');
        $this->assertNotEmpty($aExpected);

        $this->assertTrue($this->_oModule->serviceQueueCampaign($iCampaignId));

        $this->assertEqualsCanonicalizing($aExpected, $this->letterEmails($iCampaignId));
        $this->assertNoLetterIsQueuedTwice($iCampaignId);

        $aCampaign = $this->_oModule->_oDb->getCampaignInfoById($iCampaignId);
        $this->assertGreaterThan(0, (int)$aCampaign['date_sent']);
        //--- The recipients are in the letters table, not in the campaign's email list.
        $this->assertNull($aCampaign['email_list']);

        $this->assertTrue($this->_oModule->serviceQueueCampaign($iCampaignId));

        $this->assertEqualsCanonicalizing($aExpected, $this->letterEmails($iCampaignId));
        $this->assertNoLetterIsQueuedTwice($iCampaignId);
    }

    public function testInterruptedCampaignDoesNotSkipTheFailedRecipient(): void
    {
        $aEmails = $this->recipientEmails();
        if (!$aEmails)
            $this->markTestSkipped('No subscribed account with a confirmed email and a profile is installed.');

        $iSegmentId = $this->addSegment($aEmails[0]);
        $iCampaignId = $this->addCampaign('cst:' . $iSegmentId, true);
        $oQueue = BxDolQueueEmail::getInstance();
        $oFailing = $this->createMock(BxDolQueueEmail::class);
        $oFailing->expects($this->once())->method('add')->willThrowException(new RuntimeException('Interrupted before enqueue'));
        $GLOBALS['bxDolClasses'][BxDolQueueEmail::class] = $oFailing;
        try {
            $this->_oModule->serviceQueueCampaign($iCampaignId);
            $this->fail('The job must report the queue failure.');
        }
        catch (RuntimeException $e) {
            $this->assertSame('Interrupted before enqueue', $e->getMessage());
        }
        finally {
            $GLOBALS['bxDolClasses'][BxDolQueueEmail::class] = $oQueue;
        }

        $this->assertSame([], $this->letterEmails($iCampaignId));
        $this->assertSame(0, $this->trackedLinkCount($iCampaignId));
        $this->assertSame(0, (int)$this->_oModule->_oDb->getCampaignInfoById($iCampaignId)['date_sent']);
        $this->assertTrue($this->_oModule->serviceQueueCampaign($iCampaignId));
        $aExpected = array_column($this->accounts('cst:' . $iSegmentId), 'email');
        $this->assertEqualsCanonicalizing($aExpected, $this->letterEmails($iCampaignId));
        $this->assertCount(count($aExpected), $this->queuedLetters($iCampaignId));
        $this->assertSame(count($aExpected), $this->trackedLinkCount($iCampaignId));
        foreach ($this->queuedLetters($iCampaignId) as $aLetter)
            $this->assertSame(1, (int)$aLetter['count']);
    }

    public function testResumingAnAccountWithTwoProfilesQueuesOnlyTheRemainingCopy(): void
    {
        $aEmails = $this->recipientEmails();
        if (!$aEmails)
            $this->markTestSkipped('No subscribed account with a confirmed email and a profile is installed.');

        $sSegment = 'cst:' . $this->addSegment($aEmails[0]);
        $iCampaignId = $this->addCampaign($sSegment);
        $aFirst = $this->accounts($sSegment)[0];
        $aSecond = array_replace($aFirst, ['profile_id' => $aFirst['profile_id'] + 1]);
        $oDb = $this->_oModule->_oDb;
        $sCode = $oDb->addLetter($iCampaignId, $aFirst['email']);
        $this->addQueuedLetter($aFirst['email'], $sCode);

        $aProfiles = [$aFirst, $aSecond];
        $oWorker = $this->workerForRecipients($aProfiles, $aProfiles);
        $this->assertTrue($oWorker->serviceQueueCampaign($iCampaignId));
        $this->assertTrue($oWorker->serviceQueueCampaign($iCampaignId));

        $this->assertSame([$aFirst['email'], $aFirst['email']], $this->letterEmails($iCampaignId));
        $aLetters = $this->queuedLetters($iCampaignId);
        $this->assertCount(2, $aLetters);
        foreach ($aLetters as $aLetter)
            $this->assertSame(1, (int)$aLetter['count']);
    }

    public function testRejectedLetterDoesNotMarkCampaignSentOrRepeatSuccessfulCopies(): void
    {
        $aEmails = $this->recipientEmails();
        if (!$aEmails)
            $this->markTestSkipped('No subscribed account with a confirmed email and a profile is installed.');

        $sSegment = 'cst:' . $this->addSegment($aEmails[0]);
        $iCampaignId = $this->addCampaign($sSegment, true);
        $aValid = $this->accounts($sSegment)[0];
        // sendMail rejects a recipient ending in (2) before delivery.
        $aRejected = array_replace($aValid, ['email' => $aValid['email'] . '(2)']);
        $oWorker = $this->workerForRecipients([$aRejected, $aValid], [$aValid]);
        try {
            $oWorker->serviceQueueCampaign($iCampaignId);
            $this->fail('The worker must signal a rejected letter.');
        }
        catch (BxMassMailerQueueException $e) {
            $this->assertSame(0, (int)$this->_oModule->_oDb->getCampaignInfoById($iCampaignId)['date_sent']);
        }
        $this->assertSame([$aValid['email']], $this->letterEmails($iCampaignId));
        $this->assertSame(1, $this->trackedLinkCount($iCampaignId));
        $this->assertTrue($oWorker->serviceQueueCampaign($iCampaignId));
        $this->assertSame([$aValid['email']], $this->letterEmails($iCampaignId));
        $this->assertSame(1, $this->trackedLinkCount($iCampaignId));
        $this->assertCount(1, $this->queuedLetters($iCampaignId));
    }

    private function trackedLinkCount(int $iCampaignId): int
    {
        $sTable = $this->_oModule->_oConfig->CNF['TABLE_LINKS'];
        return (int)$this->_oModule->_oDb->getOne("SELECT COUNT(*) FROM `" . $sTable . "` WHERE `campaign_id` = :id", ['id' => $iCampaignId]);
    }

    private function workerForRecipients(array $aBefore, array $aAfter)
    {
        $oDb = $this->_oModule->_oDb;
        $oConfig = $this->_oModule->_oConfig;
        $oRecipients = $this->getMockBuilder(get_class($oDb))
            ->setConstructorArgs([&$oConfig])
            ->onlyMethods(['getAccountsByTerms'])->getMock();
        $oRecipients->expects($this->exactly(2))->method('getAccountsByTerms')->willReturnOnConsecutiveCalls($aBefore, $aAfter);
        $oWorker = clone $this->_oModule;
        $oInstances = new ReflectionProperty(BxDolModule::class, '_aInstancesStorage');
        $oInstances->setValue($oWorker, array_replace($oInstances->getValue($oWorker), ['_oDb' => $oRecipients]));
        return $oWorker;
    }

    /**
     * A test letter is not a letter of the campaign, so it cannot keep a recipient from the real one.
     */
    public function testTestLetterIsNotStoredAsALetterOfTheCampaign()
    {
        $iCampaignId = $this->addCampaign('cst:' . $this->addSegment(''));

        $sCode = $this->_oModule->_oDb->addLetter($iCampaignId, 'test@example.com', false);

        $this->assertSame([], $this->letterEmails($iCampaignId));
        $this->assertSame([], $this->_oModule->_oDb->getLetterByCode($sCode));
    }

    /**
     * Deleting the data of a campaign takes the letters which are still waiting in the email queue
     * with it, and leaves the queue of another campaign alone.
     */
    public function testDeleteCampaignDataRemovesTheQueuedLettersOfTheCampaignOnly()
    {
        $iSegmentId = $this->addSegment('');
        $iCampaignId = $this->addCampaign('cst:' . $iSegmentId);
        $iOtherCampaignId = $this->addCampaign('cst:' . $iSegmentId);

        $sHash = $this->_oModule->_oDb->addLetter($iCampaignId, 'queued@example.com');
        $sOtherHash = $this->_oModule->_oDb->addLetter($iOtherCampaignId, 'other@example.com');

        $iQueuedId = $this->addQueuedLetter('queued@example.com', $sHash);
        $iOtherQueuedId = $this->addQueuedLetter('other@example.com', $sOtherHash);

        $this->_oModule->_oDb->deleteCampaignData($iCampaignId);

        $this->assertSame([], $this->letterEmails($iCampaignId));
        $this->assertSame(0, $this->queuedLetterExists($iQueuedId));
        $this->assertSame(1, $this->queuedLetterExists($iOtherQueuedId));
        $this->assertSame(['other@example.com'], $this->letterEmails($iOtherCampaignId));
    }

    private function accounts(string $sSegment): array
    {
        return $this->_oModule->_oDb->getAccountsByTerms($this->bxCallProtected($this->_oModule, 'getSqlBySegment', $sSegment));
    }

    private function addSegment(string $sEmails): int
    {
        $this->_oModule->_oDb->query("INSERT INTO `" . $this->_oModule->_oConfig->CNF['TABLE_SEGMENTS'] . "` (`title`, `info`, `email_list`) VALUES ('Test segment', '', :emails)", ['emails' => $sEmails]);

        return $this->_aSegmentIds[] = (int)$this->_oModule->_oDb->lastId();
    }

    private function addCampaign(string $sSegment, bool $bLink = false): int
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $this->_oModule->_oDb->query("INSERT INTO `" . $CNF['TABLE_CAMPAIGNS'] . "` (`title`, `subject`, `from_name`, `reply_to`, `body`, `segments`, `author`, `added`, `changed`, `date_sent`, `is_one_per_account`, `is_track_links`) VALUES ('Test campaign', 'Test subject', '', '', :body, :segments, 0, :added, 0, 0, 0, 1)", [
            'body' => 'Hello {account_name}. <a href="{unsubscribe_url}">Unsubscribe</a>' . ($bLink ? ' <a href="https://example.org/news">News</a>' : ''),
            'segments' => $sSegment,
            'added' => time(),
        ]);

        return $this->_aCampaignIds[] = (int)$this->_oModule->_oDb->lastId();
    }

    /**
     * Up to two accounts a campaign can reach: a confirmed email, a newsletter subscription and a profile.
     */
    private function recipientEmails(): array
    {
        $aAll = array_values(array_filter($this->accounts('lvl:0'), fn($a) => !empty($a['profile_id'])));
        $aEmails = array_slice(array_values(array_unique(array_column($aAll, 'email'))), 0, 2);

        foreach ($aEmails as $sEmail) {
            $this->_aKeyEmails[] = $sEmail;
            $this->_aExistingKeys[$sEmail] = $this->keysOf($sEmail);
        }

        return $aEmails;
    }

    /**
     * The keys of the account, whatever their scope: only the ones a letter's markers added are removed.
     */
    private function keysOf(string $sEmail): array
    {
        return $this->_oModule->_oDb->getColumn("SELECT `key` FROM `sys_keys` WHERE `data` LIKE :data", ['data' => '%' . $sEmail . '%']);
    }

    private function letterEmails(int $iCampaignId): array
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        return $this->_oModule->_oDb->getColumn("SELECT `email` FROM `" . $CNF['TABLE_LETTERS'] . "` WHERE `campaign_id` = :id ORDER BY `id`", ['id' => $iCampaignId]);
    }

    /**
     * The queue rows of the campaign's letters, with the number of rows each letter's hash is found in.
     */
    private function queuedLetters(int $iCampaignId): array
    {
        $CNF = &$this->_oModule->_oConfig->CNF;

        return $this->_oModule->_oDb->getAll("SELECT `l`.`hash`, COUNT(`q`.`id`) AS `count` FROM `" . $CNF['TABLE_LETTERS'] . "` AS `l` LEFT JOIN `sys_queue_email` AS `q` ON `q`.`params` LIKE CONCAT('%', `l`.`hash`, '%') WHERE `l`.`campaign_id` = :id GROUP BY `l`.`hash`", ['id' => $iCampaignId]);
    }

    /**
     * A letter in the email queue, as the queue stores it: an empty body is never sent, so the row stays.
     */
    private function addQueuedLetter(string $sEmail, string $sHash): int
    {
        $this->_oModule->_oDb->query("INSERT INTO `sys_queue_email` (`email`, `subject`, `body`, `params`) VALUES (:email, 'Test subject', '', :params)", [
            'email' => $sEmail,
            'params' => serialize([0, ['unsubscribe_url' => 'https://example.com/?lhash=' . $sHash], BX_EMAIL_MASS, 'html', false, []]),
        ]);

        return $this->_aQueuedIds[] = (int)$this->_oModule->_oDb->lastId();
    }

    private function queuedLetterExists(int $iId): int
    {
        return (int)$this->_oModule->_oDb->getOne("SELECT COUNT(*) FROM `sys_queue_email` WHERE `id` = :id", ['id' => $iId]);
    }

    private function assertNoLetterIsQueuedTwice(int $iCampaignId): void
    {
        foreach ($this->queuedLetters($iCampaignId) as $aRow)
            $this->assertLessThanOrEqual(1, (int)$aRow['count'], 'A letter of the campaign is in the email queue more than once.');
    }

    private function assertChartJs4Options(array $aOptions): void
    {
        $this->assertArrayNotHasKey('legend', $aOptions);
        $this->assertSame('bottom', $aOptions['plugins']['legend']['position']);

        $this->assertArrayNotHasKey('xAxes', $aOptions['scales']);
        $this->assertArrayNotHasKey('yAxes', $aOptions['scales']);

        $aY = $aOptions['scales']['y'];
        $this->assertSame(0, $aY['min']);
        $this->assertGreaterThanOrEqual($aY['min'], $aY['max']);
        $this->assertArrayNotHasKey('min', $aY['ticks']);
        $this->assertArrayNotHasKey('max', $aY['ticks']);
        $this->assertArrayHasKey('stepSize', $aY['ticks']);
    }
}
