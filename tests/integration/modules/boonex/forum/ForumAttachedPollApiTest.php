<?php

use PHPUnit\Framework\Attributes\Group;

#[Group('integration')]
class ForumAttachedPollApiTest extends BxDolIntegrationTestCase
{
    private $aRequest;
    private $oForum;
    private $oTemplate;
    private $iDiscussion;
    private $aPolls = [];
    private $aAnswers = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->aRequest = $_GET;
        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_forum'))
            $this->markTestSkipped('Discussions is not installed.');

        $this->bxLoginAsUser();
        $this->oForum = BxDolModule::getInstance('bx_forum');
        $sClass = $this->oForum->_oTemplate->getClassName();
        $_GET['api'] = 1;
        $this->oTemplate = new $sClass($this->oForum->_oConfig, $this->oForum->_oDb);
        $oDb = $this->oForum->_oDb;
        $oDb->query("INSERT INTO `bx_forum_discussions` SET `author` = :author, `added` = :now, `changed` = :now, `lr_timestamp` = :now,
            `thumb` = 0, `thumb_data` = '', `title` = 'Poll test', `cat` = 0, `multicat` = '', `text` = 'Discussion',
            `text_comments` = '', `lr_profile_id` = :author, `lr_comment_id` = 0, `labels` = '', `allow_view_to` = :allow",
            ['author' => bx_get_logged_profile_id(), 'now' => time(), 'allow' => BX_DOL_PG_ALL]);
        $this->iDiscussion = (int)$oDb->lastId();
    }

    protected function tearDown(): void
    {
        $_GET = $this->aRequest;
        if ($this->iDiscussion) {
            $oDb = $this->oForum->_oDb;
            $sTrack = $this->oForum->_oConfig->CNF['TABLE_POLLS_ANSWERS_VOTES_TRACK'];
            foreach ($this->aAnswers as $iId)
                $oDb->query("DELETE FROM `$sTrack` WHERE `object_id` = :id", ['id' => $iId]);
            foreach ($this->aPolls as $iPoll)
                $oDb->query("DELETE FROM `bx_forum_polls_answers` WHERE `poll_id` = :id", ['id' => $iPoll]);
            $oDb->query("DELETE FROM `bx_forum_polls` WHERE `content_id` = :id", ['id' => $this->iDiscussion]);
            $oDb->query("DELETE FROM `bx_forum_discussions` WHERE `id` = :id", ['id' => $this->iDiscussion]);
        }
        parent::tearDown();
    }

    private function addPoll(string $sQuestion, bool $bAnswered = false): int
    {
        $oDb = $this->oForum->_oDb;
        $oDb->query("INSERT INTO `bx_forum_polls` SET `text` = :question, `author_id` = :author, `content_id` = :entry",
            ['question' => $sQuestion, 'author' => bx_get_logged_profile_id(), 'entry' => $this->iDiscussion]);
        $this->aPolls[] = $iPoll = (int)$oDb->lastId();
        foreach (['One', 'Two'] as $i => $sTitle) {
            $oDb->query("INSERT INTO `bx_forum_polls_answers` SET `poll_id` = :poll, `title` = :title, `order` = :position",
                ['poll' => $iPoll, 'title' => $sTitle, 'position' => $i]);
            $this->aAnswers[] = $iAnswer = (int)$oDb->lastId();
        }
        if ($bAnswered) {
            $sTrack = $this->oForum->_oConfig->CNF['TABLE_POLLS_ANSWERS_VOTES_TRACK'];
            $oDb->query("INSERT INTO `$sTrack` SET `object_id` = :choice, `author_id` = :author, `value` = 1, `date` = UNIX_TIMESTAMP()",
                ['choice' => $iAnswer, 'author' => bx_get_logged_profile_id()]);
        }

        return $iPoll;
    }

    private function block(): array
    {
        $aEntry = $this->oForum->_oDb->getContentInfoById($this->iDiscussion);
        $aResult = $this->oTemplate->entryPolls($aEntry);
        $this->assertIsArray($aResult);
        $this->assertCount(1, $aResult);
        $this->assertSame('entity_poll', $aResult[0]['type']);
        return $aResult[0]['data'];
    }

    public function testNoPollProducesNoBlock(): void
    {
        $aEntry = $this->oForum->_oDb->getContentInfoById($this->iDiscussion);
        $this->assertSame([], $this->oTemplate->entryPolls($aEntry));
    }

    public function testMemberReceivesEachPollWithItsOwnSelectionAndModule(): void
    {
        $iFirst = $this->addPoll('First?', true);
        $iSecond = $this->addPoll('Second?');
        $aData = $this->block();
        $aPolls = array_column($aData['attached_polls'], null, 'id');
        $this->assertCount(2, $aPolls);
        $this->assertSame('First?', $aPolls[$iFirst]['title']);
        $this->assertTrue($aPolls[$iFirst]['is_performed']);
        $this->assertSame($this->aAnswers[1], $aPolls[$iFirst]['value']);
        $this->assertFalse($aPolls[$iSecond]['is_performed']);
        $this->assertSame(0, $aPolls[$iSecond]['value']);
        foreach ($aPolls as $aPoll) {
            $this->assertSame('/api.php?r=bx_forum/get_block_poll_results', $aPoll['request_results']);
            $this->assertSame($this->oForum->_oConfig->CNF['OBJECT_VOTES_POLL_ANSWERS'], $aPoll['object']);
            $this->assertSame(['One', 'Two'], array_column($aPoll['subentries'], 'title'));
            $this->assertCount(2, $aPoll['results']);
            $this->assertSame(['id', 'title'], array_keys($aPoll['subentries'][0]));
        }
    }

    public function testHiddenTotalsStayHiddenUntilTheViewerVotes(): void
    {
        $iOpen = $this->addPoll('Open?');
        $iAnswered = $this->addPoll('Answered?', true);
        $CNF = &$this->oForum->_oConfig->CNF;
        $bHidden = $CNF['PARAM_POLL_HIDDEN_RESULTS'];
        try {
            $CNF['PARAM_POLL_HIDDEN_RESULTS'] = true;
            $aPolls = array_column($this->block()['attached_polls'], null, 'id');
            $this->assertTrue($aPolls[$iOpen]['is_hidden_results']);
            $this->assertSame([], $aPolls[$iOpen]['results']);
            $this->assertSame([], $this->oTemplate->entryPollResults($this->oForum->_oDb->getPollInfoById($iOpen)));
            $aOpen = $this->oForum->_oDb->getPollInfoById($iOpen);
            $aItem = $this->oTemplate->getPollItem($aOpen, bx_get_logged_profile_id());
            $this->assertSame([], $aItem['results']);
            $this->assertSame(['id', 'title'], array_keys($aItem['subentries'][0]));
            $aAnswers = $this->oTemplate->entryPollAnswers($aOpen);
            $this->assertSame($aItem['subentries'], $aAnswers['content']);
            $this->assertCount(2, $aPolls[$iAnswered]['results']);
            $this->assertCount(2, $this->oTemplate->entryPollResults($this->oForum->_oDb->getPollInfoById($iAnswered)));
        } finally {
            $CNF['PARAM_POLL_HIDDEN_RESULTS'] = $bHidden;
        }
    }

    public function testPrivateDiscussionDoesNotReturnPollsOrRefreshedResultsToGuests(): void
    {
        $iPoll = $this->addPoll('Private?');
        $oDb = $this->oForum->_oDb;
        $oDb->query("UPDATE `bx_forum_discussions` SET `allow_view_to` = :privacy WHERE `id` = :id",
            ['privacy' => BX_DOL_PG_MEONLY, 'id' => $this->iDiscussion]);
        $this->bxBecomeGuest();
        $this->assertSame([], $this->oTemplate->entryPolls($oDb->getContentInfoById($this->iDiscussion, true)));
        $this->assertSame([], $this->oTemplate->entryPollResults($oDb->getPollInfoById($iPoll)));
        $this->assertSame([], $this->oTemplate->entryPollAnswers($oDb->getPollInfoById($iPoll)));
    }

    public function testGuestSeesOnlyQuestionAndChoices(): void
    {
        $this->addPoll('Guest?', true);
        $this->bxBecomeGuest();
        $aData = $this->block();
        $this->assertSame(['guest_polls'], array_keys($aData));
        $this->assertSame(['id', 'title', 'subentries'], array_keys($aData['guest_polls'][0]));
        $this->assertSame(['id', 'title'], array_keys($aData['guest_polls'][0]['subentries'][0]));
    }
}
