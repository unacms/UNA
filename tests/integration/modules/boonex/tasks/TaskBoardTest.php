<?php

use PHPUnit\Framework\Attributes\Group;

/**
 * Tasks as a board for people and agents: a profile claims a task for a lease and holds it until
 * the lease ends; two claims never get the same task; a task waits for the tasks it depends on and
 * is ready once they are completed; tasks have named values (meta); a deleted task leaves none of
 * that behind.
 *
 * The contexts are profile ids no profile has, so the test touches no real community. It removes
 * its tasks, their assignments, dependencies and named values.
 */
#[Group('integration')]
class TaskBoardTest extends BxDolIntegrationTestCase
{
    /** @var BxTasksModule */
    protected $_oModule;
    protected $_iContext = 0;
    protected $_iProfileA = 0;
    protected $_iProfileB = 0;
    protected $_aTaskIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (!BxDolModuleQuery::getInstance()->isEnabledByName('bx_tasks'))
            $this->markTestSkipped('Tasks is not installed.');

        $this->_oModule = BxDolModule::getInstance('bx_tasks');
        if (!BxDolDb::getInstance()->isFieldExists('bx_tasks_tasks', 'claimed_by'))
            $this->markTestSkipped('The board migrations have not run here.');

        $iMax = (int)BxDolDb::getInstance()->getOne("SELECT MAX(`id`) FROM `sys_profiles`");
        $this->_iContext = $iMax + 900000 + mt_rand(1, 99999);
        $this->_iProfileA = $this->_iContext + 1;
        $this->_iProfileB = $this->_iContext + 2;
    }

    protected function tearDown(): void
    {
        if ($this->_aTaskIds) {
            $oDb = BxDolDb::getInstance();
            $sIds = implode(',', array_map('intval', $this->_aTaskIds));
            $oDb->query("DELETE FROM `bx_tasks_assignments` WHERE `content` IN (" . $sIds . ")");
            if ($oDb->isTableExists('bx_notifications_events'))
                $oDb->query("DELETE FROM `bx_notifications_events` WHERE `type` = 'bx_tasks' AND `object_id` IN (" . $sIds . ")");
            $oDb->query("DELETE FROM `bx_tasks_dependencies` WHERE `task_id` IN (" . $sIds . ") OR `depends_on` IN (" . $sIds . ")");
            $oDb->query("DELETE FROM `bx_tasks_task_meta` WHERE `task_id` IN (" . $sIds . ")");
            $oDb->query("DELETE FROM `bx_tasks_tasks` WHERE `id` IN (" . $sIds . ")");
        }

        parent::tearDown();
    }

    public function testOneHolderUntilTheLeaseEnds()
    {
        $oDb = $this->_oModule->_oDb;
        $iTask = $this->bxTask();
        $iNow = time();

        $this->assertTrue($oDb->claimTask($iTask, $this->_iProfileA, $iNow + 600));
        $this->assertFalse($oDb->claimTask($iTask, $this->_iProfileB, $iNow + 600), 'Someone else holds it.');
        $this->assertFalse($oDb->claimTask($iTask, $this->_iProfileA, $iNow + 600), 'Its profile neither: another assistant may share it.');
        $this->assertSame([$this->_iProfileA, $iNow + 600], $this->bxClaim($iTask));
        $this->assertSame(BX_TASKS_STATE_IN_PROGRESS, $this->bxState($iTask));

        // a lease is renewed by its holder only, while it lasts
        $this->assertTrue($oDb->renewClaim($iTask, $this->_iProfileA, $iNow + 1200, $iNow));
        $this->assertFalse($oDb->renewClaim($iTask, $this->_iProfileB, $iNow + 1200, $iNow));
        $this->assertFalse($oDb->renewClaim($iTask, $this->_iProfileA, $iNow + 3000, $iNow + 2000), 'A lease that has ended is not renewed.');

        // given back by its holder it is free again; one renewed meanwhile is not taken from them
        $this->assertFalse($oDb->returnClaim($iTask, $this->_iProfileA, $iNow), 'Its lease lasts.');
        $this->assertFalse($oDb->returnClaim($iTask, $this->_iProfileB));
        $this->assertTrue($oDb->returnClaim($iTask, $this->_iProfileA));
        $this->assertSame([0, 0], $this->bxClaim($iTask));
        $this->assertSame(BX_TASKS_STATE_TODO, $this->bxState($iTask));
        $this->assertTrue($oDb->claimTask($iTask, $this->_iProfileB, $iNow + 3000));
        $this->assertTrue($oDb->returnClaim($iTask, $this->_iProfileB));

        // the state decides: Backlog and Todo are free, one a person moved on is not
        foreach ([BX_TASKS_STATE_BACBLOG => true, BX_TASKS_STATE_TODO => true, BX_TASKS_STATE_IN_PROGRESS => false, BX_TASKS_STATE_IN_REVIEW => false] as $iState => $bFree) {
            $oDb->updateEntriesBy(['state' => $iState, 'claimed_by' => 0, 'lease_until' => 0], ['id' => $iTask]);
            $this->assertSame($bFree ? [$iTask] : [], $oDb->getReadyTaskIds($this->_iContext, null, 0, 10), 'State ' . $iState);
            $this->assertSame($bFree, $oDb->claimTask($iTask, $this->_iProfileA, $iNow + 600), 'State ' . $iState);
        }

        // a completed task is claimed by nobody
        $oDb->updateEntriesBy(['completed' => 1, 'state' => BX_TASKS_STATE_TODO], ['id' => $iTask]);
        $this->assertFalse($oDb->claimTask($iTask, $this->_iProfileA, $iNow + 600));
    }

    public function testClaimingMakesTheHolderAnAssignee()
    {
        // the module tells the assignees (notifications): real people
        $aPeople = array_map('intval', BxDolDb::getInstance()->getColumn("SELECT `id` FROM `sys_profiles` WHERE `type` = 'bx_persons' AND `status` = 'active' ORDER BY `id` LIMIT 2"));
        if (count($aPeople) < 2)
            $this->markTestSkipped('The site has fewer than two people.');
        list($this->_iProfileA, $this->_iProfileB) = $aPeople;
        $iTask = $this->bxTask();
        $mBefore = $GLOBALS['glForceCurrentProfileId'] ?? null;
        $GLOBALS['glForceCurrentProfileId'] = $this->_iProfileA;
        try {
            $this->assertTrue($this->_oModule->claimTask($iTask, $this->_iProfileA, 600));
            $this->assertFalse($this->_oModule->claimTask($iTask, $this->_iProfileB, 600));
        }
        finally {
            $GLOBALS['glForceCurrentProfileId'] = $mBefore;
        }

        $this->assertSame([$iTask => [$this->_iProfileA]], $this->_oModule->_oDb->getAssigneesByTasks([$iTask]));
        $this->assertTrue($this->_oModule->releaseTaskClaim($iTask, $this->_iProfileA));
        $this->assertSame([0, 0], $this->bxClaim($iTask));
        $this->assertSame([$iTask => [$this->_iProfileA]], $this->_oModule->_oDb->getAssigneesByTasks([$iTask]), 'Its assignees stay.');
    }

    public function testATaskOfAHungHolderGoesBackToTodo()
    {
        $iHolder = (int)BxDolDb::getInstance()->getOne("SELECT `id` FROM `sys_profiles` WHERE `type` = 'bx_persons' AND `status` = 'active' ORDER BY `id` LIMIT 1");
        if (!$iHolder)
            $this->markTestSkipped('The site has no people.');

        $oDb = $this->_oModule->_oDb;
        $iNow = time();
        $iHung = $this->bxTask();
        $iWorking = $this->bxTask();
        $iPersons = $this->bxTask();
        $this->assertTrue($oDb->claimTask($iHung, $iHolder, $iNow - 5));
        $this->assertTrue($oDb->claimTask($iWorking, $iHolder, $iNow + 600));
        $oDb->updateEntriesBy(['state' => BX_TASKS_STATE_IN_PROGRESS], ['id' => $iPersons]);

        $this->_oModule->returnExpiredClaims();

        $this->assertSame([BX_TASKS_STATE_TODO, [0, 0]], [$this->bxState($iHung), $this->bxClaim($iHung)]);
        $this->assertSame([BX_TASKS_STATE_IN_PROGRESS, [$iHolder, $iNow + 600]], [$this->bxState($iWorking), $this->bxClaim($iWorking)]);
        $this->assertSame(BX_TASKS_STATE_IN_PROGRESS, $this->bxState($iPersons), 'A person has no lease.');

        // its activity says why
        $sTable = BxDolCmts::getObjectInstance($this->_oModule->_oConfig->CNF['OBJECT_COMMENTS'], $iHung)->getSystemInfo()['table'];
        $aText = BxDolDb::getInstance()->getColumn("SELECT `cmt_text` FROM `" . $sTable . "` WHERE `cmt_object_id` = :id", ['id' => $iHung]);
        BxDolDb::getInstance()->query("DELETE FROM `" . $sTable . "` WHERE `cmt_object_id` = :id", ['id' => $iHung]);
        $this->assertCount(1, $aText);
        $this->assertStringContainsString('_bx_tasks_txt_msg_lease_ended', $aText[0]);
    }

    public function testTheModulesOwnMessageMayLinkWithNobodySignedIn()
    {
        $iTask = $this->bxTask();
        $oCmts = BxDolCmts::getObjectInstance($this->_oModule->_oConfig->CNF['OBJECT_COMMENTS'], $iTask);
        $sTable = $oCmts->getSystemInfo()['table'];
        $fCount = fn() => (int)BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `" . $sTable . "` WHERE `cmt_object_id` = :id", ['id' => $iTask]);
        $sLink = 'https://example.com/view-persons-profile/someone';

        $mBefore = $GLOBALS['glForceCurrentProfileId'] ?? null;
        $GLOBALS['glForceCurrentProfileId'] = 0;
        try {
            if (checkActionModule(0, 'post links', 'system')[CHECK_ACTION_RESULT] === CHECK_ACTION_RESULT_ALLOWED)
                $this->markTestSkipped('Guests may post links on this site.');

            $this->_oModule->logActivity($iTask, ['key' => '_bx_tasks_txt_msg_lease_ended', 'markers' => ['holder_link' => $sLink]]);
            $this->assertSame(1, $fCount());

            // a guest's own comment is still refused
            $oCmts->add(['cmt_text' => $sLink, 'cmt_parent_id' => 0]);
            $this->assertSame(1, $fCount());
        }
        finally {
            $GLOBALS['glForceCurrentProfileId'] = $mBefore;
            BxDolDb::getInstance()->query("DELETE FROM `" . $sTable . "` WHERE `cmt_object_id` = :id", ['id' => $iTask]);
        }
    }

    public function testReadyTasksWaitForWhatTheyDependOn()
    {
        $oDb = $this->_oModule->_oDb;
        $iFix = $this->bxTask();
        $iReview = $this->bxTask();
        $iOther = $this->bxTask(7);
        $iNow = time();

        $this->assertTrue($oDb->setDependencies($iReview, [$iFix]));
        $this->assertSame([$iReview => [$iFix]], $oDb->getDependenciesByTasks([$iFix, $iReview]));
        $this->assertSame([$iReview], $oDb->getBlockedTaskIds([$iFix, $iReview, $iOther]));

        // the review waits; the others are ready, the oldest first; a list takes its own
        $this->assertSame([$iFix, $iOther], $oDb->getReadyTaskIds($this->_iContext, null, 0, 10));
        $this->assertSame([$iOther], $oDb->getReadyTaskIds($this->_iContext, 7, 0, 10));
        $this->assertSame([$iFix], $oDb->getReadyTaskIds($this->_iContext, 0, 0, 10));
        $this->assertFalse($oDb->claimTask($iReview, $this->_iProfileA, $iNow + 600), 'It waits for an open task.');

        // a claimed task is not ready until it is given back
        $this->assertTrue($oDb->claimTask($iFix, $this->_iProfileA, $iNow + 600));
        $this->assertSame([$iOther], $oDb->getReadyTaskIds($this->_iContext, null, 0, 10));
        $this->assertSame([$iFix => $this->_iProfileA], array_intersect_key($oDb->getExpiredClaims($iNow + 601), [$iFix => 1]));
        $this->assertTrue($oDb->returnClaim($iFix, $this->_iProfileA, $iNow + 601));
        $this->assertSame([$iFix, $iOther], $oDb->getReadyTaskIds($this->_iContext, null, 0, 10));

        // the fix done, the review is ready (the module asks once it is completed)
        $this->assertSame([], $oDb->getUnblockedDependents($iFix), 'The fix is open still.');
        $oDb->updateEntriesBy(['completed' => 1], ['id' => $iFix]);
        $this->assertSame([$iReview], $oDb->getUnblockedDependents($iFix));
        $this->assertSame([], $oDb->getBlockedTaskIds([$iReview]));
        $this->assertSame([$iReview, $iOther], $oDb->getReadyTaskIds($this->_iContext, null, 0, 10));
        $this->assertTrue($oDb->claimTask($iReview, $this->_iProfileB, $iNow + 600));

        // replacing and clearing what it depends on
        $this->assertTrue($oDb->setDependencies($iReview, [$iOther]));
        $this->assertSame([$iReview => [$iOther]], $oDb->getDependenciesByTasks([$iReview]));
        $this->assertTrue($oDb->setDependencies($iReview, []));
        $this->assertSame([], $oDb->getDependenciesByTasks([$iReview]));
    }

    public function testDependencyClosureFindsCycles()
    {
        $oDb = $this->_oModule->_oDb;
        $iA = $this->bxTask();
        $iB = $this->bxTask();
        $iC = $this->bxTask();
        $oDb->setDependencies($iB, [$iA]);
        $oDb->setDependencies($iC, [$iB]);

        $this->assertEqualsCanonicalizing([$iB, $iA], $oDb->getDependencyClosure($iC, 100));
        $this->assertSame([], $oDb->getDependencyClosure($iA, 100));
        // A may not wait for C: C waits for A already
        $this->assertContains($iA, $oDb->getDependencyClosure($iC, 100));
        // a search that stops before it ends says so, so no cycle passes unseen
        $this->assertNull($oDb->getDependencyClosure($iC, 1));

        // one change of a context's dependencies at a time
        $this->assertTrue($oDb->lockDependencies($this->_iContext, 1));
        $this->assertTrue($oDb->lockDependencies($this->_iContext + 3, 1), 'Another context has its own.');
        $oDb->unlockDependencies($this->_iContext + 3);
        $oDb->unlockDependencies($this->_iContext);
    }

    public function testNamedValuesAndWhatADeletedTaskLeaves()
    {
        $oDb = $this->_oModule->_oDb;
        $iTask = $this->bxTask();
        $iOther = $this->bxTask();

        $oDb->setMeta($iTask, ['kind' => 'bug', 'pr' => 'https://github.com/unacms/UNA/pull/1']);
        $oDb->setMeta($iTask, ['pr' => 'https://github.com/unacms/UNA/pull/2', 'kind' => null, 'severity' => "\u{0432}\u{044B}\u{0441}"]);
        $this->assertSame([$iTask => ['pr' => 'https://github.com/unacms/UNA/pull/2', 'severity' => "\u{0432}\u{044B}\u{0441}"]], $oDb->getMetaByTasks([$iTask, $iOther]));

        $oDb->setDependencies($iTask, [$iOther]);
        $oDb->setDependencies($iOther, []);
        $this->assertTrue($oDb->deleteBoardData($iOther));
        $this->assertSame([], $oDb->getDependenciesByTasks([$iTask]), 'A deleted task is waited for by nobody.');
        $this->assertTrue($oDb->deleteBoardData($iTask));
        $this->assertSame([], $oDb->getMetaByTasks([$iTask]));
    }

    public function testTheTaskShowsItsHolderAndWhatItWaitsFor()
    {
        $iHolder = (int)BxDolDb::getInstance()->getOne("SELECT `id` FROM `sys_profiles` WHERE `type` = 'bx_persons' AND `status` = 'active' ORDER BY `id` LIMIT 1");
        if (!$iHolder)
            $this->markTestSkipped('The site has no people.');

        $oDb = $this->_oModule->_oDb;
        $iFix = $this->bxTask();
        $iReview = $this->bxTask();
        $iNow = time();

        $this->assertSame([], array_intersect(['claimed_by', 'lease_until', 'depends_on'], array_keys($this->bxViewInputs($iFix))), 'Nothing to show.');

        $this->assertTrue($oDb->claimTask($iFix, $iHolder, $iNow + 600));
        $this->assertTrue($oDb->setDependencies($iReview, [$iFix]));

        $aInputs = $this->bxViewInputs($iFix);
        $this->assertSame(BxDolProfile::getInstance($iHolder)->getDisplayName(), $aInputs['claimed_by']['value']);
        $this->assertSame($iNow + 600, $aInputs['lease_until']['value']);
        $this->assertArrayNotHasKey('depends_on', $aInputs);

        $aInputs = $this->bxViewInputs($iReview);
        $this->assertSame([$iFix], array_keys($aInputs['depends_on']['tasks']));
        $this->assertArrayNotHasKey('claimed_by', $aInputs);

        // the site's rows: the holder and the task are links
        $sCode = $this->bxViewForm($iFix)->getCode() . $this->bxViewForm($iReview)->getCode();
        $this->assertStringContainsString(BxDolProfile::getInstance($iHolder)->getUrl(), $sCode);
        $this->assertStringContainsString($aInputs['depends_on']['value'] . '</a>', $sCode);

        // a lease that has ended and a completed task hold nobody
        $oDb->updateEntriesBy(['lease_until' => $iNow - 10], ['id' => $iFix]);
        $this->assertArrayNotHasKey('claimed_by', $this->bxViewInputs($iFix));
        $oDb->updateEntriesBy(['completed' => 1], ['id' => $iFix]);
        $this->assertArrayNotHasKey('depends_on', $this->bxViewInputs($iReview));
    }

    public function testTheTaskShowsTheQuestionItWaitsWith()
    {
        $oDb = $this->_oModule->_oDb;
        $iTask = $this->bxTask();
        $iNow = time();
        $this->assertArrayNotHasKey('question', $this->bxViewInputs($iTask));

        $CNF = &$this->_oModule->_oConfig->CNF;
        $sTable = BxDolCmts::getObjectInstance($CNF['OBJECT_COMMENTS'], $iTask)->getSystemInfo()['table'];
        BxDolDb::getInstance()->query("INSERT INTO `" . $sTable . "` SET `cmt_object_id` = :task, `cmt_author_id` = :author, `cmt_text` = '<p>Red &amp; blue?</p><p>&lt;i&gt;</p>', `cmt_time` = :now", ['task' => $iTask, 'author' => $this->_iProfileA, 'now' => $iNow]);
        $iCmt = (int)BxDolDb::getInstance()->lastId();
        try {
            // it takes the claim off the task and the task out of the queue
            $this->assertTrue($oDb->claimTask($iTask, $this->_iProfileA, $iNow + 600));
            $this->assertFalse($oDb->askQuestion($iTask, $this->_iProfileB, $iCmt, $iNow), 'Someone else holds it.');
            $this->assertTrue($oDb->askQuestion($iTask, $this->_iProfileA, $iCmt, $iNow));
            $this->assertSame([0, 0], $this->bxClaim($iTask));
            $this->assertSame([], $oDb->getReadyTaskIds($this->_iContext, null, 0, 10));
            $aSystem = BxDolCmts::getObjectInstance($CNF['OBJECT_COMMENTS'], $iTask)->getSystemInfo();
            $this->assertSame([$iTask], array_keys($oDb->getQuestionsByTasks([$iTask], $aSystem['system_id'], $sTable)));

            $this->assertSame('Red & blue? <i>', preg_replace('/\s+/', ' ', $this->bxViewInputs($iTask)['question']['value']));
            $this->assertMatchesRegularExpression('/Red &amp; blue\?\s+&lt;i&gt;/', $this->bxViewForm($iTask)->getCode());

            $this->assertFalse($oDb->clearQuestion($iTask, $iCmt + 1), 'Another comment is not its question.');
            $this->assertTrue($oDb->clearQuestion($iTask));
            $this->assertArrayNotHasKey('question', $this->bxViewInputs($iTask));
            $this->assertSame([$iTask], $oDb->getReadyTaskIds($this->_iContext, null, 0, 10));
        }
        finally {
            BxDolDb::getInstance()->query("DELETE FROM `" . $sTable . "` WHERE `cmt_id` = :id", ['id' => $iCmt]);
        }
    }

    public function testAQuestionThatIsNotPostedLeavesTheTaskAsItWas()
    {
        $oDb = $this->_oModule->_oDb;
        $iTask = $this->bxTask();
        $iNow = time();
        $this->assertTrue($oDb->claimTask($iTask, $this->_iProfileA, $iNow + 600));
        $aBefore = $oDb->getContentInfoById($iTask);

        // someone else holds it: nothing is posted
        $sTable = BxDolCmts::getObjectInstance($this->_oModule->_oConfig->CNF['OBJECT_COMMENTS'], $iTask)->getSystemInfo()['table'];
        $this->assertFalse($this->_oModule->askQuestion($iTask, $this->_iProfileB, 'Which?'));
        $this->assertSame(0, (int)BxDolDb::getInstance()->getOne("SELECT COUNT(*) FROM `" . $sTable . "` WHERE `cmt_object_id` = :id", ['id' => $iTask]));

        // the comments refuse it: its holder still has it
        $this->assertTrue($oDb->askQuestion($iTask, $this->_iProfileA, BX_TASKS_QUESTION_POSTING, $iNow));
        $this->assertSame([], $oDb->getReadyTaskIds($this->_iContext, null, 0, 10));
        $this->assertTrue($oDb->undoQuestion($iTask, $aBefore));
        $this->assertSame([BX_TASKS_STATE_IN_PROGRESS, [$this->_iProfileA, $iNow + 600]], [$this->bxState($iTask), $this->bxClaim($iTask)]);

        // claimed by name while it is posted: whoever did keeps it
        $this->assertTrue($oDb->askQuestion($iTask, $this->_iProfileA, BX_TASKS_QUESTION_POSTING, $iNow));
        $this->assertTrue($oDb->claimTask($iTask, $this->_iProfileB, $iNow + 600));
        $this->assertFalse($oDb->setQuestion($iTask, 5));
        $this->assertFalse($oDb->undoQuestion($iTask, $aBefore));
        $this->assertSame([$this->_iProfileB, $iNow + 600], $this->bxClaim($iTask));
    }

    public function testAssistantsAreToldHowToUseTheBoard()
    {
        $aHooks = BxDolApiV2Router::hooks('apiV2McpInstructions', 'bx_tasks');
        $this->assertNotEmpty($aHooks);
        // the texts of all modules that have one, each on its own: their order in the answer is not fixed
        $aTexts = array_map(function ($o) { return $o->apiV2McpInstructions(); }, array_values($aHooks));
        $sText = implode("\n", $aTexts);

        // every tool the text names is an operation
        $aIds = array_map(function ($aOp) { return $aOp['attr']->id; }, (new BxDolApiV2Router())->getOperations());
        foreach (['getTask', 'listComments', 'claimTask', 'claimNextTask', 'updateTask', 'getTaskChoices', 'renewTaskClaim', 'releaseTaskClaim', 'askTaskQuestion'] as $sId) {
            $this->assertStringContainsString($sId, $sText);
            $this->assertContains($sId, $aIds);
        }

        $aAnswer = (new BxDolMcpServer(new BxDolApiV2Auth()))->handle(json_decode('{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-06-18"}}'));
        foreach ($aTexts as $s) {
            $this->assertStringContainsString($s, $aAnswer['result']['instructions']);
        }

        // clients cut a long text (Claude Code did at about 4000 characters): what a tool does belongs in its description
        $this->assertLessThan(3000, strlen($aAnswer['result']['instructions']));
    }

    protected function bxViewForm(int $iTask)
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $oForm = BxDolForm::getObjectInstance($CNF['OBJECT_FORM_ENTRY'], $CNF['OBJECT_FORM_ENTRY_DISPLAY_VIEW'], $this->_oModule->_oTemplate);
        $oForm->initChecker($this->_oModule->_oDb->getContentInfoById($iTask));

        return $oForm;
    }

    protected function bxViewInputs(int $iTask): array
    {
        return $this->bxViewForm($iTask)->aInputs;
    }

    protected function bxClaim(int $iTask): array
    {
        $aRow = BxDolDb::getInstance()->getRow("SELECT `claimed_by`, `lease_until` FROM `bx_tasks_tasks` WHERE `id` = :id", ['id' => $iTask]);
        return [(int)$aRow['claimed_by'], (int)$aRow['lease_until']];
    }

    protected function bxState(int $iTask): int
    {
        return (int)BxDolDb::getInstance()->getOne("SELECT `state` FROM `bx_tasks_tasks` WHERE `id` = :id", ['id' => $iTask]);
    }

    protected function bxTask(int $iList = 0): int
    {
        $oDb = BxDolDb::getInstance();
        // one second apart, so the oldest is first
        $iAdded = time() - 1000 + count($this->_aTaskIds);
        $oDb->query("INSERT INTO `bx_tasks_tasks` SET `author` = 0, `added` = :added, `changed` = :added, `published` = :added, `thumb` = 0, `title` = 'TaskBoardTest', `cat` = 0, `multicat` = '', `text` = '', `labels` = '', `due_date` = 0, `tasks_list` = :list, `allow_view_to` = :view", [
            'added' => $iAdded,
            'list' => $iList,
            'view' => '-' . $this->_iContext,
        ]);
        $iId = (int)$oDb->lastId();
        $this->assertGreaterThan(0, $iId);
        $this->_aTaskIds[] = $iId;

        return $iId;
    }
}
