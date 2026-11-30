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

        $this->assertTrue($oDb->claimTask($iTask, $this->_iProfileA, $iNow + 600, $iNow));
        $this->assertFalse($oDb->claimTask($iTask, $this->_iProfileB, $iNow + 600, $iNow), 'Someone else holds it.');
        $this->assertTrue($oDb->claimTask($iTask, $this->_iProfileA, $iNow + 900, $iNow), 'Its holder claims it again.');
        $this->assertSame([$this->_iProfileA, $iNow + 900], $this->bxClaim($iTask));

        // a lease is renewed by its holder only, while it lasts
        $this->assertTrue($oDb->renewClaim($iTask, $this->_iProfileA, $iNow + 1200, $iNow));
        $this->assertFalse($oDb->renewClaim($iTask, $this->_iProfileB, $iNow + 1200, $iNow));
        $this->assertFalse($oDb->renewClaim($iTask, $this->_iProfileA, $iNow + 3000, $iNow + 2000), 'A lease that has ended is not renewed.');

        // once it ends, anyone claims it
        $this->assertTrue($oDb->claimTask($iTask, $this->_iProfileB, $iNow + 3000, $iNow + 2000));
        $this->assertSame([$this->_iProfileB, $iNow + 3000], $this->bxClaim($iTask));

        $this->assertTrue($oDb->releaseClaim($iTask));
        $this->assertSame([0, 0], $this->bxClaim($iTask));

        // a completed task is claimed by nobody
        $oDb->updateEntriesBy(['completed' => 1], ['id' => $iTask]);
        $this->assertFalse($oDb->claimTask($iTask, $this->_iProfileA, $iNow + 600, $iNow));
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
        $this->assertTrue($this->_oModule->releaseTaskClaim($iTask));
        $this->assertSame([0, 0], $this->bxClaim($iTask));
        $this->assertSame([$iTask => [$this->_iProfileA]], $this->_oModule->_oDb->getAssigneesByTasks([$iTask]), 'Its assignees stay.');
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
        $this->assertSame([$iFix, $iOther], $oDb->getReadyTaskIds($this->_iContext, null, 0, $iNow, 10));
        $this->assertSame([$iOther], $oDb->getReadyTaskIds($this->_iContext, 7, 0, $iNow, 10));
        $this->assertSame([$iFix], $oDb->getReadyTaskIds($this->_iContext, 0, 0, $iNow, 10));
        $this->assertFalse($oDb->claimTask($iReview, $this->_iProfileA, $iNow + 600, $iNow), 'It waits for an open task.');

        // a claimed task is not ready until its lease ends
        $this->assertTrue($oDb->claimTask($iFix, $this->_iProfileA, $iNow + 600, $iNow));
        $this->assertSame([$iOther], $oDb->getReadyTaskIds($this->_iContext, null, 0, $iNow, 10));
        $this->assertSame([$iFix, $iOther], $oDb->getReadyTaskIds($this->_iContext, null, 0, $iNow + 601, 10));

        // the fix done, the review is ready (the module asks once it is completed)
        $this->assertSame([], $oDb->getUnblockedDependents($iFix), 'The fix is open still.');
        $oDb->updateEntriesBy(['completed' => 1], ['id' => $iFix]);
        $this->assertSame([$iReview], $oDb->getUnblockedDependents($iFix));
        $this->assertSame([], $oDb->getBlockedTaskIds([$iReview]));
        $this->assertSame([$iReview, $iOther], $oDb->getReadyTaskIds($this->_iContext, null, 0, $iNow, 10));
        $this->assertTrue($oDb->claimTask($iReview, $this->_iProfileB, $iNow + 600, $iNow));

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

    protected function bxClaim(int $iTask): array
    {
        $aRow = BxDolDb::getInstance()->getRow("SELECT `claimed_by`, `lease_until` FROM `bx_tasks_tasks` WHERE `id` = :id", ['id' => $iTask]);
        return [(int)$aRow['claimed_by'], (int)$aRow['lease_until']];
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
