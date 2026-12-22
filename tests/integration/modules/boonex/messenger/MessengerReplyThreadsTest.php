<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Reply threads: a message that has replies starts a thread, which holds every reply down its chain. The feed
 * shows "N replies" under that message (`replies`), a reply names the message its thread starts with (`thread`),
 * get_reply_thread returns the whole thread, and a conversation set to keep replies in their threads lists only
 * the messages that start them.
 */
#[Group('integration')]
class MessengerReplyThreadsTest extends BxDolIntegrationTestCase
{
    protected array $aLotIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_messenger'))
            $this->markTestSkipped('Messenger is not installed.');
    }

    protected function tearDown(): void
    {
        try {
            if ($this->aLotIds) {
                $oModule = $this->bxModule();
                foreach ($this->aLotIds as $iLotId)
                    $oModule->_oDb->deleteLot($iLotId);
            }
        }
        finally {
            parent::tearDown();
        }
    }

    public function testThreadRootRepliesAndCounts(): void
    {
        [$iProfileId, $iLotId, $aIds] = $this->bxThread();
        $oDb = $this->bxModule()->_oDb;

        // a reply, however deep, opens the thread of the message the chain starts with
        $this->assertSame($aIds['root'], $oDb->getReplyThreadRoot($aIds['deep'], $iLotId));
        $this->assertSame($aIds['root'], $oDb->getReplyThreadRoot($aIds['root'], $iLotId));
        $this->assertSame(0, $oDb->getReplyThreadRoot($aIds['root'], $iLotId + 100000), 'Another conversation has no such message.');

        $this->assertSame([$aIds['reply'], $aIds['deep'], $aIds['second']], $oDb->getReplyThreadIds($aIds['root'], $iLotId));

        $aThread = array_map('intval', array_column($oDb->getReplyThreadJots($aIds['root'], $iLotId), 'id'));
        $this->assertSame([$aIds['root'], $aIds['reply'], $aIds['deep'], $aIds['second']], $aThread, 'The root, then its replies, oldest first.');

        $this->assertSame([$aIds['root'] => 3], $oDb->getReplyThreadCounts([$aIds['root'], $aIds['plain']], $iLotId));
    }

    public function testRootsOfAPageInOneWalk(): void
    {
        [$iProfileId, $iLotId, $aIds] = $this->bxThread();
        $oDb = $this->bxModule()->_oDb;

        $aRoots = $oDb->getReplyThreadRoots([$aIds['reply'], $aIds['deep'], $aIds['second'], $aIds['plain']], $iLotId);
        ksort($aRoots);
        $aExpected = [
            $aIds['reply'] => $aIds['root'],
            $aIds['deep'] => $aIds['root'],
            $aIds['second'] => $aIds['root'],
            $aIds['plain'] => $aIds['plain'],
        ];
        ksort($aExpected);
        $this->assertSame($aExpected, $aRoots, 'The same roots as one message at a time.');
        foreach ($aRoots as $iJotId => $iRoot)
            $this->assertSame($oDb->getReplyThreadRoot($iJotId, $iLotId), $iRoot);

        $this->assertSame([], $oDb->getReplyThreadRoots([$aIds['deep']], $iLotId + 100000));
    }

    public function testHiddenRepliesDoNotKeepTheConversationUnread(): void
    {
        [$iProfileId, $iLotId, $aIds] = $this->bxThread();
        $oDb = $this->bxModule()->_oDb;

        // the last message in the feed is read; a reply (in a thread) came after it
        $oDb->markAsNewJot($iProfileId, $iLotId, $aIds['root']);
        $oDb->readMessage($aIds['plain'], $iProfileId);
        $this->assertSame(1, $oDb->getNewJots($iProfileId, $iLotId, true), 'In the feed the reply is still unread.');

        $oDb->setLotHideReplies($iLotId, true);
        $oDb->markAsNewJot($iProfileId, $iLotId, $aIds['root']);
        $oDb->readMessage($aIds['plain'], $iProfileId);
        $this->assertSame(0, $oDb->getNewJots($iProfileId, $iLotId, true), 'The feed shows no reply, so it keeps nothing unread.');

        // the first unread message is a hidden reply, after the last message of the feed
        $oDb->markAsNewJot($iProfileId, $iLotId, $aIds['second']);
        $oDb->readMessage($aIds['plain'], $iProfileId);
        $this->assertSame(0, $oDb->getNewJots($iProfileId, $iLotId, true), 'Reading the feed reads the conversation.');

        // a message of the feed after it stays unread
        $iLater = (int)$oDb->addJot($iLotId, 'Later', $iProfileId);
        $oDb->markAsNewJot($iProfileId, $iLotId, $aIds['second']);
        $oDb->readMessage($aIds['plain'], $iProfileId);
        $this->assertNotEmpty($oDb->getNewJots($iProfileId, $iLotId), 'A message the feed shows keeps it unread.');
        $oDb->readMessage($iLater, $iProfileId);
        $this->assertSame(0, $oDb->getNewJots($iProfileId, $iLotId, true));
    }

    public function testReplyFromAnotherConversationIsNotInTheThread(): void
    {
        [$iProfileId, $iLotId, $aIds] = $this->bxThread();
        $oDb = $this->bxModule()->_oDb;

        $iOtherLot = $this->bxLot($iProfileId);
        $iStray = (int)$oDb->addJot($iOtherLot, 'Stray', $iProfileId);
        $oDb->updateJot($iStray, 'reply', $aIds['root']);

        $this->assertNotContains($iStray, $oDb->getReplyThreadIds($aIds['root'], $iLotId));
        $this->assertSame([$aIds['root'] => 3], $oDb->getReplyThreadCounts([$aIds['root']], $iLotId));
    }

    public function testCycleStopsTheWalk(): void
    {
        [$iProfileId, $iLotId, $aIds] = $this->bxThread();
        $oDb = $this->bxModule()->_oDb;

        // broken data: two messages answer each other
        $oDb->updateJot($aIds['root'], 'reply', $aIds['deep']);

        $iRoot = $oDb->getReplyThreadRoot($aIds['reply'], $iLotId);
        $this->assertContains($iRoot, [$aIds['root'], $aIds['reply'], $aIds['deep']]);
        $this->assertLessThanOrEqual(4, count($oDb->getReplyThreadIds($aIds['root'], $iLotId)));
    }

    public function testApiFeedThreadAndHideReplies(): void
    {
        [$iProfileId, $iLotId, $aIds] = $this->bxThread();
        $oModule = $this->bxModule();
        $sHash = $this->bxHash($iLotId);

        $aFeed = $this->bxServices()->serviceGetConvoMessages(json_encode(['lot' => $sHash]));
        $this->assertSame(0, $aFeed['code'] ?? null);
        $this->assertSame(0, $aFeed['hide_replies']);
        $aById = array_column($aFeed['jots'], null, 'id');
        $this->assertCount(5, $aById, 'Replies stay in the feed by default.');
        $this->assertSame(3, (int)$aById[$aIds['root']]['replies']);
        $this->assertSame($aIds['root'], (int)$aById[$aIds['deep']]['thread']);
        $this->assertSame(0, (int)$aById[$aIds['plain']]['replies']);

        $aThread = $this->bxServices()->serviceGetReplyThread(json_encode(['jot' => $aIds['deep'], 'lot' => $sHash]));
        $this->assertSame(0, $aThread['code'] ?? null);
        $this->assertSame($aIds['root'], (int)$aThread['root']);
        $this->assertSame([$aIds['root'], $aIds['reply'], $aIds['deep'], $aIds['second']], array_map('intval', array_column($aThread['jots'], 'id')));

        $this->assertTrue($oModule->_oDb->setLotHideReplies($iLotId, true));
        $this->assertTrue($oModule->_oDb->isLotHideReplies($iLotId));
        $aFeed = $this->bxServices()->serviceGetConvoMessages(json_encode(['lot' => $sHash]));
        $this->assertSame(1, $aFeed['hide_replies']);
        $aShown = array_map('intval', array_column($aFeed['jots'], 'id'));
        sort($aShown);
        $this->assertSame([$aIds['root'], $aIds['plain']], $aShown, 'Only the messages that start threads, and the ones without replies.');

        // the thread still has every reply
        $aThread = $this->bxServices()->serviceGetReplyThread(['jot' => $aIds['root']]);
        $this->assertCount(4, $aThread['jots']);
        $this->assertSame(1, $aThread['hide_replies']);

        $this->assertTrue($oModule->_oDb->setLotHideReplies($iLotId, false));
        $this->assertFalse($oModule->_oDb->isLotHideReplies($iLotId));
    }

    public function testLinkToAHiddenReplyOpensTheFeedWithIt(): void
    {
        [$iProfileId, $iLotId, $aIds] = $this->bxThread();
        $oModule = $this->bxModule();
        $oModule->_oDb->setLotHideReplies($iLotId, true);

        $aFeed = $oModule->_oTemplate->getJotsOfLot($iProfileId, ['lot_id' => $iLotId, 'display' => true]);
        $this->assertStringContainsString('data-id="' . $aIds['root'] . '"', $aFeed['content']);
        $this->assertStringNotContainsString('data-id="' . $aIds['deep'] . '"', $aFeed['content'], 'The feed keeps replies in their threads.');

        $aLinked = $oModule->_oTemplate->getJotsOfLot($iProfileId, ['lot_id' => $iLotId, 'start' => $aIds['deep'], 'select' => true, 'display' => true]);
        $this->assertStringContainsString('data-id="' . $aIds['deep'] . '"', $aLinked['content'], 'The reply linked to is in the feed.');
    }

    public function testSiteFeedHidesRepliesInEveryTalksList(): void
    {
        [$iProfileId, $iLotId, $aIds] = $this->bxThread();
        $oModule = $this->bxModule();
        $oModule->_oDb->setLotHideReplies($iLotId, true);

        // the site names the talks list the conversation was opened from
        foreach ([BX_MSG_TALK_TYPE_INBOX, BX_MSG_TALK_TYPE_DIRECT, BX_MSG_TALK_TYPE_GROUPS] as $sArea) {
            $aFeed = $oModule->_oTemplate->getJotsOfLot($iProfileId, ['lot_id' => $iLotId, 'display' => true, 'area' => $sArea]);
            $this->assertStringContainsString('data-id="' . $aIds['root'] . '"', $aFeed['content'], $sArea);
            $this->assertStringNotContainsString('data-id="' . $aIds['reply'] . '"', $aFeed['content'], $sArea . ': the feed keeps replies in their threads.');
        }

        // the replies to the viewer's messages list them all
        $aReplies = $oModule->_oTemplate->getJotsOfLot($iProfileId, ['lot_id' => $iLotId, 'display' => true, 'area' => BX_MSG_TALK_TYPE_REPLIES]);
        $this->assertStringContainsString('data-id="' . $aIds['reply'] . '"', $aReplies['content']);
    }

    public function testOrphanRepliesStayInAFeedThatHidesReplies(): void
    {
        [$iProfileId, $iLotId, $aIds] = $this->bxThread();
        $oModule = $this->bxModule();
        $oDb = $oModule->_oDb;
        $oDb->setLotHideReplies($iLotId, true);

        // the message 'reply' and 'second' answered is deleted for good: each now starts a thread of its own
        $oDb->deleteJot($aIds['root'], $iProfileId, true);
        // and one answers a message of another conversation
        $iElsewhere = (int)$oDb->addJot($this->bxLot($iProfileId), 'Elsewhere', $iProfileId);
        $oDb->updateJot($aIds['plain'], 'reply', $iElsewhere);

        $aShown = array_map('intval', array_column($this->bxServices()->serviceGetConvoMessages(json_encode(['lot' => $this->bxHash($iLotId)]))['jots'], 'id'));
        sort($aShown);
        $this->assertSame([$aIds['reply'], $aIds['plain'], $aIds['second']], $aShown, 'Replies with nothing to go back to stay in the feed.');

        $aFeed = $oModule->_oTemplate->getJotsOfLot($iProfileId, ['lot_id' => $iLotId, 'display' => true]);
        $this->assertStringContainsString('data-id="' . $aIds['reply'] . '"', $aFeed['content']);
        $this->assertStringNotContainsString('data-id="' . $aIds['deep'] . '"', $aFeed['content']);

        $aJots = array_column($this->bxServices()->serviceGetConvoMessages(json_encode(['lot' => $this->bxHash($iLotId)]))['jots'], null, 'id');
        $this->assertSame(1, (int)$aJots[$aIds['reply']]['replies'], 'It shows the replies of its own thread.');
    }

    public function testDeepChainsAndTheCap(): void
    {
        $this->bxLoginAsUser();
        $iProfileId = (int)bx_get_logged_profile_id();
        if (!$iProfileId)
            $this->markTestSkipped('The test member has no profile.');

        $oModule = $this->bxModule();
        $oDb = $oModule->_oDb;
        $CNF = &$oModule->_oConfig->CNF;
        $aCaps = [$CNF['REPLY-THREAD-MAX-DEPTH'], $CNF['REPLY-THREAD-MAX-JOTS']];
        try {
            $CNF['REPLY-THREAD-MAX-DEPTH'] = 3;
            $CNF['REPLY-THREAD-MAX-JOTS'] = 2;

            // a chain four replies deep: deeper than the depth cap
            $iLotId = $this->bxLot($iProfileId);
            $aChain = [];
            for ($i = 0; $i <= 4; $i++) {
                $aChain[$i] = (int)$oDb->addJot($iLotId, 'Level ' . $i, $iProfileId);
                if ($i)
                    $oDb->updateJot($aChain[$i], 'reply', $aChain[$i - 1]);
            }

            // the deepest reply opens a thread that holds it
            $iRoot = $oDb->getReplyThreadRoot($aChain[4], $iLotId);
            $this->assertSame([$iRoot], array_values(array_unique($oDb->getReplyThreadRoots([$aChain[4]], $iLotId))));
            $this->assertContains($aChain[4], $oDb->getReplyThreadIds($iRoot, $iLotId));

            // a thread longer than the cap shows its newest replies
            $this->assertSame([$aChain[2], $aChain[3]], $oDb->getReplyThreadIds($aChain[0], $iLotId));
        }
        finally {
            [$CNF['REPLY-THREAD-MAX-DEPTH'], $CNF['REPLY-THREAD-MAX-JOTS']] = $aCaps;
        }
    }

    public function testSaveConvoSettingsKeepsHideReplies(): void
    {
        [$iProfileId, $iLotId] = $this->bxThread();
        $oDb = $this->bxModule()->_oDb;

        $aSaved = $this->bxServices()->serviceSaveConvoSettings(json_encode(['lot' => $iLotId, 'options' => [], 'hide_replies' => 1]));
        $this->assertSame(0, $aSaved['code'] ?? null);
        $this->assertSame(1, $aSaved['hide_replies']);
        $this->assertTrue($oDb->isLotHideReplies($iLotId));
        $this->assertSame(1, $this->bxServices()->serviceGetConvoSettings(json_encode(['lot' => $iLotId]))['hide_replies']['value']);

        // an app that doesn't know the setting leaves it as it is
        $this->assertSame(0, $this->bxServices()->serviceSaveConvoSettings(json_encode(['lot' => $iLotId, 'options' => []]))['code']);
        $this->assertTrue($oDb->isLotHideReplies($iLotId));

        $this->bxServices()->serviceSaveConvoSettings(json_encode(['lot' => $iLotId, 'options' => [], 'hide_replies' => 0]));
        $this->assertFalse($oDb->isLotHideReplies($iLotId));

        // the site's form saves it with the actions, and keeps the actions it doesn't know
        $_POST = $_REQUEST = ['lot' => $iLotId, 'options' => ['hide_replies']];
        ob_start();
        $this->bxModule()->actionSaveLotSettings();
        $aSite = json_decode(ob_get_clean(), true);
        $_POST = $_REQUEST = [];
        $this->assertSame(0, $aSite['code'] ?? null);
        $this->assertTrue($oDb->isLotHideReplies($iLotId));
        $this->assertSame(1, $aSite['hide_replies_changed'], 'The feeds reload when the setting changes.');

        $_POST = $_REQUEST = ['lot' => $iLotId, 'options' => ['hide_replies']];
        ob_start();
        $this->bxModule()->actionSaveLotSettings();
        $aSame = json_decode(ob_get_clean(), true);
        $_POST = $_REQUEST = [];
        $this->assertSame(0, $aSame['hide_replies_changed'], 'Saving it unchanged reloads nothing.');
    }

    public function testSiteRefreshesReplyCounts(): void
    {
        [$iProfileId, $iLotId, $aIds] = $this->bxThread();

        $aLinks = $this->bxReplyCounts($iLotId, array_values($aIds));
        $this->assertSame(0, $aLinks['code'] ?? null);
        $this->assertSame([$aIds['root']], array_keys($aLinks['links']), 'Only the message that starts the thread gets the link.');
        $this->assertStringContainsString('3', $aLinks['links'][$aIds['root']]);

        // a reply is deleted: the count goes down
        $this->bxModule()->_oDb->deleteJot($aIds['second'], $iProfileId, true);
        $aLinks = $this->bxReplyCounts($iLotId, [$aIds['root'], $aIds['plain']]);
        $this->assertStringContainsString('2', $aLinks['links'][$aIds['root']]);

        $this->bxBecomeGuest();
        $this->assertSame(1, $this->bxReplyCounts($iLotId, [$aIds['root']])['code'], 'A guest gets no counts.');
    }

    protected function bxReplyCounts(int $iLotId, array $aIds): array
    {
        $_POST = $_REQUEST = ['lot' => $iLotId, 'ids' => $aIds];
        try {
            ob_start();
            $this->bxModule()->actionGetReplyCounts();
            return json_decode(ob_get_clean(), true);
        }
        finally {
            $_POST = $_REQUEST = [];
        }
    }

    public function testOpeningAThreadReadsNothing(): void
    {
        [$iProfileId, $iLotId, $aIds] = $this->bxThread();
        $oModule = $this->bxModule();
        $oDb = $oModule->_oDb;

        // everything after the first message is unread; the thread holds 'second', the newest message
        $oDb->markAsNewJot($iProfileId, $iLotId, $aIds['reply']);
        $aBefore = $oDb->getNewJots($iProfileId, $iLotId);
        $this->assertNotEmpty($aBefore);

        $this->assertSame(0, $this->bxServices()->serviceGetReplyThread(['jot' => $aIds['root']])['code']);
        $this->assertEquals($aBefore, $oDb->getNewJots($iProfileId, $iLotId), 'The app\'s thread marks nothing read.');

        $oModule->_oTemplate->getReplyThread($iProfileId, $iLotId, $aIds['root']);
        $this->assertEquals($aBefore, $oDb->getNewJots($iProfileId, $iLotId), 'The site\'s thread marks nothing read: \'plain\' is still unread.');
    }

    public function testCountRefetchReadsNothing(): void
    {
        [$iProfileId, $iLotId, $aIds] = $this->bxThread();
        $oDb = $this->bxModule()->_oDb;

        // 'reply' and later are unread; the app asks for the first message of the thread for its count
        $oDb->markAsNewJot($iProfileId, $iLotId, $aIds['reply']);
        $aBefore = $oDb->getNewJots($iProfileId, $iLotId);

        $aOne = $this->bxServices()->serviceGetConvoMessages(json_encode(['lot' => $this->bxHash($iLotId), 'jot' => $aIds['plain'], 'load' => 'ids', 'read' => 0]));
        $this->assertSame(0, $aOne['code']);
        $this->assertEquals($aBefore, $oDb->getNewJots($iProfileId, $iLotId), 'Asking for a message with read 0 marks nothing read.');
    }

    public function testThreadNeedsAParticipant(): void
    {
        [$iProfileId, $iLotId, $aIds] = $this->bxThread();

        $aWrongLot = $this->bxServices()->serviceGetReplyThread(['jot' => $aIds['reply'], 'lot' => $this->bxHash($this->bxLot($iProfileId))]);
        $this->assertSame(1, $aWrongLot['code'], 'The message must be in the conversation named.');

        $this->bxBecomeGuest();
        $aGuest = $this->bxServices()->serviceGetReplyThread(['jot' => $aIds['reply']]);
        $this->assertSame(1, $aGuest['code'], 'A guest reads no thread.');
        $this->assertArrayNotHasKey('jots', $aGuest);
    }

    /**
     * A conversation of the test member: root <- reply <- deep, root <- second, and a plain message.
     *
     * @return array{int, int, array<string, int>}
     */
    protected function bxThread(): array
    {
        $this->bxLoginAsUser();
        $iProfileId = (int)bx_get_logged_profile_id();
        if (!$iProfileId)
            $this->markTestSkipped('The test member has no profile.');

        $oDb = $this->bxModule()->_oDb;
        $iLotId = $this->bxLot($iProfileId);

        $aIds = [];
        foreach (['root' => '', 'reply' => 'root', 'deep' => 'reply', 'plain' => '', 'second' => 'root'] as $sName => $sReplyTo) {
            $aIds[$sName] = (int)$oDb->addJot($iLotId, 'Message ' . $sName, $iProfileId);
            $this->assertGreaterThan(0, $aIds[$sName]);
            if ($sReplyTo)
                $oDb->updateJot($aIds[$sName], 'reply', $aIds[$sReplyTo]);
        }

        return [$iProfileId, $iLotId, $aIds];
    }

    protected function bxLot(int $iProfileId): int
    {
        $iLotId = (int)$this->bxModule()->_oDb->createNewLot($iProfileId, ['title' => 'Threads test', 'type' => BX_IM_TYPE_PRIVATE], [$iProfileId]);
        $this->assertGreaterThan(0, $iLotId);
        $this->aLotIds[] = $iLotId;

        return $iLotId;
    }

    protected function bxHash(int $iLotId): string
    {
        $oModule = $this->bxModule();
        return (string)$oModule->_oDb->getLotInfoById($iLotId)[$oModule->_oConfig->CNF['FIELD_HASH']];
    }

    protected function bxServices(): BxMessengerServices
    {
        // A new services object: the one BxDolService keeps reads the viewer once, maybe another test's.
        bx_import('Services', $this->bxModule()->_aModule);
        return new BxMessengerServices();
    }

    protected function bxModule(): BxMessengerModule
    {
        return BxDolModule::getInstance('bx_messenger');
    }
}
